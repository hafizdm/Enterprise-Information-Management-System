<?php

namespace App\Services\Travel;

use App\Enums\Travel\PassengerTravelPurpose;
use App\Models\Spd;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Services\Notification\TravelRequestNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class TravelRequestService
{
    /**
     * Synchronize an approved SPD into a centralized Travel Request (idempotent).
     */
    public function syncFromApprovedSpd(Spd $spd): ?TravelRequest
    {
        if ($spd->status !== 'approved') {
            return null;
        }

        // Idempotency check: if already synchronized directly or via merge pivot, return existing active record
        $existing = TravelRequest::where(function ($q) use ($spd) {
            $q->where('spd_id', $spd->id)
                ->orWhereHas('spds', fn ($sq) => $sq->where('spds.id', $spd->id));
        })->where('status', '!=', 'cancelled')->first();

        if ($existing) {
            $spd->loadMissing('employee', 'project');
            $existing->spds()->syncWithoutDetaching([$spd->id]);
            $this->syncPassengerFromEmployee($existing, $spd);
            return $existing;
        }

        $wasCreated = false;

        $travelRequest = DB::transaction(function () use ($spd, &$wasCreated) {
            // Re-check inside transaction with lock to avoid race conditions
            $locked = TravelRequest::where(function ($q) use ($spd) {
                $q->where('spd_id', $spd->id)
                    ->orWhereHas('spds', fn ($sq) => $sq->where('spds.id', $spd->id));
            })->where('status', '!=', 'cancelled')->lockForUpdate()->first();

            if ($locked) {
                $spd->loadMissing('employee', 'project');
                $locked->spds()->syncWithoutDetaching([$spd->id]);
                $this->syncPassengerFromEmployee($locked, $spd);
                return $locked;
            }

            $spd->loadMissing('employee', 'project');
            $ticketPlan = ($spd->ticket_booking_plan === 'one_way') ? 'one_way' : 'pp';
            $needsFlight = ($spd->transportation === 'plane');
            $needsHotel = !empty($spd->preferred_hotel);
            $travelRequestPlan = $needsFlight ? $ticketPlan : ($needsHotel ? 'hotel' : $ticketPlan);

            $travelRequest = TravelRequest::create([
                'request_number' => TravelRequest::generateRequestNumber(),
                'source_type' => 'spd',
                'spd_id' => $spd->id,
                'project_id' => $spd->project_id,
                'travel_category' => in_array($spd->travel_type, ['domestic', 'international']) ? $spd->travel_type : 'domestic',
                'status' => 'pending',
                'is_auto_synced' => true,
                'request_date' => $spd->document_approved_at ? $spd->document_approved_at->toDateString() : now()->toDateString(),
                'departure_date' => $spd->date_departure,
                'departure_time_window' => null,
                'return_date' => $ticketPlan === 'one_way' ? null : $spd->date_return,
                'return_time_window' => null,
                'ticket_booking_plan' => $travelRequestPlan,
                'origin' => $spd->from,
                'destination' => $spd->destination,
                'preferred_airline' => $spd->preferred_airline,
                'preferred_hotel' => $spd->preferred_hotel,
                'need_flight' => $needsFlight,
                'need_hotel' => $needsHotel,
                'need_local_transport' => false,
                'notes' => "Auto-synced from SPD #{$spd->spd_number}. Purpose: {$spd->purpose}",
                'created_by' => $spd->created_by ?: 1,
            ]);

            $wasCreated = true;

            $travelRequest->spds()->syncWithoutDetaching([$spd->id]);

            // Create single passenger from the SPD traveler (employee)
            $this->syncPassengerFromEmployee($travelRequest, $spd);

            Log::info("Synced approved SPD #{$spd->id} to TravelRequest #{$travelRequest->request_number}");

            return $travelRequest;
        });

        if (
            $wasCreated
            && $travelRequest instanceof TravelRequest
            && $travelRequest->source_type === 'spd'
            && (bool) $travelRequest->is_auto_synced
        ) {
            try {
                app(TravelRequestNotificationService::class)->notifySpdSyncedToTravel($spd, $travelRequest);
            } catch (\Throwable $e) {
                Log::error('Gagal memicu notifikasi spd_synced_to_travel (non-blocking)', [
                    'spd_id' => $spd->id,
                    'travel_request_id' => $travelRequest->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $travelRequest;
    }

    /**
     * Merge multiple Approved SPDs (even across projects, routes, dates, PP/One Way) into a single Travel Request.
     *
     * @param array<int|string> $spdIds
     */
    public function mergeApprovedSpds(array $spdIds, int $userId, ?string $notes = null): TravelRequest
    {
        $normalizedIds = array_values(array_map('intval', $spdIds));

        if (empty($normalizedIds) || count($normalizedIds) !== count(array_unique($normalizedIds))) {
            throw ValidationException::withMessages([
                'spd_ids' => 'Daftar SPD tidak valid atau mengandung SPD yang duplikat.',
            ]);
        }

        $spdsById = Spd::with(['employee.user', 'project', 'creator.employee'])
            ->whereIn('id', $normalizedIds)
            ->get()
            ->keyBy('id');

        if ($spdsById->count() !== count($normalizedIds)) {
            throw ValidationException::withMessages([
                'spd_ids' => 'Salah satu atau lebih SPD yang dipilih tidak ditemukan.',
            ]);
        }

        // Preserve selection order
        $spds = collect($normalizedIds)->map(fn ($id) => $spdsById->get($id));

        foreach ($spds as $spd) {
            if ($spd->status !== 'approved') {
                throw ValidationException::withMessages([
                    'spd_ids' => "SPD {$spd->spd_number} belum berstatus Approved sehingga tidak dapat digabungkan.",
                ]);
            }
        }

        return DB::transaction(function () use ($spds, $normalizedIds, $userId, $notes) {
            foreach ($spds as $spd) {
                $activeRequests = TravelRequest::withCount('spds')
                    ->where(function ($q) use ($spd) {
                        $q->where('spd_id', $spd->id)
                            ->orWhereHas('spds', fn ($sq) => $sq->where('spds.id', $spd->id));
                    })
                    ->where('status', '!=', 'cancelled')
                    ->lockForUpdate()
                    ->get();

                foreach ($activeRequests as $existingTr) {
                    $isAlreadyProcessedOrMerged = !$existingTr->is_auto_synced
                        || $existingTr->status !== 'pending'
                        || $existingTr->inquiries()->exists()
                        || $existingTr->bookings()->exists()
                        || $existingTr->spds_count > 1;

                    if ($isAlreadyProcessedOrMerged) {
                        throw ValidationException::withMessages([
                            'spd_ids' => "SPD {$spd->spd_number} sudah masuk ke dalam Travel Request aktif ({$existingTr->request_number}) dan tidak dapat digabungkan ulang.",
                        ]);
                    }

                    // Clean up untouched auto-synced single-SPD pending wrapper before merging
                    $existingTr->spds()->detach();
                    $existingTr->passengers()->delete();
                    $existingTr->update(['spd_id' => null]);
                    $existingTr->forceDelete();
                }
            }

            $firstSpd = $spds->first();
            $plans = $spds->map(fn ($s) => $s->ticket_booking_plan === 'one_way' ? 'one_way' : 'pp')
                ->unique()
                ->values();
            $needsFlight = $spds->contains(fn ($s) => $s->transportation === 'plane');
            $needsHotel = $spds->contains(fn ($s) => !empty($s->preferred_hotel));

            if (!$needsFlight && $needsHotel) {
                $aggregatePlan = 'hotel';
            } else {
                $aggregatePlan = $plans->count() === 1 ? $plans->first() : 'mixed';
            }

            $minDeparture = $spds->min(fn ($s) => $s->date_departure?->toDateString());
            $ppReturnDates = $spds->filter(fn ($s) => ($s->ticket_booking_plan ?: 'pp') !== 'one_way')
                ->map(fn ($s) => $s->date_return?->toDateString())
                ->filter();
            $maxReturn = $ppReturnDates->isNotEmpty() ? $ppReturnDates->max() : null;

            $airlines = $spds->pluck('preferred_airline')->filter()->unique()->implode(', ');
            $hotels = $spds->pluck('preferred_hotel')->filter()->unique()->implode(', ');
            $spdNumbers = $spds->pluck('spd_number')->implode(', ');
            $travelCategory = $spds->contains(fn ($s) => $s->travel_type === 'international') ? 'international' : 'domestic';

            $purposeNote = "Gabungan SPD ({$spdNumbers}).";
            if ($notes) {
                $purposeNote .= "\nCatatan HR/GA HO: {$notes}";
            }

            $mergedRequest = TravelRequest::create([
                'request_number' => TravelRequest::generateRequestNumber(),
                'source_type' => 'spd',
                'spd_id' => $firstSpd->id,
                'project_id' => $firstSpd->project_id,
                'travel_category' => $travelCategory,
                'status' => 'pending',
                'is_auto_synced' => false,
                'request_date' => now()->toDateString(),
                'departure_date' => $minDeparture ?: $firstSpd->date_departure,
                'departure_time_window' => null,
                'return_date' => $maxReturn,
                'return_time_window' => null,
                'ticket_booking_plan' => $aggregatePlan,
                'origin' => $firstSpd->from,
                'destination' => $firstSpd->destination,
                'preferred_airline' => $airlines !== '' ? $airlines : null,
                'preferred_hotel' => $hotels !== '' ? $hotels : null,
                'need_flight' => $needsFlight,
                'need_hotel' => $needsHotel,
                'need_local_transport' => false,
                'notes' => $purposeNote,
                'created_by' => $firstSpd->created_by ?: $userId,
            ]);

            $mergedRequest->spds()->sync($normalizedIds);

            foreach ($spds as $spd) {
                $this->syncPassengerFromEmployee($mergedRequest, $spd);
            }

            Log::info("Merged Approved SPDs [{$spdNumbers}] into TravelRequest #{$mergedRequest->request_number}", [
                'spd_ids' => $normalizedIds,
                'merged_by' => $userId,
            ]);

            return $mergedRequest->load(['spds.employee', 'spds.project', 'passengers.spd', 'passengers.project']);
        });
    }

    /**
     * Create a Project Travel Request (multi-passenger, direct from Site HR/GA).
     */
    public function createProjectTravelRequest(array $data, int $userId): TravelRequest
    {
        return DB::transaction(function () use ($data, $userId) {
            $rawPassengers = $data['passengers'] ?? [];
            $rawHotelGuests = $data['hotel_guests'] ?? [];

            $isUnifiedMode = !empty($rawPassengers) && collect($rawPassengers)->contains(fn ($p) => is_array($p) && !empty($p['service_type']));

            $normalizedPassengers = [];
            $normalizedHotelGuests = [];

            if ($isUnifiedMode) {
                foreach ($rawPassengers as $p) {
                    if (!is_array($p)) {
                        continue;
                    }
                    $emp = !empty($p['employee_id']) ? \App\Models\Employee::find((int) $p['employee_id']) : null;
                    $paxName = trim((string) ($p['passenger_name'] ?? ($emp?->full_name ?? '')));
                    if ($paxName === '') {
                        continue;
                    }

                    $rawGender = strtolower(trim((string) ($p['gender'] ?? ($emp?->gender ?? ''))));
                    $gender = in_array($rawGender, ['male', 'female'], true) ? $rawGender : null;
                    $idCardType = in_array($p['id_card_type'] ?? '', ['ktp', 'passport'], true) ? $p['id_card_type'] : 'ktp';
                    $idCardNumber = !empty($p['id_card_number']) ? $p['id_card_number'] : ($emp?->nik_ktp ?: null);
                    $phoneNumber = !empty($p['phone_number']) ? $p['phone_number'] : ($emp?->phone_number ?: null);
                    $specificNeeds = $p['specific_needs'] ?? null;
                    $placeOfBirth = isset($p['place_of_birth']) && trim((string) $p['place_of_birth']) !== '' ? trim((string) $p['place_of_birth']) : null;
                    $dateOfBirth = !empty($p['date_of_birth']) ? $p['date_of_birth'] : null;
                    $travelPurpose = !empty($p['travel_purpose']) ? strtolower(trim((string) $p['travel_purpose'])) : null;
                    $svcType = $p['service_type'] ?? 'flight';

                    if ($svcType === 'hotel') {
                        $hotelCity = trim((string) ($p['hotel_city'] ?? ($p['destination'] ?? ($data['hotel_city'] ?? ''))));
                        $checkIn = $p['hotel_check_in'] ?? ($p['departure_date'] ?? ($data['hotel_check_in'] ?? null));
                        $checkOut = $p['hotel_check_out'] ?? ($p['return_date'] ?? ($data['hotel_check_out'] ?? null));
                        $rooms = isset($p['hotel_rooms']) && is_numeric($p['hotel_rooms'])
                            ? (int) $p['hotel_rooms']
                            : (isset($data['hotel_rooms']) && is_numeric($data['hotel_rooms']) ? (int) $data['hotel_rooms'] : 1);

                        $normalizedHotelGuests[] = [
                            'employee_id' => $emp?->id,
                            'passenger_name' => $paxName,
                            'id_card_type' => $idCardType,
                            'id_card_number' => $idCardNumber,
                            'phone_number' => $phoneNumber,
                            'gender' => $gender,
                            'place_of_birth' => $placeOfBirth,
                            'date_of_birth' => $dateOfBirth,
                            'specific_needs' => $specificNeeds,
                            'travel_purpose' => $travelPurpose,
                            'origin' => null,
                            'destination' => $hotelCity ?: null,
                            'ticket_booking_plan' => 'hotel',
                            'departure_date' => $checkIn,
                            'departure_time_window' => null,
                            'return_date' => $checkOut,
                            'return_time_window' => (string) $rooms,
                            'preferred_airline' => null,
                            'preferred_hotel' => !empty($p['preferred_hotel']) ? trim($p['preferred_hotel']) : (!empty($data['preferred_hotel']) ? trim($data['preferred_hotel']) : null),
                            'service_type' => 'hotel',
                        ];
                    } elseif (in_array($svcType, ['train', 'bus', 'ferry'], true)) {
                        $plan = $p['ground_plan'] ?? ($p['ticket_booking_plan'] ?? (empty($p['ground_return_date']) && empty($p['return_date']) ? 'one_way' : 'pp'));
                        $plan = ($plan === 'one_way') ? 'one_way' : 'pp';

                        $origin = $p['ground_origin'] ?? ($p['origin'] ?? null);
                        $destination = $p['ground_destination'] ?? ($p['destination'] ?? null);
                        $departureDate = $p['ground_departure_date'] ?? ($p['departure_date'] ?? null);
                        $departureTime = $p['ground_departure_time'] ?? ($p['departure_time_window'] ?? null);
                        $returnDate = ($plan === 'one_way') ? null : ($p['ground_return_date'] ?? ($p['return_date'] ?? null));
                        $returnTime = ($plan === 'one_way') ? null : ($p['ground_return_time'] ?? ($p['return_time_window'] ?? null));

                        $prefix = "[{$svcType}]";
                        $prefTransport = !empty($p['preferred_airline']) ? trim($p['preferred_airline']) : (!empty($data['preferred_airline']) ? trim($data['preferred_airline']) : null);
                        $prefAirline = $prefTransport ? "{$prefix} {$prefTransport}" : $prefix;

                        $normalizedPassengers[] = [
                            'employee_id' => $emp?->id,
                            'passenger_name' => $paxName,
                            'id_card_type' => $idCardType,
                            'id_card_number' => $idCardNumber,
                            'phone_number' => $phoneNumber,
                            'gender' => $gender,
                            'place_of_birth' => $placeOfBirth,
                            'date_of_birth' => $dateOfBirth,
                            'specific_needs' => $specificNeeds,
                            'travel_purpose' => $travelPurpose,
                            'origin' => $origin,
                            'destination' => $destination,
                            'ticket_booking_plan' => $plan,
                            'departure_date' => $departureDate,
                            'departure_time_window' => $departureTime,
                            'return_date' => $returnDate,
                            'return_time_window' => $returnTime,
                            'preferred_airline' => $prefAirline,
                            'preferred_hotel' => null,
                            'service_type' => $svcType,
                        ];
                    } elseif (in_array($svcType, ['car_rental', 'other'], true)) {
                        $destination = $p['other_location'] ?? ($p['destination'] ?? null);
                        $departureDate = $p['other_start_date'] ?? ($p['departure_date'] ?? null);
                        $returnDate = $p['other_end_date'] ?? ($p['return_date'] ?? null);
                        $prefix = "[{$svcType}]";

                        $normalizedPassengers[] = [
                            'employee_id' => $emp?->id,
                            'passenger_name' => $paxName,
                            'id_card_type' => $idCardType,
                            'id_card_number' => $idCardNumber,
                            'phone_number' => $phoneNumber,
                            'gender' => $gender,
                            'place_of_birth' => $placeOfBirth,
                            'date_of_birth' => $dateOfBirth,
                            'specific_needs' => $specificNeeds,
                            'travel_purpose' => $travelPurpose,
                            'origin' => null,
                            'destination' => $destination,
                            'ticket_booking_plan' => $svcType,
                            'departure_date' => $departureDate,
                            'departure_time_window' => null,
                            'return_date' => $returnDate,
                            'return_time_window' => null,
                            'preferred_airline' => $prefix,
                            'preferred_hotel' => null,
                            'service_type' => $svcType,
                        ];
                    } else {
                        // Flight
                        $plan = $p['ticket_booking_plan'] ?? ($data['ticket_booking_plan'] ?? (empty($p['return_date']) && empty($data['return_date']) ? 'one_way' : 'pp'));
                        $plan = ($plan === 'one_way') ? 'one_way' : 'pp';

                        $origin = $p['origin'] ?? ($data['origin'] ?? null);
                        $destination = $p['destination'] ?? ($data['destination'] ?? null);
                        $departureDate = $p['departure_date'] ?? ($data['departure_date'] ?? null);
                        $departureTime = $p['departure_time_window'] ?? ($data['departure_time_window'] ?? null);
                        $returnDate = ($plan === 'one_way') ? null : ($p['return_date'] ?? ($data['return_date'] ?? null));
                        $returnTime = ($plan === 'one_way') ? null : ($p['return_time_window'] ?? ($data['return_time_window'] ?? null));

                        $normalizedPassengers[] = [
                            'employee_id' => $emp?->id,
                            'passenger_name' => $paxName,
                            'id_card_type' => $idCardType,
                            'id_card_number' => $idCardNumber,
                            'phone_number' => $phoneNumber,
                            'gender' => $gender,
                            'place_of_birth' => $placeOfBirth,
                            'date_of_birth' => $dateOfBirth,
                            'specific_needs' => $specificNeeds,
                            'travel_purpose' => $travelPurpose,
                            'origin' => $origin,
                            'destination' => $destination,
                            'ticket_booking_plan' => $plan,
                            'departure_date' => $departureDate,
                            'departure_time_window' => $departureTime,
                            'return_date' => $returnDate,
                            'return_time_window' => $returnTime,
                            'preferred_airline' => !empty($p['preferred_airline']) ? trim($p['preferred_airline']) : (!empty($data['preferred_airline']) ? trim($data['preferred_airline']) : null),
                            'preferred_hotel' => null,
                            'service_type' => 'flight',
                        ];
                    }
                }

                $needFlight = collect($normalizedPassengers)->contains(fn ($p) => ($p['service_type'] ?? 'flight') === 'flight');
                $needHotel = !empty($normalizedHotelGuests);
                $needLocalTransport = collect($normalizedPassengers)->contains(fn ($p) => in_array($p['service_type'] ?? '', ['train', 'bus', 'car_rental', 'ferry', 'other'], true));
            } else {
                // Legacy cards mode
                $needFlight = array_key_exists('need_flight', $data)
                    ? !empty($data['need_flight'])
                    : empty($data['need_hotel']);
                $needHotel = !empty($data['need_hotel']);
                $needLocalTransport = !empty($data['need_local_transport']);

                $rawLegacyPassengers = $needFlight ? ($data['passengers'] ?? []) : [];

                foreach ($rawLegacyPassengers as $p) {
                    if (!is_array($p)) {
                        continue;
                    }
                    $emp = !empty($p['employee_id']) ? \App\Models\Employee::find((int) $p['employee_id']) : null;
                    $paxName = trim((string) ($p['passenger_name'] ?? ($emp?->full_name ?? '')));
                    if ($paxName === '') {
                        continue;
                    }

                    $plan = ($p['ticket_booking_plan'] ?? ($data['ticket_booking_plan'] ?? (empty($p['return_date']) && empty($data['return_date']) ? 'one_way' : 'pp')));
                    $plan = ($plan === 'one_way') ? 'one_way' : 'pp';

                    $origin = $p['origin'] ?? ($data['origin'] ?? null);
                    $destination = $p['destination'] ?? ($data['destination'] ?? null);
                    $departureDate = $p['departure_date'] ?? ($data['departure_date'] ?? null);
                    $departureTime = $p['departure_time_window'] ?? ($data['departure_time_window'] ?? null);
                    $returnDate = ($plan === 'one_way') ? null : ($p['return_date'] ?? ($data['return_date'] ?? null));
                    $returnTime = ($plan === 'one_way') ? null : ($p['return_time_window'] ?? ($data['return_time_window'] ?? null));

                    $rawGender = strtolower(trim((string) ($p['gender'] ?? ($emp?->gender ?? ''))));
                    $gender = in_array($rawGender, ['male', 'female'], true) ? $rawGender : null;

                    $normalizedPassengers[] = [
                        'employee_id' => $emp?->id,
                        'passenger_name' => $paxName,
                        'id_card_type' => in_array($p['id_card_type'] ?? '', ['ktp', 'passport']) ? $p['id_card_type'] : 'ktp',
                        'id_card_number' => $p['id_card_number'] ?? ($emp?->nik_ktp ?: null),
                        'phone_number' => $p['phone_number'] ?? ($emp?->phone_number ?: null),
                        'gender' => $gender,
                        'place_of_birth' => isset($p['place_of_birth']) && trim((string) $p['place_of_birth']) !== '' ? trim((string) $p['place_of_birth']) : null,
                        'date_of_birth' => !empty($p['date_of_birth']) ? $p['date_of_birth'] : null,
                        'specific_needs' => $p['specific_needs'] ?? null,
                        'travel_purpose' => !empty($p['travel_purpose']) ? strtolower(trim((string) $p['travel_purpose'])) : null,
                        'origin' => $origin,
                        'destination' => $destination,
                        'ticket_booking_plan' => $plan,
                        'departure_date' => $departureDate,
                        'departure_time_window' => $departureTime,
                        'return_date' => $returnDate,
                        'return_time_window' => $returnTime,
                        'preferred_airline' => !empty($data['preferred_airline']) ? trim($data['preferred_airline']) : null,
                        'preferred_hotel' => null,
                        'service_type' => 'flight',
                    ];
                }

                $hotelCity = !empty($data['hotel_city']) ? trim((string) $data['hotel_city']) : null;
                $hotelCheckIn = $data['hotel_check_in'] ?? null;
                $hotelCheckOut = $data['hotel_check_out'] ?? null;
                $hotelRooms = isset($data['hotel_rooms']) && is_numeric($data['hotel_rooms']) ? (int) $data['hotel_rooms'] : null;

                foreach ($rawHotelGuests as $hg) {
                    if (!is_array($hg)) {
                        continue;
                    }
                    $emp = !empty($hg['employee_id']) ? \App\Models\Employee::find((int) $hg['employee_id']) : null;
                    $guestName = trim((string) ($hg['passenger_name'] ?? ($emp?->full_name ?? '')));
                    if ($guestName === '') {
                        continue;
                    }

                    $rawGender = strtolower(trim((string) ($hg['gender'] ?? ($emp?->gender ?? ''))));
                    $gender = in_array($rawGender, ['male', 'female'], true) ? $rawGender : null;

                    $normalizedHotelGuests[] = [
                        'employee_id' => $emp?->id,
                        'passenger_name' => $guestName,
                        'id_card_type' => in_array($hg['id_card_type'] ?? '', ['ktp', 'passport']) ? $hg['id_card_type'] : 'ktp',
                        'id_card_number' => !empty($hg['id_card_number']) ? $hg['id_card_number'] : ($emp?->nik_ktp ?: null),
                        'phone_number' => !empty($hg['phone_number']) ? $hg['phone_number'] : ($emp?->phone_number ?: null),
                        'gender' => $gender,
                        'place_of_birth' => isset($hg['place_of_birth']) && trim((string) $hg['place_of_birth']) !== '' ? trim((string) $hg['place_of_birth']) : null,
                        'date_of_birth' => !empty($hg['date_of_birth']) ? $hg['date_of_birth'] : null,
                        'specific_needs' => $hg['specific_needs'] ?? null,
                        'travel_purpose' => !empty($hg['travel_purpose']) ? strtolower(trim((string) $hg['travel_purpose'])) : null,
                        'origin' => null,
                        'destination' => $hotelCity,
                        'ticket_booking_plan' => 'hotel',
                        'departure_date' => $hotelCheckIn,
                        'departure_time_window' => null,
                        'return_date' => $hotelCheckOut,
                        'return_time_window' => $hotelRooms !== null ? (string) $hotelRooms : null,
                        'preferred_airline' => null,
                        'preferred_hotel' => !empty($data['preferred_hotel']) ? trim($data['preferred_hotel']) : null,
                        'service_type' => 'hotel',
                    ];
                }
            }

            if (!empty($normalizedPassengers)) {
                // Calculate aggregate dates and ticket plans across Flight / Transport passengers
                $departureDates = collect($normalizedPassengers)->pluck('departure_date')->filter();
                $returnDates = collect($normalizedPassengers)->where('ticket_booking_plan', 'pp')->pluck('return_date')->filter();
                $plans = collect($normalizedPassengers)->pluck('ticket_booking_plan')->unique();

                $aggregatePlan = $plans->count() > 1 ? 'mixed' : ($plans->first() ?? 'pp');
                $minDeparture = $departureDates->min() ?: ($data['departure_date'] ?? now()->toDateString());
                $maxReturn = $returnDates->max() ?: ($aggregatePlan === 'one_way' ? null : ($data['return_date'] ?? null));

                $firstPassenger = $normalizedPassengers[0] ?? null;
                $firstOrigin = $firstPassenger['origin'] ?? ($data['origin'] ?? '-');
                $firstDestination = $firstPassenger['destination'] ?? ($data['destination'] ?? '-');
                $firstDepWindow = $firstPassenger['departure_time_window'] ?? null;
                $firstRetWindow = $firstPassenger['return_time_window'] ?? null;
            } else {
                // Hotel-only request tanpa data penerbangan / transport
                $aggregatePlan = 'hotel';
                $firstGuest = $normalizedHotelGuests[0] ?? null;
                $minDeparture = $firstGuest['departure_date'] ?? ($data['hotel_check_in'] ?? ($data['departure_date'] ?? now()->toDateString()));
                $maxReturn = $firstGuest['return_date'] ?? ($data['hotel_check_out'] ?? ($data['return_date'] ?? null));
                $firstOrigin = null;
                $firstDestination = $firstGuest['destination'] ?? ($data['hotel_city'] ?? ($data['destination'] ?? null));
                $firstDepWindow = null;
                $firstRetWindow = $firstGuest['return_time_window'] ?? (isset($data['hotel_rooms']) ? (string) $data['hotel_rooms'] : null);
            }

            $travelRequest = TravelRequest::create([
                'request_number' => TravelRequest::generateRequestNumber(),
                'source_type' => 'project',
                'spd_id' => null,
                'project_id' => $data['project_id'] ?? null,
                'travel_category' => $data['travel_category'] ?? 'domestic',
                'status' => 'pending',
                'request_date' => $data['request_date'] ?? now()->toDateString(),
                'departure_date' => $minDeparture,
                'departure_time_window' => $firstDepWindow,
                'return_date' => $maxReturn,
                'return_time_window' => $firstRetWindow,
                'ticket_booking_plan' => $aggregatePlan,
                'origin' => $firstOrigin,
                'destination' => $firstDestination,
                'preferred_airline' => !empty($data['preferred_airline']) ? trim($data['preferred_airline']) : null,
                'preferred_hotel' => !empty($data['preferred_hotel']) ? trim($data['preferred_hotel']) : null,
                'need_flight' => $needFlight,
                'need_hotel' => $needHotel,
                'need_local_transport' => $needLocalTransport,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            foreach ($normalizedPassengers as $np) {
                TravelRequestPassenger::create([
                    'travel_request_id' => $travelRequest->id,
                    'employee_id' => $np['employee_id'] ?? null,
                    'project_id' => $data['project_id'] ?? null,
                    'passenger_name' => $np['passenger_name'],
                    'id_card_type' => $np['id_card_type'],
                    'id_card_number' => $np['id_card_number'],
                    'phone_number' => $np['phone_number'],
                    'gender' => $np['gender'],
                    'place_of_birth' => $np['place_of_birth'] ?? null,
                    'date_of_birth' => $np['date_of_birth'] ?? null,
                    'specific_needs' => $np['specific_needs'],
                    'travel_purpose' => $np['travel_purpose'] ?? null,
                    'return_travel_purpose' => null,
                    'origin' => $np['origin'],
                    'destination' => $np['destination'],
                    'ticket_booking_plan' => $np['ticket_booking_plan'],
                    'departure_date' => $np['departure_date'],
                    'departure_time_window' => $np['departure_time_window'],
                    'return_date' => $np['return_date'],
                    'return_time_window' => $np['return_time_window'],
                    'preferred_airline' => $np['preferred_airline'] ?? (!empty($data['preferred_airline']) ? trim($data['preferred_airline']) : null),
                    'preferred_hotel' => null,
                ]);
            }

            foreach ($normalizedHotelGuests as $nhg) {
                TravelRequestPassenger::create([
                    'travel_request_id' => $travelRequest->id,
                    'employee_id' => $nhg['employee_id'] ?? null,
                    'project_id' => $data['project_id'] ?? null,
                    'passenger_name' => $nhg['passenger_name'],
                    'id_card_type' => $nhg['id_card_type'],
                    'id_card_number' => $nhg['id_card_number'],
                    'phone_number' => $nhg['phone_number'],
                    'gender' => $nhg['gender'],
                    'place_of_birth' => $nhg['place_of_birth'] ?? null,
                    'date_of_birth' => $nhg['date_of_birth'] ?? null,
                    'specific_needs' => $nhg['specific_needs'],
                    'travel_purpose' => $nhg['travel_purpose'] ?? null,
                    'return_travel_purpose' => null,
                    'origin' => null,
                    'destination' => $nhg['destination'],
                    'ticket_booking_plan' => 'hotel',
                    'departure_date' => $nhg['departure_date'],
                    'departure_time_window' => null,
                    'return_date' => $nhg['return_date'],
                    'return_time_window' => $nhg['return_time_window'],
                    'preferred_airline' => null,
                    'preferred_hotel' => $nhg['preferred_hotel'] ?? (!empty($data['preferred_hotel']) ? trim($data['preferred_hotel']) : null),
                ]);
            }

            Log::info("Created Project Travel Request #{$travelRequest->request_number} with " . count($normalizedPassengers) . " transport passenger(s) and " . count($normalizedHotelGuests) . " hotel guest(s)");

            return $travelRequest;
        });
    }

    /**
     * Safely synchronize passenger identity and details from employee relation for SPD travel requests.
     * Only updates identity if passenger id_card_number is currently empty/null.
     * Preserves manual identity if already present. Never uses Employee Number as fallback.
     */
    public function syncPassengersForRequest(TravelRequest $travelRequest): void
    {
        if ($travelRequest->source_type !== 'spd') {
            return;
        }

        $spds = $travelRequest->spds()->with('employee')->get();
        if ($spds->isEmpty() && $travelRequest->spd) {
            $spds = collect([$travelRequest->spd->loadMissing('employee')]);
        }

        if ($spds->isEmpty()) {
            return;
        }

        $needsFlight = $spds->contains(fn ($s) => $s->transportation === 'plane');
        $needsHotel = $spds->contains(fn ($s) => !empty($s->preferred_hotel));

        if ($travelRequest->need_flight !== $needsFlight || $travelRequest->need_hotel !== $needsHotel) {
            $travelRequest->update([
                'need_flight' => $needsFlight,
                'need_hotel' => $needsHotel,
            ]);
        }

        foreach ($spds as $spd) {
            $this->syncPassengerFromEmployee($travelRequest, $spd);
        }
    }

    /**
     * Map and sync passenger strictly from Employee relation for SPD Travel Request.
     * Separates Flight Passenger and Hotel Guest when both services are needed, matching Project Travel structure.
     */
    public function syncPassengerFromEmployee(TravelRequest $travelRequest, Spd $spd): TravelRequestPassenger
    {
        $employee = $spd->employee;
        $rawNikKtp = trim((string) ($employee?->nik_ktp ?? ''));
        $rawGender = strtolower(trim((string) ($employee?->gender ?? '')));
        $gender = in_array($rawGender, ['male', 'female'], true) ? $rawGender : null;
        $phone = trim((string) ($employee?->phone_number ?? ''));

        // Take NIK KTP strictly from employees.nik_ktp. Never fallback to employees.nik (Employee Number).
        $idCardNumber = $rawNikKtp !== '' ? $rawNikKtp : null;

        $normalizedPlan = strtolower(trim((string) ($spd->ticket_booking_plan ?? '')));
        $ticketPlan = ($normalizedPlan === 'one_way') ? 'one_way' : 'pp';

        $spdTravelPurpose = match ($normalizedPlan) {
            'pp', 'one_way' => PassengerTravelPurpose::VISIT_ON->value,
            default => null,
        };
        $spdReturnTravelPurpose = match ($normalizedPlan) {
            'pp' => PassengerTravelPurpose::VISIT_OFF->value,
            'one_way' => null,
            default => null,
        };

        $needsFlight = ($spd->transportation === 'plane');
        $needsHotel = !empty($spd->preferred_hotel);

        $basePassengerData = [
            'spd_id' => $spd->id,
            'employee_id' => $spd->employee_id,
            'project_id' => $spd->project_id,
            'passenger_name' => trim((string) ($employee?->full_name ?? '')) ?: 'Traveler',
            'id_card_type' => 'ktp',
            'id_card_number' => $idCardNumber,
            'phone_number' => $phone !== '' ? $phone : null,
            'gender' => $gender,
        ];

        $primaryResult = null;

        // 1. FLIGHT PASSENGER (when needs flight, or fallback when neither flight nor hotel is requested)
        if ($needsFlight || (!$needsHotel && $spd->transportation !== 'plane')) {
            $flightData = array_merge($basePassengerData, [
                'specific_needs' => null,
                'travel_purpose' => $spdTravelPurpose,
                'return_travel_purpose' => $spdReturnTravelPurpose,
                'origin' => $spd->from,
                'destination' => $spd->destination,
                'departure_date' => $spd->date_departure,
                'departure_time_window' => null,
                'return_date' => $ticketPlan === 'one_way' ? null : $spd->date_return,
                'return_time_window' => null,
                'ticket_booking_plan' => $ticketPlan,
                'preferred_airline' => $spd->preferred_airline ?: ($spd->transportation !== 'plane' ? "[{$spd->transportation}]" : null),
                'preferred_hotel' => null,
            ]);

            $flightPassenger = $travelRequest->passengers()
                ->where('ticket_booking_plan', '!=', 'hotel')
                ->where(function ($q) use ($spd) {
                    $q->where('spd_id', $spd->id)
                        ->orWhere(function ($sq) use ($spd) {
                            $sq->whereNull('spd_id')->where('employee_id', $spd->employee_id);
                        });
                })
                ->first();

            if ($flightPassenger) {
                if (!empty($flightPassenger->id_card_number)) {
                    unset($flightData['id_card_number'], $flightData['id_card_type']);
                }
                if ($phone === '' && !empty($flightPassenger->phone_number)) {
                    unset($flightData['phone_number']);
                }
                if ($gender === null && !empty($flightPassenger->gender)) {
                    unset($flightData['gender']);
                }

                $flightPassenger->update($flightData);
                $primaryResult = $flightPassenger;
            } else {
                $primaryResult = $travelRequest->passengers()->create($flightData);
            }
        } else {
            // Flight not needed: remove any flight passenger for this SPD
            $travelRequest->passengers()
                ->where('ticket_booking_plan', '!=', 'hotel')
                ->where('spd_id', $spd->id)
                ->delete();
        }

        // 2. HOTEL GUEST (when needs hotel)
        if ($needsHotel) {
            $hotelData = array_merge($basePassengerData, [
                'specific_needs' => $spd->note ?: null,
                'travel_purpose' => $spdTravelPurpose,
                'return_travel_purpose' => null,
                'origin' => null,
                'destination' => $spd->destination,
                'departure_date' => $spd->date_departure,
                'departure_time_window' => null,
                'return_date' => $spd->date_return,
                'return_time_window' => '1',
                'ticket_booking_plan' => 'hotel',
                'preferred_airline' => null,
                'preferred_hotel' => $spd->preferred_hotel,
            ]);

            $hotelGuest = $travelRequest->passengers()
                ->where('ticket_booking_plan', 'hotel')
                ->where(function ($q) use ($spd) {
                    $q->where('spd_id', $spd->id)
                        ->orWhere(function ($sq) use ($spd) {
                            $sq->whereNull('spd_id')->where('employee_id', $spd->employee_id);
                        });
                })
                ->first();

            if ($hotelGuest) {
                if (!empty($hotelGuest->id_card_number)) {
                    unset($hotelData['id_card_number'], $hotelData['id_card_type']);
                }
                if ($phone === '' && !empty($hotelGuest->phone_number)) {
                    unset($hotelData['phone_number']);
                }
                if ($gender === null && !empty($hotelGuest->gender)) {
                    unset($hotelData['gender']);
                }

                $hotelGuest->update($hotelData);
                if (!$primaryResult) {
                    $primaryResult = $hotelGuest;
                }
            } else {
                $newHotelGuest = $travelRequest->passengers()->create($hotelData);
                if (!$primaryResult) {
                    $primaryResult = $newHotelGuest;
                }
            }
        } else {
            // Hotel not needed: remove any hotel passenger for this SPD
            $travelRequest->passengers()
                ->where('ticket_booking_plan', 'hotel')
                ->where('spd_id', $spd->id)
                ->delete();
        }

        return $primaryResult ?? $travelRequest->passengers()->first();
    }

    /**
     * Safely delete a Travel Request with downstream data protection.
     *
     * @return array{success: bool, message: string}
     */
    public function deleteTravelRequest(TravelRequest $travelRequest, \App\Models\User $user): array
    {
        // 1. Status Check: Hanya status 'pending' yang boleh dihapus
        if ($travelRequest->status !== 'pending') {
            $formattedStatus = strtoupper(str_replace('_', ' ', $travelRequest->status));
            return [
                'success' => false,
                'message' => "Permintaan perjalanan {$travelRequest->request_number} tidak dapat dihapus karena berstatus {$formattedStatus}. Hanya permintaan berstatus PENDING yang dapat dihapus.",
            ];
        }

        // 2. Downstream Data Protection Check
        $hasTravelOrders = $travelRequest->travelOrders()->exists();
        $hasBookings = $travelRequest->bookings()->exists();
        $hasInquiries = $travelRequest->inquiries()->exists();

        if ($hasTravelOrders || $hasBookings || $hasInquiries) {
            $downstream = [];
            if ($hasTravelOrders) {
                $downstream[] = 'Travel Order';
            }
            if ($hasBookings) {
                $downstream[] = 'Booking';
            }
            if ($hasInquiries) {
                $downstream[] = 'Vendor Inquiry';
            }
            $typesStr = implode(', ', $downstream);

            return [
                'success' => false,
                'message' => "Permintaan perjalanan {$travelRequest->request_number} tidak dapat dihapus karena sudah memiliki transaksi downstream ({$typesStr}). Harap gunakan fitur Pembatalan (Cancel) agar dokumen dan riwayat korespondensi vendor tetap terlindungi.",
            ];
        }

        // 2. Perform safe atomic deletion
        return DB::transaction(function () use ($travelRequest, $user) {
            $isSpd = $travelRequest->source_type === 'spd';
            $requestNumber = $travelRequest->request_number;

            if ($isSpd) {
                // Detach all pivot SPDs
                $travelRequest->spds()->detach();
                // Clear direct pointer to SPD
                $travelRequest->update(['spd_id' => null]);
            }

            // Delete associated passengers
            $travelRequest->passengers()->delete();

            // Force delete the travel request
            $travelRequest->forceDelete();

            Log::info("Deleted Travel Request #{$requestNumber} ({$travelRequest->source_type}) by User #{$user->id} ({$user->username})");

            $message = $isSpd
                ? "Permintaan perjalanan {$requestNumber} berhasil dihapus. SPD terkait kini telah dikembalikan dan tersedia kembali pada antrean SPD Available."
                : "Permintaan perjalanan {$requestNumber} berhasil dihapus.";

            return [
                'success' => true,
                'message' => $message,
            ];
        });
    }
}
