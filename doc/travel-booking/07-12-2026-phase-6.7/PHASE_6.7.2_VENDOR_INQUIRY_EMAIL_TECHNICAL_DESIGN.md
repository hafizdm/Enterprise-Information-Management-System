# PHASE 6.7.2 — TECHNICAL DESIGN UPDATE: VENDOR INQUIRY EMAIL & PASSENGER INFORMATION

**Tanggal:** 7 Desember 2026  
**Mode:** DESIGN ONLY (Belum Ada Perubahan Kode Aplikasi / Database / Konfigurasi)  
**Dokumen Pendahulu:** `PHASE_6.7.1_VENDOR_EMAIL_PASSENGER_BIRTH_INFO_INVESTIGATION.md`

---

## 1. Vendor Inquiry Email Subject & Sumber Tanggal Pengajuan

### A. Format Subject Baru
Untuk kategori penerbangan (`flight`), format subject email inquiry kepada vendor adalah:

```text
Pemesanan Tiket Pesawat Periode {tanggal_pengajuan} - PT. Rapid Infrastruktur Indonesia [{nomor_inquiry}]
```

**Contoh aktual:**
```text
Pemesanan Tiket Pesawat Periode 04 Desember 2026 - PT. Rapid Infrastruktur Indonesia [INQ-202612-0004-FLT]
```

> **Penanganan Kategori Non-Flight (`hotel`, `ground_transport`, `other`, `legacy`):**  
> Karena `TravelInquiry` juga melayani kategori selain penerbangan (`-HTL`, `-TRN`, `-OTH`), awalan subject dipetakan secara konsisten berdasarkan `$inquiry->service_category` melalui satu helper terpusat `TravelInquiry::buildVendorEmailSubject(): string`:
> - `flight`: `Pemesanan Tiket Pesawat Periode {tanggal_pengajuan} - PT. Rapid Infrastruktur Indonesia [{nomor_inquiry}]`
> - `hotel`: `Pemesanan Akomodasi Hotel Periode {tanggal_pengajuan} - PT. Rapid Infrastruktur Indonesia [{nomor_inquiry}]`
> - `ground_transport`: `Pemesanan Transportasi Darat & Laut Periode {tanggal_pengajuan} - PT. Rapid Infrastruktur Indonesia [{nomor_inquiry}]`
> - `other`: `Pemesanan Layanan Perjalanan Periode {tanggal_pengajuan} - PT. Rapid Infrastruktur Indonesia [{nomor_inquiry}]`
> - `null` (legacy): `Pemesanan Perjalanan Dinas Periode {tanggal_pengajuan} - PT. Rapid Infrastruktur Indonesia [{nomor_inquiry}]`  
> *(Apabila diinginkan seluruh kategori tetap menggunakan frasa literal `"Pemesanan Tiket Pesawat"`, helper ini dapat dikunci ke satu string sebelum implementasi).*

### B. Sumber Tanggal Pengajuan Aktual di Database
Berdasarkan pemeriksaan model `App\Models\Travel\TravelInquiry` (`app/Models/Travel/TravelInquiry.php` baris 45–74) dan `TravelInquiryController::store()` (`app/Http/Controllers/Travel/TravelInquiryController.php` baris 267–278):
- Tabel `travel_inquiries` menyimpan waktu pengajuan inquiry aktual pada kolom **`travel_inquiries.created_at`** (diisi saat record `TravelInquiry` dibuat oleh HR/GA HO).
- Sistem **tidak menggunakan** `departure_date` (tanggal keberangkatan).
- Ekspresi pembentukan `{tanggal_pengajuan}`:
  ```php
  $submittedAt = ($inquiry->created_at ?? now())
      ->copy()
      ->timezone('Asia/Jakarta')
      ->locale('id')
      ->translatedFormat('d F Y');
  ```
  Format `translatedFormat('d F Y')` dengan locale `'id'` menghasilkan format `dd MMMM yyyy` Bahasa Indonesia dengan *leading zero* (contoh: `04 Desember 2026`).

### C. Dampak terhadap Sent Items Reconciliation & Thread Matching
- **Sent Items Reconciliation** (`MicrosoftGraphMailService::sendInquiry()` baris 371 & 394) memfilter berdasarkan `contains(subject, '{$inquiry->inquiry_number}')` dan `stripos($msgSubject, $inquiry->inquiry_number) !== false`.
- **Inbound Thread Matching** (`MicrosoftGraphMailService::pollInboundEmails()` baris 1567 & 1584) mengekstrak nomor inquiry dengan regex `/\b(INQ-[A-Za-z0-9\-]+)\b/i` pada subject.
- Karena `[{nomor_inquiry}]` tetap dipertahankan di akhir subject, **Sent Items Reconciliation, reply threading, dan `sendInboundThreadNotification()` tetap kompatibel 100% tanpa mengubah logika Microsoft Graph**.
- Helper `buildVendorEmailSubject()` akan dipanggil baik di `MicrosoftGraphMailService::sendInquiry()` (baris 353) maupun di `TravelInquiryMail::envelope()` (baris 59) agar pengiriman produksi dan environment testing selalu identik.

---

## 2. Sumber Data Aktual "Catatan Tambahan" Requestor

### A. Temuan Masalah pada Implementasi Saat Ini
Hasil penelusuran kode membuktikan mengapa teks persetujuan HR/GA HO muncul pada bagian `Catatan Tambahan` di email vendor:
1. **Project Travel Request (`source_type === 'project'`):**
   - Catatan yang diketik Requestor disimpan di **`travel_requests.notes`** (`TravelRequestService::createProjectTravelRequest()` baris 573).
   - Namun, saat HR/GA HO menyetujui atau meminta revisi (`TravelRequestController::approve()` baris 515–517 dan `requestRevision()` baris 569–570), controller **meng-append teks audit langsung ke kolom `travel_requests.notes`**, seperti:
     - `[Disetujui oleh HR/GA HO: {Nama} pada dd/mm/yyyy HH:ii]`
     - `[Catatan Revisi dari HR/GA HO ({Nama}) pada dd/mm/yyyy HH:ii]: ...`
2. **SPD Travel Request (`source_type === 'spd'`):**
   - Pada auto-sync single SPD (`TravelRequestService::syncFromApprovedSpd()` baris 81), `travel_requests.notes` diisi teks otomatis `"Auto-synced from SPD #{$spd->spd_number}. Purpose: {$spd->purpose}"`.
   - Pada merge multi-SPD (`TravelRequestService::mergeApprovedSpds()` baris 210–213), `travel_requests.notes` diisi `"Gabungan SPD (...).\nCatatan HR/GA HO: {$notes}"`.
   - Saat di-approve, `[Disetujui oleh HR/GA HO: ...]` kembali di-append ke `travel_requests.notes`.
   - Padahal catatan asli pemohon SPD tersimpan pada kolom **`spds.note`** (`app/Models/Spd.php` baris 35) melalui relasi `travelRequest->spds` (pivot `travel_request_spds`) atau `travelRequest->spd`.

### B. Desain Mapping Baru (`TravelRequest::getRequestorNotesAttribute()`)
Tanpa mengubah penyimpanan audit internal di database maupun alur approval, tambahkan accessor *read-only* `getRequestorNotesAttribute(): ?string` pada `App\Models\Travel\TravelRequest`:
1. **Jika `$this->source_type === 'spd'`:**
   - Ambil catatan murni Requestor dari relasi `spds` (`$this->spds` atau fallback `collect([$this->spd])->filter()`), membaca kolom **`spds.note`** yang tidak kosong.
   - Jika lebih dari satu SPD digabung dan memiliki `note`, gabungkan per baris; jika seluruh `spds.note` kosong/`null`, kembalikan `null` (abaikan seluruh isi `travel_requests.notes` pada `source_type === 'spd'`).
2. **Jika `$this->source_type === 'project'` (atau selain `spd`):**
   - Baca `$this->notes`, pecah per baris (`/\r\n|\r|\n/`), dan buang seluruh baris sistem/HR/GA HO yang cocok dengan pola:
     - `/^\[Disetujui oleh HR\/GA HO:.*\]$/i`
     - `/^\[Catatan Revisi dari HR\/GA HO.*$/i`
     - `/^\[Cancelled by .*$/i`
     - `/^\[Dibatalkan .*$/i`
     - `/^Auto-synced from SPD #.*$/i`
     - `/^Gabungan SPD \(.*$/i`
     - `/^Catatan HR\/GA HO:.*$/i`
   - Gabungkan kembali sisa baris asli yang ditulis Requestor dan lakukan `trim()`. Jika kosong (`''`), kembalikan `null`.
3. **Perilaku pada `inquiry.blade.php`:**
   - Gunakan `$requestorNotes = $travelRequest->requestor_notes;`.
   - Bungkus dengan `@if(filled($requestorNotes))` — jika `null`/kosong, **seluruh baris `Catatan Tambahan` dihilangkan** dari email vendor.
   - *(Catatan Khusus Inquiry pada `travel_inquiries.notes` yang memang ditulis sengaja oleh HR/GA HO untuk vendor saat mengirim inquiry tetap dipertahankan jika terisi).*

---

## 3. Informasi yang Dihapus dari Vendor Inquiry Email

Perubahan ini **hanya berlaku pada tampilan email vendor** (`resources/views/emails/travel/inquiry.blade.php`), tanpa menghapus data dari database atau halaman internal EIMS:

### A. Dihapus dari Tabel Ringkasan Header (`inquiry.blade.php`)
1. **Project / Cost Center** (baris 76–83).
2. **Kategori Perjalanan** (`Domestic` / `International`, baris 84–87).
3. **Rencana Tiket** pada ringkasan kategori `flight` (baris 103–114) dan ringkasan legacy (baris 134–139).

### B. Dihapus dari Seluruh Variasi Tabel Penumpang (`inquiry.blade.php`)
1. **Kolom `Project / Cost Center`** pada tabel `hotel` (`Daftar Tamu Hotel`, baris 215 & 247).
2. **Kolom `Project / Cost Center`** pada tabel `flight` / legacy (`Daftar Penumpang Penerbangan`, baris 339 & 379–381).
3. **Kolom `Rencana Tiket`** pada tabel `flight` / legacy (baris 344 & 408–412) — dihapus sesuai poin B.3 karena informasi keberangkatan, kepulangan, serta rincian segmen perjalanan per penumpang di bawah tabel sudah menjelaskan kebutuhan tiket secara operasional kepada vendor. *(Catatan: pada kotak operasional `Rincian Segmen Perjalanan Per Penumpang`, informasi segmen Keberangkatan & Kepulangan tetap dipertahankan utuh agar vendor dapat memberikan quotation per segmen dengan benar).*

---

## 4. Mapping `Place of Birth` & `Date of Birth`

Mengambil langsung dari tabel `travel_request_passengers` (`App\Models\Travel\TravelRequestPassenger`):

| Informasi | Kolom Aktual | Tipe / Cast | Aturan Format & Fallback NULL/Kosong |
| --- | --- | --- | --- |
| **Place of Birth** | `travel_request_passengers.place_of_birth` | `string\|null` | `trim((string) ($p->place_of_birth ?? '')) !== '' ? $p->place_of_birth : '-'` |
| **Date of Birth** | `travel_request_passengers.date_of_birth` | `Carbon\|null` (`'date'`) | `$p->date_of_birth ? $p->date_of_birth->locale('id')->translatedFormat('d M Y') : '-'` |

---

## 5. Desain Tabel Penumpang & Kompatibilitas Gmail / Outlook

### A. Struktur Kolom Baru per Variasi pada `inquiry.blade.php`

1. **Variasi `flight` / legacy (`Daftar Penumpang Penerbangan` — 12 kolom):**
   `No.` | `Nama Penumpang` | `Jenis Identitas` | `Nomor Identitas` | `Gender` | **`Place of Birth`** | **`Date of Birth`** | `Nomor Telepon` | `Origin` | `Destination` | `Tanggal Berangkat` | `Tanggal Kembali`  
   *(Baris `@empty` menggunakan `colspan="12"`).*

2. **Variasi `hotel` (`Daftar Tamu Hotel` — 13 kolom):**
   `No.` | `Nama Tamu Hotel` | `Jenis Identitas` | `Nomor Identitas` | `Gender` | **`Place of Birth`** | **`Date of Birth`** | `Nomor Telepon` | `Kota / Lokasi Hotel` | `Tanggal Check-In` | `Tanggal Check-Out` | `Jumlah Kamar` | `Preferensi / Catatan`  
   *(Baris `@empty` menggunakan `colspan="13"`).*

3. **Variasi `ground_transport` & `other` (`Daftar Peserta & Rincian Layanan` — 12 kolom):**
   `No.` | `Nama Peserta` | `Jenis Layanan` | `Nomor Identitas` | **`Place of Birth`** | **`Date of Birth`** | `Nomor Telepon` | `Asal / Lokasi` | `Tujuan / Keterangan` | `Tanggal Mulai / Berangkat` | `Tanggal Selesai / Kembali` | `Catatan Khusus`  
   *(Baris `@empty` menggunakan `colspan="12"`).*

### B. Strategi Horizontal Scrolling & Fallback Outlook / Gmail
Karena kemampuan rendering CSS berbeda antara **Gmail / Outlook Web / Mobile** dan **Classic Outlook Desktop (Windows Word Engine)**:
1. **Container Email Proporsional:** Perlebar `max-width` container kartu email dari `840px` menjadi `960px` (`width:100%; max-width:960px;`) agar di layar desktop ruang baca lebih lega tanpa merusak tata letak.
2. **Scrollable Table Wrapper (Gmail Web/Mobile, Outlook Web/New Outlook, Apple Mail):**
   Setiap tabel penumpang dibungkus dengan:
   ```html
   <div style="width:100%; max-width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch; margin-bottom:24px;">
       <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"
              style="width:100%; min-width:920px; border-collapse:collapse; font-size:12px; border:1px solid #e2e8f0; table-layout:auto;">
   ```
   - `min-width:920px` mencegah kolom terkompresi sempit di layar kecil/webmail dan memicu horizontal scroll pada email client modern.
3. **Fallback Tanpa Potong Informasi untuk Classic Outlook Desktop (`mso`):**
   - Classic Outlook Desktop mengabaikan `overflow-x:auto` pada `<div>`. Karena itu, **jangan pernah menggunakan `overflow:hidden`** pada container tabel, dan biarkan `width="100%"` merentang alami mengikuti panel baca Outlook.
   - Terapkan `white-space:nowrap` **hanya** pada kolom bernilai pendek yang harus utuh satu baris (`No.`, `Jenis Identitas`, `Gender`, `Date of Birth`, tanggal perjalanan), sementara kolom teks (`Nama Penumpang`, `Place of Birth`, `Origin`, `Destination`, `Catatan`) mengizinkan *word-wrap* alami (`overflow-wrap:break-word; word-break:normal;`) dengan `min-width` yang wajar pada header. Dengan demikian, di Classic Outlook tidak ada teks atau angka identitas/tanggal lahir yang terpotong (*clipped*).

---

## 6. Evaluasi & Desain untuk Final Booking Confirmation

Pada `resources/views/emails/travel/final-booking-confirmation.blade.php` dan `MicrosoftGraphMailService::prepareFinalBookingConfirmationViewData()`:
- **Keputusan Desain:**
  1. **Tambahkan `Place of Birth` dan `Date of Birth`** pada kartu penumpang di `final-booking-confirmation.blade.php` tepat di bawah baris `NIK / Identitas` (baris 97), karena vendor memerlukan data kelahiran penumpang saat penerbitan tiket resmi (*ticket issuance*).
  2. Pada `$resolvePassengerMeta` di `MicrosoftGraphMailService::prepareFinalBookingConfirmationViewData()` (baris 1037–1054), tambahkan:
     - `'place_of_birth' => trim((string) ($pax->place_of_birth ?? '')) !== '' ? trim((string) $pax->place_of_birth) : '-'`
     - `'date_of_birth' => $pax->date_of_birth ? Carbon::parse($pax->date_of_birth)->locale('id')->translatedFormat('d M Y') : '-'`
  3. **Jangan ubah** subject `Final Booking Confirmation` (karena dipakai pula oleh pengecekan idempotency `LIKE '%Final Booking Confirmation%'` di baris 765) dan **jangan hapus** informasi booking (`No. Booking`, `Paket Terpilih`, `Total Biaya Disetujui`, `Rute`, `Rencana Tiket`) karena masih dibutuhkan pada tahap konfirmasi final.

---

## 7. Daftar File yang Akan Berubah Saat Implementasi

1. `app/Models/Travel/TravelInquiry.php` — menambahkan helper `buildVendorEmailSubject(): string` menggunakan `created_at` (zona `Asia/Jakarta`, format Bahasa Indonesia `dd MMMM yyyy`) dan nomor inquiry.
2. `app/Models/Travel/TravelRequest.php` — menambahkan accessor *read-only* `getRequestorNotesAttribute(): ?string` untuk mengekstrak catatan murni Requestor (`spds.note` untuk SPD, atau `travel_requests.notes` tanpa log audit HR/GA HO untuk Project).
3. `app/Mail/Travel/TravelInquiryMail.php` — menggunakan `$this->inquiry->buildVendorEmailSubject()` pada `envelope()` dan menambahkan `'travelRequest.spds'` pada `loadMissing()` di `content()`.
4. `app/Services/Travel/MicrosoftGraphMailService.php` —
   - pada `sendInquiry()`: menambahkan `'travelRequest.spds'` di `loadMissing()` dan memakai `$inquiry->buildVendorEmailSubject()` (tanpa mengubah mekanisme Graph, sender `mia@rapidinfrastruktur.com`, attachment, thread reconciliation, maupun `sendInboundThreadNotification()`).
   - pada `prepareFinalBookingConfirmationViewData()`: memetakan `place_of_birth` dan `date_of_birth` (fallback `'-'`) ke `$passengerEntries`.
5. `resources/views/emails/travel/inquiry.blade.php` —
   - menghapus `Project / Cost Center`, `Kategori Perjalanan`, dan `Rencana Tiket` sesuai cakupan;
   - mengganti sumber `Catatan Tambahan` ke `$travelRequest->requestor_notes` (sembunyikan jika kosong);
   - menambahkan kolom `Place of Birth` dan `Date of Birth` dengan wrapper `overflow-x:auto` + fallback Outlook pada seluruh variasi tabel (`flight`, `hotel`, `ground_transport`, `other`).
6. `resources/views/emails/travel/final-booking-confirmation.blade.php` — menampilkan baris `Place of Birth` dan `Date of Birth` pada kartu informasi penumpang.
7. File pengujian di `tests/Feature/Travel/` — memverifikasi subject baru, pembersihan catatan HR/GA HO, penghapusan kolom Project/Cost Center, serta rendering `Place of Birth` & `Date of Birth` (termasuk kondisi `NULL`).

---

## 8. Risiko & Rencana Pengujian

### Risiko & Mitigasi
1. **Penumpang dari SPD Sync Memiliki `place_of_birth` / `date_of_birth` = `NULL`:** Saat ini `TravelRequestService::syncPassengerFromEmployee()` tidak menyalin tanggal/tempat lahir dari `employees` ke `travel_request_passengers`. Karena aturan Phase 6.7 menetapkan pembacaan dari `travel_request_passengers` tanpa mengubah alur Booking/SPD dan memakai fallback `'-'`, tampilan akan aman menampilkan `'-'` tanpa error.
2. **Test Existing yang Mengecek Subject Lama (`Permintaan Penawaran Perjalanan Dinas`):** Perlu diidentifikasi saat tahap implementasi apakah ada assertion test lama yang mengecek string subject lama agar diselaraskan dengan format subject Phase 6.7.2.
3. **Classic Outlook Rendering:** Dimitigasi dengan tidak menggunakan `overflow:hidden`, menjaga `width="100%"`, dan membatasi `white-space:nowrap` hanya pada kolom tanggal/kode pendek.

### Rencana Pengujian (Tanpa Mengirim Email Sungguhan)
1. **Unit / Feature Test Subject Inquiry:** Verifikasi `buildVendorEmailSubject()` menghasilkan `Pemesanan Tiket Pesawat Periode 04 Desember 2026 - PT. Rapid Infrastruktur Indonesia [INQ-202612-0004-FLT]` dari `inquiry->created_at` (bukan `departure_date`), serta terpakai baik di `TravelInquiryMail` maupun payload Graph `sendInquiry()` (`Http::fake()`).
2. **Feature Test Sent Items Reconciliation & Inbound Reply Matching:** Pastikan subject baru tetap lolos rekonsiliasi Sent Items dan pencocokan balasan vendor berdasarkan `[INQ-...]`.
3. **Feature Test Catatan Tambahan Requestor:**
   - Project Travel Request dengan catatan Requestor + log `[Disetujui oleh HR/GA HO: ...]` → hanya catatan Requestor yang tampil, teks persetujuan HR/GA HO tidak muncul.
   - Project Travel Request tanpa catatan Requestor namun sudah di-approve HR/GA HO → seksi `Catatan Tambahan` tidak muncul sama sekali.
   - SPD Travel Request dengan `spds.note` terisi vs kosong → hanya `spds.note` yang tampil (bukan `Auto-synced...` atau `[Disetujui oleh HR/GA HO...]`).
4. **Feature Test Penghapusan Informasi & Kolom Birth Info:**
   - Pastikan `Project / Cost Center`, `Kategori Perjalanan`, dan `Rencana Tiket` (ringkasan/kolom tabel) tidak muncul pada HTML `emails.travel.inquiry` di semua kategori (`flight`, `hotel`, `ground_transport`, `other`).
   - Pastikan `Place of Birth` dan `Date of Birth` tampil benar ketika terisi dan menampilkan `-` ketika `NULL`/kosong, baik pada `inquiry.blade.php` maupun `final-booking-confirmation.blade.php`.
5. **Regression Suite:** Jalankan seluruh test modul Travel Inquiry, Graph Mail, Quotation, dan Booking.
