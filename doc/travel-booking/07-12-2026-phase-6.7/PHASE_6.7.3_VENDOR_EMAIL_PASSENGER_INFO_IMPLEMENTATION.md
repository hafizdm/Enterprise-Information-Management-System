# PHASE 6.7.3 — IMPLEMENTATION REPORT: VENDOR EMAIL & PASSENGER BIRTH INFORMATION

**Tanggal:** 7 Desember 2026  
**Status:** Implemented & Verified (Tanpa Perubahan Database/Migration, Tanpa Pengiriman Email Sungguhan)  
**Dokumen Desain Acuan:** `PHASE_6.7.2_VENDOR_INQUIRY_EMAIL_TECHNICAL_DESIGN.md`

---

## 1. Daftar File yang Berubah / Ditambahkan

1. `app/Models/Travel/TravelInquiry.php`
   - Menambahkan helper `buildVendorEmailSubject(): string` yang menggunakan `travel_inquiries.created_at` dalam zona waktu `Asia/Jakarta` dan format Bahasa Indonesia `dd MMMM yyyy` (`locale('id')->translatedFormat('d F Y')`), dengan awalan sesuai kategori layanan (`flight`, `hotel`, `ground_transport`, `other`, atau legacy) serta mempertahankan `[{nomor_inquiry}]`.
2. `app/Models/Travel/TravelRequest.php`
   - Menambahkan accessor *read-only* `getRequestorNotesAttribute(): ?string` untuk mengekstrak catatan asli Requestor:
     - Untuk `source_type === 'spd'`: membaca `spds.note` dari relasi `travelRequest->spds` / `travelRequest->spd`.
     - Untuk `source_type === 'project'`: memfilter keluar seluruh log audit internal (`[Disetujui oleh HR/GA HO: ...]`, `[Catatan Revisi dari HR/GA HO...]`, `[Cancelled by...]`, `[Dibatalkan ...]`, `Auto-synced from SPD...`, `Gabungan SPD...`, `Catatan HR/GA HO:...`) tanpa mengubah isi kolom database `travel_requests.notes`.
3. `app/Mail/Travel/TravelInquiryMail.php`
   - Menggunakan `$this->inquiry->buildVendorEmailSubject()` pada `envelope()` dan memuat `'travelRequest.spd'` & `'travelRequest.spds'` pada `content()`.
4. `app/Services/Travel/MicrosoftGraphMailService.php`
   - Pada `sendInquiry()`: memuat `'travelRequest.spds'` dan menggunakan `$inquiry->buildVendorEmailSubject()` tanpa mengubah alur Graph API, sender `mia@rapidinfrastruktur.com`, attachment, thread, maupun `sendInboundThreadNotification()`.
   - Pada `prepareFinalBookingConfirmationViewData()`: menambahkan mapping `place_of_birth` dan `date_of_birth` (fallback `'-'`) pada `$resolvePassengerMeta`.
5. `resources/views/emails/travel/inquiry.blade.php`
   - Menghapus informasi internal (`Project / Cost Center`, `Kategori Perjalanan`, dan `Rencana Tiket` pada ringkasan maupun kolom tabel penumpang).
   - Mengganti sumber `Catatan Tambahan` ke `$travelRequest->requestor_notes` dan menyembunyikan baris tersebut apabila kosong.
   - Menambahkan kolom `Place of Birth` dan `Date of Birth` (fallback `-`) pada seluruh variasi tabel (`flight`/legacy, `hotel`, `ground_transport`/`other`) dengan wrapper `<div style="width:100%; max-width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch;">` dan `<table style="width:100%; min-width:920px; ...">` serta fallback *word-wrap* tanpa `overflow:hidden` untuk Classic Outlook Desktop.
6. `resources/views/emails/travel/final-booking-confirmation.blade.php`
   - Menambahkan baris `Place of Birth` dan `Date of Birth` pada kartu penumpang tanpa mengubah subject maupun detail konfirmasi booking lainnya.
7. `tests/Feature/Travel/VendorEmailPassengerBirthInfoTest.php` *(baru)*, `tests/Feature/Travel/CategoryEmailGraphTest.php`, dan `tests/Feature/Travel/TravelRiiImplementationTest.php`
   - Menambahkan rangkaian test fokus Phase 6.7.3 serta menyelaraskan assertion subject/kolom pada test regresi existing.

---

## 2. Bukti Tidak Ada Email Sungguhan yang Dikirim

- Tidak ada command scheduler, tinker, atau job produksi yang dijalankan terhadap server eksternal.
- Seluruh pengujian pada `VendorEmailPassengerBirthInfoTest` menggunakan `Mail::fake()`, `Http::preventStrayRequests()`, dan `Http::fake([...])` pada environment testing (`sqlite :memory:`), sehingga seluruh pemanggilan token Microsoft Entra ID maupun endpoint Microsoft Graph API di-intercept secara in-memory tanpa koneksi jaringan nyata.

---

## 3. Hasil Pengujian

- **Focused Test (`VendorEmailPassengerBirthInfoTest`):**
  - `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/VendorEmailPassengerBirthInfoTest.php`
  - **Hasil:** **PASS** (`4 tests, 4 passed, 82 assertions`, durasi `2430 ms`)
- **Regression Suite Travel Vendor Email & Graph:**
  - `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/VendorEmailPassengerBirthInfoTest.php tests/Feature/Travel/VendorInquiryTest.php tests/Feature/Travel/CategoryEmailGraphTest.php tests/Unit/Notification/MailboxSeparationConfigurationTest.php tests/Feature/Notification/InternalNotificationMailboxMigrationTest.php`
  - **Hasil:** **PASS** (`96 tests, 96 passed, 557 assertions`, durasi `21678 ms`)
  - *Catatan tambahan:* Saat `TravelRiiImplementationTest` ikut dijalankan (`112 tests, 110 passed, 2 failed`), test email vendor di dalamnya lulus penuh, sedangkan 2 kegagalan yang muncul adalah assertion teks UI lama pra-redesign pada `/travel/requests` (`line 1289`) dan `/travel/requests/create` (`line 1369`) yang berada di luar scope Phase 6.7.3.

---

## 4. Risiko / Catatan Kompatibilitas

- Penumpang yang berasal dari sinkronisasi SPD otomatis (`TravelRequestService::syncPassengerFromEmployee()`) saat ini belum menyalin data tempat/tanggal lahir dari tabel `employees` ke `travel_request_passengers`, sehingga sesuai aturan Phase 6.7 nilai `NULL` pada `travel_request_passengers` secara aman ditampilkan sebagai `-` tanpa mengubah alur SPD/Booking.
- Tidak ada perubahan pada database, migration, `.env`, `MAIL_FROM_ADDRESS`, sender `mia@rapidinfrastruktur.com`, Internal Notification Engine, maupun alur Inquiry/Quotation/Booking/Finance.
