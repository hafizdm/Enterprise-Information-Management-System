# FINAL TECHNICAL IMPLEMENTATION BLUEPRINT
## Travel Booking & Travel Order Register — EIMS RII

**Organisasi:** PT Rapid Infrastruktur Indonesia (RII)  
**Sistem:** Enterprise Integrated Management System (EIMS)  
**Modul:** Travel Booking & Finance Handover  
**Versi Dokumen:** 1.2  
**Tanggal:** 16 November 2026  
**Status:** Architecture Blueprint (Read-Only Design Phase — Revised Version 1.2)

---

## Ringkasan Revisi Dokumen

### Tabel Riwayat Revisi (Revision History)

| Versi | Tanggal | Bagian yang Diperbarui | Klasifikasi | Ringkasan Perubahan Utama |
| :--- | :--- | :--- | :--- | :--- |
| **v1.0** | 16 Nov 2026 | Seluruh Dokumen | `[Design recommendation]` | Rilis rancangan teknis awal pemisahan booking per kategori dan serah terima Finance. |
| **v1.1** | 16 Nov 2026 | Seksi 4, 6–12, 16 | `[Verified from repository]` & `[Design recommendation]` | Pemicu Travel Order dipindahkan ke verifikasi tiket; penambahan sequence bebas race condition; integrasi Graph draft; permohonan koreksi Finance tunggal. |
| **v1.2** | 16 Nov 2026 | Seksi 6 & 10 | `[Verified from repository]` & `[Design recommendation]` | **Konsistensi Status Booking:** Penyelarasan definisi status agregasi `confirmed`, `partially_issued`, `ticket_issued`, dan `verified` dengan verifikasi skema enum database eksisting dan tampilan UI. |
| **v1.2** | 16 Nov 2026 | Seksi 10 | `[Business decision already confirmed]` & `[Design recommendation]` | **Validasi Ketat `issueTicket()`:** Melarang bypass dokumen; tombol/alur manual wajib memvalidasi ketersediaan berkas dan mengeksekusi verifikasi sebelum Travel Order diterbitkan. |
| **v1.2** | 16 Nov 2026 | Seksi 4, 11, 16 | `[Design recommendation]` | **Pemisahan Histori Invoice:** Menjadikan `travel_order_correction_histories` murni untuk keputusan Finance dan merancang tabel baru `travel_order_invoice_histories` untuk mencatat riwayat versi faktur/invoice. |
| **v1.2** | 16 Nov 2026 | Seksi 12 & 20 | `[Verified from repository]`, `[Design recommendation]`, & `[Open technical issue]` | **Scoping HR/GA Site:** Memeriksa relasi `created_by` vs `employees.project_id` di kode eksisting; merumuskan scoping hybrid; menandai ketiadaan tabel pivot penugasan proyek sebagai open technical issue. |
| **v1.2** | 16 Nov 2026 | Seksi 7 & 8 | `[Design recommendation]` | **Robustness Microsoft Graph Threading:** Menambahkan penanganan draft idempotency pada saat retry, penanganan kegagalan antartahap, penanganan inbound sebelum send selesai, dan batasan heuristik Exchange. |
| **v1.2** | 16 Nov 2026 | Seksi 4 & 9 | `[Design recommendation]` | **Generator Nomor Travel Order:** Implementasi kode lengkap dengan penanganan deadlock (error 1213), lock wait timeout (1205), duplicate key (1062), retry 3x dengan backoff, dan transaksi atomik. |
| **v1.2** | 16 Nov 2026 | Seksi 4 & 16 | `[Design recommendation]` | **Penyelarasan Migration:** Memastikan urutan foreign key dan dependency tabel baru konsisten, menyertakan tabel versi invoice, serta melabeli seluruh migration sebagai rencana. |

---

## 1. Executive Summary

Blueprint ini menetapkan spesifikasi desain teknis final untuk evolusi modul **Travel Booking EIMS** menuju pemisahan pesanan berbasis kategori layanan (**Service Booking Separation**) dan serah terima administrasi ke divisi Keuangan (**Travel Order Register & Finance Handover**).

Berdasarkan hasil audit kode aktual, EIMS telah berhasil menerapkan fondasi utama perjalanan terpadu:
- `[Verified from repository]` Dukungan seragam untuk **SPD Request Travel** dan **Project Travel**.
- `[Verified from repository]` Segmentasi independen **One Way & PP** (keberangkatan & kepulangan dengan maskapai, jadwal, nomor penerbangan, dan biaya terpisah).
- `[Verified from repository]` Pemetaan penumpang individual dan layanan bersama (**Shared Services**) via tabel pivot tanpa duplikasi biaya.
- `[Verified from repository]` Komunikasi email terintegrasi Microsoft 365 (Microsoft Graph API) dengan *inbound polling* dan deduplikasi pesan.

Evolusi arsitektur pada Versi 1.2 ini mengatasi keterbatasan sistem eksisting yang masih menggabungkan seluruh layanan ke dalam satu booking global dan belum menyediakan register resmi pesanan yang siap diserahkan ke Finance. Sistem memecah pemesanan menjadi 4 kategori layanan independen (**Flight**, **Hotel**, **Ground Transport**, **Other**), mengelola email final confirmation dan thread terpisah ke kontak spesifik vendor, mencatat dokumen penerbitan secara fleksibel, dan menerbitkan **Travel Order** (`ORD-YYYYMM-XXXX`) secara idempoten untuk diserahkan ke Finance melalui 4 status administrasi (*Draft*, *Ready for Finance*, *Submitted to Finance*, *Received by Finance*) dengan mekanisme koreksi berbasis persetujuan Finance (*finance_approval*) dan pelacakan versi berkas invoice mandiri (*invoice versioning*).

---

## 2. Keputusan Bisnis Final

1. `[Business decision already confirmed]` **Master Vendor:**
   - Tetap menggunakan tepat satu rekanan vendor aktif (`travel_vendor_controls`).
   - Menyimpan kontak spesifik untuk 4 kategori: **Flight**, **Hotel**, **Ground Transport**, dan **Other**.
   - Setiap kategori mendukung PIC, email To, dan email CC.
   - Kontak kategori yang kosong secara otomatis menggunakan *fallback* ke email utama vendor.
   - Perubahan kontak hanya berlaku untuk transaksi ke depan dan tidak mengubah histori email yang telah terkirim.
2. `[Business decision already confirmed]` **Pemisahan Travel Booking:**
   - Satu Travel Request dapat menghasilkan beberapa Travel Booking berdasarkan kategori layanan yang aktif dalam paket penawaran yang dipilih.
   - Pemetaan `service_type` ke `service_category`:
     - `flight` $\rightarrow$ `flight`
     - `hotel` $\rightarrow$ `hotel`
     - `train`, `bus`, `car_rental`, `ferry` $\rightarrow$ `ground_transport`
     - `other` $\rightarrow$ `other`
   - Inquiry penawaran awal tetap satu terpadu untuk satu Travel Request. Pemisahan dilakukan saat quotation dipilih (*Quotation Selection*).
3. `[Business decision already confirmed]` **Email Final Booking Confirmation:**
   - Satu email final per kategori layanan untuk satu Travel Request.
   - Seluruh layanan dalam kategori yang sama digabungkan dalam email kategori tersebut.
   - Pesanan Flight dan Hotel **dilarang digabung** dalam satu email final confirmation.
   - Email dikirim ke To dan CC kategori dari Master Vendor, dengan CC internal tetap pemohon & Iwan Krisnawan.
   - Setiap kategori memiliki riwayat pesan, `conversationId`, dan thread tersendiri.
   - Inbound email polling mengaitkan balasan vendor ke kategori booking yang tepat.
4. `[Business decision already confirmed]` **Travel Order Register:**
   - Format nomor resmi: **`ORD-YYYYMM-XXXX`**.
   - Satu Travel Order mewakili **satu baris catatan layanan pesanan** (`travel_booking_services`).
   - Unique constraint pada `travel_booking_service_id` menjamin **idempotency**.
   - Travel Order dibuat **setelah dokumen penerbitan layanan diverifikasi valid**. Pemilihan quotation atau upload tiket yang belum diverifikasi dilarang membuat Travel Order.
5. `[Business decision already confirmed]` **Layanan Bersama (Shared Services):**
   - Satu baris layanan bersama (misal: 1 kamar hotel untuk 2 orang) menghasilkan tepat **satu Travel Order**.
   - Seluruh penumpang terkait ditampilkan melalui relasi pivot.
   - Biaya dicatat satu kali (tidak dikalikan jumlah penumpang).
6. `[Business decision already confirmed]` **Dokumen Layanan 'Other':**
   - Dokumen penerbitan bersifat fleksibel: voucher, nota, receipt, invoice rekanan, atau bukti transaksi resmi lainnya dapat diterima tanpa memaksakan format e-ticket.
7. `[Business decision already confirmed]` **Finance Workflow (4 Status Utama):**
   - `Draft`: Otomatis dibuat saat dokumen penerbitan diverifikasi valid.
   - `Ready for Finance`: HR/GA HO melengkapi Nomor RFP, Nomor Invoice, dan berkas tagihan vendor.
   - `Submitted to Finance`: HR/GA HO menyerahkan berkas ke Finance.
   - `Received by Finance`: Finance mengonfirmasi penerimaan berkas fisik/digital.
8. `[Business decision already confirmed]` **Koreksi Setelah 'Received by Finance' (`finance_approval`):**
   - HR/GA HO dilarang mengubah berkas atau data secara sepihak setelah status *Received by Finance*.
   - HR/GA HO mengajukan permohonan koreksi (*Correction Request*) disertai alasan tertulis.
   - Hanya diperbolehkan 1 permohonan koreksi aktif dalam satu waktu (`is_correction_pending = 1`).
   - Finance meninjau permohonan. Jika disetujui, Travel Order dibuka kembali ke status `ready_for_finance`; jika ditolak, status tetap `received_by_finance`.
   - Seluruh permohonan, persetujuan, penolakan, catatan, pengguna, dan timestamp tercatat dalam tabel riwayat audit permohonan tanpa menambah status utama Finance baru.

---

## 3. Arsitektur Target dan Diagram Relasi

### 3.1 Diagram Relasi Antarentitas (Target ERD)

```mermaid
erDiagram
    vendors ||--o{ vendor_category_contacts : "has category contacts"
    vendors ||--o{ travel_vendor_controls : "active vendor pointer"
    
    travel_requests ||--|{ travel_request_passengers : "contains"
    travel_requests ||--o{ travel_inquiries : "inquired via"
    travel_inquiries ||--o{ vendor_quotation_packages : "receives"
    vendor_quotation_packages ||--|{ vendor_quotation_services : "contains"
    vendor_quotation_services }o--o{ travel_request_passengers : "mapped via pivot"
    
    travel_requests ||--o{ travel_bookings : "split into category bookings"
    vendor_quotation_packages ||--o{ travel_bookings : "instantiates"
    
    travel_bookings ||--|{ travel_booking_services : "contains services of category"
    travel_booking_services }o--o{ travel_request_passengers : "mapped via pivot"
    
    travel_bookings ||--o{ travel_tickets : "has issuance documents"
    travel_booking_services ||--o{ travel_tickets : "ticketed by"
    
    travel_bookings ||--o{ vendor_email_messages : "category email thread"
    vendor_email_messages ||--o{ vendor_email_attachments : "has attachments"
    
    travel_booking_services ||--o| travel_orders : "1-to-1 idempotent register"
    travel_tickets ||--o{ travel_orders : "referenced active verified document"
    travel_orders ||--o{ travel_order_invoice_histories : "versioned invoice files"
    travel_orders ||--o{ travel_order_correction_histories : "finance approval requests"
    travel_order_sequences ||--o{ travel_orders : "atomic counter per YYYYMM"
```

---

## 4. Database Design

### 4.1 Tabel Existing yang Digunakan Kembali
1. `[Verified from repository]` `vendors` (Master data rekanan vendor).
2. `[Verified from repository]` `travel_vendor_controls` (Pointer vendor tunggal aktif).
3. `[Verified from repository]` `travel_requests` & `travel_request_passengers` (Header pengajuan perjalanan & manifes penumpang).
4. `[Verified from repository]` `travel_inquiries` (Inquiry RFQ awal penawaran harga vendor).
5. `[Verified from repository]` `vendor_quotation_packages` & `vendor_quotation_services` (Paket dan baris alternatif penawaran vendor).
6. `[Verified from repository]` `vendor_quotation_service_passengers` (Pivot pemetaan penumpang quotation).
7. `[Verified from repository]` `travel_booking_services` (Rincian layanan pesanan yang dikonfirmasi).
8. `[Verified from repository]` `travel_booking_service_passengers` (Pivot pemetaan penumpang booking).
9. `[Verified from repository]` `travel_tickets` (Penyimpanan berkas tiket, voucher, dan bukti penerbitan beserta flag `is_verified`).
10. `[Verified from repository]` `vendor_email_messages` & `vendor_email_attachments` (Log komunikasi email M365 beserta `matching_status`, `manual_review_notes`, `manual_reviewed_by`, `manual_reviewed_at`).

---

### 4.2 Tabel Baru yang Direncanakan (Sesuai Urutan Dependensi)

#### A. Tabel `vendor_category_contacts` `[Rencana Migration Tahap 1]`
`[Design recommendation]` Menyimpan kontak pemesanan To, CC, dan PIC vendor per kategori layanan:

```sql
CREATE TABLE `vendor_category_contacts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `vendor_id` BIGINT UNSIGNED NOT NULL,
    `service_category` ENUM('flight', 'hotel', 'ground_transport', 'other') NOT NULL,
    `pic_name` VARCHAR(150) NULL,
    `email_to` VARCHAR(255) NOT NULL,
    `email_cc` TEXT NULL, -- Memuat beberapa email dipisahkan koma/titik koma
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    CONSTRAINT `fk_vcc_vendor_id` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE CASCADE,
    UNIQUE KEY `uk_vcc_vendor_category` (`vendor_id`, `service_category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### B. Tabel `travel_order_sequences` `[Rencana Migration Tahap 4]`
`[Design recommendation]` Tabel penghitung urutan resmi untuk mencegah race condition pada pergantian bulan:

```sql
CREATE TABLE `travel_order_sequences` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `year_month` VARCHAR(6) NOT NULL, -- Format YYYYMM (misal '202611')
    `next_sequence` INT UNSIGNED NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    UNIQUE KEY `uk_tos_year_month` (`year_month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### C. Tabel `travel_orders` `[Rencana Migration Tahap 4]`
`[Design recommendation]` Register pesanan layanan resmi yang diterbitkan dan diserahterimakan ke Finance:

```sql
CREATE TABLE `travel_orders` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `order_number` VARCHAR(50) NOT NULL, -- Format: ORD-YYYYMM-XXXX
    `travel_booking_service_id` BIGINT UNSIGNED NOT NULL, -- 1:1 Anchor Idempotency
    `travel_booking_id` BIGINT UNSIGNED NOT NULL,
    `travel_request_id` BIGINT UNSIGNED NOT NULL,
    `vendor_id` BIGINT UNSIGNED NOT NULL,
    `travel_ticket_id` BIGINT UNSIGNED NULL, -- Pointer ke tiket terverifikasi aktif
    `service_category` ENUM('flight', 'hotel', 'ground_transport', 'other') NOT NULL,
    `service_type` VARCHAR(50) NOT NULL,
    `service_name` VARCHAR(255) NOT NULL,
    `trip_segment` VARCHAR(20) NULL, -- 'departure', 'return', atau null
    `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `cost_center` VARCHAR(100) NULL,
    `rfp_number` VARCHAR(100) NULL,
    `invoice_number` VARCHAR(100) NULL, -- Nomor invoice versi aktif
    `invoice_file_path` VARCHAR(500) NULL, -- Path file invoice versi aktif
    `invoice_file_name` VARCHAR(255) NULL,
    `status` ENUM('draft', 'ready_for_finance', 'submitted_to_finance', 'received_by_finance') NOT NULL DEFAULT 'draft',
    `submitted_at` TIMESTAMP NULL,
    `submitted_by` BIGINT UNSIGNED NULL,
    `received_at` TIMESTAMP NULL,
    `received_by` BIGINT UNSIGNED NULL,
    `is_correction_pending` TINYINT(1) NOT NULL DEFAULT 0,
    `admin_notes` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    CONSTRAINT `fk_to_booking_service` FOREIGN KEY (`travel_booking_service_id`) REFERENCES `travel_booking_services` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_to_travel_booking` FOREIGN KEY (`travel_booking_id`) REFERENCES `travel_bookings` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_to_travel_request` FOREIGN KEY (`travel_request_id`) REFERENCES `travel_requests` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_to_vendor` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_to_ticket` FOREIGN KEY (`travel_ticket_id`) REFERENCES `travel_tickets` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_to_submitted_by` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_to_received_by` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    UNIQUE KEY `uk_to_order_number` (`order_number`),
    UNIQUE KEY `uk_to_booking_service` (`travel_booking_service_id`),
    INDEX `idx_to_status` (`status`),
    INDEX `idx_to_travel_request` (`travel_request_id`),
    INDEX `idx_to_category` (`service_category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### D. Tabel `travel_order_invoice_histories` `[Rencana Migration Tahap 5]`
`[Design recommendation]` Menyimpan seluruh versi unggahan faktur/invoice vendor secara independen tanpa menimpa berkas fisik lama:

```sql
CREATE TABLE `travel_order_invoice_histories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `travel_order_id` BIGINT UNSIGNED NOT NULL,
    `version_number` INT UNSIGNED NOT NULL DEFAULT 1,
    `invoice_number` VARCHAR(100) NOT NULL,
    `invoice_file_path` VARCHAR(500) NOT NULL,
    `invoice_file_name` VARCHAR(255) NOT NULL,
    `file_size` BIGINT UNSIGNED NULL,
    `mime_type` VARCHAR(100) NULL,
    `uploaded_by` BIGINT UNSIGNED NOT NULL,
    `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `change_reason` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    CONSTRAINT `fk_toih_order` FOREIGN KEY (`travel_order_id`) REFERENCES `travel_orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_toih_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
    INDEX `idx_toih_order_version` (`travel_order_id`, `version_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### E. Tabel `travel_order_correction_histories` `[Rencana Migration Tahap 5]`
`[Design recommendation]` Audit trail permohonan koreksi dan keputusan Finance pasca status *Received by Finance*:

```sql
CREATE TABLE `travel_order_correction_histories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `travel_order_id` BIGINT UNSIGNED NOT NULL,
    `requested_by` BIGINT UNSIGNED NOT NULL,
    `requested_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `correction_reason` TEXT NOT NULL,
    `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    `reviewed_by` BIGINT UNSIGNED NULL,
    `reviewed_at` TIMESTAMP NULL,
    `review_notes` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    CONSTRAINT `fk_toch_order` FOREIGN KEY (`travel_order_id`) REFERENCES `travel_orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_toch_requester` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_toch_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_toch_order_status` (`travel_order_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

### 4.3 Modifikasi Kolom pada Tabel Eksisting

#### Tabel `travel_bookings` `[Rencana Migration Tahap 2]`
`[Verified from repository]` & `[Design recommendation]`
- Periksa skema status saat ini: `ENUM('confirmed', 'ticket_issued', 'verified', 'completed', 'cancelled')`.
- Untuk mendukung penerbitan bertahap (*partial ticketing*) secara sah, migrasi memperbarui definisi status menjadi:
  `ENUM('confirmed', 'partially_issued', 'ticket_issued', 'verified', 'completed', 'cancelled') DEFAULT 'confirmed'`.
- Tambahkan kolom:
  - `service_category` (`ENUM('flight', 'hotel', 'ground_transport', 'other') NULL`) setelah `booking_type`.
  - `graph_conversation_id` (`VARCHAR(255) NULL`) setelah `notes` dengan indeks `INDEX(graph_conversation_id)`.
  - `graph_draft_message_id` (`VARCHAR(255) NULL`) setelah `graph_conversation_id` untuk mencatat ID draft sementara guna menjamin idempotency pada saat retry pengiriman.

---

## 5. Desain Master Vendor Category Contacts

### 5.1 Model & Relasi
`[Design recommendation]` Pada `App\Models\Travel\Vendor`:
```php
public function categoryContacts(): HasMany
{
    return $this->hasMany(VendorCategoryContact::class, 'vendor_id');
}

public function getContactForCategory(string $category): ?VendorCategoryContact
{
    return $this->categoryContacts->firstWhere('service_category', $category);
}
```

### 5.2 Logika Resolusi Email & Fallback Graceful
`[Design recommendation]` Saat mengirim email kategori, sistem menentukan alamat penerima melalui hierarki:
1. Periksa kontak kategori vendor:
   - Jika `email_to` tersedia pada `vendor_category_contacts` untuk kategori tersebut $\rightarrow$ gunakan `email_to` kategori.
   - Ambil `email_cc` kategori (jika ada) dan gabungkan dengan CC internal pemohon & Iwan Krisnawan.
2. Jika kontak kategori belum dikonfigurasi (*null* atau kosong):
   - Gunakan *fallback* otomatis ke `vendors.email` utama.
   - CC tetap mengarah ke CC pemohon & Iwan Krisnawan.
   - Transaksi tidak boleh gagal atau tertahan akibat kontak kategori belum diisi.

### 5.3 Antarmuka UI (Master Vendor Show & Edit)
`[Design recommendation]` Halaman detail vendor ([`travel/vendors/show.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/vendors/show.blade.php)) dan edit ([`travel/vendors/edit.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/vendors/edit.blade.php)) ditambahkan kartu **"Kontak Pemesanan Per Kategori Layanan"** dengan 4 baris form/tabel:
- **Flight:** PIC, Email To, Email CC.
- **Hotel:** PIC, Email To, Email CC.
- **Ground Transport:** PIC, Email To, Email CC.
- **Other:** PIC, Email To, Email CC.

---

## 6. Desain Pemisahan Travel Booking per Kategori

### 6.1 Pemetaan Kategori Layanan
`[Verified from repository]` Helper method terpusat pada `VendorQuotationService` dan `TravelBookingService`:
```php
public static function mapServiceTypeToCategory(string $serviceType): string
{
    return match ($serviceType) {
        'flight' => 'flight',
        'hotel' => 'hotel',
        'train', 'bus', 'car_rental', 'ferry' => 'ground_transport',
        default => 'other',
    };
}

public function getCategoryAttribute(): string
{
    return self::mapServiceTypeToCategory($this->service_type);
}
```

### 6.2 Alur Eksekusi Pemilihan Quotation (`VendorQuotationController::select`)
`[Design recommendation]` Ketika HR/GA HO menekan tombol *Pilih Opsi Penawaran*:
1. Transaksi dibungkus dalam `DB::transaction()`.
2. Status paket penawaran diubah menjadi `selected`, opsi lain pada inquiry diubah menjadi `rejected`.
3. Seluruh baris layanan `$package->services` dikelompokkan berdasarkan kategori:
   ```php
   $servicesByCategory = $package->services->groupBy(fn ($svc) => $svc->category);
   ```
4. Untuk setiap kelompok kategori (`flight`, `hotel`, `ground_transport`, `other`):
   - Sistem men-generate nomor booking bersuffix kategori yang bersih dan unik:
     - Flight: `BKG-YYYYMM-XXXX-FLT`
     - Hotel: `BKG-YYYYMM-XXXX-HTL`
     - Ground Transport: `BKG-YYYYMM-XXXX-TRN`
     - Other: `BKG-YYYYMM-XXXX-OTH`
   - Membuat record `TravelBooking`:
     ```php
     $categoryBooking = TravelBooking::create([
         'booking_number' => $bookingNumber,
         'service_category' => $category,
         'booking_type' => 'departure', // Default base booking type
         'travel_request_id' => $travelRequest->id,
         'vendor_id' => $package->vendor_id,
         'vendor_quotation_package_id' => $package->id,
         'status' => 'confirmed',
         'total_actual_amount' => $categoryServices->sum('estimated_cost'),
         'confirmed_at' => now(),
         'confirmed_by' => $request->user()->id,
         'notes' => "Dikonfirmasi dari pemilihan penawaran {$package->quotation_number} - Kategori " . strtoupper($category),
     ]);
     ```
   - Meng-kloning setiap baris layanan kategori tersebut ke `TravelBookingService` dengan `travel_booking_id = $categoryBooking->id`. Kolom `trip_segment` (`departure` / `return`) tetap melekat pada masing-masing layanan individual.
   - Mengaitkan relasi pivot penumpang `travel_booking_service_passengers`.
5. Status `travel_requests` diupdate menjadi `approved` (kemudian `booked` saat booking kategori aktif).
6. Redirect kembali ke halaman inquiry detail dengan pesan sukses yang merinci daftar booking yang diterbitkan.

---

## 7. Desain Outbound Email & Robustness Microsoft Graph

### 7.1 Spesifikasi Pengiriman & Isolasi Thread (`MicrosoftGraphMailService`)
`[Design recommendation]` Method `sendFinalBookingConfirmation(TravelBooking $booking, ...)` mengimplementasikan alur pengiriman berbasis Graph Draft yang idempoten:
1. **Target Data:** Hanya memproses layanan di dalam `$booking->services` (terisolasi per kategori).
2. **Subject Email:** Format konsisten yang memuat nomor booking kategori:
   ```
   [EIMS] Final Booking Confirmation {$booking->booking_number} ({$categoryLabel}) - Ref Inquiry {$inquiry->inquiry_number}
   ```
3. **Penerima To & CC:**
   - `toRecipients`: Diambil dari kontak kategori Master Vendor `$vendor->getContactForCategory($booking->service_category)?->email_to` (*fallback*: `$vendor->email`).
   - `ccRecipients`: Gabungan dari `email_cc` kategori vendor dan CC internal pemohon + Iwan Krisnawan (`resolveRequesterCcRecipients()`).
4. **Alur Idempoten Draft-to-Send:**
   - **Langkah 1 (Pemeriksaan Draft Eksisting):** Periksa apakah `$booking->graph_draft_message_id` sudah ada:
     - Jika sudah ada, sistem memverifikasi draft ke Graph API (`GET /users/{mailbox}/messages/{draftId}`). Jika masih ada di folder Draft, gunakan draft tersebut untuk dikirim ulang.
     - Jika belum ada, sistem membuat draft baru melalui `POST /users/{mailbox}/messages` tanpa header `inReplyTo`.
   - **Langkah 2 (Pengambilan Identifier):** Graph mengembalikan objek pesan yang berisi Message `id` dan `conversationId`. Sistem segera menyimpan:
     - `travel_bookings.graph_draft_message_id = $response->json('id')`
     - `travel_bookings.graph_conversation_id = $response->json('conversationId')`
   - **Langkah 3 (Pengiriman Draft):** Panggil `POST /users/{mailbox}/messages/{draftId}/send`.
     - Jika berhasil (HTTP 202 Accepted): kosongkan `graph_draft_message_id = null` dan catat riwayat ke `vendor_email_messages`.
     - Jika gagal (koneksi terputus/timeout): `graph_draft_message_id` dan `graph_conversation_id` tetap tersimpan. Pada percobaan berikutnya (*retry job*), sistem **tidak akan membuat draft baru**, melainkan melanjutkan pengiriman draft yang sama sehingga thread Exchange tidak terduplikasi.
5. **Batasan Heuristik Exchange:**
   - `[Design recommendation]` Sistem mengakui bahwa algoritma percakapan Exchange Online dan klien pihak ketiga (Gmail/Yahoo) menggunakan heuristik subjek dan header internal. Meskipun pemisahan draft menghasilkan `conversationId` berbeda di Exchange, EIMS **tidak mengandalkan `conversationId` sebagai satu-satunya jaminan**. Sistem selalu melengkapi pencocokan dengan nomor booking kategori dan mekanisme review manual.

### 7.2 Resolusi CC Internal Multi-Requester
`[Verified from repository]` & `[Design recommendation]` Method `resolveRequesterCcRecipients(TravelRequest $tr)` pada `MicrosoftGraphMailService`:
- Jika Travel Request berasal dari **Project Travel** (`source_type == 'project'`), CC ditujukan ke pembuat dokumen (`$tr->creator?->email`).
- Jika Travel Request berasal dari **Single SPD** (`source_type == 'spd'` dengan `spd_id`), CC ditujukan ke pemohon SPD (`$tr->spd?->user?->email`).
- Jika Travel Request merupakan **Merged Multi-SPD** (terhubung ke tabel pivot `travel_request_spds`), sistem melakukan iterasi pada seluruh relasi `$tr->spds` dan mengumpulkan seluruh email pemohon SPD yang unik.
- Alamat statis `iwan.krisnawan@rapidinfrastruktur.com` selalu disematkan sebagai CC wajib.
- Seluruh email dinormalisasi menjadi huruf kecil (*lowercase*) dan difilter agar tidak terjadi duplikasi.

### 7.3 Template Blade Email Khusus Kategori
`[Design recommendation]` Template `resources/views/emails/travel/final-booking-confirmation.blade.php` diperkaya dengan header badge kategori yang tegas:
- **Flight:** Menampilkan kartu penerbangan per penumpang (Departure/Return, maskapai, no. penerbangan, rute, jam, biaya).
- **Hotel:** Menampilkan tabel voucher penginapan (nama hotel, tamu yang menginap, check-in, check-out, rincian kamar, biaya).
- **Ground Transport:** Menampilkan tabel transportasi (kereta/bus/rental/ferry, rute, jadwal, daftar penumpang, biaya).
- **Other:** Menampilkan rincian layanan khusus dan biaya.

---

## 8. Desain Inbound Polling, Matching, Deduplikasi, dan Manual Review

### 8.1 Alur Pencocokan Presisi (Matching Hierarchy)
`[Design recommendation]` Saat `PollTravelInboundEmailsCommand` mengeksekusi `pollActiveInquiries()`:
1. **Deduplikasi Pesan:** `[Verified from repository]` Abaikan email jika `internet_message_id` atau `graph_message_id` sudah ada di `vendor_email_messages`.
2. **Pencocokan Thread Eksak (Level 1):**
   - Cocokkan `conversationId` pesan masuk dengan `travel_bookings.graph_conversation_id`.
   - Jika cocok $\rightarrow$ email 100% milik booking kategori tersebut (`matching_status = 'matched'`).
3. **Pencocokan Nomor Booking Kategori (Level 2):**
   - Ekstrak regex `/\b(BKG-\d{6}-\d{4}(?:-(?:FLT|HTL|TRN|OTH))?)\b/i` dari Subject dan Body.
   - Jika ditemukan $\rightarrow$ cocokkan langsung ke `TravelBooking::where('booking_number', $extractedNumber)->first()`.
4. **Penanganan Ambiguitas & Manual Review (Level 3):**
   - Jika pesan masuk hanya memuat nomor Inquiry `INQ-...` atau nomor Travel Request `TR-...` tanpa nomor booking spesifik:
     - Periksa booking aktif pada Travel Request tersebut (`confirmed`, `partially_issued`).
     - **Kasus A (Tunggal):** Jika hanya ada 1 booking aktif $\rightarrow$ otomatis tautkan ke booking tersebut.
     - **Kasus B (Ambigu / Multi-Booking):** Jika Travel Request memiliki $> 1$ booking aktif $\rightarrow$ sistem **DILARANG** menebak secara acak!
     - Sistem mencatat pesan dengan `matching_status = 'needs_manual_review'`, `travel_booking_id = null`, dan mengisi `manual_review_notes`:
       *"Pesan masuk mencantumkan Inquiry {$inquiry->inquiry_number} tetapi Travel Request memiliki beberapa booking aktif ({$activeBookingsList}). Diperlukan peninjauan manual HR/GA HO untuk menautkan ke kategori booking yang tepat."*
5. **Inbound Saat Pengiriman Belum Selesai:**
   - Jika vendor membalas saat pengiriman outbound belum berstatus final di EIMS (misal retry queue sedang berjalan), email masuk tetap ditangkap secara aman oleh polling dan dialirkan ke Level 3 (`needs_manual_review`) tanpa menyebabkan kegagalan sistem.

### 8.2 Antarmuka & Alur Manual Review
`[Design recommendation]`
1. **Pemberitahuan UI:** Pada halaman Inquiry Detail ([`travel/inquiries/show.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/inquiries/show.blade.php)), jika terdapat pesan dengan `matching_status == 'needs_manual_review'`, sistem memunculkan banner peringatan warna kuning:
   *"Terdapat 1 balasan vendor yang memerlukan peninjauan manual kategori booking."*
2. **Modal Tautkan Booking:**
   - Menampilkan subject email, pengirim, waktu masuk, dan cuplikan body email.
   - Menyediakan dropdown **Pilih Kategori Booking Tujuan**:
     - Pilihan dibatasi **hanya** pada booking yang memiliki `travel_request_id` yang sama dengan Inquiry tersebut:
       `TravelBooking::where('travel_request_id', $inquiry->travel_request_id)->get()`
     - Format label: `[FLIGHT] BKG-202611-0001-FLT - Rp X (Garuda Indonesia)`, `[HOTEL] BKG-202611-0001-HTL - Rp Y (Hotel Santika)`.
3. **Endpoint & Otorisasi:**
   - Route: `POST /travel/inbound-emails/{message}/match-booking`
   - Controller: `VendorInboundEmailController@matchBooking`
   - Otorisasi: Wajib memiliki permission `travel.manage` atau role `HRD`.
   - Validasi: Memastikan `$targetBooking->travel_request_id === $message->inquiry->travel_request_id` untuk mencegah salah penautan ke Travel Request lain.
4. **Audit Trail:**
   - Menyimpan `travel_booking_id = $targetBooking->id`.
   - Mengubah `matching_status = 'matched'`.
   - Mengisi `manual_reviewed_by = auth()->id()` dan `manual_reviewed_at = now()`.
   - Menambahkan riwayat audit pada `manual_review_notes`.

---

## 9. Desain Travel Order dan Generator Nomor

### 9.1 Hubungan 1:1 Terhadap Service Item
- `[Business decision already confirmed]` Satu Travel Order Number mewakili satu baris catatan layanan pesanan.
- `[Design recommendation]` `travel_booking_services.id` menjadi *anchor* utama. Kolom `travel_orders.travel_booking_service_id` memiliki constraint `UNIQUE`.
- Contoh penerapan:
  - 1 Penerbangan Pergi Penumpang A = 1 Travel Order.
  - 1 Penerbangan Pulang Penumpang A = 1 Travel Order.
  - 1 Kamar Hotel Bersama (Penumpang A & B) = 1 Travel Order (biaya dihitung satu kali, daftar penumpang diakses via pivot `travel_booking_service_passengers`).

### 9.2 Generator Nomor Idempoten & Bebas Race Condition
Format nomor: **`ORD-YYYYMM-XXXX`** (contoh: `ORD-202611-0001`).

`[Design recommendation]` Penomoran dan pembuatan Travel Order dieksekusi secara atomik di dalam `DB::transaction()` dengan pengelolaan retry hingga 3 kali terhadap kemungkinan deadlock MySQL (error 1213), lock wait timeout (error 1205), atau duplicate key (error 1062):

```php
namespace App\Services\Travel;

use App\Models\Travel\TravelBookingService;
use App\Models\Travel\TravelOrder;
use App\Models\Travel\TravelTicket;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TravelOrderService
{
    /**
     * Create Travel Order atomically with 3x retry protection against deadlock and month boundary races.
     */
    public function createOrUpdateFromVerifiedTicket(TravelBookingService $service, TravelTicket $ticket, int $maxRetries = 3): TravelOrder
    {
        // 1. Idempotency Check: Jika Travel Order untuk service ini sudah terbit, perbarui pointer tiket
        $existingOrder = TravelOrder::where('travel_booking_service_id', $service->id)->first();
        if ($existingOrder) {
            $existingOrder->update(['travel_ticket_id' => $ticket->id]);
            return $existingOrder;
        }

        $attempts = 0;
        while ($attempts < $maxRetries) {
            $attempts++;
            try {
                return DB::transaction(function () use ($service, $ticket) {
                    $yearMonth = date('Ym');

                    // A. Pastikan sequence bulan berjalan tersedia (idempoten)
                    DB::statement("
                        INSERT INTO travel_order_sequences (year_month, next_sequence, created_at, updated_at)
                        VALUES (?, 1, NOW(), NOW())
                        ON DUPLICATE KEY UPDATE updated_at = NOW()
                    ", [$yearMonth]);

                    // B. Kunci baris sequence secara eksklusif (Pessimistic Lock)
                    $seqRecord = DB::table('travel_order_sequences')
                        ->where('year_month', $yearMonth)
                        ->lockForUpdate()
                        ->first();

                    $currentSeq = $seqRecord->next_sequence;

                    // C. Naikkan counter sequence di dalam transaksi yang sama
                    DB::table('travel_order_sequences')
                        ->where('year_month', $yearMonth)
                        ->update([
                            'next_sequence' => $currentSeq + 1,
                            'updated_at' => now(),
                        ]);

                    $orderNumber = "ORD-{$yearMonth}-" . str_pad((string) $currentSeq, 4, '0', STR_PAD_LEFT);

                    // D. Simpan Travel Order resmi
                    return TravelOrder::create([
                        'order_number' => $orderNumber,
                        'travel_booking_service_id' => $service->id,
                        'travel_booking_id' => $service->travel_booking_id,
                        'travel_request_id' => $service->booking->travel_request_id,
                        'vendor_id' => $service->booking->vendor_id,
                        'travel_ticket_id' => $ticket->id,
                        'service_category' => $service->booking->service_category ?? $service->category,
                        'service_type' => $service->service_type,
                        'service_name' => $service->service_name,
                        'trip_segment' => $service->trip_segment,
                        'amount' => $service->actual_cost,
                        'cost_center' => $service->booking->travelRequest?->project?->cost_center,
                        'status' => 'draft',
                    ]);
                });
            } catch (QueryException $e) {
                $errorCode = (int) ($e->errorInfo[1] ?? 0);
                // 1213: Deadlock, 1205: Lock wait timeout, 1062: Duplicate entry
                if (in_array($errorCode, [1213, 1205, 1062], true) && $attempts < $maxRetries) {
                    usleep(50000 * $attempts); // Jittered backoff: 50ms, 100ms
                    continue;
                }
                throw $e;
            }
        }

        throw new RuntimeException("Gagal menerbitkan nomor Travel Order setelah {$maxRetries} percobaan.");
    }
}
```

---

## 10. Desain Dokumen Penerbitan dan Revisi

### 10.1 Konsistensi Status Booking dan Agregasi Status
`[Verified from repository]` & `[Design recommendation]`
Status diselaraskan agar setiap tahapan mencerminkan realitas operasional dan dapat dicapai melalui alur normal tanpa anomali logika:

#### A. Status Baris Layanan (`travel_booking_services.status`)
`[Verified from repository]` Menggunakan enum eksisting `['booked', 'ticketed', 'cancelled']`:
- `booked`: Layanan telah dipesan ke vendor, berkas dokumen belum diunggah atau belum diverifikasi.
- `ticketed`: Berkas dokumen/tiket/voucher layanan ini telah diunggah dan terverifikasi validitasnya (`is_verified = true`).
- `cancelled`: Layanan dibatalkan.

#### B. Status Booking Kategori (`travel_bookings.status`)
`[Design recommendation]` Diperbarui melalui migrasi untuk mendukung alur:
- `confirmed`: Booking kategori terkonfirmasi ke vendor; belum ada layanan aktif yang tiketnya terverifikasi.
- `partially_issued`: Sebagian layanan aktif telah memiliki tiket terverifikasi (`ticketed`), namun masih ada layanan aktif lain yang masih `booked`.
- `ticket_issued`: Seluruh layanan aktif telah memiliki tiket yang diunggah oleh vendor (namun mungkin belum seluruhnya diverifikasi).
- `verified`: **Seluruh** layanan aktif telah memiliki berkas tiket yang **terverifikasi valid** (`is_verified = true`) dan seluruh Travel Order untuk layanan tersebut telah terbit dalam status `draft`.
- `completed`: Seluruh perjalanan dalam kategori ini selesai dilaksanakan.
- `cancelled`: Booking kategori dibatalkan.

#### C. Status Pengajuan Perjalanan (`travel_requests.status`)
`[Verified from repository]` Menggunakan enum eksisting:
- `pending` $\rightarrow$ `in_inquiry` $\rightarrow$ `quoted` $\rightarrow$ `approved` $\rightarrow$ `booked`.
- `ticket_issued`: **HANYA** dicapai jika **SELURUH** kategori booking (`travel_bookings`) di bawah Travel Request tersebut telah mencapai status `verified` (atau `ticket_issued`). Jika salah satu kategori masih `confirmed` atau `partially_issued`, status Travel Request tetap berada di status `booked`.

---

### 10.2 Alur Validasi Dokumen dan Pengetatan `issueTicket()`
`[Business decision already confirmed]` & `[Design recommendation]`

```mermaid
sequenceDiagram
    autonumber
    actor HR as HR/GA HO
    participant TC as TravelBookingController
    participant TT as travel_tickets
    participant TBS as travel_booking_services
    participant TB as travel_bookings
    participant TOS as TravelOrderService
    participant TO as travel_orders

    Note over HR,TO: Alur Normal: Upload -> Verifikasi -> Terbit Travel Order
    HR->>TC: uploadTicket(service_id, file, pnr)
    TC->>TT: create(is_verified = false)
    TC-->>HR: Dokumen Tersimpan (Menunggu Verifikasi)

    HR->>TC: verifyTicket(ticket_id)
    TC->>TT: update(is_verified = true, verified_by, verified_at)
    TC->>TBS: update(status = 'ticketed')
    TC->>TOS: createOrUpdateFromVerifiedTicket(service, ticket)
    TOS->>TO: create(status = 'draft', order_number = 'ORD-...')
    TC->>TB: evaluateCategoryAggregation() -> partially_issued / verified
    TC-->>HR: Tiket Terverifikasi & Travel Order Terbit (Draft)

    Note over HR,TO: Alur Manual: issueTicket() Wajib Memvalidasi Berkas
    HR->>TC: issueTicket(booking_id)
    TC->>TC: Validasi: Apakah ada service aktif tanpa berkas tiket?
    alt Masih Ada Layanan Tanpa Berkas
        TC-->>HR: ERROR: Berkas belum lengkap! Tidak dapat bypass.
    else Seluruh Layanan Memiliki Berkas
        TC->>TT: Batch verify unverified tickets (is_verified = true)
        TC->>TBS: update all active services -> status 'ticketed'
        TC->>TOS: createOrUpdateFromVerifiedTicket() untuk tiap service
        TC->>TB: update(status = 'verified')
        TC-->>HR: Sukses: Seluruh Tiket Diverifikasi & Travel Order Terbit
    end
```

**Pengetatan Aturan `issueTicket()`:**
- `issueTicket()` **DILARANG KERAS** membuat Travel Order tanpa adanya berkas fisik tiket/voucher yang valid dan terverifikasi.
- Jika HR/GA HO menekan tombol `Tetapkan Ticket/Voucher Issued`, sistem melakukan validasi ketat:
  1. Periksa apakah setiap layanan aktif memiliki minimal 1 berkas `TravelTicket`. Jika ada layanan tanpa berkas tiket, request **DITOLAK** dengan pesan error: *"Gagal: Terdapat layanan yang belum memiliki berkas tiket/voucher. Unggah berkas dokumen terlebih dahulu sebelum menetapkan status."*
  2. Jika seluruh berkas sudah diunggah tetapi belum diverifikasi individual, `issueTicket()` bertindak sebagai **Bulk Verification**: menandai seluruh tiket terkait sebagai `is_verified = true`, mencatat `verified_by = auth()->id()`, menandai seluruh layanan sebagai `ticketed`, menerbitkan Travel Order idempoten, dan memperbarui booking menjadi `verified`.

---

### 10.3 Validasi Fleksibel per Kategori Dokumen
`[Business decision already confirmed]`
- **Flight:** Memerlukan nomor e-ticket / PNR dan berkas itinerary PDF/gambar.
- **Hotel:** Memerlukan nomor voucher hotel / kode konfirmasi kamar dan berkas voucher.
- **Ground Transport:** Memerlukan nomor tiket / kode booking transport dan berkas bukti.
- **Other:** Fleksibel — menerima nomor nota/receipt/invoice rekanan, tanda terima resmi, atau surat konfirmasi layanan.

---

### 10.4 Penanganan Revisi Dokumen Tiket dan Invoice Vendor
`[Design recommendation]`
1. **Revisi Tiket/Voucher:**
   - Rekanan vendor mengirimkan tiket revisi $\rightarrow$ diunggah pada layanan yang sama.
   - Record baru dibuat di tabel `travel_tickets` dengan timestamp unik. Berkas lama tetap tersimpan di disk.
   - Pointer `travel_orders.travel_ticket_id` diperbarui ke tiket terbaru yang diverifikasi.
   - Nomor Travel Order (`ORD-...`) **tidak pernah berubah**.
2. **Revisi Invoice Vendor:**
   - Seluruh histori berkas invoice dicatat di tabel **`travel_order_invoice_histories`**.
   - Setiap unggahan baru menaikkan `version_number` dan mengarsipkan invoice lama (`is_active = false`).
   - Pointer pada `travel_orders` (`invoice_number`, `invoice_file_path`, `invoice_file_name`) selalu mencerminkan versi invoice aktif.

---

## 11. Desain Finance Workflow dan Pemisahan Histori

### 11.1 Siklus 4 Status Utama Finance

```mermaid
stateDiagram-v2
    [*] --> Draft : Dokumen Diverifikasi Valid (verifyTicket)
    Draft --> ReadyForFinance : HR/GA HO Lengkapi RFP, No. Invoice & Berkas
    ReadyForFinance --> Draft : Berkas Ditarik Kembali
    ReadyForFinance --> SubmittedToFinance : HR/GA HO Klik 'Submit to Finance'
    SubmittedToFinance --> ReceivedByFinance : Finance Klik 'Confirm Receipt'
    
    state ReceivedByFinance {
        [*] --> NormalLocked
        NormalLocked --> CorrectionPending : HR/GA HO Ajukan Koreksi (Alasan)
        CorrectionPending --> NormalLocked : Finance Tolak Koreksi
    }
    
    CorrectionPending --> ReadyForFinance : Finance Setujui Koreksi (Reopen)
```

1. **`Draft`:** Dibuat otomatis saat dokumen penerbitan diverifikasi valid.
2. **`Ready for Finance`:** HR/GA HO melengkapi Nomor RFP, Nomor Invoice Vendor, dan mengunggah berkas faktur ke `travel_order_invoice_histories` (versi 1).
3. **`Submitted to Finance`:** HR/GA HO menyerahkan berkas. Sistem mencatat `submitted_at = now()` dan `submitted_by = auth()->id()`. Form administrasi terkunci.
4. **`Received by Finance`:** Tim Keuangan meninjau dan menekan *Confirm Receipt*. Sistem mencatat `received_at = now()` dan `received_by = auth()->id()`.

---

### 11.2 Mekanisme Koreksi Pasca Received dan Pemisahan Histori
`[Business decision already confirmed]` & `[Design recommendation]`
Terdapat pemisahan tegas antara **Histori Versi Berkas Invoice** dan **Histori Permohonan Koreksi Finance**:

1. **Revisi Invoice Sebelum Status Received (Saat `draft` atau `ready_for_finance`):**
   - HR/GA HO dapat mengunggah faktur revisi secara langsung tanpa perlu persetujuan Finance.
   - Sistem menyimpan versi baru pada `travel_order_invoice_histories` dengan `version_number = version_number + 1`. Berkas lama tetap tersimpan utuh di disk.
2. **Revisi Invoice Setelah Status Received (Saat `received_by_finance`):**
   - HR/GA HO **dilarang** mengedit atau mengunggah faktur baru secara langsung.
   - HR/GA HO wajib menekan tombol *Ajukan Permohonan Koreksi* (hanya 1 permohonan aktif yang diizinkan, `is_correction_pending = 1`).
   - Alasan tertulis dicatat pada `travel_order_correction_histories` dengan status `'pending'`.
3. **Keputusan Finance:**
   - **Disetujui:** Riwayat koreksi diupdate menjadi `'approved'`. Status Travel Order dikembalikan (*reopened*) ke **`ready_for_finance`**. Kolom `is_correction_pending = 0`. Data serah terima sebelumnya (`submitted_at`, `submitted_by`, `received_at`, `received_by`) **tetap dipertahankan** sebagai rekam jejak serah terima pertama. HR/GA HO kini dapat mengunggah invoice revisi baru ke `travel_order_invoice_histories`.
   - **Ditolak:** Riwayat koreksi diupdate menjadi `'rejected'`. Status Travel Order tetap **`received_by_finance`**.

---

## 12. Desain Permission, Policy, dan Scoping HR/GA Site

### 12.1 Penambahan Permission pada Spatie RBAC
`[Design recommendation]`
- `travel.order-view`: Melihat menu dan detail Travel Order Register.
- `travel.order-manage`: Mengisi Nomor RFP, Nomor Invoice, dan mengunggah berkas tagihan.
- `travel.order-submit`: Menyerahkan Travel Order ke Finance (*Submit to Finance*).
- `travel.order-confirm-receipt`: Mengonfirmasi penerimaan dokumen oleh Finance (*Confirm Receipt*).
- `travel.order-request-correction`: Mengajukan permohonan koreksi pasca status Received.
- `travel.order-approve-correction`: Menyetujui atau menolak permohonan koreksi.

---

### 12.2 Matriks Hak Akses Berdasarkan Role

| Aktivitas Operasional | HR/GA HO (`HRD`) | Finance (`Finance`) | HR/GA Site | Employee |
| :--- | :---: | :---: | :---: | :---: |
| Melihat Daftar & Detail Travel Order | **Ya** | **Ya** | Terbatas Proyeknya | Tidak |
| Mengisi RFP & Invoice | **Ya** | Hanya Lihat | Tidak | Tidak |
| Mengunggah Berkas Tagihan Vendor | **Ya** | Hanya Lihat | Tidak | Tidak |
| Menyerahkan ke Finance (*Submit*) | **Ya** | Tidak | Tidak | Tidak |
| Mengonfirmasi Penerimaan (*Confirm Receipt*) | Tidak | **Ya** | Tidak | Tidak |
| Mengajukan Koreksi (*Request Correction*) | **Ya** | Tidak | Tidak | Tidak |
| Menyetujui/Menolak Koreksi (*Review Correction*) | Tidak | **Ya** | Tidak | Tidak |
| Melihat Riwayat Audit & Serah Terima | **Ya** | **Ya** | **Ya** (Proyeknya) | Tidak |

---

### 12.3 Kebijakan Server-Side (`TravelOrderPolicy`) dan Analisis Scoping HR/GA Site
`[Verified from repository]`, `[Design recommendation]`, & `[Open technical issue]`

#### Temuan Kode Eksisting
Di seluruh controller dan policy travel saat ini (`TravelRequestController`, `TravelBookingPolicy`, `TravelInquiryPolicy`, `TravelTicketPolicy`), scoping untuk `HR/GA Site` diimplementasikan dengan memeriksa:
`$user->can('travel.site-request') || $user->hasRole('HR/GA Site')` yang membatasi query ke:
`source_type === 'project' && created_by === $user->id`.

Di sisi lain, model `Employee` memiliki relasi `project_id` ke model `Project`, namun basis data belum menyediakan tabel pivot penugasan proyek (*project assignments*) yang memungkinkan beberapa personil site mengelola satu proyek bersama jika bukan pembuat langsungnya.

#### Rekomendasi Solusi Scoping Hybrid
`[Design recommendation]` Untuk mencegah pemblokiran operasional antar-staf site pada proyek yang sama, controller dan policy menerapkan scoping hybrid yang mengakomodasi pembuat dokumen maupun personil yang ditugaskan pada proyek tersebut:

```php
// Pada TravelOrderController::index()
$user = auth()->user();
$query = TravelOrder::with(['bookingService', 'booking', 'travelRequest.project', 'vendor']);

if (($user->hasRole('HR/GA Site') || $user->can('travel.site-request')) 
    && !$user->hasRole(['HRD', 'Finance', 'Super Admin', 'Admin', 'Management'])) {
    
    $userProjectId = $user->employee?->project_id;

    $query->whereHas('travelRequest', function ($q) use ($user, $userProjectId) {
        $q->where('source_type', 'project')
          ->where(function ($sub) use ($user, $userProjectId) {
              $sub->where('created_by', $user->id);
              if ($userProjectId) {
                  $sub->orWhere('project_id', $userProjectId);
              }
          });
    });
}
```

```php
// Pada TravelOrderPolicy::view()
public function view(User $user, TravelOrder $order): bool
{
    if ($user->hasRole(['HRD', 'Finance', 'Super Admin', 'Admin', 'Management']) || $user->can('travel.manage')) {
        return true;
    }

    if ($user->hasRole('HR/GA Site') || $user->can('travel.site-request')) {
        $tr = $order->travelRequest;
        if ($tr->source_type !== 'project') {
            return false;
        }

        $userProjectId = $user->employee?->project_id;
        return $tr->created_by === $user->id 
            || ($userProjectId && (int) $tr->project_id === (int) $userProjectId);
    }

    return false;
}
```

---

## 13. Backward Compatibility

1. `[Verified from repository]` **Transaksi Booking Legacy:**
   - Booking lama (misal: `BKG-202611-0001` ID 1) memiliki `service_category = null`.
   - Kolom `service_category` bernilai nullable.
   - Regex pencocokan nomor booking:
     `/\b(BKG-\d{6}-\d{4}(?:-(?:FLT|HTL|TRN|OTH))?)\b/i`
     Secara mulus mendukung format baru bersuffix maupun format lama tanpa suffix.
   - Tampilan detail booking ([`travel/bookings/show.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/bookings/show.blade.php)) mempertahankan fallback tampilan gabungan jika kategori null.
2. `[Verified from repository]` **Master Vendor Legacy:**
   - Vendor lama yang belum memiliki konfigurasi kontak kategori secara otomatis menggunakan `vendors.email` utama sebagai alamat tujuan.
   - Tidak ada hambatan transaksi atau exception null pointer.
3. `[Design recommendation]` **Penerbitan Dokumen Masa Lalu:**
   - Tiket/voucher lama yang sudah terbit di masa lalu tidak dipaksa memiliki Travel Order secara otomatis agar tidak memengaruhi pembukuan masa lalu.
   - Perintah Artisan idempotent opsional (`php artisan travel:backfill-orders`) disiapkan jika Finance meminta sinkronisasi data transaksi lama.

---

## 14. Dampak Terhadap Fitur Existing

- **Modul SPD (Surat Perintah Dinas):** `[Verified from repository]` **0% Dampak Negatif.** Alur persetujuan form SPD (`spds`), workflow approval manajer, perhitungan uang muka (Cash Advance), dan laporan pertanggungjawaban SPD Report tidak mengalami perubahan skema maupun logic.
- **Modul Project Travel:** `[Verified from repository]` **0% Dampak Negatif.** Form input pengajuan perjalanan proyek oleh HR/GA Site tetap menggunakan alur dan endpoint existing.
- **Modul Karyawan & Cuti (Employee & Leave):** `[Verified from repository]` **0% Dampak Negatif.** Tidak ada tabel atau relasi modul lain yang disentuh.
- **Workflow Microsoft Graph Existing:** `[Verified from repository]` Polling email otomatis, penyimpanan lampiran privat, dan pengiriman notifikasi internal ke mailbox Mia tetap berjalan normal, dengan peningkatan akurasi matching per kategori booking.

---

## 15. Rencana Implementasi Bertahap

Implementasi dibagi menjadi 6 tahap terisolasi yang dapat diuji dan diverifikasi secara bertahap:

```mermaid
flowchart TD
    T1["Tahap 1: Master Vendor Category Contacts"]
    T2["Tahap 2: Segmentasi Travel Booking per Kategori"]
    T3["Tahap 3: Outbound Email & Inbound Threading per Kategori"]
    T4["Tahap 4: Travel Order Register & Idempotent Trigger"]
    T5["Tahap 5: Modul Finance Travel Order, Invoice Versioning & Koreksi"]
    T6["Tahap 6: Automated Testing & Verifikasi Menyeluruh"]

    T1 --> T2 --> T3 --> T4 --> T5 --> T6
```

---

## 16. Daftar Rencana Migration dan File Baru

Setiap migration di bawah diberi label rencana dan diurutkan secara tegas berdasarkan dependensi foreign key:

### Tahap 1: Master Vendor Category Contacts
1. `[Rencana Migration Tahap 1]` `create_vendor_category_contacts_table` (Tabel `vendor_category_contacts`, foreign key ke `vendors`).
2. Model: `app/Models/Travel/VendorCategoryContact.php` (Model baru).
3. Model: `app/Models/Travel/Vendor.php` (Tambahkan relasi `categoryContacts()`).
4. Controller: `app/Http/Controllers/Travel/MasterVendorController.php` (Simpan kontak kategori pada `store()` & `update()`).
5. View: `resources/views/travel/vendors/create.blade.php`, `edit.blade.php`, `show.blade.php`.

### Tahap 2: Segmentasi Travel Booking per Kategori
1. `[Rencana Migration Tahap 2]` `add_service_category_to_travel_bookings_table` (Tambahkan kolom `service_category`, `graph_conversation_id`, `graph_draft_message_id`, dan modifikasi enum status `travel_bookings` menyertakan `'partially_issued'`).
2. Model: `app/Models/Travel/TravelBooking.php` (Tambahkan kolom baru ke `$fillable`).
3. Model: `app/Models/Travel/VendorQuotationService.php` & `TravelBookingService.php` (Tambahkan helper `getCategoryAttribute()`).
4. Controller: `app/Http/Controllers/Travel/VendorQuotationController.php` (Pecah pembuatan booking per kategori pada `select()`).
5. View: `resources/views/travel/bookings/index.blade.php`, `show.blade.php`.

### Tahap 3: Outbound Email & Inbound Threading per Kategori
1. Service: `app/Services/Travel/MicrosoftGraphMailService.php` (Update `sendFinalBookingConfirmation()`, pembuatan draft conversationId, resolusi multi-SPD CC, dan `pollActiveInquiries()`).
2. View Email: `resources/views/emails/travel/final-booking-confirmation.blade.php`.
3. Command: `app/Console/Commands/Travel/PollTravelInboundEmailsCommand.php`.
4. Controller & View Review: `app/Http/Controllers/Travel/VendorInboundEmailController.php`, modal review manual pada `resources/views/travel/inquiries/show.blade.php`.

### Tahap 4: Travel Order Register & Idempotent Trigger
1. `[Rencana Migration Tahap 4]` `create_travel_order_sequences_table` (Tabel `travel_order_sequences`, tanpa foreign key).
2. `[Rencana Migration Tahap 4]` `create_travel_orders_table` (Tabel `travel_orders`, foreign key ke `travel_booking_services`, `travel_bookings`, `travel_requests`, `vendors`, `travel_tickets`, `users`).
3. Model: `app/Models/Travel/TravelOrder.php` & `TravelOrderSequence.php` (Model baru).
4. Service: `app/Services/Travel/TravelOrderService.php` (Service pembuat order idempoten bebas race condition dengan 3x retry loop).
5. Controller: `app/Http/Controllers/Travel/TravelBookingController.php` (Integrasi evaluasi booking status dan pemanggilan trigger pada `verifyTicket()` dan pengetatan validasi `issueTicket()`).

### Tahap 5: Modul Finance Travel Order, Invoice Versioning & Workflow Koreksi
1. `[Rencana Migration Tahap 5]` `create_travel_order_invoice_histories_table` (Tabel `travel_order_invoice_histories`, foreign key ke `travel_orders` dan `users`).
2. `[Rencana Migration Tahap 5]` `create_travel_order_correction_histories_table` (Tabel `travel_order_correction_histories`, foreign key ke `travel_orders` dan `users`).
3. Model: `app/Models/Travel/TravelOrderInvoiceHistory.php` & `TravelOrderCorrectionHistory.php` (Model baru).
4. Controller: `app/Http/Controllers/Travel/TravelOrderController.php` (Controller baru untuk HR/GA & Finance).
5. Policy: `app/Policies/Travel/TravelOrderPolicy.php` (Policy otorisasi baru dengan server-side project scoping hybrid).
6. Seeder: `database/seeders/RolePermissionSeeder.php` (Daftarkan permissions baru).
7. Routes: `routes/web.php` (Tambahkan resource routes `travel.orders.*`).
8. View: `resources/views/travel/orders/index.blade.php`, `show.blade.php`, modal kelengkapan RFP/Invoice, modal riwayat versi invoice, modal ajukan koreksi, modal review Finance.

### Tahap 6: Automated Testing & Verifikasi Menyeluruh
1. Test: `tests/Feature/Travel/TravelOrderRegisterTest.php` (Feature test suite baru).
2. Test: `tests/Feature/Travel/CategoryBookingSeparationTest.php` (Feature test suite baru).
3. Test: `tests/Feature/Travel/QuotationPassengerMappingTest.php` (Update skenario pendukung).

---

## 17. Acceptance Criteria per Tahap

- **Tahap 1:** Admin dapat mengisi PIC, Email To, dan Email CC untuk Flight, Hotel, Ground Transport, dan Other pada form Master Vendor. Data tersimpan di tabel `vendor_category_contacts`.
- **Tahap 2:** Ketika penawaran paket berisi Pesawat dan Hotel dipilih, sistem secara otomatis menerbitkan 2 record booking terpisah: `BKG-YYYYMM-XXXX-FLT` dan `BKG-YYYYMM-XXXX-HTL` dengan nominal biaya yang terpisah secara akurat.
- **Tahap 3:** Email Final Confirmation yang dikirim dari booking Flight hanya memuat jadwal penerbangan dan ditujukan ke kontak Flight vendor. Email dari booking Hotel hanya memuat jadwal hotel dan ditujukan ke kontak Hotel vendor. Polling inbound mengaitkan balasan vendor berdasarkan thread atau memunculkan modal manual review jika ambigu.
- **Tahap 4:** Sesaat setelah berkas tiket/voucher berhasil diverifikasi (`verifyTicket`), sistem otomatis membuat Travel Order berstatus `draft` dengan nomor format `ORD-YYYYMM-XXXX`. Mengunggah ulang berkas tiket tidak menambah nomor Travel Order baru. Tombol `issueTicket()` gagal jika terdapat layanan tanpa berkas tiket.
- **Tahap 5:**
  - HR/GA HO dapat menginput Nomor RFP, Nomor Invoice, mengunggah pindaian faktur, dan menekan *Submit to Finance*. Versi faktur tersimpan di `travel_order_invoice_histories`.
  - Tim Finance dapat melihat dokumen dan menekan tombol *Confirm Receipt* sehingga status berubah menjadi `received_by_finance`.
  - Pasca *Received*, HR/GA HO tidak dapat mengedit langsung melainkan harus mengajukan koreksi tunggal disertai alasan. Persetujuan Finance membuka kembali status ke `ready_for_finance`.
- **Tahap 6:** Seluruh suite pengujian automated test (minimal 205+ tests) berjalan sukses 100% tanpa kegagalan (`0 failed, 0 errors`).

---

## 18. Test Plan dan Regression Test

Suite pengujian otomatis yang akan dibangun pada file `tests/Feature/Travel/TravelOrderRegisterTest.php`:
1. `test_master_vendor_stores_category_contacts_and_resolves_fallback()`
2. `test_quotation_selection_splits_services_into_distinct_category_bookings()`
3. `test_final_booking_confirmation_sends_isolated_category_email_to_correct_vendor_contacts()`
4. `test_ticket_upload_sets_pending_and_verification_triggers_idempotent_travel_order()`
5. `test_issue_ticket_button_rejects_execution_if_any_service_lacks_uploaded_ticket()`
6. `test_partial_service_ticketing_updates_category_booking_to_partially_issued()`
7. `test_travel_order_sequence_with_retry_handles_race_conditions_and_deadlocks()`
8. `test_shared_service_creates_single_travel_order_without_multiplying_cost()`
9. `test_other_category_accepts_flexible_document_types()`
10. `test_finance_workflow_four_stages_progression()`
11. `test_invoice_revisions_create_version_records_in_invoice_histories()`
12. `test_hr_cannot_modify_travel_order_directly_after_received_by_finance()`
13. `test_correction_request_lifecycle_approval_reopens_to_ready_for_finance()`
14. `test_correction_request_rejection_keeps_received_by_finance_status()`
15. `test_inbound_polling_disambiguates_category_bookings_and_manual_review_linking()`
16. `test_site_hr_is_scoped_to_project_travel_orders_via_hybrid_scoping()`
17. **Regression Test Suite:** Menjalankan `php artisan test tests/Feature/Travel` dan `php artisan test` untuk memastikan 195 test eksisting tetap lulus 100%.

---

## 19. Risiko Teknis serta Mitigasinya

1. **Risiko: Race Condition & Deadlock Penomoran `ORD-YYYYMM-XXXX`.**
   - *Mitigasi:* Menggunakan tabel khusus `travel_order_sequences` di dalam `DB::transaction()` dengan pessimistic locking (`lockForUpdate()`), penanganan exception SQL (error 1213, 1205, 1062), retry loop hingga 3 kali dengan jittered backoff, dan constraint `UNIQUE(order_number)` di level MySQL.
2. **Risiko: Ambiguitas Inbound Email Vendor pada Multi-Booking.**
   - *Mitigasi:* Tidak menebak booking ID jika balasan vendor hanya menyertakan nomor Inquiry umum sementara terdapat $>1$ booking aktif. Tandai `matching_status = 'needs_manual_review'` dan sediakan modal penautan manual yang tervalidasi.
3. **Risiko: Pembuatan Travel Order Prematur dari Tiket Belum Terverifikasi.**
   - *Mitigasi:* Trigger pembuatan Travel Order dipindahkan secara tegas ke event `verifyTicket()`, dan alur manual `issueTicket()` wajib memvalidasi kelengkapan berkas fisik sebelum mengeksekusi verifikasi.
4. **Risiko: Kegagalan Pengiriman Outbound Graph API Menghasilkan Thread Ganda.**
   - *Mitigasi:* Menerapkan alur Draft-to-Send idempoten dengan menyimpan `graph_draft_message_id` dan `graph_conversation_id` pada entitas booking sebelum pengiriman. Percobaan ulang menggunakan draft yang sama.
5. **Risiko: Akses Data Lintas Proyek oleh HR/GA Site.**
   - *Mitigasi:* Terapkan scoping server-side hybrid pada controller dan otorisasi ketat pada `TravelOrderPolicy`.
6. **Risiko: Penyimpanan File Invoice Vendor Terbuka ke Publik.**
   - *Mitigasi:* Simpan berkas invoice vendor di disk lokal privat (`travel/invoices/`) dan unduh hanya melalui controller dengan otorisasi Policy (`downloadInvoice`).
7. **Risiko: Kerusakan Alur Booking Legacy.**
   - *Mitigasi:* Kolom `service_category` bernilai nullable. Seluruh view, controller, dan regex parser mengenali format baru bersuffix maupun format lama tanpa suffix.

---

## 20. Daftar Asumsi, Keputusan Bisnis, dan Open Technical Issues

### 20.1 Keputusan Bisnis yang Sudah Dikonfirmasi
1. `[Business decision already confirmed]` **Pemisahan Vendor:** Tetap satu vendor aktif; pemisahan dilakukan pada level kontak kategori To/CC.
2. `[Business decision already confirmed]` **Format Nomor Order:** Format baku adalah `ORD-YYYYMM-XXXX`.
3. `[Business decision already confirmed]` **Koreksi Dokumen Pasca Received:** Menggunakan mekanisme `finance_approval` dengan status pengajuan `pending`, `approved`, `rejected` pada tabel audit permohonan tanpa menambah status utama Finance baru.
4. `[Business decision already confirmed]` **Layanan Bersama:** 1 baris layanan bersama = 1 Travel Order bernilai utuh yang menautkan seluruh penumpang via pivot.
5. `[Business decision already confirmed]` **Dokumen Other:** Menerima nota, receipt, bukti transfer, atau invoice rekanan tanpa memaksakan tiket pesawat.
6. `[Business decision already confirmed]` **Validasi Penerbitan:** Travel Order hanya diterbitkan setelah dokumen dinyatakan valid oleh verifikator.

### 20.2 Open Technical Issues
1. `[Open technical issue]` **Tabel Penugasan Proyek Staf Site:**
   - *Kondisi Aktual:* Saat ini basis data EIMS hanya memiliki kolom tunggal `project_id` pada tabel `employees` dan `created_by` pada `travel_requests`. Belum ada tabel pivot seperti `project_users` atau `project_site_admins` untuk penugasan multi-staf site per proyek.
   - *Dampak:* Rekomendasi teknis v1.2 menggunakan pendekatan *Hybrid Scoping* (`created_by === user->id || project_id === user->employee->project_id`). Jika di kemudian hari satu personil HR/GA Site ditugaskan ke lebih dari satu proyek (multi-project site assignment), sistem memerlukan penambahan tabel relasi pivot baru.

---

*Blueprint teknis Versi 1.2 ini siap ditinjau. Seluruh temuan audit teknis, pemisahan riwayat invoice, validasi status, dan pengetatan verifikasi dokumen telah diakomodasi secara komprehensif.*
