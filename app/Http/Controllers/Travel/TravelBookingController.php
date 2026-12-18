<?php

namespace App\Http\Controllers\Travel;

use App\Http\Controllers\Controller;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\TravelTicket;
use App\Models\Travel\TravelVendorControl;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorQuotationService;
use App\Services\Travel\VendorCreditLimitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TravelBookingController extends Controller
{
    /**
     * Display list of confirmed bookings for internal users.
     */
    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', TravelBooking::class);

        $query = TravelBooking::with([
            'travelRequest.passengers',
            'travelRequest.project',
            'travelRequest.creator.employee',
            'travelRequest.spd.creator.employee',
            'travelRequest.spd.employee',
            'travelRequest.spds.employee',
            'vendor',
            'tickets',
        ])->latest('id');

        // Site HR/GA strictly views bookings for project requests created by them
        $user = $request->user();
        if (!$user->can('travel.manage') && !$user->hasRole('HRD')) {
            if ($user->can('travel.site-request') || $user->hasRole('HR/GA Site')) {
                $query->whereHas('travelRequest', function ($q) use ($user) {
                    $q->where('source_type', 'project')->where('created_by', $user->id);
                });
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('booking_number', 'LIKE', "%{$search}%")
                    ->orWhereHas('travelRequest', function ($tq) use ($search) {
                        $tq->where('request_number', 'LIKE', "%{$search}%")
                            ->orWhere('origin', 'LIKE', "%{$search}%")
                            ->orWhere('destination', 'LIKE', "%{$search}%")
                            ->orWhereHas('passengers', function ($pq) use ($search) {
                                $pq->where('passenger_name', 'LIKE', "%{$search}%");
                            });
                    })
                    ->orWhereHas('vendor', function ($vq) use ($search) {
                        $vq->where('name', 'LIKE', "%{$search}%");
                    });
            });
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $bookings = $query->paginate($perPage)->withQueryString();

        if ($bookings->currentPage() > $bookings->lastPage() && $bookings->total() > 0) {
            return redirect()->route('travel.bookings.index', array_merge($request->query(), [
                'page' => $bookings->lastPage(),
            ]));
        }

        return view('travel.bookings.index', compact('bookings', 'perPage'));
    }

    /**
     * Display booking detail for internal users with vendor credit summary.
     */
    public function show(TravelBooking $booking, VendorCreditLimitService $creditLimitService): View
    {
        Gate::authorize('view', $booking);

        $booking->load([
            'travelRequest.passengers.spd',
            'travelRequest.passengers.project',
            'travelRequest.spds.employee',
            'travelRequest.project',
            'vendor',
            'quotationPackage.inquiry',
            'services.passengers',
            'services.quotationService.passengers',
            'services.tickets',
            'tickets.passenger',
            'tickets.uploadedBy',
            'tickets.verifiedBy',
            'emailMessages.attachments',
        ]);

        $ccRecipients = [];
        if ($booking->travelRequest) {
            $ccRecipients = app(\App\Services\Travel\MicrosoftGraphMailService::class)->resolveRequesterCcRecipients($booking->travelRequest);
        }

        $creditSummary = null;
        $user = auth()->user();
        if ($booking->vendor && $user && ($user->can('travel.vendor-credit-limit-view') || $user->can('travel.vendor-credit-limit-manage'))) {
            $creditSummary = $creditLimitService->getCreditSummary($booking->vendor);
        }

        return view('travel.bookings.show', compact('booking', 'ccRecipients', 'creditSummary'));
    }

    /**
     * Upload E-Ticket / Voucher file received from vendor via email.
     */
    public function uploadTicket(Request $request, TravelBooking $booking): RedirectResponse
    {
        Gate::authorize('upload', [TravelTicket::class, $booking]);

        // 0. Jika mode Revisi Dokumen existing (replace_ticket_id), perbarui berkas tanpa menduplikasi record tiket
        if ($request->filled('replace_ticket_id')) {
            $revValidated = $request->validate([
                'replace_ticket_id' => [
                    'required',
                    'integer',
                    Rule::exists('travel_tickets', 'id')->where('travel_booking_id', $booking->id),
                ],
                'ticket_number' => 'required|string|max:100',
                'ticket_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
                'notes' => 'nullable|string',
            ]);

            $file = $request->file('ticket_file');
            $storedPath = $file->store('travel/tickets', 'local');

            DB::transaction(function () use ($booking, $revValidated, $file, $storedPath, $request) {
                $existingTicket = TravelTicket::where('travel_booking_id', $booking->id)
                    ->where('id', (int) $revValidated['replace_ticket_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $existingTicket->update([
                    'ticket_number' => $revValidated['ticket_number'],
                    'file_path' => $storedPath,
                    'file_name' => $file->getClientOriginalName(),
                    'file_size' => $file->getSize(),
                    'mime_type' => $file->getClientMimeType(),
                    'uploaded_by' => $request->user()->id,
                    'uploaded_at' => now(),
                    'notes' => $revValidated['notes'] ?? $existingTicket->notes,
                ]);

                $booking->evaluateStatusAggregation();
            });

            return redirect()->route('travel.bookings.show', $booking)
                ->with('success', "Revisi dokumen tiket {$file->getClientOriginalName()} berhasil disimpan tanpa duplikasi.");
        }

        // 1. Ekstrak pilihan komposit "service_id:passenger_id" dari dropdown layanan-penumpang jika dikirimkan
        if ($request->filled('service_passenger_selection')) {
            $parts = explode(':', (string) $request->input('service_passenger_selection'));
            $selSvcId = !empty($parts[0]) ? (int) $parts[0] : null;
            $selPaxId = !empty($parts[1]) ? (int) $parts[1] : null;
            if ($selSvcId && !$request->filled('travel_booking_service_id')) {
                $request->merge(['travel_booking_service_id' => $selSvcId]);
            }
            if ($selPaxId && !$request->filled('travel_request_passenger_id')) {
                $request->merge(['travel_request_passenger_id' => $selPaxId]);
            }
        } elseif ($request->filled('travel_booking_service_id') && str_contains((string) $request->input('travel_booking_service_id'), ':')) {
            $parts = explode(':', (string) $request->input('travel_booking_service_id'));
            $selSvcId = !empty($parts[0]) ? (int) $parts[0] : null;
            $selPaxId = !empty($parts[1]) ? (int) $parts[1] : null;
            $request->merge(['travel_booking_service_id' => $selSvcId]);
            if ($selPaxId && !$request->filled('travel_request_passenger_id')) {
                $request->merge(['travel_request_passenger_id' => $selPaxId]);
            }
        }

        $activeServices = $booking->services()->where('status', '!=', 'cancelled')->with(['passengers', 'quotationService.passengers'])->get();

        // Jika hanya ada 1 service aktif (atau belum ada baris service spesifik), izinkan auto-mapping
        $isSingleService = $activeServices->count() <= 1;

        $rules = [
            'ticket_number' => 'required|string|max:100',
            'ticket_type' => 'required|in:flight_eticket,hotel_voucher,train_ticket,other',
            'trip_direction' => 'nullable|in:departure,return,round_trip,other',
            'travel_request_passenger_id' => [
                'nullable',
                'integer',
                Rule::exists('travel_request_passengers', 'id')
                    ->where('travel_request_id', $booking->travel_request_id),
            ],
            'ticket_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240', // Max 10MB
            'notes' => 'nullable|string',
        ];

        if ($isSingleService) {
            $rules['travel_booking_service_id'] = [
                'nullable',
                'integer',
                Rule::exists('travel_booking_services', 'id')
                    ->where('travel_booking_id', $booking->id),
            ];
        } else {
            $rules['travel_booking_service_id'] = [
                'required',
                'integer',
                Rule::exists('travel_booking_services', 'id')
                    ->where('travel_booking_id', $booking->id),
            ];
        }

        $validated = $request->validate($rules, [
            'travel_booking_service_id.required' => 'Karena booking memiliki beberapa layanan aktif, Anda wajib memilih layanan yang sesuai dengan berkas tiket ini.',
        ]);

        $targetServiceId = $validated['travel_booking_service_id'] ?? null;
        if (empty($targetServiceId) && $activeServices->count() === 1) {
            $targetServiceId = $activeServices->first()->id;
        }

        $targetService = null;
        // Jika ada targetServiceId, pastikan tidak cancelled
        if ($targetServiceId) {
            $targetService = $activeServices->firstWhere('id', (int) $targetServiceId)
                ?? TravelBookingService::with(['passengers', 'quotationService.passengers'])
                    ->where('id', $targetServiceId)
                    ->where('travel_booking_id', $booking->id)
                    ->first();

            if (!$targetService || $targetService->status === 'cancelled') {
                return redirect()->route('travel.bookings.show', $booking)
                    ->with('error', 'Layanan yang dipilih tidak valid atau telah dibatalkan.');
            }
        }

        // Resolusi passenger ID berdasarkan service yang dipilih
        $effectivePassengerId = !empty($validated['travel_request_passenger_id'])
            ? (int) $validated['travel_request_passenger_id']
            : null;

        if ($targetService) {
            $svcPax = $targetService->passengers->isNotEmpty()
                ? $targetService->passengers
                : ($targetService->quotationService?->passengers ?? collect());

            if ($targetService->isIndividualServiceType()) {
                if ($effectivePassengerId && $svcPax->isNotEmpty() && !$svcPax->contains('id', $effectivePassengerId)) {
                    return redirect()->route('travel.bookings.show', $booking)
                        ->withInput()
                        ->with('error', 'Penumpang yang dipilih tidak terdaftar pada baris layanan perjalanan tersebut.');
                }
                if (!$effectivePassengerId && $svcPax->count() === 1) {
                    $effectivePassengerId = (int) $svcPax->first()->id;
                }
            }
        }

        $defaultDirection = ($targetService && in_array($targetService->trip_segment, ['departure', 'return'], true))
            ? $targetService->trip_segment
            : ($booking->booking_type === 'return' ? 'return' : 'departure');
        $effectiveDirection = $validated['trip_direction'] ?? $defaultDirection;

        // 2. Pencegahan Double Submit & Duplikasi Dokumen dengan Transaction + Row Lock
        $duplicateDetected = false;
        $file = $request->file('ticket_file');
        $storedPath = null;

        DB::transaction(function () use (
            $validated,
            $booking,
            $targetService,
            $targetServiceId,
            $effectivePassengerId,
            $effectiveDirection,
            $file,
            $request,
            &$duplicateDetected,
            &$storedPath
        ) {
            // Kunci baris booking secara eksklusif untuk mencegah race condition double submit
            TravelBooking::where('id', $booking->id)->lockForUpdate()->first();

            if ($targetService) {
                if (!$targetService->isIndividualServiceType()) {
                    // Shared Service: 1 dokumen mencakup seluruh penumpang pada service tersebut
                    $alreadyExists = TravelTicket::where('travel_booking_id', $booking->id)
                        ->where('travel_booking_service_id', $targetService->id)
                        ->exists();

                    if ($alreadyExists) {
                        $duplicateDetected = true;
                        return;
                    }
                } else {
                    // Individual Service: periksa kombinasi service + passenger (+ direction jika service legacy tanpa trip_segment)
                    $dupQuery = TravelTicket::where('travel_booking_id', $booking->id)
                        ->where('travel_booking_service_id', $targetService->id);

                    if ($effectivePassengerId) {
                        $dupQuery->where(function ($q) use ($effectivePassengerId) {
                            $q->where('travel_request_passenger_id', $effectivePassengerId)
                              ->orWhereNull('travel_request_passenger_id');
                        });
                    }

                    if (empty($targetService->trip_segment) && !empty($validated['trip_direction'])) {
                        $dupQuery->where('trip_direction', $validated['trip_direction']);
                    }

                    if ($dupQuery->exists()) {
                        $duplicateDetected = true;
                        return;
                    }
                }
            }

            $storedPath = $file->store('travel/tickets', 'local');

            TravelTicket::create([
                'ticket_number' => $validated['ticket_number'],
                'travel_booking_id' => $booking->id,
                'travel_request_passenger_id' => $effectivePassengerId,
                'travel_booking_service_id' => $targetServiceId,
                'ticket_type' => $validated['ticket_type'],
                'trip_direction' => $effectiveDirection,
                'file_path' => $storedPath,
                'file_name' => $file->getClientOriginalName(),
                'file_size' => $file->getSize(),
                'mime_type' => $file->getClientMimeType(),
                'uploaded_by' => $request->user()->id,
                'uploaded_at' => now(),
                'is_verified' => false,
                'notes' => $validated['notes'] ?? null,
            ]);

            // Evaluasi status agregasi booking (tidak mengubah service menjadi ticketed atau auto verified)
            $booking->evaluateStatusAggregation();
        });

        if ($duplicateDetected) {
            return redirect()->route('travel.bookings.show', $booking)
                ->withInput()
                ->with('error', 'Dokumen untuk layanan dan penumpang tersebut sudah diunggah sebelumnya. Gunakan fitur revisi dokumen jika ingin memperbarui berkas.');
        }

        return redirect()->route('travel.bookings.show', $booking)
            ->with('success', "Berkas tiket {$file->getClientOriginalName()} berhasil diunggah dan menunggu verifikasi.");
    }

    /**
     * Verify an uploaded ticket (Internal HR/GA HO).
     */
    public function verifyTicket(
        Request $request,
        TravelTicket $ticket,
        \App\Services\Travel\TravelOrderService $orderService
    ): RedirectResponse {
        Gate::authorize('verify', $ticket);

        DB::transaction(function () use ($ticket, $request, $orderService) {
            // Guard: Hanya update timestamp jika belum pernah diverifikasi sebelumnya
            $updateData = [
                'is_verified' => true,
                'verified_by' => $request->user()->id,
                'notes' => $request->input('notes') ?? $ticket->notes,
            ];
            if (!$ticket->is_verified) {
                $updateData['verified_at'] = now();
            }

            $ticket->update($updateData);

            // Periksa service terkait
            $service = $ticket->bookingService;
            if ($service && $service->status !== 'cancelled') {
                // Service menjadi 'ticketed' jika tiket terverifikasi
                if ($service->status !== 'ticketed') {
                    $service->update(['status' => 'ticketed']);
                }

                // Terbitkan Travel Order secara atomik dan idempoten
                $orderService->createOrUpdateFromVerifiedTicket($service, $ticket);
            }

            // Evaluasi ulang agregasi status booking dan Travel Request
            $ticket->booking->evaluateStatusAggregation();
        });

        return redirect()->back()
            ->with('success', "Tiket/Voucher #{$ticket->ticket_number} berhasil diverifikasi dan Travel Order resmi telah disiapkan.");
    }

    /**
     * Securely download or stream a private ticket file.
     */
    public function downloadTicket(TravelTicket $ticket): StreamedResponse
    {
        Gate::authorize('view', $ticket);

        abort_unless(Storage::disk('local')->exists($ticket->file_path), 404, 'Berkas tiket tidak ditemukan di penyimpanan server.');

        return Storage::disk('local')->download($ticket->file_path, $ticket->file_name);
    }

    /**
     * Send Final Booking Confirmation to vendor via email.
     */
    public function sendFinalConfirmation(Request $request, TravelBooking $booking, \App\Services\Travel\MicrosoftGraphMailService $graphService): RedirectResponse
    {
        Gate::authorize('sendFinalConfirmation', $booking);

        $alreadySent = $booking->emailMessages()
            ->where('direction', 'outbound')
            ->where('subject', 'LIKE', '%Final Booking Confirmation%')
            ->exists();

        if ($booking->status !== 'confirmed' || $alreadySent) {
            return redirect()->route('travel.bookings.show', $booking)
                ->with('error', 'Final Booking Confirmation hanya dapat dikirim jika booking berstatus confirmed dan belum pernah dikirim sebelumnya.');
        }

        try {
            $graphService->sendFinalBookingConfirmation($booking, $request->input('notes'), $request->user()->id);

            return redirect()->route('travel.bookings.show', $booking)
                ->with('success', "Final Booking Confirmation #{$booking->booking_number} berhasil dikirim ke vendor via email dari mailbox operasional HR/GA HO (mia@rapidinfrastruktur.com) dengan tembusan (CC) ke pemohon.");
        } catch (\Throwable $e) {
            return redirect()->route('travel.bookings.show', $booking)
                ->with('error', 'Gagal mengirim email Final Booking Confirmation: ' . $e->getMessage());
        }
    }

    /**
     * Mark booking as Ticket/Voucher Issued after HR/GA HO verifies documents.
     */
    public function issueTicket(
        Request $request,
        TravelBooking $booking,
        \App\Services\Travel\TravelOrderService $orderService
    ): RedirectResponse {
        Gate::authorize('issueTicket', $booking);

        if ($booking->status !== 'confirmed') {
            return redirect()->route('travel.bookings.show', $booking)
                ->with('error', 'Penetapan status tiket diterbitkan hanya dapat dilakukan saat booking masih berstatus confirmed.');
        }

        $activeServices = $booking->services()->where('status', '!=', 'cancelled')->get();

        if ($activeServices->isEmpty()) {
            return redirect()->route('travel.bookings.show', $booking)
                ->with('error', 'Booking ini tidak memiliki layanan aktif.');
        }

        // VALIDASI KETAT: Periksa apakah setiap layanan aktif memiliki minimal 1 berkas TravelTicket
        $missingServices = $activeServices->filter(function ($svc) {
            return $svc->tickets()->count() === 0;
        });

        if ($missingServices->isNotEmpty()) {
            $names = $missingServices->pluck('service_name')->implode(', ');
            return redirect()->route('travel.bookings.show', $booking)
                ->with('error', "Gagal: Terdapat layanan yang belum memiliki berkas tiket/voucher ({$names}). Unggah berkas dokumen terlebih dahulu sebelum menetapkan status.");
        }

        $user = $request->user();
        $hrName = $user->employee?->full_name ?: $user->username;

        DB::transaction(function () use ($booking, $hrName, $user, $activeServices, $orderService) {
            // Bulk verify all unverified tickets in this booking
            $unverifiedTickets = $booking->tickets()->where('is_verified', false)->get();
            foreach ($unverifiedTickets as $ticket) {
                $ticket->update([
                    'is_verified' => true,
                    'verified_by' => $user->id,
                    'verified_at' => now(),
                    'notes' => ($ticket->notes ? $ticket->notes . "\n" : '') .
                        "[Diverifikasi massal via issueTicket oleh {$hrName}]",
                ]);
            }

            // Mark all active services as ticketed & issue Travel Orders
            foreach ($activeServices as $svc) {
                if ($svc->status !== 'ticketed') {
                    $svc->update(['status' => 'ticketed']);
                }

                $activeTicket = $svc->tickets()->where('is_verified', true)->orderByDesc('id')->first();
                $orderService->createOrUpdateFromVerifiedTicket($svc, $activeTicket);
            }

            $booking->update([
                'notes' => ($booking->notes ? $booking->notes . "\n" : '') .
                    "[Tiket/Voucher diverifikasi & ditetapkan oleh HR/GA HO ({$hrName}) pada " . now()->format('d/m/Y H:i') . "]",
            ]);

            // Evaluasi agregasi akhir
            $booking->evaluateStatusAggregation();
        });

        return redirect()->route('travel.bookings.show', $booking)
            ->with('success', "Status Booking #{$booking->booking_number} berhasil diverifikasi dan seluruh Travel Order telah diterbitkan.");
    }

    /**
     * Cancel a booking adhering to pre-ticketing status stages and concurrency locking.
     */
    public function cancel(Request $request, TravelBooking $booking): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        $validated = $request->validate([
            'cancellation_reason' => 'required|string|min:5|max:1000',
        ]);

        try {
            DB::transaction(function () use ($booking, $validated, $request) {
                // 1. Kunci vendor terkait untuk menjaga konsistensi Reserved Credit
                if ($booking->vendor_id) {
                    Vendor::where('id', $booking->vendor_id)->lockForUpdate()->first();
                }

                // 2. Kunci baris booking
                $lockedBooking = TravelBooking::where('id', $booking->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // 3. Validasi ulang kondisi booking di dalam transaksi setelah lock diperoleh
                if ($lockedBooking->status === 'cancelled') {
                    throw new \DomainException('Booking sudah dibatalkan sebelumnya.');
                }

                if ($lockedBooking->status !== 'confirmed' || $lockedBooking->hasVerifiedTicketsOrOrders()) {
                    throw new \DomainException('Booking tidak dapat dibatalkan karena telah memiliki tiket terverifikasi atau Travel Order.');
                }

                // 4. Update status booking dan simpan alasan pembatalan
                $lockedBooking->update([
                    'status' => 'cancelled',
                    'notes' => ($lockedBooking->notes ? $lockedBooking->notes . "\n" : '') . "[Dibatalkan oleh " . $request->user()->username . " pada " . now()->format('d/m/Y H:i') . "]: " . $validated['cancellation_reason'],
                ]);

                // 5. Update seluruh child services menjadi cancelled
                $lockedBooking->services()->where('status', '!=', 'cancelled')->update(['status' => 'cancelled']);

                // 6. Sinkronkan dan evaluasi status parent Travel Request jika ada
                if ($lockedBooking->travelRequest) {
                    $lockedBooking->travelRequest->evaluateStatusAggregation();
                }

                if ($lockedBooking->vendor_id) {
                    app(\App\Services\Notification\ThresholdEpisodeService::class)
                        ->evaluateVendorCreditLimitAfterCommit((int) $lockedBooking->vendor_id, (int) $request->user()?->id ?: null);
                }
            });
        } catch (\DomainException $e) {
            return redirect()->route('travel.bookings.show', $booking)
                ->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return redirect()->route('travel.bookings.show', $booking)
                ->with('error', 'Terjadi kesalahan saat membatalkan booking: ' . $e->getMessage());
        }

        return redirect()->route('travel.bookings.show', $booking)
            ->with('success', "Booking #{$booking->booking_number} telah dibatalkan.");
    }

    /**
     * Create a manual Return Booking for One Way / separate return travel without altering departure tickets.
     */
    public function storeReturnBooking(Request $request, TravelRequest $travelRequest): RedirectResponse
    {
        Gate::authorize('createReturnBooking', $travelRequest);

        $travelRequest->loadMissing('passengers');
        $validPassengers = $travelRequest->passengers->keyBy('id');
        $validPassengerIds = $validPassengers->keys()->map(fn ($id) => (int) $id)->all();

        $validated = $request->validate([
            'return_date' => 'required|date',
            'origin' => 'nullable|string|max:150',
            'destination' => 'nullable|string|max:150',
            'passenger_ids' => 'required|array|min:1',
            'passenger_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::in($validPassengerIds),
            ],
            'service_type' => 'nullable|in:flight,train,bus,ferry,car_rental,hotel,other',
            'service_name' => 'nullable|string|max:200',
            'flight_number' => 'nullable|string|max:100',
            'service_time' => 'nullable|string|max:100',
            'actual_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        $activeVendorId = TravelVendorControl::find(1)?->active_vendor_id;
        $vendor = $activeVendorId ? Vendor::find($activeVendorId) : Vendor::where('is_active', true)->first();

        if (!$vendor) {
            return redirect()->route('travel.requests.show', $travelRequest)
                ->with('error', 'Tidak ada Vendor Travel aktif yang tersedia untuk memproses booking tiket pulang.');
        }

        $selectedPaxIds = array_values(array_unique(array_map('intval', $validated['passenger_ids'])));
        $serviceType = $validated['service_type'] ?? 'flight';
        $isIndividual = in_array($serviceType, VendorQuotationService::INDIVIDUAL_SERVICE_TYPES, true);
        $unitCost = isset($validated['actual_cost']) && $validated['actual_cost'] !== '' ? (float) $validated['actual_cost'] : 0.0;
        $totalReturnCost = $isIndividual ? ($unitCost * count($selectedPaxIds)) : $unitCost;

        $explicitOrigin = trim((string) ($validated['origin'] ?? ''));
        $explicitDestination = trim((string) ($validated['destination'] ?? ''));

        $returnBooking = DB::transaction(function () use (
            $travelRequest,
            $vendor,
            $validated,
            $validPassengers,
            $selectedPaxIds,
            $serviceType,
            $isIndividual,
            $unitCost,
            $totalReturnCost,
            $explicitOrigin,
            $explicitDestination,
            $request
        ) {
            $routeSummary = ($explicitOrigin !== '' && $explicitDestination !== '')
                ? "{$explicitOrigin} -> {$explicitDestination}, "
                : '';

            $booking = TravelBooking::create([
                'booking_number' => TravelBooking::generateBookingNumber(),
                'booking_type' => 'return',
                'travel_request_id' => $travelRequest->id,
                'vendor_id' => $vendor->id,
                'vendor_quotation_package_id' => null,
                'status' => 'confirmed',
                'total_actual_amount' => $totalReturnCost,
                'confirmed_at' => now(),
                'confirmed_by' => $request->user()->id,
                'notes' => trim("Booking Tiket Pulang ({$routeSummary}Tgl: {$validated['return_date']}). " . ($validated['notes'] ?? '')),
            ]);

            $serviceNameInput = trim((string) ($validated['service_name'] ?? ''));

            if ($isIndividual) {
                foreach ($selectedPaxIds as $paxId) {
                    $pax = $validPassengers->get($paxId);
                    $paxReturnOrigin = $explicitOrigin !== '' ? $explicitOrigin : ($pax?->destination ?: null);
                    $paxReturnDest = $explicitDestination !== '' ? $explicitDestination : ($pax?->origin ?: null);
                    $paxRouteDetail = ($paxReturnOrigin && $paxReturnDest)
                        ? "Rute Pulang: {$paxReturnOrigin} -> {$paxReturnDest}"
                        : 'Rute belum tersedia';

                    $svcName = $serviceNameInput !== ''
                        ? $serviceNameInput
                        : 'Layanan Perjalanan Pulang' . (($paxReturnOrigin && $paxReturnDest) ? " ({$paxReturnOrigin} - {$paxReturnDest})" : '');

                    $bookingService = TravelBookingService::create([
                        'travel_booking_id' => $booking->id,
                        'vendor_quotation_service_id' => null,
                        'service_type' => $serviceType,
                        'trip_segment' => 'return',
                        'service_name' => $svcName,
                        'flight_number' => $validated['flight_number'] ?? null,
                        'service_date' => $validated['return_date'],
                        'service_end_date' => null,
                        'service_time' => $validated['service_time'] ?? null,
                        'service_details' => $paxRouteDetail,
                        'booking_reference' => null,
                        'actual_cost' => $unitCost,
                        'status' => 'booked',
                    ]);

                    $bookingService->passengers()->sync([$paxId]);
                }
            } else {
                $routeDetail = ($explicitOrigin !== '' && $explicitDestination !== '')
                    ? "Rute Pulang: {$explicitOrigin} -> {$explicitDestination}"
                    : null;

                $svcName = $serviceNameInput !== ''
                    ? $serviceNameInput
                    : 'Layanan Bersama Perjalanan Pulang';

                $bookingService = TravelBookingService::create([
                    'travel_booking_id' => $booking->id,
                    'vendor_quotation_service_id' => null,
                    'service_type' => $serviceType,
                    'trip_segment' => 'return',
                    'service_name' => $svcName,
                    'flight_number' => $validated['flight_number'] ?? null,
                    'service_date' => $validated['return_date'],
                    'service_end_date' => null,
                    'service_time' => $validated['service_time'] ?? null,
                    'service_details' => $routeDetail,
                    'booking_reference' => null,
                    'actual_cost' => $unitCost,
                    'status' => 'booked',
                ]);

                $bookingService->passengers()->sync($selectedPaxIds);
            }

            // Record return_date on targeted passengers only if not set, never touching travel_requests.return_date or departure tickets
            TravelRequestPassenger::where('travel_request_id', $travelRequest->id)
                ->whereIn('id', $selectedPaxIds)
                ->whereNull('return_date')
                ->update(['return_date' => $validated['return_date']]);

            return $booking;
        });

        return redirect()->route('travel.bookings.show', $returnBooking)
            ->with('success', "Booking tiket pulang #{$returnBooking->booking_number} berhasil dibuat untuk {$travelRequest->request_number}.");
    }

    /**
     * Store General Manual Booking for Travel Request (HR/GA HO only).
     */
    public function storeManualBooking(Request $request, TravelRequest $travelRequest, VendorCreditLimitService $creditLimitService): RedirectResponse
    {
        Gate::authorize('createManualBooking', $travelRequest);

        $travelRequest->loadMissing('passengers');
        $validPassengers = $travelRequest->passengers->keyBy('id');
        $validPassengerIds = $validPassengers->keys()->map(fn ($id) => (int) $id)->all();

        $allowedPassengerValues = [];
        foreach ($validPassengers as $pid => $paxModel) {
            $intPid = (int) $pid;
            $allowedPassengerValues[] = $intPid;
            $allowedPassengerValues[] = (string) $intPid;
            $allowedPassengerValues[] = "{$intPid}:departure";
            $allowedPassengerValues[] = "{$intPid}:one_way";
            if (($paxModel->ticket_booking_plan ?? 'pp') !== 'one_way') {
                $allowedPassengerValues[] = "{$intPid}:return";
            }
        }

        $validated = $request->validate([
            'vendor_id' => 'nullable|exists:vendors,id',
            'communication_channel' => 'nullable|string|max:50',
            'vendor_pic_name' => 'nullable|string|max:150',
            'vendor_pic_contact' => 'nullable|string|max:100',
            'communication_notes' => 'nullable|string|max:1000',
            'services' => 'required|array|min:1',
            'services.*.service_type' => 'required|in:flight,hotel,train,bus,car_rental,ferry,other',
            'services.*.trip_segment' => 'nullable|in:departure,return',
            'services.*.service_name' => 'required|string|max:200',
            'services.*.flight_number' => 'nullable|string|max:100',
            'services.*.service_date' => 'required|date',
            'services.*.service_end_date' => 'nullable|date',
            'services.*.service_time' => 'nullable|string|max:100',
            'services.*.booking_reference' => 'nullable|string|max:100',
            'services.*.actual_cost' => 'required|numeric|min:0',
            'services.*.service_details' => 'nullable|string|max:1000',
            'services.*.passenger_ids' => 'required|array|min:1',
            'services.*.passenger_ids.*' => [
                'required',
                Rule::in($allowedPassengerValues),
            ],
        ], [
            'services.required' => 'Minimal satu layanan wajib diisi.',
            'services.min' => 'Minimal satu layanan wajib diisi.',
        ]);

        // 1. Validasi Spesifik Jenis Layanan (Jadwal, Segmen, & Penumpang)
        foreach ($validated['services'] as $idx => $svc) {
            $itemNum = $idx + 1;
            $type = $svc['service_type'];
            $isIndividual = in_array($type, VendorQuotationService::INDIVIDUAL_SERVICE_TYPES, true);

            // Layanan Individual (flight, train, bus, ferry): 1 pilihan penumpang per baris layanan
            if ($isIndividual) {
                if (count($svc['passenger_ids']) !== 1) {
                    return redirect()->back()->withInput()->with(
                        'error',
                        "Layanan ke-{$itemNum} ({$type}): Layanan individual hanya dapat memilih 1 penumpang per baris layanan."
                    );
                }
            }

            // Cek apakah dropdown penumpang membawa segmen ("id:departure" / "id:return" / "id:one_way")
            $firstRawPax = (string) ($svc['passenger_ids'][0] ?? '');
            $paxSegPart = explode(':', $firstRawPax)[1] ?? null;
            $effectiveSegCheck = $svc['trip_segment'] ?? ($paxSegPart === 'one_way' ? 'departure' : $paxSegPart);

            // Layanan Transportasi Non-Flight (Kereta, Bus, Ferry): Segmen departure/return wajib tersedia
            if (in_array($type, ['train', 'bus', 'ferry'], true)) {
                if (empty($effectiveSegCheck) || !in_array($effectiveSegCheck, ['departure', 'return'], true)) {
                    return redirect()->back()->withInput()->with(
                        'error',
                        "Layanan ke-{$itemNum} ({$type}): Segmen perjalanan (Keberangkatan / Kepulangan) wajib dipilih."
                    );
                }
            }

            // Layanan Hotel: Check-out wajib diisi dan harus setelah Check-in
            if ($type === 'hotel') {
                if (empty($svc['service_end_date'])) {
                    return redirect()->back()->withInput()->with(
                        'error',
                        "Layanan ke-{$itemNum} (Hotel): Tanggal Check-out wajib diisi."
                    );
                }
                if ($svc['service_end_date'] <= $svc['service_date']) {
                    return redirect()->back()->withInput()->with(
                        'error',
                        "Layanan ke-{$itemNum} (Hotel): Tanggal Check-out harus setelah Tanggal Check-in."
                    );
                }
            }

            // Layanan Rental Mobil: Tanggal Selesai wajib diisi dan tidak boleh lebih awal dari Tanggal Mulai
            if ($type === 'car_rental') {
                if (empty($svc['service_end_date'])) {
                    return redirect()->back()->withInput()->with(
                        'error',
                        "Layanan ke-{$itemNum} (Rental Mobil): Tanggal Selesai Penggunaan wajib diisi."
                    );
                }
                if ($svc['service_end_date'] < $svc['service_date']) {
                    return redirect()->back()->withInput()->with(
                        'error',
                        "Layanan ke-{$itemNum} (Rental Mobil): Tanggal Selesai Penggunaan tidak boleh lebih awal dari Tanggal Mulai Penggunaan."
                    );
                }
            }
        }

        // 2. Resolusi Vendor: Vendor aktif yang berlaku pada sistem/konteks
        $requestedVendorId = $request->input('vendor_id');
        $activeVendorId = TravelVendorControl::find(1)?->active_vendor_id;
        $vendorId = $requestedVendorId ?: $activeVendorId;
        $vendor = $vendorId ? Vendor::find($vendorId) : Vendor::where('is_active', true)->first();
        if (!$vendor) {
            return redirect()->back()->with('error', 'Tidak ada Vendor Travel aktif yang tersedia untuk memproses pemesanan manual.');
        }

        // 3. Evaluasi Kategori Otomatis & Validasi Keseragaman Kategori
        $serviceCategories = collect($validated['services'])->map(function ($svc) {
            return TravelBookingService::mapServiceTypeToCategory($svc['service_type']);
        })->unique()->values();

        if ($serviceCategories->count() > 1) {
            $catLabels = $serviceCategories->map(fn ($cat) => TravelBooking::CATEGORY_LABELS[$cat] ?? ucfirst($cat))->implode(', ');
            return redirect()->back()->withInput()->with(
                'error',
                "Pemesanan manual dalam satu formulir harus berada dalam kategori layanan yang sama (ditemukan campuran: {$catLabels}). Silakan buat pencatatan terpisah per kategori."
            );
        }

        $bookingCategory = $serviceCategories->first();

        // 4. Validasi Dukungan Kategori oleh Vendor
        $supportsCategory = $vendor->categoryContacts()
            ->where('service_category', $bookingCategory)
            ->exists();

        if (!$supportsCategory) {
            $catLabel = TravelBooking::CATEGORY_LABELS[$bookingCategory] ?? ucfirst($bookingCategory);
            return redirect()->back()->withInput()->with(
                'error',
                "Vendor aktif ({$vendor->name}) tidak mendukung kategori layanan {$catLabel}."
            );
        }

        // 5. Proses Penyimpanan Atomik via DB Transaction (dilengkapi retry loop untuk proteksi concurrency)
        $maxRetries = 3;
        $attempt = 0;
        $manualBooking = null;

        while ($attempt < $maxRetries) {
            $attempt++;
            try {
                $manualBooking = DB::transaction(function () use (
                    $travelRequest,
                    $vendor,
                    $bookingCategory,
                    $validated,
                    $validPassengers,
                    $request,
                    $creditLimitService
                ) {
                    // Pessimistic lock on the vendor record to prevent race conditions during credit check
                    $lockedVendor = Vendor::where('id', $vendor->id)->lockForUpdate()->first();

                    // Evaluasi dan mapping internal segment per baris layanan
                    $evaluatedServices = [];
                    foreach ($validated['services'] as $svcInput) {
                        $serviceType = $svcInput['service_type'];
                        $rawPaxList = (array) $svcInput['passenger_ids'];

                        $selectedPaxIds = [];
                        $dropdownSegment = null;
                        foreach ($rawPaxList as $rawVal) {
                            $parts = explode(':', (string) $rawVal);
                            $cleanPaxId = (int) $parts[0];
                            if ($cleanPaxId > 0) {
                                $selectedPaxIds[] = $cleanPaxId;
                            }
                            if (isset($parts[1]) && in_array($parts[1], ['departure', 'return', 'one_way'], true)) {
                                $dropdownSegment = $parts[1] === 'one_way' ? 'departure' : $parts[1];
                            }
                        }
                        $selectedPaxIds = array_values(array_unique($selectedPaxIds));
                        $paxId = $selectedPaxIds[0] ?? null;

                        if ($serviceType === 'flight') {
                            // Prioritaskan segmen dari pilihan dropdown perjalanan ("id:departure" / "id:return")
                            if ($dropdownSegment) {
                                $tripSegment = $dropdownSegment;
                            } elseif (!empty($svcInput['trip_segment'])) {
                                $tripSegment = $svcInput['trip_segment'];
                            } else {
                                $pax = $paxId ? $validPassengers->get($paxId) : null;
                                $svcDate = $svcInput['service_date'];

                                // Cek apakah penumpang yang sama memiliki baris flight lain di submission ini
                                $paxFlightDates = collect($validated['services'])
                                    ->filter(function ($s) use ($paxId) {
                                        if ($s['service_type'] !== 'flight') {
                                            return false;
                                        }
                                        foreach ((array) ($s['passenger_ids'] ?? []) as $rv) {
                                            if ((int) explode(':', (string) $rv)[0] === $paxId) {
                                                return true;
                                            }
                                        }
                                        return false;
                                    })
                                    ->pluck('service_date')
                                    ->unique()
                                    ->sort()
                                    ->values();

                                if ($paxFlightDates->count() > 1 && $paxFlightDates->last() === $svcDate) {
                                    $tripSegment = 'return';
                                } elseif ($pax && $pax->return_date && $svcDate >= $pax->return_date && (!$pax->departure_date || $svcDate > $pax->departure_date)) {
                                    $tripSegment = 'return';
                                } else {
                                    $tripSegment = 'departure';
                                }
                            }
                            $serviceEndDate = null; // Flight tidak menggunakan service_end_date
                        } elseif (in_array($serviceType, ['train', 'bus', 'ferry'], true)) {
                            $tripSegment = $svcInput['trip_segment'] ?? $dropdownSegment ?? 'departure';
                            $serviceEndDate = $svcInput['service_end_date'] ?? null;
                        } else {
                            $tripSegment = null;
                            $serviceEndDate = $svcInput['service_end_date'] ?? null;
                        }

                        $evaluatedServices[] = array_merge($svcInput, [
                            'trip_segment' => $tripSegment,
                            'service_end_date' => $serviceEndDate,
                            'passenger_ids' => $selectedPaxIds,
                        ]);
                    }

                    // Evaluasi booking_type berdasarkan variasi trip_segment yang dimasukkan/dipetakan
                    $segments = collect($evaluatedServices)
                        ->map(function ($s) {
                            return in_array($s['service_type'], ['flight', 'train', 'bus', 'ferry'], true) ? ($s['trip_segment'] ?? null) : null;
                        })
                        ->filter()
                        ->unique();

                    $bookingType = 'departure';
                    if ($segments->count() > 1) {
                        $bookingType = 'mixed';
                    } elseif ($segments->first() === 'return') {
                        $bookingType = 'return';
                    }

                    // Susun catatan terstruktur bukti komunikasi
                    $channel = !empty($validated['communication_channel']) ? ucfirst($validated['communication_channel']) : 'Direct';
                    $pic = !empty($validated['vendor_pic_name']) ? $validated['vendor_pic_name'] : '-';
                    $contact = !empty($validated['vendor_pic_contact']) ? $validated['vendor_pic_contact'] : '-';
                    $commNotes = !empty($validated['communication_notes']) ? trim($validated['communication_notes']) : '';

                    $structuredNotes = "[Manual Booking | Saluran: {$channel} | PIC Vendor: {$pic} ({$contact})]";
                    if ($commNotes !== '') {
                        $structuredNotes .= " " . $commNotes;
                    }

                    // Hitung total nominal requiredAmount dari seluruh baris layanan manual
                    $requiredAmount = 0.0;
                    foreach ($evaluatedServices as $svcInput) {
                        $serviceType = $svcInput['service_type'];
                        $isIndividual = in_array($serviceType, VendorQuotationService::INDIVIDUAL_SERVICE_TYPES, true);
                        $unitCost = (float) $svcInput['actual_cost'];
                        $paxCount = count($svcInput['passenger_ids']);
                        $requiredAmount += $isIndividual ? ($unitCost * $paxCount) : $unitCost;
                    }

                    // Enforce Vendor Credit Limit Gate with Pessimistic Concurrency Lock
                    $creditLimitService->validateCreditAvailability($lockedVendor, $requiredAmount, 'manual_booking');

                    // Generate booking number resmi dengan suffix kategori otomatis
                    $baseSeq = TravelBooking::getNextBaseSequence();
                    $bookingNumber = TravelBooking::generateBookingNumber($bookingCategory, $baseSeq);

                    // Simpan header TravelBooking
                    $booking = TravelBooking::create([
                        'booking_number' => $bookingNumber,
                        'booking_type' => $bookingType,
                        'service_category' => $bookingCategory,
                        'travel_request_id' => $travelRequest->id,
                        'vendor_id' => $lockedVendor->id,
                        'vendor_quotation_package_id' => null,
                        'status' => 'confirmed',
                        'total_actual_amount' => 0,
                        'confirmed_at' => now(),
                        'confirmed_by' => $request->user()->id,
                        'notes' => $structuredNotes,
                    ]);

                    $totalAmount = 0.0;

                    // Simpan setiap service item
                    foreach ($evaluatedServices as $svcInput) {
                        $serviceType = $svcInput['service_type'];
                        $isIndividual = in_array($serviceType, VendorQuotationService::INDIVIDUAL_SERVICE_TYPES, true);
                        $unitCost = (float) $svcInput['actual_cost'];
                        $selectedPaxIds = $svcInput['passenger_ids'];
                        $tripSegment = $svcInput['trip_segment'];

                        if ($isIndividual) {
                            // Layanan individual: 1 record per penumpang
                            foreach ($selectedPaxIds as $paxId) {
                                $pax = $validPassengers->get($paxId);
                                $defaultRoute = ($pax && $pax->origin && $pax->destination)
                                    ? ($tripSegment === 'return' ? "{$pax->destination} -> {$pax->origin}" : "{$pax->origin} -> {$pax->destination}")
                                    : null;

                                $details = !empty($svcInput['service_details'])
                                    ? $svcInput['service_details']
                                    : ($defaultRoute ? "Rute: {$defaultRoute}" : null);

                                $bookingService = TravelBookingService::create([
                                    'travel_booking_id' => $booking->id,
                                    'vendor_quotation_service_id' => null,
                                    'service_type' => $serviceType,
                                    'trip_segment' => $tripSegment,
                                    'service_name' => $svcInput['service_name'],
                                    'flight_number' => $svcInput['flight_number'] ?? null,
                                    'service_date' => $svcInput['service_date'],
                                    'service_end_date' => $svcInput['service_end_date'] ?? null,
                                    'service_time' => $svcInput['service_time'] ?? null,
                                    'service_details' => $details,
                                    'booking_reference' => $svcInput['booking_reference'] ?? null,
                                    'actual_cost' => $unitCost,
                                    'status' => 'booked',
                                ]);

                                $bookingService->passengers()->sync([$paxId]);
                                $totalAmount += $unitCost;
                            }
                        } else {
                            // Layanan bersama (hotel, rental mobil, dll): 1 record multi-penumpang
                            $bookingService = TravelBookingService::create([
                                'travel_booking_id' => $booking->id,
                                'vendor_quotation_service_id' => null,
                                'service_type' => $serviceType,
                                'trip_segment' => $tripSegment,
                                'service_name' => $svcInput['service_name'],
                                'flight_number' => $svcInput['flight_number'] ?? null,
                                'service_date' => $svcInput['service_date'],
                                'service_end_date' => $svcInput['service_end_date'] ?? null,
                                'service_time' => $svcInput['service_time'] ?? null,
                                'service_details' => $svcInput['service_details'] ?? null,
                                'booking_reference' => $svcInput['booking_reference'] ?? null,
                                'actual_cost' => $unitCost,
                                'status' => 'booked',
                            ]);

                            $bookingService->passengers()->sync($selectedPaxIds);
                            $totalAmount += $unitCost;
                        }

                        // Jika layanan kepulangan dan return_date penumpang belum terisi, update return_date
                        if ($tripSegment === 'return') {
                            TravelRequestPassenger::where('travel_request_id', $travelRequest->id)
                                ->whereIn('id', $selectedPaxIds)
                                ->whereNull('return_date')
                                ->update(['return_date' => $svcInput['service_date']]);
                        }
                    }

                    // Update total actual amount pada header booking
                    $booking->update(['total_actual_amount' => $totalAmount]);

                    // Update Travel Request status ke 'booked' jika sebelumnya approved / in_inquiry / quoted
                    if (in_array($travelRequest->status, ['approved', 'in_inquiry', 'quoted'], true)) {
                        $travelRequest->update(['status' => 'booked']);
                    }

                    // Evaluasi agregasi status terpusat
                    $booking->evaluateStatusAggregation();

                    if ($lockedVendor?->id) {
                        app(\App\Services\Notification\ThresholdEpisodeService::class)
                            ->evaluateVendorCreditLimitAfterCommit((int) $lockedVendor->id, (int) $request->user()?->id ?: null);
                    }

                    return $booking;
                });
                break;
            } catch (ValidationException $e) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors($e->errors())
                    ->with('error', collect($e->errors())->flatten()->first());
            } catch (\Illuminate\Database\QueryException $e) {
                $sqlState = (string) ($e->errorInfo[0] ?? '');
                $errCode = (int) ($e->errorInfo[1] ?? 0);
                $isDuplicate = ($sqlState === '23000' || in_array($errCode, [1062, 19, 1213, 1205], true));
                if ($isDuplicate && $attempt < $maxRetries) {
                    usleep(40000 * $attempt);
                    continue;
                }
                throw $e;
            }
        }

        return redirect()->route('travel.bookings.show', $manualBooking)
            ->with('success', "Manual Booking #{$manualBooking->booking_number} berhasil dicatat untuk {$travelRequest->request_number}.");
    }

    /**
     * Tambahkan penumpang yang terlupa ke dalam booking yang sudah tersimpan (HR/GA HO).
     */
    public function addPassenger(Request $request, TravelBooking $booking): RedirectResponse
    {
        Gate::authorize('update', $booking);

        if ($booking->hasVerifiedTicketsOrOrders()) {
            return redirect()->back()->with(
                'error',
                'Penambahan penumpang tidak diizinkan karena booking ini sudah memiliki tiket terverifikasi atau Travel Order yang telah diterbitkan. Perubahan membutuhkan proses koreksi khusus.'
            );
        }

        $booking->loadMissing(['travelRequest.passengers', 'services.passengers']);
        $travelRequest = $booking->travelRequest;
        $validPassengers = $travelRequest->passengers->keyBy('id');

        $allowedPassengerValues = [];
        foreach ($validPassengers as $pid => $paxModel) {
            $intPid = (int) $pid;
            $allowedPassengerValues[] = $intPid;
            $allowedPassengerValues[] = (string) $intPid;
            $allowedPassengerValues[] = "{$intPid}:departure";
            $allowedPassengerValues[] = "{$intPid}:one_way";
            if (($paxModel->ticket_booking_plan ?? 'pp') !== 'one_way') {
                $allowedPassengerValues[] = "{$intPid}:return";
            }
        }

        $activeServices = $booking->services->where('status', '!=', 'cancelled');
        $defaultService = $activeServices->first();
        $serviceType = $request->input('service_type') ?? $defaultService?->service_type ?? ($booking->service_category === 'hotel' ? 'hotel' : 'flight');
        $isIndividual = in_array($serviceType, VendorQuotationService::INDIVIDUAL_SERVICE_TYPES, true);

        // Normalisasi input penumpang (mendukung passenger_journey, passenger_id, atau passenger_ids[])
        $rawPaxInputs = [];
        if ($request->filled('passenger_journey')) {
            $rawPaxInputs = [(string) $request->input('passenger_journey')];
        } elseif ($request->filled('passenger_ids')) {
            $rawPaxInputs = (array) $request->input('passenger_ids');
        } elseif ($request->filled('passenger_id')) {
            $rawPaxInputs = [(string) $request->input('passenger_id')];
        }

        if (empty($rawPaxInputs)) {
            return redirect()->back()->withInput()->with('error', 'Silakan pilih penumpang yang akan ditambahkan.');
        }

        foreach ($rawPaxInputs as $rv) {
            if (!in_array($rv, $allowedPassengerValues, true) && !in_array((int) $rv, $allowedPassengerValues, true)) {
                return redirect()->back()->withInput()->with('error', 'Penumpang yang dipilih tidak valid atau bukan bagian dari Travel Request ini.');
            }
        }

        if ($isIndividual) {
            if (count($rawPaxInputs) !== 1) {
                return redirect()->back()->withInput()->with('error', 'Layanan individual hanya dapat menambahkan 1 perjalanan penumpang per pengisian.');
            }

            $parts = explode(':', (string) $rawPaxInputs[0]);
            $paxId = (int) $parts[0];
            $dropdownSegment = isset($parts[1]) && in_array($parts[1], ['departure', 'return', 'one_way'], true)
                ? ($parts[1] === 'one_way' ? 'departure' : $parts[1])
                : null;

            $pax = $validPassengers->get($paxId);
            if (!$pax) {
                return redirect()->back()->withInput()->with('error', 'Penumpang tidak ditemukan pada Travel Request ini.');
            }

            $tripSegment = $dropdownSegment ?? $request->input('trip_segment') ?? 'departure';
            if (($pax->ticket_booking_plan ?? 'pp') === 'one_way' && $tripSegment === 'return') {
                return redirect()->back()->withInput()->with('error', 'Penumpang One Way tidak memiliki segmen kepulangan (Return).');
            }

            // Cek apakah penumpang + segmen tersebut sudah terdaftar pada service aktif di booking ini
            $alreadyExists = $activeServices->contains(function ($svc) use ($paxId, $tripSegment) {
                $svcSeg = $svc->trip_segment ?? 'departure';
                $hasPax = $svc->passengers->contains('id', $paxId);
                return $hasPax && $svcSeg === $tripSegment;
            });

            if ($alreadyExists) {
                return redirect()->back()->withInput()->with(
                    'error',
                    "Penumpang {$pax->passenger_name} untuk perjalanan " . ($tripSegment === 'return' ? 'Return' : 'Departure/One Way') . " sudah terdaftar pada booking ini."
                );
            }

            // Referensi service existing pada segmen serupa (jika ada)
            $refService = $activeServices->firstWhere('trip_segment', $tripSegment) ?? $defaultService;

            $validated = $request->validate([
                'service_name' => 'required|string|max:200',
                'flight_number' => 'nullable|string|max:100',
                'service_date' => 'required|date',
                'service_time' => 'nullable|string|max:100',
                'booking_reference' => 'nullable|string|max:100',
                'actual_cost' => 'required|numeric|min:0',
                'service_details' => 'nullable|string|max:1000',
            ]);

            DB::transaction(function () use ($booking, $travelRequest, $pax, $paxId, $serviceType, $tripSegment, $validated) {
                $defaultRoute = ($pax->origin && $pax->destination)
                    ? ($tripSegment === 'return' ? "{$pax->destination} -> {$pax->origin}" : "{$pax->origin} -> {$pax->destination}")
                    : null;

                $details = !empty($validated['service_details'])
                    ? $validated['service_details']
                    : ($defaultRoute ? "Rute: {$defaultRoute}" : null);

                $newService = TravelBookingService::create([
                    'travel_booking_id' => $booking->id,
                    'vendor_quotation_service_id' => null,
                    'service_type' => $serviceType,
                    'trip_segment' => $tripSegment,
                    'service_name' => $validated['service_name'],
                    'flight_number' => $validated['flight_number'] ?? null,
                    'service_date' => $validated['service_date'],
                    'service_end_date' => null,
                    'service_time' => $validated['service_time'] ?? null,
                    'service_details' => $details,
                    'booking_reference' => $validated['booking_reference'] ?? null,
                    'actual_cost' => (float) $validated['actual_cost'],
                    'status' => 'booked',
                ]);

                $newService->passengers()->sync([$paxId]);

                if ($tripSegment === 'return' && empty($pax->return_date)) {
                    $pax->update(['return_date' => $validated['service_date']]);
                }

                // Evaluasi ulang total_actual_amount & booking_type
                $activeSvcs = $booking->services()->where('status', '!=', 'cancelled')->get();
                $newTotal = (float) $activeSvcs->sum('actual_cost');
                $segments = $activeSvcs->pluck('trip_segment')->filter()->unique();
                $bookingType = $segments->count() > 1 ? 'mixed' : ($segments->first() === 'return' ? 'return' : 'departure');

                $booking->update([
                    'total_actual_amount' => $newTotal,
                    'booking_type' => $bookingType,
                ]);

                $booking->evaluateStatusAggregation();
            });

            return redirect()->route('travel.bookings.show', $booking)
                ->with('success', "Penumpang {$pax->passenger_name} berhasil ditambahkan sebagai layanan baru pada booking #{$booking->booking_number}.");
        }

        // Shared Service (Hotel, Car Rental, Other): hubungkan penumpang ke service existing melalui pivot tanpa menggandakan biaya
        $targetServiceId = $request->input('travel_booking_service_id') ?? $defaultService?->id;
        $targetService = $activeServices->firstWhere('id', (int) $targetServiceId) ?? $defaultService;

        if (!$targetService) {
            return redirect()->back()->with('error', 'Layanan bersama tidak ditemukan pada booking ini.');
        }

        $selectedPaxIds = [];
        foreach ($rawPaxInputs as $rv) {
            $cleanId = (int) explode(':', (string) $rv)[0];
            if ($cleanId > 0) {
                $selectedPaxIds[] = $cleanId;
            }
        }
        $selectedPaxIds = array_values(array_unique($selectedPaxIds));

        $existingPaxIds = $targetService->passengers->pluck('id')->map(fn ($id) => (int) $id)->all();
        $newPaxIds = array_values(array_diff($selectedPaxIds, $existingPaxIds));

        if (empty($newPaxIds)) {
            return redirect()->back()->withInput()->with('error', 'Penumpang yang dipilih sudah terdaftar pada layanan bersama ini.');
        }

        DB::transaction(function () use ($targetService, $newPaxIds) {
            $targetService->passengers()->syncWithoutDetaching($newPaxIds);
        });

        return redirect()->route('travel.bookings.show', $booking)
            ->with('success', 'Penumpang tambahan berhasil dihubungkan ke layanan bersama tanpa penambahan biaya.');
    }

    /**
     * Edit data booking dan layanan (HR/GA HO) selama belum ada tiket terverifikasi / Travel Order.
     */
    public function update(Request $request, TravelBooking $booking, VendorCreditLimitService $creditLimitService): RedirectResponse
    {
        Gate::authorize('update', $booking);

        if ($booking->hasVerifiedTicketsOrOrders()) {
            return redirect()->back()->with(
                'error',
                'Perubahan tidak diizinkan: Booking ini sudah memiliki tiket terverifikasi atau Travel Order yang telah diterbitkan. Perubahan membutuhkan proses koreksi khusus.'
            );
        }

        $booking->loadMissing(['travelRequest.passengers', 'services.passengers', 'services.tickets']);
        $travelRequest = $booking->travelRequest;
        $validPassengers = $travelRequest->passengers->keyBy('id');

        $allowedPassengerValues = [];
        foreach ($validPassengers as $pid => $paxModel) {
            $intPid = (int) $pid;
            $allowedPassengerValues[] = $intPid;
            $allowedPassengerValues[] = (string) $intPid;
            $allowedPassengerValues[] = "{$intPid}:departure";
            $allowedPassengerValues[] = "{$intPid}:one_way";
            if (($paxModel->ticket_booking_plan ?? 'pp') !== 'one_way') {
                $allowedPassengerValues[] = "{$intPid}:return";
            }
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:2000',
            'services' => 'required|array|min:1',
            'services.*.id' => 'nullable|integer',
            'services.*.service_type' => 'required|in:flight,hotel,train,bus,car_rental,ferry,other',
            'services.*.trip_segment' => 'nullable|in:departure,return',
            'services.*.service_name' => 'required|string|max:200',
            'services.*.flight_number' => 'nullable|string|max:100',
            'services.*.service_date' => 'required|date',
            'services.*.service_end_date' => 'nullable|date',
            'services.*.service_time' => 'nullable|string|max:100',
            'services.*.booking_reference' => 'nullable|string|max:100',
            'services.*.actual_cost' => 'required|numeric|min:0',
            'services.*.service_details' => 'nullable|string|max:1000',
            'services.*.passenger_ids' => 'required|array|min:1',
            'services.*.passenger_ids.*' => [
                'required',
                Rule::in($allowedPassengerValues),
            ],
        ]);

        // Validasi per baris layanan (sama dengan aturan Manual Booking)
        foreach ($validated['services'] as $idx => $svc) {
            $itemNum = $idx + 1;
            $type = $svc['service_type'];
            $isIndividual = in_array($type, VendorQuotationService::INDIVIDUAL_SERVICE_TYPES, true);

            if ($isIndividual && count($svc['passenger_ids']) !== 1) {
                return redirect()->back()->withInput()->with(
                    'error',
                    "Layanan ke-{$itemNum} ({$type}): Layanan individual hanya dapat memilih 1 penumpang per baris layanan."
                );
            }

            $firstRawPax = (string) ($svc['passenger_ids'][0] ?? '');
            $paxSegPart = explode(':', $firstRawPax)[1] ?? null;
            $effectiveSegCheck = $svc['trip_segment'] ?? ($paxSegPart === 'one_way' ? 'departure' : $paxSegPart);

            if (in_array($type, ['train', 'bus', 'ferry'], true)) {
                if (empty($effectiveSegCheck) || !in_array($effectiveSegCheck, ['departure', 'return'], true)) {
                    return redirect()->back()->withInput()->with(
                        'error',
                        "Layanan ke-{$itemNum} ({$type}): Segmen perjalanan (Keberangkatan / Kepulangan) wajib dipilih."
                    );
                }
            }

            if ($type === 'hotel') {
                if (empty($svc['service_end_date'])) {
                    return redirect()->back()->withInput()->with(
                        'error',
                        "Layanan ke-{$itemNum} (Hotel): Tanggal Check-out wajib diisi."
                    );
                }
                if ($svc['service_end_date'] <= $svc['service_date']) {
                    return redirect()->back()->withInput()->with(
                        'error',
                        "Layanan ke-{$itemNum} (Hotel): Tanggal Check-out harus setelah Tanggal Check-in."
                    );
                }
            }

            if ($type === 'car_rental') {
                if (empty($svc['service_end_date'])) {
                    return redirect()->back()->withInput()->with(
                        'error',
                        "Layanan ke-{$itemNum} (Rental Mobil): Tanggal Selesai Penggunaan wajib diisi."
                    );
                }
                if ($svc['service_end_date'] < $svc['service_date']) {
                    return redirect()->back()->withInput()->with(
                        'error',
                        "Layanan ke-{$itemNum} (Rental Mobil): Tanggal Selesai Penggunaan tidak boleh lebih awal dari Tanggal Mulai Penggunaan."
                    );
                }
            }
        }

        // Validasi keseragaman kategori
        $serviceCategories = collect($validated['services'])->map(function ($svc) {
            return TravelBookingService::mapServiceTypeToCategory($svc['service_type']);
        })->unique()->values();

        if ($serviceCategories->count() > 1) {
            return redirect()->back()->withInput()->with(
                'error',
                'Seluruh layanan dalam satu booking harus berada dalam kategori layanan yang sama.'
            );
        }

        if ($booking->service_category && $serviceCategories->first() !== $booking->service_category) {
            return redirect()->back()->withInput()->with(
                'error',
                'Kategori layanan tidak boleh diubah ke kategori yang berbeda dari kategori booking saat ini.'
            );
        }

        try {
            DB::transaction(function () use ($booking, $validated, $validPassengers, $creditLimitService) {
                // 1. Kunci data vendor untuk mencegah race condition (Pessimistic Lock)
                $lockedVendor = Vendor::where('id', $booking->vendor_id)->lockForUpdate()->first();

                // 2. Hitung total nominal baru dari input layanan
                $newTotalAmount = (float) collect($validated['services'])->sum(fn ($s) => (float) $s['actual_cost']);
                $currentActiveSum = (float) $booking->services()->where('status', '!=', 'cancelled')->sum('actual_cost');
                $oldBookingAmount = max((float) $booking->total_actual_amount, $currentActiveSum);
                $creditIncrease = round($newTotalAmount - $oldBookingAmount, 2);

                // 3. Jika harga dinaikkan, validasi kenaikan harga terhadap Available Credit vendor
                if ($creditIncrease > 0 && $lockedVendor) {
                    $creditLimitService->validateCreditAvailability($lockedVendor, $creditIncrease, 'price_adjustment');
                }

                $existingActiveServices = $booking->services()->where('status', '!=', 'cancelled')->orderBy('id')->get()->values();
                $totalAmount = 0.0;
                $segments = collect();

                foreach ($validated['services'] as $idx => $svcInput) {
                    $serviceType = $svcInput['service_type'];
                    $isIndividual = in_array($serviceType, VendorQuotationService::INDIVIDUAL_SERVICE_TYPES, true);
                    $unitCost = (float) $svcInput['actual_cost'];
                    $rawPaxList = (array) $svcInput['passenger_ids'];

                    $selectedPaxIds = [];
                    $dropdownSegment = null;
                    foreach ($rawPaxList as $rawVal) {
                        $parts = explode(':', (string) $rawVal);
                        $cleanPaxId = (int) $parts[0];
                        if ($cleanPaxId > 0) {
                            $selectedPaxIds[] = $cleanPaxId;
                        }
                        if (isset($parts[1]) && in_array($parts[1], ['departure', 'return', 'one_way'], true)) {
                            $dropdownSegment = $parts[1] === 'one_way' ? 'departure' : $parts[1];
                        }
                    }
                    $selectedPaxIds = array_values(array_unique($selectedPaxIds));
                    $paxId = $selectedPaxIds[0] ?? null;

                    // Cari target service yang diupdate (berdasarkan id jika dikirim, atau fallback urutan index)
                    $targetService = null;
                    if (!empty($svcInput['id'])) {
                        $targetService = $existingActiveServices->firstWhere('id', (int) $svcInput['id']);
                    } elseif ($existingActiveServices->has($idx)) {
                        $targetService = $existingActiveServices->get($idx);
                    }

                    if ($serviceType === 'flight') {
                        $tripSegment = $dropdownSegment ?? $svcInput['trip_segment'] ?? $targetService?->trip_segment ?? 'departure';
                        $serviceEndDate = null;
                    } elseif (in_array($serviceType, ['train', 'bus', 'ferry'], true)) {
                        $tripSegment = $svcInput['trip_segment'] ?? $dropdownSegment ?? $targetService?->trip_segment ?? 'departure';
                        $serviceEndDate = $svcInput['service_end_date'] ?? null;
                    } else {
                        $tripSegment = null;
                        $serviceEndDate = $svcInput['service_end_date'] ?? null;
                    }

                    if ($tripSegment) {
                        $segments->push($tripSegment);
                    }

                    $pax = $paxId ? $validPassengers->get($paxId) : null;
                    $defaultRoute = ($isIndividual && $pax && $pax->origin && $pax->destination)
                        ? ($tripSegment === 'return' ? "{$pax->destination} -> {$pax->origin}" : "{$pax->origin} -> {$pax->destination}")
                        : null;

                    $details = array_key_exists('service_details', $svcInput) && $svcInput['service_details'] !== null && $svcInput['service_details'] !== ''
                        ? $svcInput['service_details']
                        : ($defaultRoute ? "Rute: {$defaultRoute}" : $targetService?->service_details);

                    $payloadData = [
                        'service_type' => $serviceType,
                        'trip_segment' => $tripSegment,
                        'service_name' => $svcInput['service_name'],
                        'flight_number' => $svcInput['flight_number'] ?? null,
                        'service_date' => $svcInput['service_date'],
                        'service_end_date' => $serviceEndDate,
                        'service_time' => $svcInput['service_time'] ?? null,
                        'service_details' => $details,
                        'booking_reference' => $svcInput['booking_reference'] ?? null,
                        'actual_cost' => $unitCost,
                    ];

                    if ($targetService) {
                        $targetService->update($payloadData);
                        $targetService->passengers()->sync($selectedPaxIds);
                    } else {
                        $newSvc = TravelBookingService::create(array_merge($payloadData, [
                            'travel_booking_id' => $booking->id,
                            'vendor_quotation_service_id' => null,
                            'status' => 'booked',
                        ]));
                        $newSvc->passengers()->sync($selectedPaxIds);
                    }

                    $totalAmount += $unitCost;
                }

                $uniqueSegments = $segments->filter()->unique();
                $bookingType = $uniqueSegments->count() > 1 ? 'mixed' : ($uniqueSegments->first() === 'return' ? 'return' : 'departure');

                $headerUpdates = [
                    'total_actual_amount' => $totalAmount,
                    'booking_type' => $bookingType,
                ];
                if (array_key_exists('notes', $validated) && $validated['notes'] !== null) {
                    $headerUpdates['notes'] = $validated['notes'];
                }

                // Nomor booking, status, dan relasi travel_request_id TIDAK diubah
                $booking->update($headerUpdates);

                if ($booking->vendor_id) {
                    app(\App\Services\Notification\ThresholdEpisodeService::class)
                        ->evaluateVendorCreditLimitAfterCommit((int) $booking->vendor_id, auth()->id() ?: null);
                }
            });
        } catch (ValidationException $e) {
            return redirect()->back()
                ->withInput()
                ->withErrors($e->errors())
                ->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('travel.bookings.show', $booking)
            ->with('success', "Perubahan pada Booking #{$booking->booking_number} berhasil disimpan.");
    }
}
