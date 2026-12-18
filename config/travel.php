<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Travel VAT / Tax Configuration
    |--------------------------------------------------------------------------
    |
    | Default configuration for Value Added Tax (VAT / PPN) in Travel Management.
    | Managed by Finance. Can be overridden via environment or runtime config.
    | Snapshot of this configuration is stored on each RFP upon creation.
    |
    */
    'vat' => [
        'rate' => (float) env('TRAVEL_VAT_RATE', 0.011), // 1.1% default rate (contoh tampilan)
        'code' => 'PPN_TRAVEL',
        'name' => 'Pajak Pertambahan Nilai (PPN)',
        'description' => 'PPN Jasa Perjalanan Dinas Sesuai Ketentuan Pajak',
    ],

    /*
    |--------------------------------------------------------------------------
    | RFP Due Date Reminder (Daily Digest) Configuration
    |--------------------------------------------------------------------------
    */
    'rfp_due_date_reminder' => [
        'upcoming_days' => (int) env('TRAVEL_RFP_UPCOMING_REMINDER_DAYS', 7),
        'default_time' => '08:00',
        'timezone' => 'Asia/Jakarta',
    ],
];
