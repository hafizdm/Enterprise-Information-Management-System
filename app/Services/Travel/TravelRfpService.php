<?php

namespace App\Services\Travel;

use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\TravelRfpOrder;
use App\Models\Travel\TravelRfpStatusHistory;
use App\Models\Travel\Vendor;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TravelRfpService
{
    public function __construct(
        protected TravelTaxConfigService $taxConfigService,
        protected ?VendorCreditLimitService $creditLimitService = null
    ) {
        $this->creditLimitService = $creditLimitService ?? app(VendorCreditLimitService::class);
    }

    /**
     * Create an RFP atomically with multi-order and single-vendor validation.
     *
     * @param array{
     *     rfp_number: string,
     *     vendor_id: int|string,
     *     invoice_number: string,
     *     travel_order_ids: array<int|string>,
     *     notes?: ?string
     * } $data
     * @param UploadedFile|null $invoiceFile
     * @param User $creator
     * @return TravelRfp
     * @throws ValidationException
     */
    public function createRfp(array $data, ?UploadedFile $invoiceFile, User $creator): TravelRfp
    {
        $orderIds = array_values(array_unique(array_filter((array) ($data['travel_order_ids'] ?? []))));
        if (empty($orderIds)) {
            throw ValidationException::withMessages([
                'travel_order_ids' => ['Pilih minimal satu Travel Order untuk membuat RFP.'],
            ]);
        }

        $vendorId = (int) $data['vendor_id'];

        return DB::transaction(function () use ($data, $orderIds, $vendorId, $invoiceFile, $creator) {
            // Concurrency Lock: Lock vendor row to serialize RFP creation and credit limit checks for the same vendor
            $vendor = Vendor::where('id', $vendorId)
                ->lockForUpdate()
                ->firstOrFail();

            // Lock the selected travel orders for update to prevent concurrent assignment
            $orders = TravelOrder::whereIn('id', $orderIds)
                ->lockForUpdate()
                ->get();

            if ($orders->count() !== count($orderIds)) {
                throw ValidationException::withMessages([
                    'travel_order_ids' => ['Beberapa Travel Order yang dipilih tidak ditemukan pada sistem.'],
                ]);
            }

            // 1. Single Vendor Rule: Semua Travel Order wajib berasal dari vendor yang sama
            foreach ($orders as $order) {
                if ((int) $order->vendor_id !== $vendorId) {
                    throw ValidationException::withMessages([
                        'travel_order_ids' => ["Travel Order {$order->order_number} berasal dari vendor yang berbeda. Satu RFP hanya boleh memuat Travel Order dari satu rekanan vendor yang sama."],
                    ]);
                }
            }

            // 2. Uniqueness Rule: Travel Order tidak boleh sudah tergabung dalam RFP aktif
            foreach ($orders as $order) {
                if ($order->travel_rfp_id !== null) {
                    throw ValidationException::withMessages([
                        'travel_order_ids' => ["Travel Order {$order->order_number} sudah tergabung dalam RFP aktif lain (#{$order->rfp_number})."],
                    ]);
                }
            }

            // 3. Status Rule: Travel Order tidak boleh berstatus cancelled
            foreach ($orders as $order) {
                if ($order->status === 'cancelled') {
                    throw ValidationException::withMessages([
                        'travel_order_ids' => ["Travel Order {$order->order_number} telah dibatalkan dan tidak dapat dimasukkan ke dalam RFP."],
                    ]);
                }
            }

            // 4. Resolve & Validate Actual Invoice DPP per Travel Order
            $dppInputMap = (array) ($data['dpp_amounts'] ?? []);
            $totalDpp = 0.00;
            $orderDppMap = [];

            foreach ($orders as $order) {
                $hasCustomDpp = array_key_exists($order->id, $dppInputMap)
                    && $dppInputMap[$order->id] !== null
                    && $dppInputMap[$order->id] !== '';

                $rawDpp = $hasCustomDpp ? $dppInputMap[$order->id] : $order->amount;

                if (is_string($rawDpp)) {
                    $rawDpp = trim(str_replace(['Rp', ' '], '', $rawDpp));
                    if (preg_match('/^\d{1,3}(\.\d{3})+$/', $rawDpp)) {
                        $rawDpp = str_replace('.', '', $rawDpp);
                    } elseif (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $rawDpp)) {
                        $rawDpp = str_replace('.', '', $rawDpp);
                        $rawDpp = str_replace(',', '.', $rawDpp);
                    }
                }

                if (!is_numeric($rawDpp) || (float) $rawDpp < 0) {
                    throw ValidationException::withMessages([
                        'dpp_amounts' => ["Nominal DPP untuk Travel Order {$order->order_number} tidak valid atau bernilai negatif."],
                    ]);
                }

                $actualDpp = round((float) $rawDpp, 2);
                $orderDppMap[$order->id] = $actualDpp;
                $totalDpp = round($totalDpp + $actualDpp, 2);
            }

            // 5. Vendor Credit Limit Validation (Hard Block & Zero Limit Protection)
            $this->creditLimitService->validateRfpCreditLimit($vendor, $totalDpp, $orders->pluck('id')->all());

            // 6. Calculate VAT & Total Expenses based on Finance Configuration & Actual Total DPP
            $taxCalc = $this->taxConfigService->calculateVat($totalDpp);

            // 7. Handle optional invoice file upload
            $filePath = null;
            $fileName = null;
            if ($invoiceFile) {
                $filePath = $invoiceFile->store('travel/invoices', 'local');
                $fileName = $invoiceFile->getClientOriginalName();
            }

            // 8. Create TravelRfp Header
            $rfp = TravelRfp::create([
                'rfp_number' => trim($data['rfp_number']),
                'rfp_date' => now()->toDateString(),
                'due_date' => !empty($data['due_date']) ? $data['due_date'] : null,
                'vendor_id' => $vendorId,
                'invoice_number' => trim($data['invoice_number']),
                'invoice_file_path' => $filePath,
                'invoice_file_name' => $fileName,
                'total_dpp' => $taxCalc['total_dpp'],
                'vat_rate' => $taxCalc['vat_rate'],
                'vat_amount' => $taxCalc['vat_amount'],
                'total_expenses' => $taxCalc['total_expenses'],
                'tax_config_snapshot' => $taxCalc['tax_config_snapshot'],
                'status' => 'unpaid',
                'notes' => $data['notes'] ?? null,
                'created_by' => $creator->id,
            ]);

            // 9. Attach Travel Orders via Pivot (with Actual DPP) & Update Pointer (preserve original travel_orders.amount)
            foreach ($orders as $order) {
                $actualDpp = $orderDppMap[$order->id];

                TravelRfpOrder::create([
                    'travel_rfp_id' => $rfp->id,
                    'travel_order_id' => $order->id,
                    'dpp_amount' => number_format($actualDpp, 2, '.', ''),
                ]);

                $order->update([
                    'travel_rfp_id' => $rfp->id,
                    'rfp_number' => $rfp->rfp_number,
                    'invoice_number' => $rfp->invoice_number,
                    'invoice_file_path' => $filePath ?: $order->invoice_file_path,
                    'invoice_file_name' => $fileName ?: $order->invoice_file_name,
                ]);
            }

            app(\App\Services\Notification\ThresholdEpisodeService::class)
                ->evaluateVendorCreditLimitAfterCommit($vendorId, (int) $creator->id);

            return $rfp;
        });
    }

    /**
     * Upload or update invoice document for an existing RFP.
     */
    public function uploadInvoice(
        TravelRfp $rfp,
        UploadedFile $file,
        ?string $invoiceNumber,
        User $user,
        ?string $dueDate = null,
        bool $shouldUpdateDueDate = false
    ): TravelRfp {
        return DB::transaction(function () use ($rfp, $file, $invoiceNumber, $dueDate, $shouldUpdateDueDate) {
            // Delete old file if exists
            if ($rfp->invoice_file_path && Storage::disk('local')->exists($rfp->invoice_file_path)) {
                Storage::disk('local')->delete($rfp->invoice_file_path);
            }

            $storedPath = $file->store('travel/invoices', 'local');
            $fileName = $file->getClientOriginalName();

            $updateData = [
                'invoice_file_path' => $storedPath,
                'invoice_file_name' => $fileName,
            ];

            if ($invoiceNumber && trim($invoiceNumber) !== '') {
                $updateData['invoice_number'] = trim($invoiceNumber);
            }

            if ($shouldUpdateDueDate && $rfp->status === 'unpaid') {
                $updateData['due_date'] = !empty($dueDate) ? $dueDate : null;
            }

            $rfp->update($updateData);

            // Sync to associated travel orders
            TravelOrder::where('travel_rfp_id', $rfp->id)->update([
                'invoice_number' => $rfp->invoice_number,
                'invoice_file_path' => $storedPath,
                'invoice_file_name' => $fileName,
            ]);

            return $rfp;
        });
    }

    /**
     * Mark an RFP as paid by Finance atomically.
     *
     * @param TravelRfp $rfp
     * @param User $user
     * @param string|null $notes
     * @return TravelRfp
     * @throws ValidationException
     */
    public function markAsPaid(TravelRfp $rfp, User $user, ?string $notes = null): TravelRfp
    {
        return DB::transaction(function () use ($rfp, $user, $notes) {
            // Lock row for update to prevent concurrent duplicate payment confirmations
            $freshRfp = TravelRfp::where('id', $rfp->id)->lockForUpdate()->firstOrFail();

            if ($freshRfp->status === 'paid') {
                throw ValidationException::withMessages([
                    'status' => ['RFP ini sudah berstatus PAID (lunas). Konfirmasi pembayaran tidak dapat diulang.'],
                ]);
            }

            if ($freshRfp->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => ['RFP yang telah dibatalkan tidak dapat dikonfirmasi pembayarannya.'],
                ]);
            }

            $oldStatus = $freshRfp->status;
            $now = now();

            $freshRfp->update([
                'status' => 'paid',
                'paid_at' => $now,
                'paid_by' => $user->id,
            ]);

            // Record status change history
            TravelRfpStatusHistory::create([
                'travel_rfp_id' => $freshRfp->id,
                'from_status' => $oldStatus,
                'to_status' => 'paid',
                'changed_by' => $user->id,
                'payment_date' => $now->toDateString(),
                'notes' => $notes,
            ]);

            app(\App\Services\Notification\ThresholdEpisodeService::class)
                ->evaluateVendorCreditLimitAfterCommit((int) $freshRfp->vendor_id, (int) $user->id);

            return $freshRfp;
        });
    }

    /**
     * Set or update RFP due date atomically (Finance only, unpaid RFPs only).
     *
     * @return array{rfp: TravelRfp, old_due_date: ?string, new_due_date: ?string}
     * @throws ValidationException
     */
    public function updateDueDate(TravelRfp $rfp, ?string $dueDate, User $user): array
    {
        return DB::transaction(function () use ($rfp, $dueDate) {
            $freshRfp = TravelRfp::where('id', $rfp->id)->lockForUpdate()->firstOrFail();

            if ($freshRfp->status !== 'unpaid') {
                throw ValidationException::withMessages([
                    'due_date' => ['Due Date hanya dapat diubah ketika RFP berstatus UNPAID.'],
                ]);
            }

            $normalizedDueDate = !empty($dueDate) ? \Carbon\Carbon::parse($dueDate)->toDateString() : null;

            if ($normalizedDueDate !== null && $freshRfp->rfp_date && $normalizedDueDate < $freshRfp->rfp_date->toDateString()) {
                throw ValidationException::withMessages([
                    'due_date' => ['Tanggal jatuh tempo tidak boleh lebih awal dari tanggal RFP (' . $freshRfp->rfp_date->format('d/m/Y') . ').'],
                ]);
            }

            $oldDueDate = $freshRfp->due_date?->toDateString();

            $freshRfp->update([
                'due_date' => $normalizedDueDate,
            ]);

            return [
                'rfp' => $freshRfp->fresh(),
                'old_due_date' => $oldDueDate,
                'new_due_date' => $normalizedDueDate,
            ];
        });
    }
}
