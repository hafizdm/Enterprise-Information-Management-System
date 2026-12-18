# CLAUDE CODE UI/UX HANDOVER — EIMS UNSLOP WORKSTREAM

**Tanggal:** 2026-12-03 (pemeriksaan ±22:20 WIB)
**Disusun oleh:** Claude Code (melanjutkan pekerjaan Antigravity)
**Sifat pemeriksaan:** Read-only terhadap kode aplikasi. Tidak ada perubahan desain, Blade, CSS, controller, route, database, `.env`, migration, atau seeder.
**Satu-satunya file baru selain laporan ini:** `.claude/skills/unslop/SKILL.md` (wrapper skill untuk Claude Code, lihat §2).

---

## Ringkasan Eksekutif

- **4 halaman sudah diaudit dan diimplementasikan** oleh Antigravity: Notification Settings detail, Travel Request index, Travel Bookings index, Travel Order Register (+ penyelarasan tombol). Kode saat ini **sesuai** dengan laporan implementasi, dan **tidak ada perubahan view setelah laporan terakhir** (16:58 / 17:08), sehingga audit sebelumnya masih berlaku. Audit browser ulang tidak diperlukan.
- **Ada regresi test yang tidak dilaporkan dengan benar.** Perubahan label pada `/travel/requests` membuat **3 test gagal** (laporan implementasi hanya menyebut 1, dan mengira penyebabnya di luar halaman tersebut). Ada 1 kegagalan lain pada `bookings/show` yang **sudah ada sebelum** pekerjaan Unslop.
- **Belum ada komponen UI bersama.** Setiap halaman membawa ±290–360 baris CSS scoped sendiri dengan prefix berbeda (`notif-`, `tq-`, `tb-`, `to-`), padahal **nilai token-nya identik**. Total ±1.330 baris CSS duplikat.
- **Layout global (sidebar, navbar, judul halaman) belum disentuh**, sehingga halaman yang sudah di-unslop dan yang belum memakai dua bahasa visual berbeda di dalam shell yang sama.
- **Rekomendasi:** sebelum menambah halaman baru, selesaikan dulu regresi test, lalu ekstrak token bersama. Setelah itu lanjutkan halaman per halaman (§8).

---

## 1. Kondisi Project Saat Ini

### 1.1 Git

| Item | Kondisi |
|---|---|
| Branch | `main`, commit terakhir `247cd03 checkpoint: Card Business Barcode` |
| Working tree | **186 entri belum di-commit**: ±65 modified, ±121 untracked (termasuk seluruh fase Travel 5.x–6.x, Notification Engine, RFP, Finance, migration 000008–000032, dan seluruh folder `doc/`) |
| Implikasi UI | Perubahan UI Antigravity **tidak bisa dipisahkan lewat `git diff`**. `travel/orders/index.blade.php` dan `admin/notification_settings/show.blade.php` berstatus *untracked*, sementara `travel/requests/index` dan `travel/bookings/index` tercampur dengan perubahan fitur. Satu-satunya cara rollback UI saat ini adalah edit manual. |

> Keputusan commit sepenuhnya di tangan pemilik project. Saran: buat commit checkpoint sebelum fase UI berikutnya, supaya setiap halaman yang di-unslop punya diff yang bisa direview dan di-revert.

### 1.2 Stack Frontend Aktual

- **Bootstrap 5.3.3 (CDN)** + **Bootstrap Icons 1.11.3 (CDN)** + Bootstrap JS bundle, dimuat di `resources/views/layouts/app.blade.php` (1.484 baris, CSS global inline di baris 40–512).
- `@stack('styles')` (baris 515) dan `@stack('scripts')` (baris 1480) adalah titik injeksi yang dipakai halaman Unslop.
- **Tailwind 4 / Vite ada di `package.json` tetapi tidak dipakai aplikasi.** `@vite` hanya muncul di `welcome.blade.php`. Pekerjaan UI harus memakai class Bootstrap + CSS scoped, bukan utility Tailwind.
- **Tidak ada `resources/views/components/`** (belum ada Blade component). Partial yang ada hanya `hr/employees/partials/business_card_modal.blade.php` dan `dashboard/_finance_section.blade.php`.

### 1.3 Layout Global (belum di-unslop)

| Elemen | Nilai sekarang | Catatan Unslop |
|---|---|---|
| Body | `#f5f7fb` | Sesuai, dipakai juga oleh shell halaman |
| `.brand` | 20px, **700**, `#2563eb` | Bobot 700 |
| `.sidebar-section` | 11px, **700**, **uppercase**, `#9ca3af` | Tanda slop: label uppercase |
| Sidebar link | padding `10px 12px`, gap 10, radius **7px**, ikon 17px | Tinggi baris ±41px, di atas rentang 32–36. Radius 7 tidak ada di skala. |
| `.page-title` | 26px, **700** | Bobot 700 |
| `.card` | `border: none`, shadow `0 2px 8px rgba(0,0,0,.04)`, radius 10 | Bertentangan dengan kartu hairline 12px di halaman Unslop |
| Font | Tidak ada; fallback system (Segoe UI di Windows) | Shell halaman Unslop memakai Inter, sehingga font berganti antara sidebar dan konten |

### 1.4 Delta Sejak Laporan Terakhir

Timestamp file view terbaru (2026-12-03):

| Waktu | File |
|---|---|
| 15:28 | `admin/notification_settings/show.blade.php` |
| 15:55 | `travel/requests/index.blade.php` |
| 16:26 | `travel/bookings/index.blade.php` |
| 16:58 | `travel/orders/index.blade.php` |
| 17:08 | `TRAVEL_ORDER_REGISTER_BUTTON_CONSISTENCY.md` (laporan terakhir) |

Tidak ada file di `resources/views`, `app`, `routes`, `tests`, atau `config` yang berubah setelah 17:08. File view lain yang berubah hari ini (`travel/requests/show`, `travel/bookings/show`, `travel/requests/create`, `travel/rfps/*`, `travel/finance/*`) diubah **pagi hari (09:32–10:43)** oleh pekerjaan fitur, bukan oleh pekerjaan Unslop.

### 1.5 Koordinasi Antar-Agent

Tidak terlihat aktivitas Antigravity setelah 17:08. Aturan yang diusulkan untuk working tree bersama:

1. Satu halaman = satu agent. Sebelum mulai, catat nama file target di bagian "Sedang dikerjakan" pada laporan ini atau sampaikan ke pemilik project.
2. `layouts/app.blade.php` dan file token bersama (bila dibuat, §8) hanya diedit oleh satu agent dalam satu waktu, dengan persetujuan eksplisit.
3. Setiap agent menulis laporan AUDIT → (persetujuan) → IMPLEMENTATION di folder ini, mengikuti pola yang sudah ada.

---

## 2. Skill Unslop

### 2.1 Sumber

`.agents/skills/unslop/` (1,5 MB, lengkap; tidak perlu diunduh ulang). Karya Damir Sokolovsky (@heydamir), lisensi CC BY 4.0, dan kredit wajib dipertahankan.

| File | Isi |
|---|---|
| `SKILL.md` | Proses: lihat layar → audit → tentukan tingkat perubahan (heavy / light-polish / none) → *direction* 5 baris → **berhenti dan minta persetujuan** → 9 pass berurutan (spacing, color, icons, copy, type, layout, details, visuals, motion) → checklist → report |
| `references/signs.md` | Daftar tanda slop beserta perbaikannya (dipakai sebagai checklist audit) |
| `references/tokens.md` | Nilai baku: skala spacing 4px, ramp netral, type scale, radius, tinggi tombol, motion |
| `references/visuals.md`, `refs.md`, `refs/*.webp` | Panduan visual/hero. Hampir tidak relevan untuk layar operasional EIMS. |
| `references/effects.md`, `rtl.md` | Efek kode dan aturan RTL. Tidak relevan. |
| `scripts/snapshot.mjs`, `story.mjs`, `story-path.mjs` | Snapshot halaman dan video "story". Butuh Node + Playwright (+ ffmpeg). |
| `agents/openai.yaml` | Metadata untuk agent lain |

### 2.2 Integrasi Claude Code

Dibuat **`.claude/skills/unslop/SKILL.md`** sebagai *thin wrapper*: frontmatter, kredit, dan instruksi untuk membaca file kanonik di `.agents/skills/unslop/`. Isinya tidak disalin, jadi hanya ada satu sumber kebenaran yang dipakai bersama Antigravity. Wrapper ini juga mencatat konteks khusus EIMS: stack Bootstrap (bukan Tailwind), Bootstrap Icons (bukan lucide), larangan mengubah hook/atribut, dan kewajiban memeriksa `assertSee` di test. Skill dapat dipanggil di Claude Code sebagai `/unslop`.

### 2.3 Cara Pakai pada EIMS

- EIMS berada dalam **"light slop / polish mode"**. Ikuti *direction* yang sudah disepakati (di bawah) dan jangan membuat arah baru per halaman.
- Alur yang sudah berjalan dan perlu dipertahankan: `X_UI_AUDIT.md` (read-only, render 1440 / 1280 / 390) → persetujuan pemilik → implementasi → `X_UI_IMPLEMENTATION.md` (screenshot sebelum/sesudah, verifikasi interaksi, PHPUnit).
- **Direction yang berlaku (dari audit Antigravity):**
  - *Product:* EIMS, sistem operasional internal RII untuk HR/GA, Travel, dan Finance.
  - *Character:* Calm, exact, operational.
  - *World:* Enterprise operations / document register: permukaan netral, hairline, tinta biru operasional.
  - *Moments:* tabel data dan status operasional, filter yang presisi.
  - *Signature:* status dot 8px + label sentence case; identifier dokumen dalam mono `tabular-nums`.

---

## 3. Halaman yang Sudah Diaudit

| Halaman | Route | View | Laporan audit |
|---|---|---|---|
| Notification Settings detail (8 tipe, 1 template) | `/admin/notification-settings/{id}` | `admin/notification_settings/show.blade.php` | `NOTIFICATION_SETTINGS_UI_AUDIT.md` |
| Central Travel Queue | `/travel/requests` | `travel/requests/index.blade.php` | `TRAVEL_REQUEST_INDEX_UI_AUDIT.md` |
| Daftar Booking | `/travel/bookings` | `travel/bookings/index.blade.php` | `TRAVEL_BOOKINGS_INDEX_UI_AUDIT.md` |
| Travel Order Register | `/travel/orders` | `travel/orders/index.blade.php` | `TRAVEL_ORDER_REGISTER_UI_AUDIT.md` |

---

## 4. Halaman yang Sudah Diimplementasikan

Keempat halaman di §3 sudah diimplementasikan. Verifikasi kode oleh Claude Code:

| Halaman | Laporan | Kesesuaian kode dengan laporan | Catatan |
|---|---|---|---|
| Notification Settings detail | `NOTIFICATION_SETTINGS_UI_IMPLEMENTATION.md` | Sebagian | Shell `.notif-detail-shell`, token `--notif-*`, status pill, tanpa `fw-bold` / `text-uppercase`: **sesuai**. **Tidak sesuai:** laporan menyebut font Inter + JetBrains Mono, tetapi halaman ini **tidak memuat Google Fonts**. Di Windows tanpa Inter terpasang, halaman dirender dengan Segoe UI / Consolas. Masih ada **29 inline `font-size`** (termasuk 11px). Perbaikan panah ganda `<select>` tidak lengkap (diakui di laporan). |
| Travel Request index | `TRAVEL_REQUEST_INDEX_UI_IMPLEMENTATION.md` | Kode sesuai, **klaim test tidak akurat** | Lihat §4.1. Tidak memakai `select::picker-icon`, sehingga panah ganda masih ada (diakui di laporan). |
| Travel Bookings index | `TRAVEL_BOOKINGS_INDEX_UI_IMPLEMENTATION.md` | Sesuai | Fix `<select>` lengkap, kolom Aksi sticky di mobile, status `partially_issued` sudah dipetakan. |
| Travel Order Register | `TRAVEL_ORDER_REGISTER_UI_IMPLEMENTATION.md` + `TRAVEL_ORDER_REGISTER_BUTTON_CONSISTENCY.md` | Sesuai | Tombol diselaraskan dengan bookings (`quiet` / `ghost`, 36px / 28px). Masih ada **12 inline `font-size`**, termasuk `12.5px` yang di luar skala. |

### 4.1 Status Regression Test (dijalankan ulang oleh Claude Code)

`php vendor/bin/phpunit tests/Feature/Travel/TravelRiiImplementationTest.php tests/Feature/Travel/TravelUiRbacAndDocumentTest.php` menghasilkan **35 test, 31 lulus, 4 gagal**:

| Test | Baris | Penyebab | Terkait Unslop? |
|---|---|---|---|
| `TravelRiiImplementationTest::test_travel_queue_ui_refinement_columns_buttons_and_dynamic_pagination` | 1289 | Mengharapkan teks `+ SPD Request Travel`. Tombol sekarang memakai ikon `bi-plus-lg` + `SPD Request Travel`. | **Ya**: `travel/requests/index` |
| `TravelUiRbacAndDocumentTest::test_travel_queue_table_displays_all_10_columns_with_correct_requestor_and_traveler` | 615 | Mengharapkan header `Project/Departemen`. Header sekarang `Project / Dept`. | **Ya**: `travel/requests/index` |
| `TravelUiRbacAndDocumentTest::test_travel_queue_table_renders_12_columns_with_clean_requestor_and_spd_reference` | 840 | Sama seperti di atas (`Project/Departemen`) | **Ya**: `travel/requests/index` |
| `TravelUiRbacAndDocumentTest::test_cancel_booking_button_hidden_and_controller_rejects_cancellation_when_confirmed` | 735 | `assertDontSee('Batalkan Booking')`, tetapi judul modal `Batalkan Booking #...` (`bookings/show.blade.php:1043`) selalu dirender | **Tidak** (sudah ada sebelum Unslop; `bookings/show` terakhir diubah 09:32) |

Laporan implementasi Travel Request menyatakan suite terfokus *PASS*. Suite tersebut memang tidak menyertakan `TravelUiRbacAndDocumentTest` dan `TravelRiiImplementationTest`. Satu kegagalan sempat tercatat, tetapi salah dikaitkan dengan halaman lain.

**Hasil full suite (baseline):** lihat §4.2. Ada satu kegagalan tambahan yang tidak terkait UI.

### 4.2 Full Suite Baseline

`php -d memory_limit=2048M vendor/bin/phpunit` (seluruh suite, SQLite in-memory) menghasilkan **706 test, 701 lulus, 5 gagal**, 5.348 assertion (±404 detik).

| Kegagalan | Kategori |
|---|---|
| 3 test `/travel/requests` (§4.1) | **Regresi UI Unslop** |
| `TravelUiRbacAndDocumentTest` baris 735 (`Batalkan Booking`) | Sudah ada sebelumnya; view `bookings/show` |
| `ManualBookingCreditLimitGateTest::test_travel_request_behavior_remains_unchanged` baris 548: POST Travel Request tidak membuat record (kemungkinan gagal validasi karena payload test tidak memuat field `travel_purpose` / birth yang ditambahkan pagi ini) | **Bukan UI**: fitur passenger (migration 000030/000031). Di luar scope UI, perlu ditangani oleh pemilik fitur. |

Baseline ini menjadi acuan. Setiap implementasi UI berikutnya **tidak boleh menambah** kegagalan di luar 5 kegagalan di atas, dan idealnya menutup 3 kegagalan regresi UI.

---

## 5. Halaman yang Belum Selesai

### 5.1 Sisa pekerjaan pada 4 halaman yang sudah diimplementasikan

1. `travel/requests/index`: 3 test gagal (§4.1); panah ganda `<select>`; label status *Title Case* (`In Inquiry`, `Ticket Issued`) tidak konsisten dengan bookings (§7).
2. `admin/notification_settings/show`: font tidak dimuat; 29 inline `font-size`; panah ganda pada `#adminFreqSelect`.
3. `travel/orders/index`: 12 inline `font-size` (`12.5px` di luar skala); chip `Total: 14 order` membungkus 2 baris di 390px (diakui di laporan).
4. `admin/notification_settings/index` (halaman katalog): sudah memakai beberapa class `notif-`, tetapi **belum pernah diaudit tersendiri**. Masih ada `min-width` kaku (4), `strtoupper` (2), dan `text-uppercase` (1).

### 5.2 Halaman yang belum disentuh (indikator slop dari pemindaian kode)

Kolom: `fw-bold`/700, `text-uppercase`, `min-width ≥100px` inline, `table-bordered`, badge solid (`badge bg-*`), `strtoupper`, inline `font-size`, `text-gray-800` (class Bootstrap 4 yang tidak ada di BS5).

**Travel & Finance (modul yang sama dengan halaman yang sudah selesai, prioritas tinggi):**

| View | Baris | bold | upper | minW | bordered | badge | strtoupper | inlFS | gray-800 |
|---|---|---|---|---|---|---|---|---|---|
| `travel/bookings/show` | 1521 | 25 | 0 | **56** | 1 | 19 | 4 | 12 | 1 |
| `travel/requests/show` | 1267 | 8 | 0 | 0 | 2 | **23** | 6 | 3 | 1 |
| `travel/inquiries/create` | 411 | 11 | 0 | 0 | 0 | **19** | 1 | 0 | 1 |
| `travel/inquiries/show` | 492 | 9 | 0 | 0 | 0 | 8 | 4 | 0 | 1 |
| `travel/quotations/review` | 332 | 10 | 0 | 0 | 2 | 6 | 6 | 0 | 1 |
| `travel/quotations/create` | 767 | 2 | 0 | 0 | 0 | 4 | 1 | 6 | 1 |
| `travel/requests/create` | 688 | 11 | 5 | 2 | 0 | 1 | 0 | 0 | 1 |
| `travel/orders/show` | 329 | 6 | 3 | 7 | 0 | 7 | 2 | 2 | 1 |
| `travel/rfps/index` / `show` / `create` | 302 / 418 / 711 | 2 / 14 / 14 | 0 | 1 / 1 / 2 | 1 / 1 / 2 | 4 / 2 / 8 | 1 / 1 / 0 | 1 / 3 / 5 | 1 / 2 / 1 |
| `travel/finance/rfps/index` / `show` | 366 / 544 | 4 / 15 | 0 / 2 | 4 / 1 | 1 / 1 | 1 / 4 | 1 / 2 | 2 / 3 | 1 / 2 |
| `travel/finance/reports/vendor_outstandings` | 789 | 12 | 4 | 0 | 0 | 10 | 0 | 13 | 0 |
| `travel/finance/reports/vendor_payments` | 575 | 5 | 2 | 4 | 1 | 3 | 1 | 6 | 0 |
| `travel/vendors/index` / `show` / `create` / `edit` | 165 / 516 / 202 / 215 | 1 / 13 / 2 / 2 | 0 | 0 | 0 | 5 / 8 / 1 / 3 | 0 | 0 / 1 / 0 / 0 | 0 |
| `dashboard` + `dashboard/_finance_section` | 869 + 668 | 9 + 5 | 0 + 3 | 0 + 2 | 0 | 0 + 3 | 0 | 0 + 9 | 0 |

**Admin / Notification lainnya:** `notification_settings/travel/recipients` (13 badge), `delivery_logs` (10 inline font-size, 4 uppercase), `delivery_log_show`, `admin/activity_logs/*` (5 uppercase di index), `admin/users/*`.

**HR & Master Data (belum masuk scope Travel, prioritas berikutnya):** `hr/spds/*` (show: 11 badge; approvals/show: 12 badge), `hr/spd-reports/*` (create 2.615 baris, 18 bold; show 17 bold), `hr/leave_requests/*` (7–8 badge di halaman show), `hr/employees/*` (index: 10 `min-width`), `master/*` (index divisions/positions: `min-width` kaku), `auth/login`, `auth/change-password`, `public/business_card`.

**Tidak di-unslop:** template PDF (`*_pdf.blade.php`, `hr/*/pdf.blade.php`, `business_card_pdf`) karena dirender DomPDF dengan batasan CSS sendiri, serta template email (`emails/*`, `vendor/mail/*`).

---

## 6. Komponen UI Bersama yang Sudah Tersedia

**Belum ada komponen bersama dalam arti teknis.** Tidak ada Blade component, partial, atau stylesheet bersama. Yang sudah ada adalah **sistem token de facto** yang disalin ke setiap halaman:

### 6.1 Token (identik di 4 halaman, prefix berbeda)

| Peran | Nilai | Variabel |
|---|---|---|
| Page background | `#f5f7fb` | `--{p}-bg` |
| Surface / surface muted | `#ffffff` / `#f8fafc` | `--{p}-surface`, `--{p}-surface-muted` |
| Hairline / border kontrol | `#e2e8f0` / `#cbd5e1` | `--{p}-border`, `--{p}-border-strong` |
| Teks primary / secondary / muted | `#0f172a` / `#475569` / `#64748b` | `--{p}-text-*` |
| Accent / hover / soft | `#2563eb` / `#1d4ed8` / `#eff6ff` | `--{p}-accent`, `--{p}-accent-soft` |
| Semantik (notif) | positive `#16a34a`, warning `#d97706`, danger `#dc2626` (+ versi soft) | `--notif-*` |

`{p}` adalah `notif`, `tq`, `tb`, atau `to`.

### 6.2 Pola komponen yang sudah berulang

| Pola | Spesifikasi yang dipakai | Halaman |
|---|---|---|
| Shell halaman | `.{x}-shell` membungkus seluruh konten, font Inter 400/500/600 | 4 halaman |
| Card | hairline 1px `#e2e8f0`, radius 12px | 4 halaman |
| Kontrol form | tinggi 36px, radius 8px, `appearance:none` + `select::picker-icon{display:none}` | lengkap: bookings, orders; sebagian: notif, requests |
| Tombol | `quiet` (putih, border `#cbd5e1`, teks `#475569`, 36px, 0 14px, radius 8, 13px/500), `ghost` (transparan, `#64748b`), primary = `btn-primary` BS; tombol tabel 28px, `4px 10px`, radius 6, 12px/500; `:focus-visible` ring `rgba(37,99,235,.16)`, `:active` scale .98 | lengkap: orders; sebagian: lainnya |
| Status pill | dot 8px + label sentence case + soft background + border; 6 tone (amber, indigo, cyan, teal, biru, hijau, slate, merah) | requests, bookings, orders, notif |
| Tag netral | `.{x}-tag` hairline + ikon `bi-*` muted (Sumber, Layanan, Kategori) | requests, bookings, orders |
| Identifier / angka | JetBrains Mono, `tabular-nums`; nominal rata kanan | requests, bookings, orders |
| Tabel | header sentence case, hairline horizontal, tanpa `table-bordered`; mobile: horizontal scroll | 4 halaman (strategi berbeda, §7) |
| Pagination footer | `Showing X–Y of Z` + `Show [n]` dipisah `gap-3`, select 30px | requests, bookings, orders |
| Font loading | `<link>` Google Fonts Inter + JetBrains Mono di `@push('styles')` | requests, bookings, orders (**tidak** notif) |

---

## 7. Ketidakkonsistenan Desain yang Masih Ditemukan

1. **Arti warna status berbeda antar halaman.** Paletnya sama, tetapi maknanya tidak:

   | Warna | `/travel/requests` | `/travel/bookings` | `/travel/orders` |
   |---|---|---|---|
   | Amber | Pending | Confirmed | tone `warning` dari model |
   | Indigo | In Inquiry | Partially issued | tone `info` |
   | Biru | **Booked** | **Ticket issued** | tone `primary` |
   | Hijau | **Ticket Issued** | **Verified** | tone `success` |

   Pengguna yang berpindah antara requests dan bookings melihat "Ticket issued" berwarna hijau di satu halaman dan biru di halaman lain. Perlu satu kamus status → tone untuk seluruh modul Travel.
2. **Casing label status berbeda.** Requests memakai Title Case (`In Inquiry`, `Ticket Issued`); bookings memakai sentence case (`Ticket issued`, `Partially issued`); opsi filter di bookings juga sentence case.
3. **Dua bahasa visual dalam satu shell.** Sidebar/navbar memakai system font, label section uppercase, bobot 700, radius 7. Konten halaman Unslop memakai Inter, sentence case, bobot ≤600, radius 8/12. Halaman yang belum di-unslop memakai `.card` tanpa border dengan shadow; halaman Unslop memakai kartu hairline.
4. **Font.** Notification Settings detail mendeklarasikan Inter tetapi tidak memuatnya. Tiga halaman lain memuat Google Fonts masing-masing (3 request terpisah, tidak di-cache bersama oleh layout). Bergantung pada CDN eksternal juga perlu dipertimbangkan untuk lingkungan internal (opsi: self-host di `public/fonts`).
5. **Fix `<select>` panah ganda diterapkan per halaman dan tidak merata.** Bug ini muncul di seluruh aplikasi (render Chromium), jadi perbaikannya seharusnya global, bukan per halaman.
6. **Strategi tabel responsif berbeda.** Requests memakai `min-width: 780px` tanpa kolom sticky; bookings `min-width: 940px` dengan Aksi sticky di `<992px`; orders `max-content` dengan Aksi sticky di semua viewport.
7. **Sisa inline style.** 29 di notif detail, 12 di orders. Nilai `12.5px` dan `11px` di luar skala.
8. **Duplikasi CSS.** ±1.330 baris CSS scoped dengan nilai identik. Setiap perubahan token harus dilakukan di 4 tempat, dan sudah mulai bergeser (misalnya `--tq-bg` ada, sedangkan `--tb-bg` / `--to-bg` tidak).
9. **Akurasi laporan.** Dua laporan implementasi mengandung klaim yang tidak sesuai kode/test (font notif, status test requests). Ke depan, laporan perlu menyertakan run test lintas file yang memuat `assertSee` untuk halaman tersebut (`grep -rn "route('travel.requests.index')" tests/`).

---

## 8. Rekomendasi Urutan Pekerjaan Berikutnya

Setiap langkah di bawah memerlukan instruksi implementasi dari pemilik project. Langkah yang menyentuh layout global atau test ditandai **[perlu keputusan]**.

| # | Pekerjaan | File | Alasan urutan |
|---|---|---|---|
| 0 | **Checkpoint git** (opsional, keputusan pemilik) | — | Agar setiap langkah UI berikutnya punya diff yang bisa direview/revert |
| 1 | **Pulihkan suite test hijau** untuk `/travel/requests` **[perlu keputusan]**: (a) perbarui assertion test ke label baru (`SPD Request Travel`, `Project / Dept`), **atau** (b) kembalikan teks label lama di view. Rekomendasi: (b) untuk `Project/Departemen` jika istilah itu dipakai pengguna, (a) untuk `+` karena sudah diganti ikon. | `travel/requests/index.blade.php` dan/atau 2 file test | Regresi yang ada sekarang; murah diperbaiki |
| 2 | **Ekstrak token bersama** **[perlu keputusan, menyentuh layout]**: satu stylesheet (`public/css/eims-ui.css` atau partial `layouts/partials/eims-ui-tokens.blade.php`) berisi `--eims-*`, `.eims-btn` / `-quiet` / `-ghost` / `-sm`, `.eims-status-pill` + dot, `.eims-tag`, `.eims-mono`, fix `<select>` global, dan pemuatan font sekali di layout. Migrasikan 4 halaman ke class bersama **tanpa perubahan visual**, lalu verifikasi dengan screenshot 1440 / 1280 / 390 dan PHPUnit. | `layouts/app.blade.php`, 4 view | Mencegah halaman ke-5 dan seterusnya menyalin 350 baris CSS lagi; memperbaiki §7.4, §7.5, §7.8 sekaligus |
| 3 | **Kamus status tunggal**: Blade component `<x-status-pill :status="..." :domain="request\|booking\|order\|rfp" />` dengan peta tone yang konsisten dan sentence case | `resources/views/components/status-pill.blade.php` + 4 view | Memperbaiki §7.1–§7.2; dipakai ulang di semua halaman detail |
| 4 | **Bersihkan sisa di 4 halaman**: inline font-size, chip Total di mobile, samakan strategi tabel responsif (rekomendasi: Aksi sticky ala orders/bookings) | 4 view | Menutup halaman yang sudah "selesai" sepenuhnya |
| 5 | **Chrome global (polish)** **[perlu keputusan]**: label section sidebar sentence case, bobot brand/judul 600, tinggi baris nav 36px, radius 8, font Inter di layout, `.card` hairline | `layouts/app.blade.php` | Berdampak ke semua halaman; lakukan setelah token stabil, dengan screenshot halaman lama yang belum di-unslop untuk memastikan tidak rusak |
| 6 | **Halaman Travel berikutnya** (audit → persetujuan → implementasi, satu per satu): `travel/bookings/show` (indikator tertinggi; sekalian tangani test `Batalkan Booking` yang sudah gagal sebelumnya), `travel/requests/show`, `travel/inquiries/show` + `create`, `travel/quotations/review` + `create`, `travel/orders/show`, `travel/requests/create` | — | Satu alur pengguna (request → inquiry → quotation → booking → order) jadi konsisten ujung ke ujung |
| 7 | **Finance & RFP**: `travel/rfps/*`, `travel/finance/rfps/*`, `travel/finance/reports/*`, `dashboard/_finance_section`, `dashboard` | — | Modul yang sama dengan pola tabel/nominal yang sudah ada |
| 8 | **Admin & Notification lainnya**: `admin/notification_settings/index`, `notification_settings/travel/*`, `admin/activity_logs/*`, `admin/users/*`, `travel/vendors/*` | — | — |
| 9 | **HR & Master Data**: `hr/spds/*`, `hr/spd-reports/*`, `hr/leave_requests/*`, `hr/employees/*`, `master/*`, `auth/*`, `public/business_card` | — | Di luar modul Travel; scope dikonfirmasi terlebih dahulu |

**Checklist wajib setiap implementasi** (berdasarkan pelajaran dari fase sebelumnya):

- Cari dulu `assertSee` / `assertDontSee` untuk route halaman di seluruh `tests/Feature/**`, bukan hanya test yang namanya mirip.
- Pertahankan `name`, `action`, `@method`, `id`, `data-bs-*`, `@can`, dan hook JS.
- Render 1440 / 1280 / 390, verifikasi interaksi (filter, reset, pagination, modal, aksi baris).
- Jalankan `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel tests/Feature/Notification tests/Feature/Admin tests/Unit` dan laporkan angka aktual.

---

## Sedang Dikerjakan

_(kosong: belum ada agent yang mengklaim file. Tulis `nama file — agent — waktu mulai` sebelum mengedit.)_

---

_Laporan ini disusun dari pemeriksaan kode dan run PHPUnit (SQLite in-memory). Tidak ada perubahan pada kode aplikasi._
