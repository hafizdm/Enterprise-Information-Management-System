<?php

namespace App\Http\Controllers\Travel;

use App\Http\Controllers\Controller;
use App\Jobs\Travel\SendTravelInquiryEmailJob;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelVendorControl;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\Travel\VendorEmailAttachment;
use App\Models\Travel\VendorEmailMessage;
use App\Services\Travel\MicrosoftGraphMailService;
use App\Services\Travel\TravelRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class TravelInquiryController extends Controller
{
    /**
     * Show form to send an inquiry to the active vendor.
     */
    public function create(Request $request, MicrosoftGraphMailService $graphService): View|RedirectResponse
    {
        Gate::authorize('create', TravelInquiry::class);

        $travelRequestId = $request->input('travel_request_id');
        $travelRequest = TravelRequest::with([
            'passengers.spd',
            'passengers.project',
            'spds.employee',
            'spds.project',
            'project',
            'spd.employee',
            'creator.employee',
        ])->findOrFail($travelRequestId);

        if ($travelRequest->source_type === 'spd') {
            app(TravelRequestService::class)->syncPassengersForRequest($travelRequest);
        }

        if (!in_array($travelRequest->status, ['approved', 'in_inquiry', 'quoted', 'booked'], true)) {
            return redirect()->route('travel.requests.show', $travelRequest)
                ->with('error', 'Permintaan perjalanan harus disetujui oleh HR/GA HO terlebih dahulu sebelum dapat dibuatkan inquiry ke vendor.');
        }

        $pendingCategories = $travelRequest->getPendingInquiryCategories();

        if ($request->filled('service_category')) {
            $requestedCat = (string) $request->input('service_category');
            $pendingCategories = in_array($requestedCat, $pendingCategories, true) ? [$requestedCat] : [];
        }

        if (empty($pendingCategories)) {
            return redirect()->route('travel.requests.show', $travelRequest)
                ->with('error', 'Permintaan perjalanan sudah memiliki inquiry aktif ke vendor.');
        }

        // Fetch the currently active vendor
        $activeVendorId = TravelVendorControl::find(1)?->active_vendor_id;
        $activeVendor = $activeVendorId ? Vendor::with('categoryContacts')->find($activeVendorId) : Vendor::with('categoryContacts')->where('is_active', true)->first();

        if (!$activeVendor) {
            return redirect()->route('travel.requests.show', $travelRequest)
                ->with('error', 'Tidak ada Vendor Travel yang aktif saat ini. Silakan aktifkan rekanan vendor terlebih dahulu pada Master Vendor.');
        }

        $categoryRoutes = [];
        $hasMissingCategoryContact = false;
        foreach ($pendingCategories as $cat) {
            $contact = $activeVendor->getContactForCategory($cat);
            $emailTo = trim((string) ($contact?->email_to ?? ''));
            $isEmailValid = $emailTo !== '' && filter_var($emailTo, FILTER_VALIDATE_EMAIL) !== false;
            if (!$isEmailValid) {
                $hasMissingCategoryContact = true;
            }
            $categoryRoutes[] = [
                'category' => $cat,
                'label' => VendorCategoryContact::CATEGORY_LABELS[$cat] ?? ucfirst($cat),
                'icon' => VendorCategoryContact::CATEGORY_ICONS[$cat] ?? 'bi-tag',
                'contact' => $contact,
                'email_to' => $emailTo,
                'is_valid' => $isEmailValid,
                'cc_emails' => $contact?->cc_emails ?? [],
                'pic_name' => $contact?->pic_name,
                'passengers' => $travelRequest->getPassengersForCategory($cat),
            ];
        }

        // Resolve HR/GA HO operational sender mailbox and requester employee email
        $hoSenderEmail = $graphService->getHoMailbox();
        $requesterEmail = null;
        $requesterName = null;
        try {
            $requesterEmail = $graphService->resolveRequesterMailbox($travelRequest);
            if ($travelRequest->source_type === 'spd') {
                $requesterName = $travelRequest->spd?->employee?->full_name;
            } else {
                $requesterName = $travelRequest->creator?->employee?->full_name ?? $travelRequest->creator?->username;
            }
        } catch (Throwable $e) {
            // Requester does not have a valid mailbox
            $requesterEmail = null;
        }

        $ccRecipients = $graphService->resolveRequesterCcRecipients($travelRequest);
        $selectedCategory = $request->filled('service_category') ? (string) $request->input('service_category') : null;

        return view('travel.inquiries.create', compact(
            'travelRequest',
            'activeVendor',
            'hoSenderEmail',
            'requesterEmail',
            'requesterName',
            'ccRecipients',
            'pendingCategories',
            'categoryRoutes',
            'hasMissingCategoryContact',
            'selectedCategory'
        ));
    }

    /**
     * Store and dispatch the inquiry to the vendor via queue (segmented strictly by service category).
     */
    public function store(Request $request, MicrosoftGraphMailService $graphService): RedirectResponse
    {
        Gate::authorize('create', TravelInquiry::class);

        $validated = $request->validate([
            'travel_request_id' => 'required|exists:travel_requests,id',
            'vendor_id' => 'nullable|exists:vendors,id',
            'service_category' => 'nullable|in:flight,hotel,ground_transport,other',
            'deadline_at' => 'nullable|date|after:now',
            'notes' => 'nullable|string',
        ]);

        $travelRequest = TravelRequest::with('passengers')->findOrFail($validated['travel_request_id']);

        if (!in_array($travelRequest->status, ['approved', 'in_inquiry', 'quoted', 'booked'], true)) {
            throw ValidationException::withMessages([
                'travel_request_id' => 'Permintaan perjalanan harus disetujui oleh HR/GA HO terlebih dahulu sebelum dapat dibuatkan inquiry ke vendor.',
            ]);
        }

        // Auto-resolve active vendor from Master Vendor when vendor_id is omitted
        if (!empty($validated['vendor_id'])) {
            $vendor = Vendor::with('categoryContacts')->findOrFail($validated['vendor_id']);
        } else {
            $activeVendorId = TravelVendorControl::find(1)?->active_vendor_id;
            $vendor = $activeVendorId ? Vendor::with('categoryContacts')->find($activeVendorId) : Vendor::with('categoryContacts')->where('is_active', true)->first();

            if (!$vendor) {
                throw ValidationException::withMessages([
                    'vendor_id' => 'Tidak ada Vendor Travel aktif pada Master Vendor.',
                ]);
            }
        }

        if (!$vendor->is_active) {
            throw ValidationException::withMessages([
                'vendor_id' => 'Vendor rekanan yang dipilih sedang tidak aktif.',
            ]);
        }

        // Validate requester employee email (for CC)
        try {
            $requesterEmail = $graphService->resolveRequesterMailbox($travelRequest);
        } catch (Throwable $e) {
            throw ValidationException::withMessages([
                'travel_request_id' => $e->getMessage(),
            ]);
        }

        $senderEmail = $graphService->getHoMailbox();

        $createdInquiries = DB::transaction(function () use ($validated, $travelRequest, $vendor, $senderEmail, $request) {
            $lockedRequest = TravelRequest::with('passengers')
                ->where('id', $travelRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($lockedRequest->status, ['approved', 'in_inquiry', 'quoted', 'booked'], true)) {
                throw ValidationException::withMessages([
                    'travel_request_id' => 'Permintaan perjalanan harus disetujui oleh HR/GA HO terlebih dahulu sebelum dapat dibuatkan inquiry ke vendor.',
                ]);
            }

            $activeInquiries = TravelInquiry::where('travel_request_id', $lockedRequest->id)
                ->whereNotIn('status', ['cancelled', 'expired'])
                ->lockForUpdate()
                ->get();

            // Guard against legacy combined inquiries
            if ($activeInquiries->contains(fn ($inq) => $inq->service_category === null)) {
                throw ValidationException::withMessages([
                    'travel_request_id' => 'Permintaan perjalanan sudah memiliki inquiry aktif ke vendor.',
                ]);
            }

            $requiredCategories = $lockedRequest->getRequiredServiceCategories();
            if (!empty($validated['service_category'])) {
                $requestedCat = $validated['service_category'];
                if (!in_array($requestedCat, $requiredCategories, true)) {
                    throw ValidationException::withMessages([
                        'service_category' => 'Kategori layanan yang dipilih tidak terdaftar pada permintaan perjalanan ini.',
                    ]);
                }
                $requiredCategories = [$requestedCat];
            }

            $coveredCategories = $activeInquiries->pluck('service_category')->filter()->unique()->all();
            $categoriesToCreate = array_values(array_diff($requiredCategories, $coveredCategories));

            if (empty($categoriesToCreate)) {
                throw ValidationException::withMessages([
                    'travel_request_id' => 'Permintaan perjalanan sudah memiliki inquiry aktif ke vendor.',
                ]);
            }

            // Strictly validate category contacts for ALL pending categories BEFORE creating any inquiry record (NO fallback to vendors.email)
            $categoryRecipients = [];
            foreach ($categoriesToCreate as $cat) {
                $contact = $vendor->getContactForCategory($cat);
                $catEmail = trim((string) ($contact?->email_to ?? ''));
                if (!$contact || $catEmail === '' || !filter_var($catEmail, FILTER_VALIDATE_EMAIL)) {
                    $catLabel = VendorCategoryContact::CATEGORY_LABELS[$cat] ?? ucfirst($cat);
                    throw ValidationException::withMessages([
                        'vendor_id' => "Kontak email untuk kategori layanan {$catLabel} belum diatur atau tidak valid pada Master Vendor {$vendor->name}.",
                    ]);
                }
                $categoryRecipients[$cat] = $catEmail;
            }

            $periodYm = date('Ym');
            $inquiries = TravelInquiry::withSequenceLock($periodYm, function () use (
                $categoriesToCreate,
                $categoryRecipients,
                $lockedRequest,
                $vendor,
                $senderEmail,
                $validated,
                $request,
                $periodYm
            ) {
                $maxAttempts = 3;
                $attempt = 0;
                $created = collect();

                while ($attempt < $maxAttempts) {
                    $attempt++;
                    try {
                        $baseSeq = TravelInquiry::getNextBaseSequence($periodYm);
                        $created = collect();

                        foreach ($categoriesToCreate as $cat) {
                            $inq = TravelInquiry::create([
                                'inquiry_number' => TravelInquiry::generateInquiryNumber($cat, $baseSeq, $periodYm),
                                'travel_request_id' => $lockedRequest->id,
                                'vendor_id' => $vendor->id,
                                'sender_email' => $senderEmail,
                                'recipient_email' => $categoryRecipients[$cat],
                                'status' => 'pending',
                                'deadline_at' => $validated['deadline_at'] ?? null,
                                'notes' => $validated['notes'] ?? null,
                                'sent_at' => null,
                                'created_by' => $request->user()->id,
                            ]);
                            $created->push($inq);
                        }

                        return $created;
                    } catch (\Illuminate\Database\QueryException $e) {
                        if (TravelInquiry::isDuplicateInquiryNumberException($e) && $attempt < $maxAttempts) {
                            Log::warning("Konflik sekuens nomor inquiry terdeteksi pada percobaan {$attempt}. Mencoba ulang dengan sekuens baru...", [
                                'travel_request_id' => $lockedRequest->id,
                                'error' => $e->getMessage(),
                            ]);

                            foreach ($created as $partialInq) {
                                $partialInq->delete();
                            }
                            $created = collect();
                            continue;
                        }

                        throw $e;
                    }
                }

                return $created;
            });

            if ($lockedRequest->status === 'approved') {
                $lockedRequest->update([
                    'status' => 'in_inquiry',
                ]);
            }

            DB::afterCommit(function () use ($inquiries) {
                foreach ($inquiries as $inq) {
                    try {
                        $inq->update([
                            'status' => 'queued',
                            'email_queued_at' => now(),
                        ]);

                        SendTravelInquiryEmailJob::dispatch($inq->id);
                    } catch (Throwable $e) {
                        Log::error("Gagal menjadwalkan dispatch queue untuk TravelInquiry #{$inq->id}: " . $e->getMessage(), [
                            'inquiry_id' => $inq->id,
                            'exception' => $e,
                        ]);

                        $inq->update([
                            'status' => 'failed',
                            'email_failed_at' => now(),
                            'email_last_error' => Str::limit($e->getMessage(), 500),
                        ]);
                    }
                }
            });

            return $inquiries;
        }, 3);

        $summaryList = $createdInquiries->map(fn ($inq) => "{$inq->inquiry_number} ({$inq->category_label} → {$inq->recipient_email})")->implode(', ');

        return redirect()->route('travel.requests.show', $travelRequest)
            ->with('success', "Inquiry {$summaryList} berhasil dibuat dan dijadwalkan untuk dikirim menggunakan mailbox operasional HR/GA HO ({$senderEmail}) dengan tembusan (CC) ke pemohon ({$requesterEmail}).");
    }

    /**
     * Manually resend (or retry sending) the inquiry email to the vendor.
     */
    public function resend(Request $request, TravelInquiry $inquiry, MicrosoftGraphMailService $graphService): RedirectResponse
    {
        Gate::authorize('resend', $inquiry);

        if (in_array($inquiry->status, ['cancelled', 'expired'], true)) {
            return redirect()->route('travel.inquiries.show', $inquiry)
                ->with('error', 'Inquiry yang sudah dibatalkan atau kadaluarsa tidak dapat dikirim ulang.');
        }

        $inquiry->loadMissing('vendor.categoryContacts', 'travelRequest');

        if ($inquiry->service_category) {
            $contact = $inquiry->vendor?->getContactForCategory($inquiry->service_category);
            $recipient = trim((string) ($contact?->email_to ?? ''));
            if (!$contact || $recipient === '' || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                $catLabel = $inquiry->category_label;
                throw ValidationException::withMessages([
                    'vendor_id' => "Kontak email untuk kategori layanan {$catLabel} belum diatur atau tidak valid pada Master Vendor.",
                ]);
            }
        } else {
            $recipient = trim((string) ($inquiry->recipient_email ?: $inquiry->vendor?->email));
            if ($recipient === '' || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages([
                    'vendor_id' => 'Alamat email operasional vendor belum diatur atau tidak valid pada Master Vendor.',
                ]);
            }
        }

        // Ensure requester email is resolvable
        try {
            $requesterEmail = $graphService->resolveRequesterMailbox($inquiry->travelRequest);
        } catch (Throwable $e) {
            throw ValidationException::withMessages([
                'travel_request_id' => $e->getMessage(),
            ]);
        }

        $senderEmail = $graphService->getHoMailbox();

        DB::transaction(function () use ($inquiry, $recipient, $senderEmail) {
            $inquiry->update([
                'sender_email' => $senderEmail,
                'recipient_email' => $recipient,
                'status' => $inquiry->status === 'quoted' ? 'quoted' : 'queued',
                'email_queued_at' => now(),
                'email_failed_at' => null,
                'email_last_error' => null,
            ]);

            DB::afterCommit(function () use ($inquiry) {
                try {
                    SendTravelInquiryEmailJob::dispatch($inquiry->id, forceResend: true);
                } catch (Throwable $e) {
                    Log::error("Gagal menjadwalkan resend queue untuk TravelInquiry #{$inquiry->id}: " . $e->getMessage(), [
                        'inquiry_id' => $inquiry->id,
                        'exception' => $e,
                    ]);

                    $inquiry->update([
                        'status' => 'failed',
                        'email_failed_at' => now(),
                        'email_last_error' => Str::limit($e->getMessage(), 500),
                    ]);
                }
            });
        });

        return redirect()->route('travel.inquiries.show', $inquiry)
            ->with('success', "Pengiriman ulang email Inquiry {$inquiry->inquiry_number} dari mailbox operasional HR/GA HO ({$senderEmail}) ke {$recipient} telah dimasukkan ke antrean.");
    }

    /**
     * Poll Microsoft Graph for inbound vendor replies for this inquiry.
     */
    public function pollReplies(TravelInquiry $inquiry, MicrosoftGraphMailService $graphService): RedirectResponse
    {
        Gate::authorize('poll', $inquiry);

        try {
            $result = $graphService->pollActiveInquiries($inquiry->id);

            if (!empty($result['errors']) && $result['errors'] > 0) {
                $errDetails = implode('; ', $result['error_details'] ?? []);
                return redirect()->route('travel.inquiries.show', $inquiry)
                    ->with('error', "Terjadi kesalahan saat memeriksa balasan email via Microsoft Graph: {$errDetails}");
            }

            if ($result['new_messages'] > 0) {
                return redirect()->route('travel.inquiries.show', $inquiry)
                    ->with('success', "Pemeriksaan selesai. Ditemukan {$result['new_messages']} balasan email baru dan {$result['attachments_saved']} lampiran tersimpan.");
            }

            return redirect()->route('travel.inquiries.show', $inquiry)
                ->with('info', 'Pemeriksaan selesai. Belum ada email balasan baru dari vendor di mailbox pemohon.');
        } catch (Throwable $e) {
            return redirect()->route('travel.inquiries.show', $inquiry)
                ->with('error', 'Gagal memeriksa balasan email via Microsoft Graph: ' . $e->getMessage());
        }
    }

    /**
     * Send Revision Request to vendor via email.
     */
    public function revision(Request $request, TravelInquiry $inquiry, MicrosoftGraphMailService $graphService): RedirectResponse
    {
        Gate::authorize('revision', $inquiry);

        if (!in_array($inquiry->status, ['vendor_replied', 'needs_manual_review'], true)) {
            return redirect()->route('travel.inquiries.show', $inquiry)
                ->with('error', 'Permintaan revisi hanya dapat diajukan setelah vendor memberikan balasan penawaran.');
        }

        $validated = $request->validate([
            'revision_notes' => 'required|string|min:5|max:2000',
        ]);

        try {
            $graphService->sendRevision($inquiry, $validated['revision_notes'], $request->user()->id);

            return redirect()->route('travel.inquiries.show', $inquiry)
                ->with('success', "Permintaan revisi penawaran berhasil dikirim ke vendor via email dari mailbox employee pemohon ({$inquiry->sender_email}).");
        } catch (Throwable $e) {
            return redirect()->route('travel.inquiries.show', $inquiry)
                ->with('error', 'Gagal mengirim email permintaan revisi: ' . $e->getMessage());
        }
    }

    /**
     * Reject vendor response/inquiry with recorded reason.
     */
    public function reject(Request $request, TravelInquiry $inquiry): RedirectResponse
    {
        Gate::authorize('reject', $inquiry);

        $hasConfirmedCategoryBooking = false;
        if ($inquiry->travelRequest) {
            $bkgQuery = $inquiry->travelRequest->bookings()
                ->whereIn('status', ['confirmed', 'partially_issued', 'ticket_issued', 'verified', 'completed']);
            if ($inquiry->service_category) {
                $bkgQuery->where('service_category', $inquiry->service_category);
            }
            $hasConfirmedCategoryBooking = $bkgQuery->exists();
        }

        if (in_array($inquiry->status, ['cancelled', 'expired'], true) ||
            $inquiry->quotations()->where('status', 'selected')->exists() ||
            $hasConfirmedCategoryBooking) {
            return redirect()->route('travel.inquiries.show', $inquiry)
                ->with('error', 'Inquiry tidak dapat ditolak karena penawaran telah disetujui atau booking perjalanan telah dikonfirmasi.');
        }

        $validated = $request->validate([
            'rejection_reason' => 'required|string|min:5|max:1000',
        ]);

        $inquiry->update([
            'status' => 'cancelled',
            'notes' => ($inquiry->notes ? $inquiry->notes . "\n" : '') . "[Ditolak oleh " . $request->user()->username . " pada " . now()->format('d/m/Y H:i') . "]: " . $validated['rejection_reason'],
        ]);

        return redirect()->route('travel.inquiries.show', $inquiry)
            ->with('success', "Inquiry {$inquiry->inquiry_number} berhasil ditolak.");
    }

    /**
     * Manual review of ambiguous/unrecognized email messages.
     */
    public function reviewMessage(Request $request, VendorEmailMessage $message): RedirectResponse
    {
        Gate::authorize('poll', $message->inquiry);

        $validated = $request->validate([
            'action' => 'required|in:approve,dismiss',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validated['action'] === 'approve') {
            if ($message->inquiry->status === 'cancelled') {
                return redirect()->back()->with('error', 'Inquiry telah dibatalkan. Balasan email hanya disimpan sebagai arsip dan tidak dapat diverifikasi untuk melanjutkan booking.');
            }

            $message->update([
                'matching_status' => 'matched',
                'manual_review_notes' => $validated['notes'],
                'manual_reviewed_by' => $request->user()->id,
                'manual_reviewed_at' => now(),
            ]);

            if ($message->inquiry->status === 'needs_manual_review') {
                $message->inquiry->update(['status' => 'vendor_replied']);
            }

            return redirect()->back()->with('success', 'Email berhasil diverifikasi sebagai balasan vendor yang sah.');
        }

        $message->update([
            'matching_status' => 'unmatched',
            'manual_review_notes' => $validated['notes'] ?? 'Diabaikan oleh pengguna HRD.',
            'manual_reviewed_by' => $request->user()->id,
            'manual_reviewed_at' => now(),
        ]);

        return redirect()->back()->with('info', 'Email diabaikan dan tidak dikaitkan dengan proses inquiry.');
    }

    /**
     * Securely download email attachment from private storage.
     */
    public function downloadAttachment(VendorEmailAttachment $attachment): StreamedResponse
    {
        $attachment->loadMissing(['message.inquiry.travelRequest', 'message.booking.travelRequest']);

        $authorized = false;
        if ($attachment->message?->inquiry) {
            $authorized = Gate::allows('view', $attachment->message->inquiry);
        } elseif ($attachment->message?->booking) {
            $authorized = Gate::allows('view', $attachment->message->booking);
        }

        abort_unless($authorized, 403, 'Anda tidak memiliki hak akses untuk mengunduh lampiran ini.');

        if (!Storage::disk('local')->exists($attachment->file_path)) {
            abort(404, 'Berkas lampiran tidak ditemukan pada penyimpanan privat.');
        }

        return Storage::disk('local')->download($attachment->file_path, $attachment->attachment_name);
    }

    /**
     * Display inquiry details, quotation status, and full communication email history.
     */
    public function show(TravelInquiry $inquiry): View
    {
        Gate::authorize('view', $inquiry);

        $inquiry->load([
            'travelRequest.passengers.spd',
            'travelRequest.passengers.project',
            'travelRequest.spds.employee',
            'travelRequest.spds.project',
            'travelRequest.project',
            'travelRequest.bookings',
            'vendor.categoryContacts',
            'creator',
            'quotations.services',
            'emailMessages.attachments',
            'emailMessages.reviewer',
        ]);

        $ccRecipients = [];
        if ($inquiry->travelRequest) {
            $ccRecipients = app(MicrosoftGraphMailService::class)->resolveRequesterCcRecipients($inquiry->travelRequest);
        }

        $categoryContact = $inquiry->service_category ? $inquiry->vendor?->getContactForCategory($inquiry->service_category) : null;

        return view('travel.inquiries.show', compact('inquiry', 'ccRecipients', 'categoryContact'));
    }
}
