# UI/UX UNSLOP IMPLEMENTATION REPORT — CENTRAL TRAVEL QUEUE (`/travel/requests`)

**Tanggal:** 2026-12-03
**Target Halaman:** `/travel/requests` — Central Travel Queue (`Antrean Permintaan Perjalanan`)
**Dokumen Audit Acuan:** `doc/travel-booking/03-12-2026-ui-ux-unslop/TRAVEL_REQUEST_INDEX_UI_AUDIT.md`
**Karakter Desain:** **Enterprise Operations Interface** (*Calm, Exact, Operational*)

---

## 1. File yang Diubah

| No | File | Jenis Perubahan |
|----|------|-----------------|
| 1 | `resources/views/travel/requests/index.blade.php` | Penerapan desain Unslop melalui `@push('styles')` scoped `.travel-queue-shell` (Google Fonts `Inter` & `JetBrains Mono`) dan penyesuaian markup HTML presentasional. |
| 2 | `doc/travel-booking/03-12-2026-ui-ux-unslop/TRAVEL_REQUEST_INDEX_UI_IMPLEMENTATION.md` | Laporan implementasi, perbandingan visual sebelum–sesudah, hasil verifikasi viewport, interaksi, dan regression test. |

**Konfirmasi Business Logic Tidak Berubah:**
- `app/Http/Controllers/Travel/TravelRequestController.php` **tidak diubah** (scoping role, filter query, pagination, dan `$mergeableSpds` tetap identik).
- Proses pembuatan Travel Request, SPD Request Travel, Travel Project, merge SPD, status & transisi status, data passenger/layanan, permission/authorization (`@can`), route, serta integrasi Booking/Travel Order/Finance **tidak diubah**.
- Tidak ada perubahan database, migration, seeder, `.env`, maupun `layouts/app.blade.php`.

---

## 2. Komponen yang Diperbaiki (`resources/views/travel/requests/index.blade.php`)

1. **Data Table (Zero Clipping di `1440px` & `1280px`):**
   - Menghapus `min-width` kaku (`150px–170px`) pada seluruh 8 kolom header (`No. Permintaan`, `Project / Dept`, `Requestor`, `Sumber`, `Penumpang`, `Layanan`, `Status`, `Aksi`).
   - Menyesuaikan padding sel responsif (`10px 8px` pada `992px–1399px`, `11px 12px` pada `>= 1400px`) dan tombol aksi kompak (`28px` tinggi, `padding: 0 7px`) sehingga `Detail` dan `Hapus` selalu tampil penuh tanpa scrollbar horizontal di `1280px` maupun `1440px`.
   - Mempertahankan `.table-responsive` dengan `min-width: 780px` khusus pada `< 992px` (mobile) agar kolom tetap terbaca saat di-scroll horizontal.
2. **Filter Bar:**
   - Mengubah proporsi grid filter menjadi `col-6 col-md-2` (`Status`), `col-6 col-md-2` (`Sumber`), `col-12 col-md-3` (`Proyek`), `col-12 col-md-3` (`Cari`), dan `col-12 col-md-2` (`Filter` + tombol `Reset` kondisional saat filter aktif).
   - Menyamakan tinggi seluruh input, `<select>`, dan tombol aksi menjadi `36px` (`align-items-end`).
   - Menghilangkan pemecahan kata `Filte` / `r` pada `1280px` dan wrapping `"Semua Sumber"`.
3. **Header & Button Hierarchy:**
   - Menyatukan judul/subjudul di kiri dan toolbar aksi di kanan (`flex-lg-row`):
     - `0 SPD Available` diubah dari pill `fs-6 shadow-sm` menjadi counter hairline tenang (`.tq-spd-counter`, `36px`).
     - `+ Travel Project` menggunakan tombol sekunder tenang (`.tq-btn-quiet` dengan ikon `bi-plus-lg`).
     - `+ SPD Request Travel` menjadi CTA utama solid biru EIMS (`btn-primary` dengan ikon `bi-plus-lg`).
4. **Badge & Status Indicators (Signature Detail):**
   - Mengganti badge ALL CAPS solid yang bertabrakan warnanya dengan **status dot `8px` + label sentence-case** (`.tq-status-pill`) yang membedakan secara semantik: `Pending` (amber), `In Inquiry` (indigo), `Quoted` (cyan), `Approved` (teal), `Booked` (biru EIMS), `Ticket Issued` (hijau), `Completed` (slate), dan `Cancelled` (merah).
   - Mengubah `Sumber` (`SPD` / `Proyek`), `Penumpang` (`N Orang` dengan `tabular-nums`), dan `Layanan` (`Pesawat`, `Hotel`, `Transport`, dll.) dari badge solid warna-warni menjadi tag hairline tenang (`.tq-tag`) dengan ikon Bootstrap Icons seragam.
5. **Typography & Iconography:**
   - Memuat `Inter` (`400`, `500`, `600`) untuk UI dan `JetBrains Mono` (`400`, `500`, `tabular-nums`) untuk nomor permintaan (`TR-...`), jumlah penumpang, serta kontrol pagination.
   - Menghapus class legacy Bootstrap 4 `text-gray-800`, mengganti karakter `+` teks pada tombol header dengan ikon `bi-plus-lg`.

---

## 3. Perbandingan Screenshot Sebelum & Sesudah

| Aspek | Sebelum (`step_108_shot_1..4`) | Sesudah (`step_147_shot_1..3`, `step_125_shot_1..6`) |
|-------|--------------------------------|-------------------------------------------------------|
| **Tabel `1440x1900`** | Overflow `81.1px`; `Hapus` baris 1 terpotong dan `Detail` baris 2–10 terdorong keluar layar. | **0px overflow** (`1080px === 1080px`); `Detail` & `Hapus` tampil 100% di seluruh baris. |
| **Tabel `1280x800`** | Overflow `256.1px`; `Status` terpotong (`PE...`, `BO...`) dan `Aksi` hilang total. | **0px overflow** (`905px === 905px`); `Status`, `Detail`, dan `Hapus` tampil 100% utuh. |
| **Filter Bar `1280x800`** | Tombol `Filter` patah kata (`Filte`/`r`), `"Semua Sumber"` 2 baris, tinggi input tidak rata (`38px` vs `62px`). | Semua 5 kontrol sejajar pada `36px` tinggi; `Filter` dan `"Semua Sumber"` 1 baris rapi. |
| **Badge & Status** | 4–5 badge solid per baris; `Booked` & `In Inquiry` memakai warna biru yang sama. | Status dot `8px` sentence-case dengan 8 warna semantik berbeda; tag `Layanan` netral. |

### Referensi Screenshot
- **Sebelum:** `step_108_shot_1.png` (`1440px`), `step_108_shot_2.png` (`1280px`), `step_108_shot_4.png` (`390px`).
- **Sesudah:**
  - `1440x1900`: `step_147_shot_3_recheck_1440_full.png`
  - `1280x800`: `step_147_shot_1_recheck_1280_top.png`, `step_147_shot_2_recheck_1280_bottom.png`
  - `390x844`: `step_125_shot_4_shot_390_top.png`, `step_125_shot_5_shot_390_table.png`, `step_125_shot_6_shot_390_bottom.png`
  - Interaksi Filter & Modal: `step_134_shot_1_interactive_filtered.png`, `step_139_shot_1_interactive_modal.png`
*(Seluruh screenshot tersimpan pada `C:\Users\it\.gemini\antigravity\brain\f644b435-869d-4c5a-a31e-cd21c4d75183\browser_sandbox\screenshots\`.)*

---

## 4. Hasil Verifikasi Viewport & Interaksi

| Pemeriksaan | Hasil | Detail Observasi |
|-------------|-------|------------------|
| **Desktop `1440x1900`** | **PASS** | `tableBox.width === wrapperBox.width === 1080px` (`0px` overflow), header & filter sejajar 1 baris, seluruh aksi terlihat. |
| **Desktop `1280x800`** | **PASS** | `tableBox.width === wrapperBox.width === 905px` (`0px` overflow), `Detail` & `Hapus` terlihat utuh, `Filter` & `"Semua Sumber"` 1 baris. |
| **Mobile `390x844`** | **PASS** | `bodyBox.width = 375px` (`0px` viewport overflow), header/filter/pagination stack rapi, tabel terbaca via horizontal scroll container. |
| **Filter & Reset** | **PASS** | Memilih `Status = pending` + klik `Filter` menampilkan 1 baris (`TR-202612-0004`, `Pending`) dan memunculkan tombol Reset (`×`); klik Reset mengembalikan seluruh antrean (`10` baris / `11` total). |
| **Tombol Header & Modal** | **PASS** | `SPD Request Travel` membuka `#mergeSpdsModal` (`1140x284px`) dan menutup kembali dengan normal; `Travel Project` mengarah ke `/travel/requests/create`; `Detail` mengarah ke `/travel/requests/40`; tombol `Hapus` tersedia pada baris `Pending`. |

---

## 5. Hasil Regression Test PHPUnit

1. **Suite Terfokus Travel Request & Separation (setelah edit terakhir):**
   ```sh
   php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/TravelRequestTest.php tests/Feature/Travel/SpdTravelRequestSeparationTest.php tests/Feature/Travel/TravelRoleBasedNavigationTest.php
   ```
   - **Hasil:** **PASS** — `33 tests, 33 passed, 300 assertions, 0 failures` (durasi `7163 ms`).

2. **Suite Gabungan sebelumnya (termasuk `TravelUiRbacAndDocumentTest.php`):**
   - `51 passed, 1 failed` dari `52 tests` (`427 assertions`).
   - Satu kegagalan (`TravelUiRbacAndDocumentTest::test_cancel_booking_button_hidden_and_controller_rejects_cancellation_when_confirmed`, baris 735) terjadi pada halaman `Detail Booking` (`resources/views/travel/bookings/show.blade.php`) yang berada di luar cakupan `/travel/requests` (`index.blade.php`) dan tidak tersentuh perubahan fase ini.

---

## 6. Temuan Kosmetik yang Belum Terselesaikan (Minor)

1. **Native `▼` pada `<select>` di Chromium Windows:** Elemen `<select>` pada filter bar dan `Show` pagination masih menampilkan segitiga native kecil `▼` di sisi kiri bawah di samping chevron Bootstrap `⌄` akibat rendering native browser pada OS/viewport tertentu; fungsi dropdown berjalan normal dan tinggi kotak tetap konsisten (`36px` / `30px`).
2. **Spasi `"Semua Sumber"` di `1280x800`:** Teks `"Semua Sumber"` muat 1 baris pada `1280px`, namun posisinya berdekatan dengan chevron kanan dropdown `Sumber`.
