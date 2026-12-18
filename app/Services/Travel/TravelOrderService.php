<?php

namespace App\Services\Travel;

use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelOrderSequence;
use App\Models\Travel\TravelTicket;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TravelOrderService
{
    /**
     * Create Travel Order atomically with 3x retry protection against deadlock and month boundary races.
     *
     * Idempotency guarantee:
     * - Exactly one TravelOrder per travel_booking_service_id.
     * - If TravelOrder already exists for this service, order_number is permanently preserved.
     * - If a new verified ticket is passed, pointer travel_ticket_id is updated only if ticket is newer.
     */
    public function createOrUpdateFromVerifiedTicket(
        TravelBookingService $service,
        ?TravelTicket $ticket = null,
        int $maxRetries = 3
    ): TravelOrder {
        // 1. Idempotency Check awal: Jika Travel Order untuk service ini sudah terbit, jangan buat nomor baru
        $existingOrder = TravelOrder::where('travel_booking_service_id', $service->id)->first();
        if ($existingOrder) {
            if ($ticket && $ticket->is_verified) {
                // Update pointer hanya jika ticket ID lebih besar atau belum terpasang
                if (!$existingOrder->travel_ticket_id || $ticket->id >= $existingOrder->travel_ticket_id) {
                    $existingOrder->update(['travel_ticket_id' => $ticket->id]);
                }
            }
            return $existingOrder;
        }

        // Pastikan relasi booking termuat
        $service->loadMissing(['booking.travelRequest.project', 'booking.vendor']);
        $booking = $service->booking;
        if (!$booking) {
            throw new RuntimeException("Service ID {$service->id} tidak memiliki relasi TravelBooking.");
        }

        $attempts = 0;
        while ($attempts < $maxRetries) {
            $attempts++;
            try {
                return DB::transaction(function () use ($service, $booking, $ticket) {
                    // Double-check inside transaction (mencegah race condition)
                    $existingOrder = TravelOrder::where('travel_booking_service_id', $service->id)
                        ->lockForUpdate()
                        ->first();

                    if ($existingOrder) {
                        if ($ticket && $ticket->is_verified) {
                            if (!$existingOrder->travel_ticket_id || $ticket->id >= $existingOrder->travel_ticket_id) {
                                $existingOrder->update(['travel_ticket_id' => $ticket->id]);
                            }
                        }
                        return $existingOrder;
                    }

                    $yearMonth = date('Ym');

                    // A. Pastikan sequence bulan berjalan tersedia (idempoten)
                    $this->ensureSequenceRecordExists($yearMonth);

                    // B. Kunci baris sequence secara eksklusif (Pessimistic Lock)
                    $seqRecord = DB::table('travel_order_sequences')
                        ->where('year_month', $yearMonth)
                        ->lockForUpdate()
                        ->first();

                    if (!$seqRecord) {
                        throw new RuntimeException("Gagal mengunci baris sequence Travel Order untuk periode {$yearMonth}.");
                    }

                    $currentSeq = (int) $seqRecord->next_sequence;

                    // C. Naikkan counter sequence di dalam transaksi yang sama
                    DB::table('travel_order_sequences')
                        ->where('year_month', $yearMonth)
                        ->update([
                            'next_sequence' => $currentSeq + 1,
                            'updated_at' => now(),
                        ]);

                    $orderNumber = "ORD-{$yearMonth}-" . str_pad((string) $currentSeq, 4, '0', STR_PAD_LEFT);

                    // Kategori service
                    $category = $service->category ?? ($booking->service_category ?? 'other');

                    // D. Simpan Travel Order resmi
                    return TravelOrder::create([
                        'order_number' => $orderNumber,
                        'travel_booking_service_id' => $service->id,
                        'travel_booking_id' => $service->travel_booking_id,
                        'travel_request_id' => $booking->travel_request_id,
                        'vendor_id' => $booking->vendor_id,
                        'travel_ticket_id' => ($ticket && $ticket->is_verified) ? $ticket->id : null,
                        'service_category' => $category,
                        'service_type' => $service->service_type,
                        'service_name' => $service->service_name,
                        'trip_segment' => $service->trip_segment,
                        'amount' => $service->actual_cost ?? 0.00,
                        'cost_center' => $booking->travelRequest?->project?->cost_center,
                        'status' => 'draft',
                    ]);
                });
            } catch (QueryException $e) {
                $errorCode = (int) ($e->errorInfo[1] ?? 0);
                // 1213: Deadlock, 1205: Lock wait timeout, 1062: Duplicate entry
                if (in_array($errorCode, [1213, 1205, 1062], true) && $attempts < $maxRetries) {
                    // Jittered backoff: 50ms, 100ms
                    usleep(50000 * $attempts);
                    continue;
                }
                throw $e;
            }
        }

        throw new RuntimeException("Gagal menerbitkan nomor Travel Order setelah {$maxRetries} percobaan.");
    }

    /**
     * Memastikan record sequence untuk periode YYYYMM telah ada secara idempoten lintas driver DB.
     */
    protected function ensureSequenceRecordExists(string $yearMonth): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            DB::statement("
                INSERT INTO `travel_order_sequences` (`year_month`, `next_sequence`, `created_at`, `updated_at`)
                VALUES (?, 1, NOW(), NOW())
                ON DUPLICATE KEY UPDATE `updated_at` = NOW()
            ", [$yearMonth]);
        } else {
            // SQLite atau testing database lainnya
            TravelOrderSequence::firstOrCreate(
                ['year_month' => $yearMonth],
                ['next_sequence' => 1]
            );
        }
    }
}
