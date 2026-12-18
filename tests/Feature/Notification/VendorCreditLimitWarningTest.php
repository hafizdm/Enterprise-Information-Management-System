<?php

namespace Tests\Feature\Notification;

use App\Models\Notification\NotificationDeliveryLog;
use App\Models\Notification\NotificationRecipient;
use App\Models\Notification\NotificationThresholdState;
use App\Models\Project;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelInquiry;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\TravelRequestPassenger;
use App\Models\Travel\TravelRfp;
use App\Models\Travel\TravelVendorControl;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\Travel\VendorCreditLimit;
use App\Models\Travel\VendorQuotationPackage;
use App\Models\Travel\VendorQuotationService;
use App\Models\User;
use App\Services\Notification\NotificationSettingService;
use App\Services\Notification\NotificationTypeRegistry;
use App\Services\Notification\ThresholdEpisodeService;
use App\Services\Travel\TravelRfpService;
use App\Services\Travel\VendorCreditLimitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class VendorCreditLimitWarningTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $financeUser;
    protected User $gaHoUser;
    protected User $hrdUser;
    protected Project $project;
    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        config([
            'services.microsoft_graph.tenant_id' => 'test-tenant-id',
            'services.microsoft_graph.client_id' => 'test-client-id',
            'services.microsoft_graph.client_secret' => 'test-client-secret',
            'services.microsoft_graph.notification_mailbox' => 'eims-notification@rapidinfrastruktur.com',
            'services.microsoft_graph.notification_sender_name' => 'EIMS Notification',
        ]);

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->adminUser = User::create([
            'username' => 'sys.admin.66',
            'email' => 'admin@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        $this->financeUser = User::create([
            'username' => 'finance.66',
            'email' => 'finance@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->financeUser->assignRole('Finance');

        $this->gaHoUser = User::create([
            'username' => 'gaho.66',
            'email' => 'gaho@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->gaHoUser->assignRole('GA HO');

        $this->hrdUser = User::create([
            'username' => 'hrd.66',
            'email' => 'hrd@rapidinfrastruktur.com',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->hrdUser->assignRole('HRD');

        $this->project = Project::create([
            'name' => 'Proyek IKN Phase 6.6',
            'location' => 'Penajam Paser Utara',
            'cost_center' => 'CC-IKN-66',
        ]);

        $this->vendor = Vendor::create([
            'code' => 'VND-66',
            'name' => 'PT Travel Kredit Sejahtera',
            'email' => 'vendor-sales@kreditsejahtera.co.id',
            'is_active' => true,
        ]);

        VendorCategoryContact::create([
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'pic_name' => 'PIC Flight',
            'email_to' => 'flight@kreditsejahtera.co.id',
            'is_active' => true,
        ]);

        TravelVendorControl::updateOrCreate(
            ['id' => 1],
            ['active_vendor_id' => $this->vendor->id]
        );

        VendorCreditLimit::create([
            'vendor_id' => $this->vendor->id,
            'credit_limit' => 10000000.00, // 10 Juta
            'effective_date' => now()->subMonth()->toDateString(),
            'created_by' => $this->financeUser->id,
            'updated_by' => $this->financeUser->id,
        ]);
    }

    protected function activateCreditWarningSetting(): void
    {
        $registry = app(NotificationTypeRegistry::class);
        $setting = $registry->ensureSettingForType(
            NotificationSettingService::MODULE_FINANCE,
            ThresholdEpisodeService::TYPE_CREDIT_LIMIT_WARNING,
            NotificationSettingService::CHANNEL_EMAIL,
            $this->adminUser->id
        );
        $setting->update(['is_active' => true]);

        NotificationRecipient::create([
            'notification_setting_id' => $setting->id,
            'recipient_type' => 'to',
            'name' => 'Finance Team',
            'email' => 'finance@rapidinfrastruktur.com',
            'is_active' => true,
        ]);

        NotificationRecipient::create([
            'notification_setting_id' => $setting->id,
            'recipient_type' => 'cc',
            'name' => 'GA HO Team',
            'email' => 'gaho@rapidinfrastruktur.com',
            'is_active' => true,
        ]);
    }

    protected function fakeGraphPayloads(array &$payloads): void
    {
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response([
                'access_token' => 'fake-token',
                'expires_in' => 3600,
            ], 200),
            'https://graph.microsoft.com/v1.0/users/*/messages/*/send' => Http::response([], 202),
            'https://graph.microsoft.com/v1.0/users/*/messages' => function ($request) use (&$payloads) {
                $payloads[] = json_decode($request->body(), true);

                return Http::response([
                    'id' => 'draft-cl-' . count($payloads),
                    'internetMessageId' => '<cl-' . count($payloads) . '@rapidinfrastruktur.com>',
                ], 201);
            },
        ]);
    }

    protected function createTravelRequestWithPassenger(string $number): array
    {
        $tr = TravelRequest::create([
            'request_number' => $number,
            'source_type' => 'project',
            'project_id' => $this->project->id,
            'status' => 'approved',
            'request_date' => '2026-12-03',
            'departure_date' => '2026-12-10',
            'origin' => 'Jakarta (CGK)',
            'destination' => 'Balikpapan (BPN)',
            'need_flight' => true,
            'created_by' => $this->hrdUser->id,
        ]);

        $pax = TravelRequestPassenger::create([
            'travel_request_id' => $tr->id,
            'passenger_name' => 'Budi Santoso',
            'id_card_type' => 'ktp',
            'id_card_number' => '3171010101900001',
            'service_type' => 'flight',
            'travel_purpose' => 'rota_on',
        ]);

        return [$tr, $pax];
    }

    public function test_registry_registers_credit_limit_warning_with_auto_sync_true_and_default_active_false(): void
    {
        $registry = app(NotificationTypeRegistry::class);
        $def = $registry->get(
            NotificationSettingService::MODULE_FINANCE,
            ThresholdEpisodeService::TYPE_CREDIT_LIMIT_WARNING,
            NotificationSettingService::CHANNEL_EMAIL
        );

        $this->assertNotNull($def);
        $this->assertTrue($def['auto_sync']);
        $this->assertFalse($def['default_active']);
        $this->assertTrue($def['supports_threshold']);
    }

    public function test_full_hysteresis_lifecycle_across_booking_update_cancel_and_rebreach(): void
    {
        $this->activateCreditWarningSetting();
        $payloads = [];
        $this->fakeGraphPayloads($payloads);

        [$tr, $pax] = $this->createTravelRequestWithPassenger('TRV-66-001');

        // 1. Manual Booking 8.000.000 (tepat 80% dari 10.000.000) -> Episode #1 terkirim
        $this->actingAs($this->hrdUser)->post(route('travel.requests.manual-booking', $tr), [
            'vendor_id' => $this->vendor->id,
            'communication_channel' => 'direct',
            'vendor_pic_name' => 'PIC Kredit',
            'services' => [[
                'service_type' => 'flight',
                'trip_segment' => 'departure',
                'service_name' => 'Garuda Indonesia',
                'service_date' => '2026-12-10',
                'actual_cost' => 8000000,
                'passenger_ids' => [$pax->id],
            ]],
        ])->assertRedirect();

        $this->assertCount(1, $payloads);
        $state = NotificationThresholdState::firstOrFail();
        $this->assertTrue($state->is_breached);
        $this->assertEquals(1, $state->episode_number);

        // Verifikasi isi email & penerima (Finance TO, GA HO CC, tanpa vendor email)
        $toEmails = array_map(fn ($r) => $r['emailAddress']['address'], $payloads[0]['toRecipients']);
        $ccEmails = array_map(fn ($r) => $r['emailAddress']['address'], $payloads[0]['ccRecipients']);
        $this->assertSame(['finance@rapidinfrastruktur.com'], $toEmails);
        $this->assertSame(['gaho@rapidinfrastruktur.com'], $ccEmails);
        $this->assertNotContains('vendor-sales@kreditsejahtera.co.id', array_merge($toEmails, $ccEmails));

        $body = $payloads[0]['body']['content'];
        $this->assertStringContainsString('PT Travel Kredit Sejahtera', $body);
        $this->assertStringContainsString('Rp 10.000.000', $body);
        $this->assertStringContainsString('Rp 8.000.000', $body);
        $this->assertStringContainsString('Rp 2.000.000', $body);
        $this->assertStringContainsString('80,00%', $body);

        $booking = TravelBooking::latest('id')->firstOrFail();
        $svc = $booking->services()->firstOrFail();

        // 2. Booking Update naik ke 8.500.000 (85%) -> Episode sama, tidak mengirim email kedua
        $this->actingAs($this->hrdUser)->put(route('travel.bookings.update', $booking), [
            'services' => [[
                'id' => $svc->id,
                'service_type' => 'flight',
                'trip_segment' => 'departure',
                'service_name' => 'Garuda Indonesia',
                'service_date' => '2026-12-10',
                'actual_cost' => 8500000,
                'passenger_ids' => [$pax->id],
            ]],
        ])->assertRedirect();
        $this->assertCount(1, $payloads);

        // 3. Booking Update turun ke 7.900.000 (79% - pita histeresis) -> state tetap breached, tanpa email
        $this->actingAs($this->hrdUser)->put(route('travel.bookings.update', $booking), [
            'services' => [[
                'id' => $svc->id,
                'service_type' => 'flight',
                'trip_segment' => 'departure',
                'service_name' => 'Garuda Indonesia',
                'service_date' => '2026-12-10',
                'actual_cost' => 7900000,
                'passenger_ids' => [$pax->id],
            ]],
        ])->assertRedirect();
        $this->assertTrue($state->fresh()->is_breached);
        $this->assertCount(1, $payloads);

        // 4. Booking Cancellation -> usage turun ke 0% (<= 75%) -> recovery tanpa email!
        $this->actingAs($this->hrdUser)->post(route('travel.bookings.cancel', $booking), [
            'cancellation_reason' => 'Dibatalkan untuk uji recovery',
        ])->assertRedirect();

        $state->refresh();
        $this->assertFalse($state->is_breached);
        $this->assertNotNull($state->recovered_at);
        $this->assertCount(1, $payloads);

        // 5. Manual Booking baru 8.500.000 (85%) -> Episode #2 mengirim email baru!
        [$tr2, $pax2] = $this->createTravelRequestWithPassenger('TRV-66-001B');
        $this->actingAs($this->hrdUser)->post(route('travel.requests.manual-booking', $tr2), [
            'vendor_id' => $this->vendor->id,
            'communication_channel' => 'direct',
            'vendor_pic_name' => 'PIC Kredit',
            'services' => [[
                'service_type' => 'flight',
                'trip_segment' => 'departure',
                'service_name' => 'Citilink',
                'service_date' => '2026-12-12',
                'actual_cost' => 8500000,
                'passenger_ids' => [$pax2->id],
            ]],
        ])->assertRedirect();

        $this->assertCount(2, $payloads);
        $this->assertEquals(2, $state->fresh()->episode_number);
        $this->assertEquals(2, NotificationDeliveryLog::where('notification_type', 'credit_limit_warning')->count());
    }

    public function test_quotation_select_create_rfp_mark_as_paid_and_set_credit_limit_trigger_evaluation(): void
    {
        $this->activateCreditWarningSetting();
        $payloads = [];
        $this->fakeGraphPayloads($payloads);

        [$tr, $pax] = $this->createTravelRequestWithPassenger('TRV-66-002');

        $inquiry = TravelInquiry::create([
            'inquiry_number' => 'INQ-202612-6601',
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'status' => 'sent',
            'sent_at' => now(),
            'created_by' => $this->hrdUser->id,
        ]);

        $package = VendorQuotationPackage::create([
            'travel_inquiry_id' => $inquiry->id,
            'vendor_id' => $this->vendor->id,
            'quotation_number' => 'QUO-202612-6601',
            'package_name' => 'Paket 85%',
            'total_estimated_cost' => 8500000,
            'valid_until' => now()->addDay(),
            'status' => 'submitted',
        ]);

        $qSvc = VendorQuotationService::create([
            'vendor_quotation_package_id' => $package->id,
            'service_type' => 'flight',
            'trip_segment' => 'departure',
            'service_name' => 'Garuda GA-101',
            'estimated_cost' => 8500000,
        ]);
        $qSvc->passengers()->attach($pax->id);

        // 1. Quotation Selection -> 85% -> Episode #1
        $this->actingAs($this->hrdUser)
            ->post(route('travel.quotations.select', $package))
            ->assertRedirect();

        $this->assertCount(1, $payloads);
        $booking = TravelBooking::latest('id')->firstOrFail();
        $bSvc = $booking->services()->firstOrFail();

        $order = TravelOrder::create([
            'order_number' => 'TO-202612-6601',
            'travel_booking_service_id' => $bSvc->id,
            'travel_booking_id' => $booking->id,
            'travel_request_id' => $tr->id,
            'vendor_id' => $this->vendor->id,
            'service_category' => 'flight',
            'service_type' => 'flight',
            'service_name' => 'Garuda GA-101',
            'amount' => 8500000,
            'cost_center' => 'CC-IKN-66',
            'status' => 'draft',
        ]);

        // 2. Create RFP -> reserved berpindah ke used_credit (85%), masih Episode #1
        $rfp = app(TravelRfpService::class)->createRfp([
            'rfp_number' => 'RFP-66-001',
            'vendor_id' => $this->vendor->id,
            'invoice_number' => 'INV-66-001',
            'travel_order_ids' => [$order->id],
        ], null, $this->gaHoUser);

        $this->assertCount(1, $payloads);

        // 3. Mark as Paid -> used_credit turun ke 0% -> Recovery!
        app(TravelRfpService::class)->markAsPaid($rfp, $this->financeUser, 'Lunas');
        $state = NotificationThresholdState::firstOrFail();
        $this->assertFalse($state->is_breached);

        // 4. Set Credit Limit diturunkan jadi 1.000.000 tidak langsung breach saat usage 0%,
        //    lalu buat booking 850.000 -> 85% (Episode #2), kemudian Set Credit Limit dinaikkan jadi 5.000.000 -> 17% (Recovery)!
        app(VendorCreditLimitService::class)->setCreditLimit(
            $this->vendor,
            1000000,
            now()->toDateString(),
            'Penyesuaian limit',
            null,
            $this->financeUser
        );

        [$tr2, $pax2] = $this->createTravelRequestWithPassenger('TRV-66-003');
        $this->actingAs($this->hrdUser)->post(route('travel.requests.manual-booking', $tr2), [
            'vendor_id' => $this->vendor->id,
            'communication_channel' => 'direct',
            'vendor_pic_name' => 'PIC Kredit',
            'services' => [[
                'service_type' => 'flight',
                'trip_segment' => 'departure',
                'service_name' => 'Batik Air',
                'service_date' => '2026-12-15',
                'actual_cost' => 850000,
                'passenger_ids' => [$pax2->id],
            ]],
        ])->assertRedirect();

        $this->assertCount(2, $payloads);
        $this->assertTrue($state->fresh()->is_breached);

        app(VendorCreditLimitService::class)->setCreditLimit(
            $this->vendor,
            5000000,
            now()->toDateString(),
            'Kenaikan limit',
            null,
            $this->financeUser
        );

        $this->assertFalse($state->fresh()->is_breached);
    }

    public function test_after_commit_rollback_and_non_blocking_failure_handling(): void
    {
        $this->activateCreditWarningSetting();

        // 1. Rollback transaksi tidak memicu evaluasi / email
        Http::fake();
        try {
            DB::transaction(function () {
                app(ThresholdEpisodeService::class)->evaluateVendorCreditLimitAfterCommit($this->vendor->id, $this->financeUser->id);
                throw new \RuntimeException('Simulated rollback');
            });
        } catch (\RuntimeException) {
        }
        $this->assertEquals(0, NotificationThresholdState::count());
        $this->assertEquals(0, NotificationDeliveryLog::count());

        // 2. Kegagalan Graph API pada evaluasi tidak membatalkan transaksi bisnis utama
        Http::fake([
            'https://login.microsoftonline.com/*' => Http::response(['error' => 'auth_failed'], 500),
        ]);

        [$tr, $pax] = $this->createTravelRequestWithPassenger('TRV-66-004');
        $res = $this->actingAs($this->hrdUser)->post(route('travel.requests.manual-booking', $tr), [
            'vendor_id' => $this->vendor->id,
            'services' => [[
                'service_type' => 'flight',
                'trip_segment' => 'departure',
                'service_name' => 'Garuda Indonesia',
                'service_date' => '2026-12-10',
                'actual_cost' => 8500000,
                'passenger_ids' => [$pax->id],
            ]],
        ]);

        // Transaksi Manual Booking tetap sukses dan tersimpan
        $res->assertRedirect();
        $this->assertDatabaseHas('travel_bookings', ['travel_request_id' => $tr->id, 'total_actual_amount' => 8500000]);
    }
}
