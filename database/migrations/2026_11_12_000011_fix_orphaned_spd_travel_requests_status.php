<?php

use App\Models\Employee;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Move orphaned SPD travel requests (status in_inquiry with 0 inquiries) back to pending
        DB::table('travel_requests')
            ->where('source_type', 'spd')
            ->where('status', 'in_inquiry')
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('travel_inquiries')
                    ->whereColumn('travel_inquiries.travel_request_id', 'travel_requests.id');
            })
            ->update(['status' => 'pending', 'updated_at' => now()]);

        // 2. Fix existing SPD passenger mapping (gender normalization, clear invalid ktp type if nik is null)
        $passengers = DB::table('travel_request_passengers')
            ->join('travel_requests', 'travel_request_passengers.travel_request_id', '=', 'travel_requests.id')
            ->where('travel_requests.source_type', 'spd')
            ->select('travel_request_passengers.*')
            ->get();

        foreach ($passengers as $p) {
            $employee = $p->employee_id ? DB::table('employees')->where('id', $p->employee_id)->first() : null;
            if ($employee) {
                $nik = trim((string) ($employee->nik ?? ''));
                $rawGender = strtolower(trim((string) ($employee->gender ?? '')));
                $gender = in_array($rawGender, ['male', 'female'], true) ? $rawGender : null;
                $phone = trim((string) ($employee->phone_number ?? ''));

                DB::table('travel_request_passengers')
                    ->where('id', $p->id)
                    ->update([
                        'passenger_name' => trim((string) ($employee->full_name ?? '')) ?: $p->passenger_name,
                        'id_card_type' => $nik !== '' ? 'ktp' : null,
                        'id_card_number' => $nik !== '' ? $nik : null,
                        'phone_number' => $phone !== '' ? $phone : null,
                        'gender' => $gender,
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Safe no-op on down
    }
};
