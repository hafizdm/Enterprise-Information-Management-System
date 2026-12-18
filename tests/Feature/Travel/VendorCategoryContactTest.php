<?php

namespace Tests\Feature\Travel;

use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorCategoryContactTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $unauthorizedUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->adminUser = User::create([
            'username' => 'admin.travel',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->adminUser->assignRole('System Administrator');

        $this->unauthorizedUser = User::create([
            'username' => 'employee.regular',
            'password' => bcrypt('password'),
            'must_change_password' => false,
            'is_active' => true,
        ]);
        $this->unauthorizedUser->assignRole('Employee');
    }

    /**
     * 1. Admin dapat menyimpan empat konfigurasi kontak kategori saat pendaftaran vendor.
     */
    public function test_admin_can_store_all_four_category_contacts_on_vendor_creation(): void
    {
        $payload = [
            'code' => 'VEND-MULTI',
            'name' => 'PT Multi Solusi Travel',
            'email' => 'operasional@multitravel.com',
            'phone' => '021-5551234',
            'category_contacts' => [
                'flight' => [
                    'pic_name' => 'Budi Maskapai',
                    'email_to' => 'flight.booking@multitravel.com',
                    'email_cc' => 'supervisor.flight@multitravel.com, ops@multitravel.com',
                    'notes' => 'Jam reservasi tiket pesawat 08:00 - 20:00 WIB',
                ],
                'hotel' => [
                    'pic_name' => 'Siti Hotel',
                    'email_to' => 'hotel.res@multitravel.com',
                    'email_cc' => 'voucher@multitravel.com',
                    'notes' => 'Dukungan voucher hotel domestik & internasional',
                ],
                'ground_transport' => [
                    'pic_name' => 'Joko Transport',
                    'email_to' => 'ground@multitravel.com',
                    'email_cc' => null,
                    'notes' => 'Kereta api, bus travel, dan rental mobil',
                ],
                'other' => [
                    'pic_name' => 'Admin Layanan',
                    'email_to' => 'other.services@multitravel.com',
                    'email_cc' => 'special@multitravel.com',
                    'notes' => 'Ferry dan layanan logistik bagasi',
                ],
            ],
        ];

        $response = $this->actingAs($this->adminUser)->post(route('travel.vendors.store'), $payload);

        $response->assertStatus(302);
        $vendor = Vendor::where('code', 'VEND-MULTI')->first();
        $this->assertNotNull($vendor);
        $response->assertRedirect(route('travel.vendors.show', $vendor));

        // Verifikasi keempat kategori tersimpan di database
        $this->assertDatabaseCount('vendor_category_contacts', 4);

        $this->assertDatabaseHas('vendor_category_contacts', [
            'vendor_id' => $vendor->id,
            'service_category' => 'flight',
            'pic_name' => 'Budi Maskapai',
            'email_to' => 'flight.booking@multitravel.com',
            'email_cc' => 'supervisor.flight@multitravel.com, ops@multitravel.com',
        ]);

        $this->assertDatabaseHas('vendor_category_contacts', [
            'vendor_id' => $vendor->id,
            'service_category' => 'hotel',
            'pic_name' => 'Siti Hotel',
            'email_to' => 'hotel.res@multitravel.com',
        ]);

        $this->assertDatabaseHas('vendor_category_contacts', [
            'vendor_id' => $vendor->id,
            'service_category' => 'ground_transport',
            'pic_name' => 'Joko Transport',
            'email_to' => 'ground@multitravel.com',
        ]);

        $this->assertDatabaseHas('vendor_category_contacts', [
            'vendor_id' => $vendor->id,
            'service_category' => 'other',
            'pic_name' => 'Admin Layanan',
            'email_to' => 'other.services@multitravel.com',
        ]);

        // Verifikasi helper method getContactForCategory()
        $flightContact = $vendor->getContactForCategory('flight');
        $this->assertNotNull($flightContact);
        $this->assertEquals('flight.booking@multitravel.com', $flightContact->email_to);
        $this->assertEquals(['supervisor.flight@multitravel.com', 'ops@multitravel.com'], $flightContact->cc_emails);
    }

    /**
     * 2. Admin dapat mengubah konfigurasi kontak dan menghapus kategori jika email_to dikosongkan.
     */
    public function test_admin_can_update_category_contacts_and_remove_unconfigured_ones(): void
    {
        $vendor = Vendor::create([
            'code' => 'VEND-EDIT',
            'name' => 'PT Prima Travel',
            'email' => 'prima@travel.com',
        ]);

        // Buat kontak awal untuk Flight dan Hotel
        $vendor->categoryContacts()->createMany([
            [
                'service_category' => 'flight',
                'pic_name' => 'PIC Lama Flight',
                'email_to' => 'old.flight@travel.com',
                'email_cc' => 'old.cc@travel.com',
            ],
            [
                'service_category' => 'hotel',
                'pic_name' => 'PIC Lama Hotel',
                'email_to' => 'old.hotel@travel.com',
            ],
        ]);

        $this->assertDatabaseCount('vendor_category_contacts', 2);

        // Update: Ubah Flight, Hapus Hotel (email_to kosong), Tambah Ground Transport
        $updatePayload = [
            'code' => 'VEND-EDIT',
            'name' => 'PT Prima Travel Sejahtera',
            'email' => 'prima@travel.com',
            'category_contacts' => [
                'flight' => [
                    'pic_name' => 'PIC Baru Flight',
                    'email_to' => 'new.flight@travel.com',
                    'email_cc' => 'new.cc1@travel.com; new.cc2@travel.com',
                    'notes' => 'Diperbarui',
                ],
                'hotel' => [
                    'pic_name' => '',
                    'email_to' => '', // Dikosongkan -> harus terhapus
                    'email_cc' => '',
                ],
                'ground_transport' => [
                    'pic_name' => 'PIC Ground Baru',
                    'email_to' => 'ground.new@travel.com',
                    'email_cc' => null,
                ],
                'other' => [
                    'email_to' => '',
                ],
            ],
        ];

        $response = $this->actingAs($this->adminUser)->put(route('travel.vendors.update', $vendor), $updatePayload);
        $response->assertStatus(302);
        $response->assertRedirect(route('travel.vendors.show', $vendor));

        // Hotel dihapus, Flight diperbarui, Ground dibuat -> total 2 kontak
        $this->assertDatabaseCount('vendor_category_contacts', 2);

        $this->assertDatabaseHas('vendor_category_contacts', [
            'vendor_id' => $vendor->id,
            'service_category' => 'flight',
            'pic_name' => 'PIC Baru Flight',
            'email_to' => 'new.flight@travel.com',
            'email_cc' => 'new.cc1@travel.com, new.cc2@travel.com', // Ter-normalisasi
        ]);

        $this->assertDatabaseHas('vendor_category_contacts', [
            'vendor_id' => $vendor->id,
            'service_category' => 'ground_transport',
            'email_to' => 'ground.new@travel.com',
        ]);

        $this->assertDatabaseMissing('vendor_category_contacts', [
            'vendor_id' => $vendor->id,
            'service_category' => 'hotel',
        ]);
    }

    /**
     * 3. Setiap kategori hanya memiliki satu konfigurasi per vendor (unique constraint).
     */
    public function test_each_category_has_only_one_configuration_per_vendor(): void
    {
        $vendor = Vendor::create([
            'code' => 'VEND-UQ',
            'name' => 'PT Unik Vendor',
            'email' => 'unik@vendor.com',
        ]);

        $vendor->categoryContacts()->create([
            'service_category' => 'flight',
            'email_to' => 'flight1@vendor.com',
        ]);

        // Percobaan create duplicate kategori yang sama harus gagal karena unique constraint
        $this->expectException(\Illuminate\Database\QueryException::class);

        $vendor->categoryContacts()->create([
            'service_category' => 'flight',
            'email_to' => 'flight2@vendor.com',
        ]);
    }

    /**
     * 4. Email To dan CC divalidasi dengan benar.
     */
    public function test_email_to_and_cc_validation_rules(): void
    {
        // Kasus 4a: Format email_to tidak valid
        $response = $this->actingAs($this->adminUser)->post(route('travel.vendors.store'), [
            'code' => 'VEND-VAL1',
            'name' => 'Vendor Test Validasi',
            'category_contacts' => [
                'flight' => [
                    'email_to' => 'bukan-email-valid',
                ],
            ],
        ]);
        $response->assertSessionHasErrors(['category_contacts.flight.email_to']);

        // Kasus 4b: PIC atau CC diisi tetapi email_to kosong
        $response2 = $this->actingAs($this->adminUser)->post(route('travel.vendors.store'), [
            'code' => 'VEND-VAL2',
            'name' => 'Vendor Test Validasi 2',
            'category_contacts' => [
                'hotel' => [
                    'pic_name' => 'Andi',
                    'email_to' => '',
                    'email_cc' => 'cc@vendor.com',
                ],
            ],
        ]);
        $response2->assertSessionHasErrors(['category_contacts.hotel.email_to']);

        // Kasus 4c: Salah satu alamat pada email_cc tidak valid
        $response3 = $this->actingAs($this->adminUser)->post(route('travel.vendors.store'), [
            'code' => 'VEND-VAL3',
            'name' => 'Vendor Test Validasi 3',
            'category_contacts' => [
                'ground_transport' => [
                    'email_to' => 'ground@vendor.com',
                    'email_cc' => 'valid@vendor.com, bukan-email, juga-salah',
                ],
            ],
        ]);
        $response3->assertSessionHasErrors(['category_contacts.ground_transport.email_cc']);

        // Kasus 4d: Email CC valid dipisahkan koma dan titik-koma
        $response4 = $this->actingAs($this->adminUser)->post(route('travel.vendors.store'), [
            'code' => 'VEND-VAL4',
            'name' => 'Vendor Test Validasi 4',
            'category_contacts' => [
                'flight' => [
                    'email_to' => 'flight@vendor.com',
                    'email_cc' => 'cc1@vendor.com, cc2@vendor.com; cc3@vendor.com',
                ],
            ],
        ]);
        $response4->assertSessionHasNoErrors();
    }

    /**
     * 5. Vendor tanpa konfigurasi kategori tetap dapat menggunakan fallback ke email utama.
     */
    public function test_vendor_without_category_contact_falls_back_to_main_vendor_email(): void
    {
        $vendor = Vendor::create([
            'code' => 'VEND-FALLBACK',
            'name' => 'PT Fallback Travel',
            'email' => 'utama@fallbacktravel.com',
        ]);

        // Belum ada konfigurasi kategori sama sekali
        $this->assertNull($vendor->getContactForCategory('flight'));
        $this->assertEquals('utama@fallbacktravel.com', $vendor->getEmailToForCategory('flight'));
        $this->assertEquals('utama@fallbacktravel.com', $vendor->getEmailToForCategory('hotel'));
        $this->assertEquals('utama@fallbacktravel.com', $vendor->getEmailToForCategory('ground_transport'));
        $this->assertEquals('utama@fallbacktravel.com', $vendor->getEmailToForCategory('other'));

        // Tambahkan konfigurasi khusus Flight
        $vendor->categoryContacts()->create([
            'service_category' => 'flight',
            'email_to' => 'flight.khusus@fallbacktravel.com',
        ]);

        // Flight menggunakan email khusus, kategori lain tetap fallback ke email utama
        $this->assertEquals('flight.khusus@fallbacktravel.com', $vendor->getEmailToForCategory('flight'));
        $this->assertEquals('utama@fallbacktravel.com', $vendor->getEmailToForCategory('hotel'));
        $this->assertEquals('utama@fallbacktravel.com', $vendor->getEmailToForCategory('ground_transport'));
        $this->assertEquals('utama@fallbacktravel.com', $vendor->getEmailToForCategory('other'));
    }

    /**
     * 6. Vendor lain tidak ikut berubah ketika konfigurasi satu vendor diperbarui.
     */
    public function test_other_vendors_are_not_affected_when_one_vendor_category_contacts_are_updated(): void
    {
        $vendorA = Vendor::create([
            'code' => 'VEND-A',
            'name' => 'Vendor A',
            'email' => 'admin@vendora.com',
        ]);
        $vendorA->categoryContacts()->create([
            'service_category' => 'flight',
            'email_to' => 'flight@vendora.com',
            'email_cc' => 'cc@vendora.com',
        ]);

        $vendorB = Vendor::create([
            'code' => 'VEND-B',
            'name' => 'Vendor B',
            'email' => 'admin@vendorb.com',
        ]);
        $vendorB->categoryContacts()->create([
            'service_category' => 'flight',
            'email_to' => 'flight@vendorb.com',
            'email_cc' => 'cc@vendorb.com',
        ]);

        // Update vendor A
        $this->actingAs($this->adminUser)->put(route('travel.vendors.update', $vendorA), [
            'code' => 'VEND-A',
            'name' => 'Vendor A Updated',
            'email' => 'admin@vendora.com',
            'category_contacts' => [
                'flight' => [
                    'email_to' => 'new.flight@vendora.com',
                    'email_cc' => 'new.cc@vendora.com',
                ],
            ],
        ]);

        // Vendor A berubah
        $this->assertDatabaseHas('vendor_category_contacts', [
            'vendor_id' => $vendorA->id,
            'service_category' => 'flight',
            'email_to' => 'new.flight@vendora.com',
        ]);

        // Vendor B sama sekali tidak terpengaruh
        $this->assertDatabaseHas('vendor_category_contacts', [
            'vendor_id' => $vendorB->id,
            'service_category' => 'flight',
            'email_to' => 'flight@vendorb.com',
            'email_cc' => 'cc@vendorb.com',
        ]);
    }

    /**
     * 7. User tanpa hak akses tidak dapat mengubah Master Vendor.
     */
    public function test_unauthorized_user_cannot_create_or_update_vendor_category_contacts(): void
    {
        $vendor = Vendor::create([
            'code' => 'VEND-SEC',
            'name' => 'PT Aman Vendor',
            'email' => 'aman@vendor.com',
        ]);

        // Unauthorized mencoba POST create
        $responseCreate = $this->actingAs($this->unauthorizedUser)->post(route('travel.vendors.store'), [
            'code' => 'VEND-HACK',
            'name' => 'Hacker Vendor',
            'category_contacts' => [
                'flight' => ['email_to' => 'hack@vendor.com'],
            ],
        ]);
        $responseCreate->assertStatus(403);
        $this->assertDatabaseMissing('vendors', ['code' => 'VEND-HACK']);

        // Unauthorized mencoba PUT update
        $responseUpdate = $this->actingAs($this->unauthorizedUser)->put(route('travel.vendors.update', $vendor), [
            'code' => 'VEND-SEC',
            'name' => 'PT Aman Vendor Disusupi',
            'category_contacts' => [
                'flight' => ['email_to' => 'hacked@vendor.com'],
            ],
        ]);
        $responseUpdate->assertStatus(403);
        $this->assertDatabaseMissing('vendor_category_contacts', ['email_to' => 'hacked@vendor.com']);
    }
}
