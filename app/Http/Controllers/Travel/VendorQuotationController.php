<?php

namespace App\Http\Controllers\Travel;

use App\Http\Controllers\Controller;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorQuotationPackage;
use App\Models\Travel\VendorQuotationService;
use App\Services\Travel\VendorCreditLimitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VendorQuotationController extends Controller
{
    /**
     * Show form to input quotation received from vendor by email.
     */
    public function create(TravelInquiry $inquiry): View|RedirectResponse
    {
        Gate::authorize('createQuotation', $inquiry);

        if (in_array($inquiry->status, ['cancelled', 'expired', 'quoted'], true) ||
            $inquiry->quotations()->where('status', 'selected')->exists()) {
            return redirect()->route('travel.inquiries.show', $inquiry)
                ->with('error', 'Inquiry ini sudah memiliki penawaran yang diproses atau tidak lagi menerima penawaran baru.');
        }

        $inquiry->load(['travelRequest.passengers', 'vendor']);

        return view('travel.quotations.create', compact('inquiry'));
    }

    /**
     * Store quotation package received from vendor.
     */
    public function store(Request $request, TravelInquiry $inquiry): RedirectResponse
    {
        Gate::authorize('createQuotation', $inquiry);

        if (in_array($inquiry->status, ['cancelled', 'expired', 'quoted'], true) ||
            $inquiry->quotations()->where('status', 'selected')->exists()) {
            return redirect()->route('travel.inquiries.show', $inquiry)
                ->with('error', 'Inquiry ini sudah memiliki penawaran yang diproses atau tidak lagi menerima penawaran baru.');
        }

        $inquiry->loadMissing('travelRequest.passengers');
        $validPassengers = $inquiry->travelRequest->passengers->keyBy('id');
        $validPassengerIds = $validPassengers->keys()->map(fn ($id) => (int) $id)->all();
        $categoryPassengerIds = $inquiry->category_passengers->pluck('id')->map(fn ($id) => (int) $id)->all();

        // Normalize services payload: handle dynamic indices, nested return_segment, and legacy single-passenger fallback
        if (is_array($request->input('services'))) {
            $normalizedServices = [];
            foreach ($request->input('services') as $svcInput) {
                if (!is_array($svcInput)) {
                    continue;
                }

                $returnSegment = $svcInput['return_segment'] ?? null;
                unset($svcInput['return_segment']);

                // Resolve explicit passenger + segment dropdown ("{passenger_id}:{departure|return}")
                if (array_key_exists('passenger_segment', $svcInput)) {
                    $rawPaxSeg = is_string($svcInput['passenger_segment']) ? trim($svcInput['passenger_segment']) : '';
                    if ($rawPaxSeg !== '' && preg_match('/^(\d+):(departure|return)$/', $rawPaxSeg, $matches)) {
                        $svcInput['passenger_ids'] = [(int) $matches[1]];
                        $svcInput['trip_segment'] = $matches[2];
                    }
                    unset($svcInput['passenger_segment']);
                }

                if (isset($svcInput['passenger_ids']) && is_array($svcInput['passenger_ids'])) {
                    $svcInput['passenger_ids'] = array_values(array_filter(
                        $svcInput['passenger_ids'],
                        fn ($val) => $val !== null && $val !== ''
                    ));
                }

                if (empty($svcInput['passenger_ids'])) {
                    if (count($categoryPassengerIds) === 1) {
                        $svcInput['passenger_ids'] = [$categoryPassengerIds[0]];
                    } elseif (count($validPassengerIds) === 1) {
                        $svcInput['passenger_ids'] = [$validPassengerIds[0]];
                    }
                }

                $normalizedServices[] = $svcInput;

                if (is_array($returnSegment)) {
                    $returnSegment['service_type'] = $returnSegment['service_type'] ?? ($svcInput['service_type'] ?? 'flight');
                    $returnSegment['trip_segment'] = 'return';
                    $returnSegment['passenger_ids'] = $returnSegment['passenger_ids'] ?? ($svcInput['passenger_ids'] ?? []);
                    $normalizedServices[] = $returnSegment;
                }
            }
            $request->merge(['services' => $normalizedServices]);
        }

        $validated = $request->validate([
            'package_name' => 'required|string|max:150',
            'valid_until' => 'required|date|after:now',
            'vendor_notes' => 'nullable|string',
            'services' => 'required|array|min:1',
            'services.*.service_type' => 'required|in:flight,hotel,train,bus,car_rental,ferry,other',
            'services.*.trip_segment' => 'nullable|in:departure,return',
            'services.*.service_name' => 'required|string|max:200',
            'services.*.flight_number' => 'nullable|string|max:100',
            'services.*.service_date' => 'nullable|date',
            'services.*.service_end_date' => 'nullable|date',
            'services.*.service_time' => 'nullable|string|max:100',
            'services.*.service_details' => 'nullable|string',
            'services.*.estimated_cost' => 'required|numeric|min:0',
            'services.*.passenger_ids' => 'required|array|min:1',
            'services.*.passenger_ids.*' => [
                'required',
                'integer',
                Rule::in($validPassengerIds),
            ],
        ]);

        // Per-service business rule validation (Category match, Passenger count, PP/One Way segment rules, and schedule rules)
        $errors = [];
        $inquiryCategory = $inquiry->service_category;
        foreach ($validated['services'] as $idx => $svc) {
            $type = $svc['service_type'];

            if ($inquiryCategory && TravelBookingService::mapServiceTypeToCategory($type) !== $inquiryCategory) {
                $errors["services.{$idx}.service_type"] = [
                    "Jenis layanan ({$type}) tidak sesuai dengan kategori inquiry ini ({$inquiry->category_label}).",
                ];
            }

            $paxIds = array_values(array_unique(array_map('intval', $svc['passenger_ids'])));
            $paxCount = count($paxIds);

            if (in_array($type, VendorQuotationService::INDIVIDUAL_SERVICE_TYPES, true)) {
                if ($paxCount !== 1) {
                    $errors["services.{$idx}.passenger_ids"] = [
                        "Layanan tiket individual ({$type}) wajib dikaitkan dengan tepat 1 penumpang per baris.",
                    ];
                } else {
                    $segment = $svc['trip_segment'] ?? 'departure';
                    $pax = $validPassengers->get($paxIds[0]);
                    if ($segment === 'return' && ($pax?->ticket_booking_plan ?? 'pp') === 'one_way') {
                        $errors["services.{$idx}.trip_segment"] = [
                            "Penumpang {$pax->passenger_name} memiliki rencana tiket One Way dan tidak memiliki segmen kepulangan (return).",
                        ];
                    }
                }
            }

            if (in_array($type, VendorQuotationService::SHARED_SERVICE_TYPES, true)) {
                if (empty($svc['service_date'])) {
                    $errors["services.{$idx}.service_date"] = [
                        $type === 'hotel'
                            ? 'Tanggal Check-In wajib diisi untuk layanan hotel.'
                            : 'Tanggal penggunaan wajib diisi untuk layanan transportasi/lainnya.',
                    ];
                }

                if ($type === 'hotel' && array_key_exists('service_end_date', $svc) && empty($svc['service_end_date'])) {
                    $errors["services.{$idx}.service_end_date"] = [
                        'Tanggal Check-Out wajib diisi untuk layanan hotel.',
                    ];
                }
            }

            if (!empty($svc['service_date']) && !empty($svc['service_end_date']) && $svc['service_end_date'] < $svc['service_date']) {
                $errors["services.{$idx}.service_end_date"] = [
                    'Tanggal selesai / Check-Out tidak boleh lebih awal dari tanggal mulai / Check-In.',
                ];
            }
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        $package = DB::transaction(function () use ($validated, $inquiry, $validPassengers) {
            $totalCost = collect($validated['services'])->sum('estimated_cost');
            $paxWithReturnSegment = collect($validated['services'])
                ->filter(fn ($s) => ($s['trip_segment'] ?? null) === 'return')
                ->flatMap(fn ($s) => array_map('intval', $s['passenger_ids'] ?? []))
                ->unique()
                ->all();

            $package = VendorQuotationPackage::create([
                'quotation_number' => VendorQuotationPackage::generateQuotationNumber(),
                'travel_inquiry_id' => $inquiry->id,
                'vendor_id' => $inquiry->vendor_id,
                'package_name' => $validated['package_name'],
                'total_estimated_cost' => $totalCost,
                'valid_until' => $validated['valid_until'],
                'status' => 'submitted',
                'vendor_notes' => $validated['vendor_notes'] ?? null,
            ]);

            foreach ($validated['services'] as $idx => $svc) {
                $requestedPaxIds = array_values(array_unique(array_map('intval', $svc['passenger_ids'])));

                // Defense-in-depth: re-verify passenger ownership in DB inside transaction
                $verifiedPaxIds = TravelRequestPassenger::where('travel_request_id', $inquiry->travel_request_id)
                    ->whereIn('id', $requestedPaxIds)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                if (count($verifiedPaxIds) !== count($requestedPaxIds)) {
                    throw ValidationException::withMessages([
                        "services.{$idx}.passenger_ids" => ['Penumpang yang dipilih tidak valid untuk Travel Request ini.'],
                    ]);
                }

                $isIndividual = in_array($svc['service_type'], VendorQuotationService::INDIVIDUAL_SERVICE_TYPES, true);
                $targetPax = $isIndividual ? $validPassengers->get($verifiedPaxIds[0]) : null;
                $tripSegment = null;
                if ($isIndividual) {
                    if (!empty($svc['trip_segment'])) {
                        $tripSegment = $svc['trip_segment'];
                    } elseif (($targetPax?->ticket_booking_plan ?? 'pp') === 'one_way' || in_array($verifiedPaxIds[0], $paxWithReturnSegment, true)) {
                        $tripSegment = 'departure';
                    }
                }

                $serviceDate = $svc['service_date'] ?? null;
                if ($isIndividual && empty($serviceDate)) {
                    $pax = $targetPax;
                    $serviceDate = $tripSegment === 'return'
                        ? $pax?->return_date?->toDateString()
                        : $pax?->departure_date?->toDateString();
                }

                $quotationService = VendorQuotationService::create([
                    'vendor_quotation_package_id' => $package->id,
                    'service_type' => $svc['service_type'],
                    'trip_segment' => $tripSegment,
                    'service_name' => $svc['service_name'],
                    'flight_number' => $svc['flight_number'] ?? null,
                    'service_date' => $serviceDate,
                    'service_end_date' => $svc['service_end_date'] ?? null,
                    'service_time' => $svc['service_time'] ?? null,
                    'service_details' => $svc['service_details'] ?? null,
                    'estimated_cost' => $svc['estimated_cost'],
                ]);

                $quotationService->passengers()->sync($verifiedPaxIds);
            }

            // Update inquiry status to quoted; advance Travel Request status only if not already booked/ticket_issued/completed
            $inquiry->update(['status' => 'quoted']);
            if (!in_array($inquiry->travelRequest->status, ['booked', 'ticket_issued', 'completed'], true)) {
                $inquiry->travelRequest->update(['status' => 'quoted']);
            }

            return $package;
        });

        return redirect()->route('travel.quotations.review', $inquiry)
            ->with('success', "Penawaran harga {$package->quotation_number} ({$package->package_name}) berhasil disimpan.");
    }

    /**
     * Internal HR/GA review of quotations for an inquiry.
     */
    public function review(TravelInquiry $inquiry): View
    {
        Gate::authorize('view', $inquiry);

        $inquiry->load([
            'travelRequest.passengers',
            'travelRequest.project',
            'vendor',
            'quotations.services.passengers',
        ]);

        return view('travel.quotations.review', compact('inquiry'));
    }

    /**
     * Select a quotation package and convert it to confirmed bookings segmented by service category.
     */
    public function select(
        Request $request,
        VendorQuotationPackage $package,
        VendorCreditLimitService $creditLimitService
    ): RedirectResponse {
        Gate::authorize('select', $package);

        $package->loadMissing(['services.passengers', 'inquiry.travelRequest']);

        // Fast-path idempotency check outside transaction
        if ($package->status === 'selected' || TravelBooking::where('vendor_quotation_package_id', $package->id)->exists()) {
            return redirect()->route('travel.requests.show', $package->inquiry->travelRequest)
                ->with('info', "Penawaran {$package->package_name} sudah diproses sebelumnya.");
        }

        if ($package->status !== 'submitted') {
            return redirect()->back()
                ->with('error', 'Hanya penawaran berstatus diajukan (submitted) yang dapat dipilih.');
        }

        $wasAlreadyProcessed = false;

        try {
            $createdBookings = DB::transaction(function () use ($package, $request, $creditLimitService, &$wasAlreadyProcessed) {
                // 1. Lock the vendor row pessimistically for concurrency protection (Stage 2.2)
                $lockedVendor = Vendor::where('id', $package->vendor_id)->lockForUpdate()->first();
                if (!$lockedVendor) {
                    throw new \RuntimeException('Data rekanan vendor tidak ditemukan.');
                }

                // 2. Lock the package row pessimistically
                $lockedPackage = VendorQuotationPackage::where('id', $package->id)->lockForUpdate()->first();
                if (!$lockedPackage) {
                    throw new \RuntimeException('Data penawaran tidak ditemukan.');
                }

                // 3. Re-read status and verify booking existence after acquiring lock (race-condition protection)
                if ($lockedPackage->status === 'selected' || TravelBooking::where('vendor_quotation_package_id', $lockedPackage->id)->exists()) {
                    $wasAlreadyProcessed = true;
                    return TravelBooking::where('vendor_quotation_package_id', $lockedPackage->id)->get();
                }

                if ($lockedPackage->status !== 'submitted') {
                    throw new \DomainException('Hanya penawaran berstatus diajukan (submitted) yang dapat dipilih.');
                }

                // 4. Calculate required nominal consistently with booking creation
                $requiredAmount = (float) ($lockedPackage->services->isNotEmpty()
                    ? $lockedPackage->services->sum('estimated_cost')
                    : $lockedPackage->total_estimated_cost);

                // 5. Credit Limit Enforcement: Validate Available Credit with Vendor locked (Stage 2.2)
                $creditLimitService->validateQuotationCreditLimit($lockedVendor, $requiredAmount);

                // 6. Mark selected package
                $lockedPackage->update([
                    'status' => 'selected',
                    'selected_at' => now(),
                    'selected_by' => $request->user()->id,
                    'internal_notes' => $request->input('notes'),
                ]);

                // 7. Reject other packages in this inquiry
                VendorQuotationPackage::where('travel_inquiry_id', $lockedPackage->travel_inquiry_id)
                    ->where('id', '!=', $lockedPackage->id)
                    ->update(['status' => 'rejected']);

                // 8. Ensure Travel Request status does not regress when already booked/ticket_issued
                $travelRequest = $lockedPackage->inquiry->travelRequest;
                if (!in_array($travelRequest->status, ['booked', 'ticket_issued', 'completed'], true)) {
                    $travelRequest->update(['status' => 'approved']);
                }

                // 9. Segment services by category (flight, hotel, ground_transport, other)
                $servicesByCategory = $lockedPackage->services->groupBy(function ($svc) {
                    return $svc->category;
                });

                $bookings = collect();

                if ($servicesByCategory->isNotEmpty()) {
                    $baseSeq = TravelBooking::getNextBaseSequence();

                    foreach ($servicesByCategory as $category => $services) {
                        $categoryTotal = $services->sum('estimated_cost');
                        $categoryLabel = TravelBooking::CATEGORIES[$category] ?? ucfirst($category);

                        $booking = TravelBooking::create([
                            'booking_number' => TravelBooking::generateBookingNumber($category, $baseSeq),
                            'travel_request_id' => $travelRequest->id,
                            'vendor_id' => $lockedPackage->vendor_id,
                            'vendor_quotation_package_id' => $lockedPackage->id,
                            'service_category' => $category,
                            'booking_type' => 'departure',
                            'status' => 'confirmed',
                            'total_actual_amount' => $categoryTotal,
                            'confirmed_at' => now(),
                            'confirmed_by' => $request->user()->id,
                            'notes' => "Dikonfirmasi dari pemilihan penawaran {$lockedPackage->quotation_number} ({$lockedPackage->package_name}) - Kategori: {$categoryLabel}",
                        ]);

                        // Clone services & verified passenger pivots into booking services
                        foreach ($services as $svc) {
                            $bookingService = TravelBookingService::create([
                                'travel_booking_id' => $booking->id,
                                'vendor_quotation_service_id' => $svc->id,
                                'service_type' => $svc->service_type,
                                'trip_segment' => $svc->trip_segment,
                                'service_name' => $svc->service_name,
                                'flight_number' => $svc->flight_number,
                                'service_date' => $svc->service_date,
                                'service_end_date' => $svc->service_end_date,
                                'service_time' => $svc->service_time,
                                'service_details' => $svc->service_details,
                                'booking_reference' => null,
                                'actual_cost' => $svc->estimated_cost,
                                'status' => 'booked',
                            ]);

                            $verifiedBookingPaxIds = $svc->passengers()
                                ->where('travel_request_passengers.travel_request_id', $travelRequest->id)
                                ->pluck('travel_request_passengers.id')
                                ->map(fn ($id) => (int) $id)
                                ->all();

                            if (!empty($verifiedBookingPaxIds)) {
                                $bookingService->passengers()->sync($verifiedBookingPaxIds);
                            }
                        }

                        $bookings->push($booking);
                    }
                } else {
                    // Fallback for packages without itemized services (legacy / minimal test setups)
                    $fallbackCategory = $lockedPackage->inquiry?->service_category ?: 'other';
                    $baseSeq = TravelBooking::getNextBaseSequence();
                    $booking = TravelBooking::create([
                        'booking_number' => TravelBooking::generateBookingNumber($fallbackCategory, $baseSeq),
                        'travel_request_id' => $travelRequest->id,
                        'vendor_id' => $lockedPackage->vendor_id,
                        'vendor_quotation_package_id' => $lockedPackage->id,
                        'service_category' => $fallbackCategory,
                        'booking_type' => 'departure',
                        'status' => 'confirmed',
                        'total_actual_amount' => $lockedPackage->total_estimated_cost,
                        'confirmed_at' => now(),
                        'confirmed_by' => $request->user()->id,
                        'notes' => "Dikonfirmasi dari pemilihan penawaran {$lockedPackage->quotation_number} ({$lockedPackage->package_name})",
                    ]);
                    $bookings->push($booking);
                }

                // 10. Update Travel Request to booked and evaluate status aggregation across active categories
                $travelRequest->update(['status' => 'booked']);
                $travelRequest->evaluateStatusAggregation();

                if ($lockedPackage->vendor_id) {
                    app(\App\Services\Notification\ThresholdEpisodeService::class)
                        ->evaluateVendorCreditLimitAfterCommit((int) $lockedPackage->vendor_id, (int) $request->user()?->id ?: null);
                }

                return $bookings;
            }, 3);
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (ValidationException $e) {
            return redirect()->back()
                ->withErrors($e->errors())
                ->with('error', collect($e->errors())->flatten()->first());
        }

        if ($wasAlreadyProcessed) {
            return redirect()->route('travel.requests.show', $package->inquiry->travelRequest)
                ->with('info', "Penawaran {$package->package_name} sudah diproses sebelumnya.");
        }

        $bookingSummary = $createdBookings->pluck('booking_number')->implode(', ');
        $successMessage = $createdBookings->count() > 1
            ? "Opsi penawaran {$package->package_name} berhasil dipilih. {$createdBookings->count()} booking telah dikonfirmasi ({$bookingSummary})."
            : ($createdBookings->count() === 1
                ? "Opsi penawaran {$package->package_name} berhasil dipilih. Booking #{$createdBookings->first()->booking_number} telah dikonfirmasi."
                : "Opsi penawaran {$package->package_name} berhasil dipilih.");

        return redirect()->route('travel.requests.show', $package->inquiry->travelRequest)
            ->with('success', $successMessage);
    }
}
