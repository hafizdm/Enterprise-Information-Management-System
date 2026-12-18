<?php

namespace App\Services\Travel;

use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCreditLimit;
use App\Models\Travel\VendorCreditLimitHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VendorCreditLimitService
{
    /**
     * Get active Credit Limit configuration for a vendor.
     */
    public function getCreditLimit(Vendor|int $vendor): ?VendorCreditLimit
    {
        $vendorId = $vendor instanceof Vendor ? $vendor->id : $vendor;
        return VendorCreditLimit::where('vendor_id', $vendorId)->first();
    }

    /**
     * Calculate Reserved Credit for a vendor based on confirmed, unbilled booking services.
     * Reserved Credit = SUM(travel_booking_services.actual_cost) for active services
     * belonging to confirmed bookings that have NOT entered a non-cancelled RFP.
     */
    public function getReservedCredit(Vendor|int $vendor): float
    {
        $vendorId = $vendor instanceof Vendor ? $vendor->id : $vendor;

        $sum = TravelBookingService::query()
            ->whereHas('booking', function ($q) use ($vendorId) {
                $q->where('vendor_id', $vendorId)
                    ->whereIn('status', ['confirmed', 'partially_issued', 'ticket_issued', 'verified', 'completed'])
                    ->where('status', '!=', 'cancelled');
            })
            ->where('status', '!=', 'cancelled')
            ->whereDoesntHave('travelOrder', function ($orderQuery) {
                $orderQuery->where(function ($q) {
                    $q->where(function ($sub) {
                        $sub->whereNotNull('travel_rfp_id')
                            ->whereHas('rfp', function ($rfp) {
                                $rfp->where('status', '!=', 'cancelled');
                            });
                    })
                    ->orWhereHas('rfpOrder', function ($rfpOrder) {
                        $rfpOrder->whereHas('rfp', function ($rfp) {
                            $rfp->where('status', '!=', 'cancelled');
                        });
                    });
                });
            })
            ->sum('actual_cost');

        return round((float) $sum, 2);
    }

    /**
     * Calculate Reserved Credit already held by a specific set of Travel Orders
     * belonging to active/confirmed bookings that have not yet entered a non-cancelled RFP.
     *
     * @param  array<int|string>  $orderIds
     */
    public function getReservedCreditForOrderIds(Vendor|int $vendor, array $orderIds): float
    {
        $vendorId = $vendor instanceof Vendor ? $vendor->id : $vendor;
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $orderIds), fn (int $id): bool => $id > 0)));
        if (empty($cleanIds)) {
            return 0.00;
        }

        $sum = TravelBookingService::query()
            ->whereHas('booking', function ($q) use ($vendorId) {
                $q->where('vendor_id', $vendorId)
                    ->whereIn('status', ['confirmed', 'partially_issued', 'ticket_issued', 'verified', 'completed'])
                    ->where('status', '!=', 'cancelled');
            })
            ->where('status', '!=', 'cancelled')
            ->whereHas('travelOrder', function ($orderQuery) use ($cleanIds) {
                $orderQuery->whereIn('id', $cleanIds)
                    ->where(function ($q) {
                        $q->whereNull('travel_rfp_id')
                            ->orWhereHas('rfp', function ($rfp) {
                                $rfp->where('status', 'cancelled');
                            });
                    })
                    ->whereDoesntHave('rfpOrder', function ($rfpOrder) {
                        $rfpOrder->whereHas('rfp', function ($rfp) {
                            $rfp->where('status', '!=', 'cancelled');
                        });
                    });
            })
            ->sum('actual_cost');

        return round((float) $sum, 2);
    }

    /**
     * Calculate Used Credit for a vendor based on UNPAID RFPs.
     * Used Credit = SUM(travel_rfps.total_dpp WHERE vendor_id = X AND status = 'unpaid')
     */
    public function getUsedCredit(Vendor|int $vendor): float
    {
        return $this->calculateUsedCredit($vendor);
    }

    /**
     * Calculate Used Credit for a vendor based on UNPAID RFPs.
     * Used Credit = SUM(travel_rfps.total_dpp WHERE vendor_id = X AND status = 'unpaid')
     */
    public function calculateUsedCredit(Vendor|int $vendor): float
    {
        $vendorId = $vendor instanceof Vendor ? $vendor->id : $vendor;

        $sum = TravelRfp::where('vendor_id', $vendorId)
            ->where('status', 'unpaid')
            ->sum('total_dpp');

        return round((float) $sum, 2);
    }

    /**
     * Calculate Available Credit for a vendor.
     * Returns null if vendor has no Credit Limit configured.
     * Available Credit = max(0, Credit Limit - Reserved Credit - Used Credit)
     */
    public function calculateAvailableCredit(Vendor|int $vendor, bool $includeReserved = true): ?float
    {
        $limitRecord = $this->getCreditLimit($vendor);
        if (!$limitRecord) {
            return null;
        }

        $limitAmount = (float) $limitRecord->credit_limit;
        $reservedCredit = $includeReserved ? $this->getReservedCredit($vendor) : 0.00;
        $usedCredit = $this->calculateUsedCredit($vendor);

        return max(0.00, round($limitAmount - $reservedCredit - $usedCredit, 2));
    }

    /**
     * Get complete Credit Limit summary for UI display.
     *
     * @return array{
     *     has_limit: bool,
     *     credit_limit: float,
     *     reserved_credit: float,
     *     used_credit: float,
     *     available_credit: float,
     *     effective_date: ?string,
     *     notes: ?string,
     *     usage_percentage: float
     * }
     */
    public function getCreditSummary(Vendor|int $vendor): array
    {
        $limitRecord = $this->getCreditLimit($vendor);
        $reservedCredit = $this->getReservedCredit($vendor);
        $usedCredit = $this->calculateUsedCredit($vendor);

        if (!$limitRecord) {
            return [
                'has_limit' => false,
                'credit_limit' => 0.00,
                'reserved_credit' => $reservedCredit,
                'used_credit' => $usedCredit,
                'available_credit' => 0.00,
                'effective_date' => null,
                'notes' => null,
                'usage_percentage' => 0.00,
            ];
        }

        $limitAmount = (float) $limitRecord->credit_limit;
        $available = max(0.00, round($limitAmount - $reservedCredit - $usedCredit, 2));
        $totalCommitted = $reservedCredit + $usedCredit;
        $percentage = $limitAmount > 0 ? round(($totalCommitted / $limitAmount) * 100, 1) : 0.00;

        return [
            'has_limit' => true,
            'credit_limit' => $limitAmount,
            'reserved_credit' => $reservedCredit,
            'used_credit' => $usedCredit,
            'available_credit' => $available,
            'effective_date' => $limitRecord->effective_date?->format('d/m/Y'),
            'notes' => $limitRecord->notes,
            'usage_percentage' => min($percentage, 100.00),
        ];
    }

    /**
     * Validate whether a requested transaction amount can be accommodated by the vendor's Available Credit.
     * Throws ValidationException if vendor's Available Credit is 0 or if requiredAmount > available_credit.
     *
     * @throws ValidationException
     */
    public function validateCreditAvailability(Vendor $vendor, float $requiredAmount, string $context = 'booking'): array
    {
        $limitRecord = $this->getCreditLimit($vendor);

        // If vendor has no Credit Limit configured, allow selection for backward compatibility with unmanaged/cash vendors
        if (!$limitRecord) {
            return [
                'has_limit' => false,
                'vendor_id' => $vendor->id,
                'credit_limit' => 0.00,
                'reserved_credit' => $this->getReservedCredit($vendor),
                'used_credit' => $this->getUsedCredit($vendor),
                'available_credit' => 0.00,
                'required_amount' => $requiredAmount,
                'remaining_after_selection' => 0.00,
            ];
        }

        $summary = $this->getCreditSummary($vendor);
        $availableCredit = (float) $summary['available_credit'];

        // HARD BLOCK if Available Credit is 0 or Required Amount > Available Credit
        if ($availableCredit <= 0.00 || $requiredAmount > $availableCredit) {
            $shortage = round(max(0.00, $requiredAmount - $availableCredit), 2);
            $actionLabel = match ($context) {
                'quotation' => 'Pemilihan kuotasi',
                'manual_booking' => 'Pencatatan pemesanan manual',
                'price_adjustment', 'booking_update' => 'Perubahan harga booking',
                default => 'Pencatatan pemesanan',
            };
            $errorField = $context === 'quotation' ? 'quotation_package_id' : 'credit_limit';

            $message = match ($context) {
                'price_adjustment', 'booking_update' => "Perubahan harga tidak dapat disimpan karena kenaikan biaya sebesar Rp " . number_format($requiredAmount, 0, ',', '.') . " melebihi sisa Available Credit rekanan vendor {$vendor->name} (Rp " . number_format($availableCredit, 0, ',', '.') . "). Kekurangan plafon: Rp " . number_format($shortage, 0, ',', '.') . ". Silakan hubungi GA HO atau System Administrator.",
                default => "Credit Limit Tidak Mencukupi. {$actionLabel} sebesar Rp " . number_format($requiredAmount, 0, ',', '.') . " melebihi sisa Available Credit rekanan vendor {$vendor->name} (Rp " . number_format($availableCredit, 0, ',', '.') . "). Kekurangan plafon: Rp " . number_format($shortage, 0, ',', '.') . ". Silakan hubungi GA HO atau System Administrator.",
            };

            throw ValidationException::withMessages([
                $errorField => [$message],
            ]);
        }

        return [
            'has_limit' => true,
            'vendor_id' => $vendor->id,
            'credit_limit' => $summary['credit_limit'],
            'reserved_credit' => $summary['reserved_credit'],
            'used_credit' => $summary['used_credit'],
            'available_credit' => $availableCredit,
            'required_amount' => $requiredAmount,
            'remaining_after_selection' => round($availableCredit - $requiredAmount, 2),
        ];
    }

    /**
     * Validate whether a quotation selection amount can be accommodated by the vendor's Available Credit.
     * Backwards-compatible wrapper around validateCreditAvailability().
     *
     * @throws ValidationException
     */
    public function validateQuotationCreditLimit(Vendor $vendor, float $requiredAmount): array
    {
        return $this->validateCreditAvailability($vendor, $requiredAmount, 'quotation');
    }

    /**
     * Set or update Credit Limit for a vendor atomically with history audit trail.
     *
     * @throws ValidationException
     */
    public function setCreditLimit(
        Vendor $vendor,
        float $newLimit,
        string $effectiveDate,
        string $reason,
        ?string $notes,
        User $user
    ): VendorCreditLimit {
        if ($newLimit < 0) {
            throw ValidationException::withMessages([
                'credit_limit' => ['Plafon kredit tidak boleh bernilai negatif.'],
            ]);
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => ['Alasan penetapan/perubahan credit limit wajib diisi.'],
            ]);
        }

        return DB::transaction(function () use ($vendor, $newLimit, $effectiveDate, $reason, $notes, $user) {
            // Lock vendor record to serialize credit limit updates
            $lockedVendor = Vendor::where('id', $vendor->id)->lockForUpdate()->firstOrFail();

            // Check current used credit against requested lower limit
            $usedCredit = $this->calculateUsedCredit($lockedVendor);
            if ($newLimit < $usedCredit) {
                throw ValidationException::withMessages([
                    'credit_limit' => [
                        "Plafon kredit baru (Rp " . number_format($newLimit, 0, ',', '.') . ") tidak boleh lebih rendah dari Used Credit yang sedang berjalan (Rp " . number_format($usedCredit, 0, ',', '.') . "). Selesaikan atau bayar tagihan UNPAID terlebih dahulu sebelum menurunkan plafon kredit."
                    ],
                ]);
            }

            $currentLimitRecord = $lockedVendor->creditLimit()->first();
            $previousLimit = $currentLimitRecord ? (float) $currentLimitRecord->credit_limit : 0.00;

            $creditLimit = $lockedVendor->creditLimit()->updateOrCreate(
                ['vendor_id' => $lockedVendor->id],
                [
                    'credit_limit' => $newLimit,
                    'effective_date' => $effectiveDate,
                    'notes' => $notes,
                    'updated_by' => $user->id,
                ]
            );

            VendorCreditLimitHistory::create([
                'vendor_id' => $lockedVendor->id,
                'previous_limit' => $previousLimit,
                'new_limit' => $newLimit,
                'effective_date' => $effectiveDate,
                'reason' => trim($reason),
                'changed_by' => $user->id,
            ]);

            app(\App\Services\Notification\ThresholdEpisodeService::class)
                ->evaluateVendorCreditLimitAfterCommit((int) $lockedVendor->id, (int) $user->id);

            return $creditLimit;
        });
    }

    /**
     * Validate credit limit eligibility for an RFP creation attempt.
     * Must be called inside the RFP creation transaction with vendor locked.
     *
     * @param  array<int|string>  $selectedOrderIds
     * @throws ValidationException
     */
    public function validateRfpCreditLimit(Vendor $vendor, float $requestedCredit, array $selectedOrderIds = []): array
    {
        $limitRecord = $this->getCreditLimit($vendor);

        // 1. Policy: Vendor without Credit Limit is NOT allowed to create RFPs
        if (!$limitRecord) {
            throw ValidationException::withMessages([
                'vendor_id' => [
                    "Pembuatan RFP tidak dapat dilanjutkan karena rekanan vendor {$vendor->name} belum memiliki Credit Limit yang ditetapkan oleh Finance. Hubungi Finance untuk menetapkan plafon kredit terlebih dahulu."
                ],
            ]);
        }

        $creditLimit = (float) $limitRecord->credit_limit;
        $usedCredit = $this->calculateUsedCredit($vendor);
        $totalReserved = $this->getReservedCredit($vendor);
        $selectedReserved = !empty($selectedOrderIds)
            ? $this->getReservedCreditForOrderIds($vendor, $selectedOrderIds)
            : 0.00;
        $remainingReserved = max(0.00, round($totalReserved - $selectedReserved, 2));
        $availableCredit = max(0.00, round($creditLimit - $usedCredit - $remainingReserved, 2));

        // 2. Policy: HARD BLOCK if Requested Credit > Available for RFP
        if ($requestedCredit > $availableCredit) {
            $shortage = round($requestedCredit - $availableCredit, 2);
            throw ValidationException::withMessages([
                'travel_order_ids' => [
                    "RFP tidak dapat dibuat karena DPP Aktual sebesar Rp " . number_format($requestedCredit, 0, ',', '.') . " melebihi Available Credit vendor sebesar Rp " . number_format($availableCredit, 0, ',', '.') . ". Kekurangan plafon: Rp " . number_format($shortage, 0, ',', '.') . "."
                ],
            ]);
        }

        return [
            'credit_limit' => $creditLimit,
            'used_credit' => $usedCredit,
            'total_reserved_credit' => $totalReserved,
            'selected_reserved_credit' => $selectedReserved,
            'remaining_reserved_credit' => $remainingReserved,
            'available_credit' => $availableCredit,
            'requested_credit' => $requestedCredit,
            'remaining_after_rfp' => round($availableCredit - $requestedCredit, 2),
        ];
    }
}

