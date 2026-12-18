# PHASE 6.7.1 — EXISTING SYSTEM INVESTIGATION: VENDOR EMAIL PASSENGER INFORMATION UPDATE

**Tanggal:** 7 Desember 2026  
**Scope:** Investigasi Teknis Read-Only (Tanpa Perubahan Kode, Database, Konfigurasi, Migration, maupun Pengiriman Email)  
**Tujuan:** Menambahkan informasi **Place of Birth** (`place_of_birth`) dan **Date of Birth** (`date_of_birth`) penumpang dari Phase 6.3.6 ke dalam email komunikasi EIMS kepada vendor.

---

## 1. Existing Vendor Email Architecture

Komunikasi email EIMS kepada vendor berjalan terpisah sepenuhnya dari *Internal Notification Engine* (`eims-notification@rapidinfrastruktur.com`) dan menggunakan mailbox operasional HR/GA Head Office (`mia@rapidinfrastruktur.com`) melalui Microsoft Graph API:

| Komponen | File | Peran |
| --- | --- | --- |
| Controller Trigger | `app/Http/Controllers/Travel/TravelInquiryController.php` | Memicu pengiriman email inquiry (`SendTravelInquiryEmailJob::dispatch(...)` pada baris 318 dan `forceResend: true` pada baris 398). |
| Queue Job | `app/Jobs/Travel/SendTravelInquiryEmailJob.php` | Queue worker (`$tries = 3`, `$backoff = [15, 60, 180]`) yang memuat relasi `TravelInquiry` dan memanggil `MicrosoftGraphMailService::sendInquiry()`. |
| Mailable (Testing) | `app/Mail/Travel/TravelInquiryMail.php` | Digunakan oleh `SendTravelInquiryEmailJob` saat `app()->environment('testing')` untuk mendukung `Mail::fake()` assertions; me-render `emails.travel.inquiry`. |
| Graph Mail Service | `app/Services/Travel/MicrosoftGraphMailService.php` | Menangani pengiriman outbound (`sendInquiry()`, `sendRevision()`, `sendFinalBookingConfirmation()`), Sent Items Reconciliation, polling inbound (`pollInboundEmails()`), download attachment (`VendorEmailAttachment`), dan `sendInboundThreadNotification()`. |
| Template Inquiry | `resources/views/emails/travel/inquiry.blade.php` | Template HTML email permintaan penawaran ke vendor (memiliki 3 variasi tabel peserta berdasarkan `service_category`: `hotel`, `ground_transport`/`other`, dan `flight`/legacy). |
| Template Final Booking | `resources/views/emails/travel/final-booking-confirmation.blade.php` | Template HTML email konfirmasi final pemesanan ke vendor yang dipicu oleh `sendFinalBookingConfirmation()` menggunakan data dari `prepareFinalBookingConfirmationViewData()`. |
| Template Inbound Thread | `resources/views/emails/travel/inbound-thread-notification.blade.php` | Template internal notification dalam thread yang sama untuk memberitahu Mia saat ada balasan masuk dari vendor. |
| Model & Storage | `app/Models/Travel/TravelInquiry.php`, `TravelRequest.php`, `TravelRequestPassenger.php`, `VendorEmailMessage.php`, `VendorEmailAttachment.php` | Menyimpan data inquiry, penumpang, riwayat pesan outbound/inbound, dan lampiran private storage. |

---

## 2. Existing Vendor Email Execution Flow

### A. Outbound Inquiry Email (`sendInquiry`)
1. **Trigger:** `TravelInquiryController` mendispatch `SendTravelInquiryEmailJob($inquiry->id)`.
2. **Job Execution (`SendTravelInquiryEmailJob::handle()`):**
   - Eager load `travelRequest.passengers`, `travelRequest.project`, `travelRequest.spd.employee`, `travelRequest.creator.employee`, `vendor.categoryContacts`.
   - Validasi status inquiry (`!= cancelled/expired`), cegah duplikasi jika sudah `sent`, validasi email penerima kategori (`VendorCategoryContact::email_to` atau fallback legacy `recipient_email`/`vendor->email`), dan resolve email pemohon (`resolveRequesterMailbox()`).
   - Increment `email_attempts`, lalu memanggil `$graphService->sendInquiry($inquiry, $this->forceResend)`.
3. **Graph Dispatch (`MicrosoftGraphMailService::sendInquiry()`):**
   - Memastikan relasi termuat (`loadMissing`), mengambil `$senderEmail = $this->getHoMailbox()` (`mia@rapidinfrastruktur.com`), menggabungkan CC pemohon internal dan CC kategori vendor (`mergeCategoryCcRecipients()`).
   - Mengambil daftar penumpang sesuai kategori via `$categoryPassengers = $inquiry->category_passengers` (`TravelRequest::getPassengersForCategory($category)`).
   - Me-render HTML dari `view('emails.travel.inquiry', ...)` dengan variabel `inquiry`, `travelRequest`, `vendor`, `category`, `categoryContact`, `categoryPassengers`.
   - Menjalankan **Sent Items Reconciliation** (jika `forceResend`, `failed`, ada `graph_message_id`, atau `email_attempts > 0`) dengan query ke `/v1.0/users/{$senderEmail}/mailFolders/sentitems/messages`.
   - Membuat draft (`POST /v1.0/users/{$senderEmail}/messages`) dengan header `X-EIMS-Inquiry-Number`, `X-EIMS-Request-Number`, `X-EIMS-Service-Category`, serta `In-Reply-To`/`References` bila ada; menyimpan `graph_message_id` & `graph_conversation_id` lalu mengirim (`POST /messages/{$draftId}/send`).
   - Mencatat histori outbound ke `VendorEmailMessage` (`has_attachments => false`).

### B. Outbound Final Booking Confirmation (`sendFinalBookingConfirmation`)
- Dipanggil saat booking dikonfirmasi ke vendor (`MicrosoftGraphMailService::sendFinalBookingConfirmation()` baris 703).
- Memanggil `prepareFinalBookingConfirmationViewData($booking)` (baris 992) untuk menyusun `$passengerEntries`, `$sharedServices`, dan `$unmappedServices`.
- Me-render `resources/views/emails/travel/final-booking-confirmation.blade.php`, membuat draft/kirim via Graph dengan rekonsiliasi Sent Items, dan mencatat `VendorEmailMessage`.

### C. Inbound Reply, Attachment & `sendInboundThreadNotification()`
- Polling inbound membaca balasan vendor dari Graph, menyimpan `VendorEmailMessage` (`direction = 'inbound'`), mengunduh lampiran (`hasAttachments`) ke private storage melalui `VendorEmailAttachment`, lalu memanggil `sendInboundThreadNotification($matchedInquiry, $emailMessage)` (baris 1263 & 1785).
- `sendInboundThreadNotification()` mengirim reply ke endpoint `/messages/{$vendorMessage->graph_message_id}/reply` khusus ke `$hoMailbox` (`mia@rapidinfrastruktur.com`) tanpa menyertakan vendor, menjaga satu thread percakapan Outlook.

---

## 3. Passenger Information Data Source

Berdasarkan migrasi Phase 6.3.6 (`database/migrations/2026_12_03_000031_add_birth_fields_to_travel_request_passengers_table.php`):
- **Tabel:** `travel_request_passengers`
- **Kolom Aktual:**
  - `place_of_birth`: `VARCHAR(255) NULLABLE` (setelah kolom `gender`)
  - `date_of_birth`: `DATE NULLABLE` (setelah kolom `place_of_birth`)
- **Model:** `App\Models\Travel\TravelRequestPassenger` (`app/Models/Travel/TravelRequestPassenger.php`)
  - Kedua kolom sudah terdaftar di `$fillable` (baris 27–28).
  - `casts()` mengonversi `'date_of_birth' => 'date'` (objek `Carbon` ketika tidak null).
- **Relasi Pengambilan Data:**
  - Pada Inquiry: `$inquiry->category_passengers` → `TravelRequest::getPassengersForCategory($category)` menggunakan relasi `TravelRequest::passengers` (sudah di-eager load di `SendTravelInquiryEmailJob`, `TravelInquiryMail`, dan `MicrosoftGraphMailService::sendInquiry()`).
  - Pada Final Booking Confirmation: `TravelBooking` me-load `travelRequest.passengers`, `services.passengers`, `services.quotationService.passengers`, dan `tickets.passenger`.
- **Ketersediaan Data per Service Card:**
  - Karena `place_of_birth` dan `date_of_birth` bersifat **nullable** di migrasi maupun validasi (`TravelRequestController`: `'nullable|string|max:255'` dan `'nullable|date'`, serta `TravelRequestService` mengisi `null` bila kosong), data ini **tidak dijamin selalu terisi** pada setiap passenger (misalnya data lama pra-Phase 6.3.6, tamu hotel, atau penumpang yang belum dilengkapi tanggal lahirnya).
  - *Catatan tambahan:* `App\Models\Employee` memiliki kolom `birth_place` dan `birth_date`, namun sumber utama passenger travel adalah `travel_request_passengers.place_of_birth` dan `travel_request_passengers.date_of_birth`.

---

## 4. Place of Birth & Date of Birth Mapping

| Field Target | Sumber Kolom DB | Tipe / Cast di Model | Format Tampilan yang Disarankan |
| --- | --- | --- | --- |
| **Place of Birth** | `travel_request_passengers.place_of_birth` | `string\|null` | `{{ $p->place_of_birth ?: '-' }}` (atau `Belum tersedia` pada Final Booking Confirmation) |
| **Date of Birth** | `travel_request_passengers.date_of_birth` | `Carbon\|null` (`'date'`) | `{{ $p->date_of_birth ? $p->date_of_birth->format('d M Y') : '-' }}` (atau format `d F Y` lokal `id` pada Final Booking Confirmation) |

---

## 5. Email Template Analysis

### Template 1: `resources/views/emails/travel/inquiry.blade.php`
Memiliki **3 variasi tabel peserta/penumpang** di dalam satu file:

1. **Kategori `hotel` (`Daftar Tamu Hotel`, baris 200–264):**
   - Kolom saat ini (12 kolom): `No.`, `Nama Tamu Hotel`, `Jenis Identitas`, `Nomor Identitas`, `Gender`, `Nomor Telepon`, `Project / Cost Center`, `Kota / Lokasi Hotel`, `Tanggal Check-In`, `Tanggal Check-Out`, `Jumlah Kamar`, `Preferensi / Catatan`.
   - **Posisi terbaik:** Tambahkan kolom `Tempat Lahir` dan `Tanggal Lahir` (atau satu kolom ringkas `Tempat, Tanggal Lahir` jika ingin menjaga lebar tabel 840px tetap proporsional) tepat setelah kolom `Gender` (sebelum `Nomor Telepon`). Jangan lupa memperbarui `colspan` baris `@empty` jika jumlah kolom bertambah.
2. **Kategori `ground_transport` / `other` (`Daftar Peserta & Rincian Layanan`, baris 265–323):**
   - Kolom saat ini (10 kolom): `No.`, `Nama Peserta`, `Jenis Layanan`, `Nomor Identitas`, `Nomor Telepon`, `Asal / Lokasi`, `Tujuan / Keterangan`, `Tanggal Mulai / Berangkat`, `Tanggal Selesai / Kembali`, `Catatan Khusus`.
   - **Posisi terbaik:** Tambahkan setelah `Nomor Identitas` (sebelum `Nomor Telepon`), serta perbarui `colspan` baris `@empty`.
3. **Kategori `flight` / legacy (`Daftar Penumpang Penerbangan`, baris 324–420):**
   - Kolom saat ini (12 kolom): `No.`, `Nama Penumpang`, `Jenis Identitas`, `Nomor Identitas`, `Gender`, `Nomor Telepon`, `Project / Cost Center`, `Origin`, `Destination`, `Tanggal Berangkat`, `Tanggal Kembali`, `Rencana Tiket`.
   - **Posisi terbaik:** Tambahkan tepat setelah kolom `Gender` (sebelum `Nomor Telepon`), serta perbarui `colspan` baris `@empty`.

### Template 2: `resources/views/emails/travel/final-booking-confirmation.blade.php`
- Menampilkan kartu per penumpang (`$passengerEntries`, baris 88–165) berupa tabel key-value (`NIK / Identitas`, `Rute`, `Rencana Tiket`).
- **Posisi terbaik:** Tambahkan baris `Tempat Lahir` dan `Tanggal Lahir` (atau `Tempat, Tanggal Lahir`) pada tabel metadata penumpang tepat di bawah baris `NIK / Identitas` (baris 97), dengan data disiapkan di `MicrosoftGraphMailService::prepareFinalBookingConfirmationViewData()` (`$resolvePassengerMeta`).

---

## 6. Microsoft Graph Integration

- Seluruh mekanisme pengiriman (`sendInquiry`, `sendRevision`, `sendFinalBookingConfirmation`), header RFC 5322 (`X-EIMS-*`, `In-Reply-To`, `References`), *Draft-to-Send Idempotency*, *Sent Items Reconciliation*, `pollInboundEmails`, `VendorEmailAttachment`, dan `sendInboundThreadNotification()` **tidak terpengaruh** oleh penambahan kolom tampilan passenger di HTML email.
- Relasi `travelRequest.passengers` sudah di-eager load oleh `SendTravelInquiryEmailJob`, `TravelInquiryMail`, `MicrosoftGraphMailService::sendInquiry()`, dan `MicrosoftGraphMailService::sendFinalBookingConfirmation()`, sehingga tidak diperlukan query tambahan maupun perubahan payload Graph API.

---

## 7. Nullable Data Handling

- `place_of_birth` dan `date_of_birth` bersifat **nullable** di database.
- Pada `inquiry.blade.php`, kolom opsional seperti `id_card_number`, `gender`, dan `phone_number` menggunakan fallback `'-'`. Maka untuk `place_of_birth` dan `date_of_birth`:
  - Jika kedua kolom terpisah: `{{ trim((string) $p->place_of_birth) !== '' ? $p->place_of_birth : '-' }}` dan `{{ $p->date_of_birth ? $p->date_of_birth->format('d M Y') : '-' }}`.
  - Jika digabung (`Tempat, Tanggal Lahir`): gabungkan bagian yang tidak kosong dengan `, `, dan tampilkan `'-'` jika keduanya kosong.
- Pada `final-booking-confirmation.blade.php`, metadata penumpang yang kosong menggunakan `'Belum tersedia'` (seperti `nik` dan `route` pada baris 1013–1034), sehingga konsisten bila menggunakan `'Belum tersedia'` (atau `'-'`).

---

## 8. Files Expected to Change

Implementasi minimal dan aman hanya menyentuh:
1. `resources/views/emails/travel/inquiry.blade.php` — menambahkan tampilan `Place of Birth` dan `Date of Birth` pada tabel peserta (`hotel`, `ground_transport`/`other`, `flight`/legacy).
2. *(Jika disetujui mencakup Final Booking Confirmation)*:
   - `app/Services/Travel/MicrosoftGraphMailService.php` (`prepareFinalBookingConfirmationViewData()` baris 1037–1054) — menambahkan `place_of_birth` dan `date_of_birth` ke `$resolvePassengerMeta`.
   - `resources/views/emails/travel/final-booking-confirmation.blade.php` (baris 93–106) — menampilkan `Tempat, Tanggal Lahir` pada blok informasi penumpang.
3. File test feature terkait rendering email vendor (mis. test pada `tests/Feature/Travel/`).

---

## 9. Risks and Compatibility

1. **Lebar Tabel Email (840px) pada `inquiry.blade.php`:** Tabel `flight` dan `hotel` saat ini sudah memiliki 12 kolom. Menambah 2 kolom terpisah menjadi 14 kolom dapat membuat teks menyempit pada email client (Outlook/webmail). Menggabungkan menjadi 1 kolom **`Tempat, Tanggal Lahir`** (atau 2 baris ringkas di 1 sel, mis. `Jakarta` / `15 Mei 1990`) menjaga keterbacaan tabel tetap rapi.
2. **Data Legacy / NULL:** Penumpang sebelum Phase 6.3.6 memiliki nilai `NULL`. Fallback aman (`-` / `Belum tersedia`) wajib diterapkan agar tidak terjadi error `format()` pada `null`.
3. **Scope Template:** Perlu konfirmasi apakah penambahan hanya di email **Inquiry** (`inquiry.blade.php`) atau juga di **Final Booking Confirmation** (`final-booking-confirmation.blade.php`).

---

## 10. Recommended Technical Design

1. **Pertahankan seluruh alur bisnis, Graph API, sender `mia@rapidinfrastruktur.com`, thread, attachment, dan `sendInboundThreadNotification()` apa adanya.**
2. **Pada `inquiry.blade.php`:** Tambahkan 1 kolom **`Tempat, Tanggal Lahir`** (menampilkan `place_of_birth` dan `date_of_birth` format `d M Y`, fallback `-` bila kosong) pada ketiga variasi tabel (`hotel`, `ground_transport`/`other`, dan `flight`/legacy) serta perbarui `colspan` baris `@empty` dari `12`/`10` menjadi `13`/`11`.
3. **Pada `final-booking-confirmation.blade.php` (disarankan ikut disertakan):** Tambahkan field `place_of_birth` dan `date_of_birth` di `$resolvePassengerMeta` (`prepareFinalBookingConfirmationViewData()`) dan tampilkan baris `Tempat, Tanggal Lahir` di kartu penumpang pada `final-booking-confirmation.blade.php`.

---

## 11. Testing Plan

- **Tanpa mengirim email sungguhan** (`Mail::fake()`, `Http::fake()`, atau render view langsung):
  1. Render `emails.travel.inquiry` untuk kategori `flight`, `hotel`, dan `ground_transport` dengan passenger yang memiliki `place_of_birth` & `date_of_birth` terisi → pastikan kedua nilai muncul di HTML.
  2. Render `emails.travel.inquiry` dengan passenger yang `place_of_birth = null` dan `date_of_birth = null` (serta salah satu saja terisi) → pastikan tidak error dan fallback `'-'` tampil benar.
  3. Render `emails.travel.final-booking-confirmation` via `sendFinalBookingConfirmation` (dengan `Http::fake()`) → pastikan `Tempat, Tanggal Lahir` muncul dan fallback aman saat null.
  4. Jalankan regression test modul Travel Inquiry & Email (`tests/Feature/Travel/`).
