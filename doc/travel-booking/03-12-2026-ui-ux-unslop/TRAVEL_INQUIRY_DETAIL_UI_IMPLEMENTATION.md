# UI/UX REDESIGN IMPLEMENTATION REPORT — TRAVEL INQUIRY DETAIL (`/travel/inquiries/{id}`)

**Tanggal:** 2026-12-03
**Target Halaman:** `/travel/inquiries/{id}` (`resources/views/travel/inquiries/show.blade.php`)
**Standar Desain:** Enterprise Operations Interface (konsisten dengan Notification Settings, Travel Request Index/Detail, Travel Booking Index, dan Travel Order Register)

---

## 1. File yang Berubah

| No | File | Jenis Perubahan |
|----|------|-----------------|
| 1 | `resources/views/travel/inquiries/show.blade.php` | Redesign UI/UX melalui `@push('styles')` scoped `.travel-inquiry-detail-shell` (Google Fonts `Inter` & `JetBrains Mono`) dan penyesuaian markup HTML presentasional. |
| 2 | `doc/travel-booking/03-12-2026-ui-ux-unslop/TRAVEL_INQUIRY_DETAIL_UI_IMPLEMENTATION.md` | Laporan implementasi, perbandingan sebelum–sesudah, verifikasi viewport & Browser Subagent, serta hasil regression test. |

*(Tidak ada perubahan pada controller, service, model, policy, route, database, migration, seeder, `.env`, Microsoft Graph integration, maupun halaman lain.)*

---

## 2. Ringkasan Redesign

1. **Page Header & Hierarki Tombol:**
   - Baris atas menyatukan breadcrumb (`Antrean Travel / TR-... / INQ-...`) dengan tombol `← Kembali ke Permintaan Perjalanan` (`.tid-btn.tid-btn-quiet`, tinggi `36px`, radius `8px`).
   - Header card menampilkan `inquiry_number` dalam `JetBrains Mono` (`22px`, `600`), tag kategori hairline (`Pesawat (Flight)` / `Hotel`), **8px status dot + sentence-case status pill** (`.tid-status-pill`), indikator `Thread M365 Aktif`, meta mailbox pengirim → vendor + PIC + waktu pengiriman (`tabular-nums`), serta tombol aksi (`Periksa Balasan Email`, `Minta Revisi`, `Tolak`, `Kirim Ulang Email`, `Input Penawaran Vendor`, `Evaluasi & Pilih`) seragam tinggi `36px` dan radius `8px`.
2. **Informasi Permintaan & Daftar Penumpang (Simetri Tinggi):**
   - Kedua kartu menggunakan `tid-card h-100` sehingga tingginya sejajar sempurna pada desktop (`321.75px` di `1440px`, `339.75px` di `1280px`), menghilangkan ruang kosong di bawah `Informasi Permintaan`.
   - `No. Permintaan` (`TR-...`) ditampilkan dalam `JetBrains Mono` sebagai link langsung ke detail Travel Request; `Batas Waktu Vendor (Deadline)` menggunakan `tabular-nums`.
   - `Daftar Penumpang` / `Daftar Tamu Hotel` merapikan badge `One Way` / `PP` / `Hotel` serta `Gender` menjadi tag hairline tenang (`.tid-tag`), `KTP/Paspor` & `SPD` dalam `JetBrains Mono`, dan rute/jadwal `tabular-nums`.
3. **Riwayat Komunikasi Email Vendor (M365):**
   - Membedakan arah komunikasi melalui border aksen kiri `3px` dan header bernuansa lembut: **Outbound** (biru `#2563eb`), **Inbound** (hijau `#16a34a`), dan **Needs Manual Review** (amber `#d97706`).
   - Status arah memakai **8px dot pill** (`Outbound (Kirim)`, `Inbound (Balasan Vendor)`, `Perlu Verifikasi Manual`), subject tegas, pengirim/penerima & timestamp `JetBrains Mono`, container body email `max-height: 300px; overflow: auto;` dengan `img { max-width: 100%; height: auto; }`, chip unduhan lampiran `.tid-btn-sm`, form review pengirim (`Verifikasi Sah` / `Abaikan`), serta empty state `.tid-empty`.
4. **Opsi Penawaran dari Vendor (Quotations):**
   - Menampilkan `col-12` bila hanya 1 opsi (menghilangkan setengah kartu kosong) atau `col-md-6` bila ≥ 2 opsi, dengan highlight lembut untuk status `Selected`, harga utama `JetBrains Mono` `20px`, `Berlaku s/d` `tabular-nums`, rincian layanan terstruktur, serta empty state `.tid-empty` saat belum ada quotation.

---

## 3. Business Flow yang Dipastikan Tidak Berubah

1. **Microsoft Graph & Email Threading:** Polling (`travel.inquiries.poll`), resend (`travel.inquiries.resend`), manual email review (`travel.email-messages.review`), dan attachment download (`travel.email-attachments.download`) tidak diubah.
2. **Inquiry Lifecycle & Quotation:** Kondisi status & `@can` untuk `poll`, `revision` (`#revisionModal`), `reject` (`#rejectModal`), `resend`, `createQuotation`, dan `Evaluasi & Pilih` (`travel.quotations.review`), serta logika `$hasSelectedQuotationOrBooking` dan `$canResendOnUi` dipertahankan 100%.
3. **Modal & JavaScript:** `#revisionModal`, `#rejectModal`, serta `@push('scripts')` auto-open modal via `?action=revision|cancel|reject` tidak diubah.
4. **Controller & Data:** `TravelInquiryController::show()` tidak diubah.

---

## 4. Screenshot Sebelum dan Sesudah

- **Sebelum (`/travel/inquiries/31`):**
  - `1440x900`: `step_38_shot_1.png` (atas), `step_50_shot_1.png` (email thread & quotation)
  - `1280x800`: `step_38_shot_2.png`
  - `390x844`: `step_38_shot_3.png`, `step_38_shot_4.png`, `step_38_shot_5.png`
- **Sesudah (`/travel/inquiries/31` & `/travel/inquiries/30`):**
  - `1440x900`: `step_60_shot_1.png` (atas), `step_66_shot_1.png` (email thread & quotation), `step_69_shot_4.png` (`/travel/inquiries/30` Hotel empty quotation)
  - `1280x800`: `step_62_shot_2.png`
  - `390x844`: `step_69_shot_1.png`, `step_69_shot_2.png`, `step_69_shot_3.png`
*(Seluruh screenshot tersimpan pada `C:\Users\it\.gemini\antigravity\brain\499a855c-7638-40be-8a6c-36e01e714cce\browser_sandbox\screenshots\`.)*

---

## 5. Hasil Pemeriksaan Tiga Viewport

| Viewport | Hasil | Detail Observasi |
|----------|-------|------------------|
| **Desktop `1440x900`** | **PASS** | `html/body width = 1425px` (`0px` overflow), header & tombol sejajar 1 baris, `Informasi Permintaan` & `Daftar Penumpang` tepat sama tinggi (`321.75px`), M365 thread & `Opsi A` rapi. |
| **Desktop `1280x800`** | **PASS** | `html/body width = 1265px` (`0px` overflow), tombol aksi sejajar baris 1, `Informasi Permintaan` & `Daftar Penumpang` tepat sama tinggi (`339.75px`). |
| **Mobile `390x844`** | **PASS** | `html/body width = 375px` (`0px` overflow), breadcrumb/tombol/kartu menumpuk vertikal bersih tanpa overlap. |

---

## 6. Hasil Verifikasi Browser Subagent (Non-Destruktif)

- Diuji langsung pada sesi login `HO20221212` di `http://127.0.0.1:8099/travel/inquiries/31` (`Quoted`) dan `/travel/inquiries/30` (`Sent`, `0 Opsi` empty state).
- Klik `Kembali ke Permintaan Perjalanan` mengarah ke `/travel/requests/39` (`HTTP 200`) dan kembali ke `/travel/inquiries/31` tanpa error.
- Tidak ada pengiriman email sungguhan, polling mutasi data, maupun pemilihan quotation yang dijalankan selama verifikasi.

---

## 7. Regression Test dan Hasilnya

Perintah yang dijalankan setelah edit pada `resources/views/travel/inquiries/show.blade.php`:
```sh
php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/VendorInquiryTest.php tests/Feature/Travel/CategoryEmailGraphTest.php tests/Feature/Travel/InboundThreadNotificationTest.php tests/Feature/Travel/InboundEmailAuditFixTest.php
```
- **Hasil:** **PASS** — `93 tests, 93 passed, 418 assertions, 0 failures` (durasi `37866 ms`).

---

## 8. Temuan yang Memerlukan Persetujuan

- **Tidak ada** perubahan business logic maupun file di luar `resources/views/travel/inquiries/show.blade.php` yang diperlukan.
- *(Catatan opsional di luar ruang lingkup)*: Modal `#revisionModal` dan `#rejectModal` masih menggunakan styling tombol Bootstrap standar (`btn-secondary`, `btn-warning`, `btn-danger`) agar kompatibel penuh dengan selector modal existing; penyelarasan visual internal modal dapat dilakukan terpisah bila disetujui.
