# UI/UX UNSLOP AUDIT — EIMS NOTIFICATION SETTINGS DETAIL PAGES

**Tanggal:** 2026-12-03
**Cakupan:** Seluruh halaman detail `/admin/notification-settings/{id}` pada aplikasi EIMS Laravel
**Metodologi:** Skill **Unslop** (`.agents/skills/unslop/SKILL.md` & `references/signs.md`, `references/tokens.md`, oleh Damir Sokolovsky `@heydamir`, CC BY 4.0)
**Karakter Desain Target:** **Enterprise Operations Interface** (*Professional, Restrained, Precise, Functional*)
**Status Tahap:** **AUDIT & USULAN DESAIN ONLY** (belum ada perubahan kode, database, atau business logic)

---

## 1. Daftar Halaman yang Diperiksa

Halaman detail `/admin/notification-settings/{id}` menggunakan satu template bersama (`show.blade.php`) yang merender panel secara dinamis berdasarkan kapabilitas `NotificationTypeRegistry`. Audit visual langsung dilakukan pada server lokal (`http://127.0.0.1:8099`) di viewport desktop (`1280x800`, `1440x1900`) dan mobile (`390x844`) terhadap **4 konfigurasi representatif** yang mewakili seluruh variasi kapabilitas dari **8 notification type** terdaftar:

| ID | Notification Type | Modul | Variasi Kapabilitas yang Diuji | Status Saat Audit |
|----|-------------------|-------|---------------------------------|-------------------|
| `7` | `finance.rfp_due_date_reminder` | Finance & Accounting | Scheduled (Daily) + Template | Aktif (`1` TO) |
| `8` | `finance.credit_limit_warning` | Finance & Accounting | Threshold (Warning/Recovery) + Template | Aktif (`1` TO) |
| `3` | `travel.spd_synced_to_travel` | Travel Management | Event-Driven + Template | Aktif (`1` TO) |
| `2` | `travel.request_approved` | Travel Management | Dynamic Requestor Event-Driven + Template (Banner Nonaktif + Banner Dynamic Requestor) | Nonaktif (`0` TO/CC) |

*(Notification type lain yang menggunakan template detail yang sama: `id=1` `travel.outstanding_report` [Scheduled + Template], `id=4` `travel.project_request_submitted` [Event-Driven + Template], `id=5` `travel.request_revision_requested`, dan `id=6` `travel.request_cancelled` [Dynamic Requestor].)*

---

## 2. Daftar Blade dan Asset Terkait

1. **View Utama:**
   - `resources/views/admin/notification_settings/show.blade.php` (856 baris — halaman detail bersama untuk seluruh `/admin/notification-settings/{id}`, termasuk 2 modal: `#addRecipientModal` dan `#editRecipientModal{id}`, serta inline `<script>` untuk toggle field jadwal & preset karyawan).
2. **Layout & Asset Global:**
   - `resources/views/layouts/app.blade.php` (memuat Bootstrap `5.3.3` CDN, Bootstrap Icons `1.11.3` CDN, serta inline `<style>` untuk `.main-navbar`, `.sidebar`, `.main-content`).
3. **Controller Penyedia Data:**
   - `app/Http/Controllers/Admin/NotificationSettingController.php` (`show()`, baris 91–145).
4. **View Terkait di Ekosistem Notification Settings (referensi lintas halaman):**
   - `resources/views/admin/notification_settings/index.blade.php` (halaman katalog daftar).
   - `resources/views/notification_settings/travel/recipients.blade.php`, `delivery_logs.blade.php`, `delivery_log_show.blade.php`.

---

## 3. Temuan AI Slop & Craft Issues (Berdasarkan Elemen dan Lokasi)

Tingkat slop pada halaman ini tergolong **Light-to-Moderate Operational Slop (Bootstrap Template Drift)** — tidak ditemukan gradient ungu/pink, glow neon, emoji di label UI, atau animasi berulang, namun ditemukan kepadatan badge berlebih, inkonsistensi tombol, clipping tabel pada desktop, dan hierarki tipografi generik:

1. **Penuh `<code>` berwarna magenta default Bootstrap** — `show.blade.php:135, 345, 424, 430, 433`: token `notification_type`, alamat email, aksi audit (`SCHEDULE_CREATED`), dan JSON diff dirender dengan warna pink/magenta (`#d63384`), menciptakan aksen warna yang tidak disengaja di seluruh halaman.
2. **Kepadatan badge/pill berlebih** — `show.blade.php:144, 165, 174, 193, 199, 217–221, 251, 266, 328–338, 349–354, 588, 636–638`: dalam satu layar terdapat hingga 10+ status badge dan 7–10 chip placeholder `{{...}}` yang saling bersaing perhatian.
3. **Border aksen kiri warna-warni (`border-start border-4`) pada KPI cards** — `show.blade.php:160, 212, 247, 262`: kartu kiri dan kanan memakai garis tebal 4px berwarna hijau/kuning/biru/merah sementara kartu tengah polos, membuat ritme baris 3 kartu tidak seimbang.
4. **Label uppercase mikro dengan ukuran arbitrary** — `show.blade.php:130, 134, 138, 142, 150, 162, 189, 194, 200, 215, 249, 265, 311, 428, 601, 609`: memakai `text-uppercase` + inline `style="font-size: 0.7rem;"` / `0.72rem` (~11.2px).
5. **Class Tailwind nyasar di template Bootstrap** — `show.blade.php:117` (`mt-0.5` pada icon alert Dynamic Requestor tidak dikenal oleh Bootstrap 5).
6. **Copy yang tidak kontekstual untuk semua tipe** — `show.blade.php:563` menulis `Tetap kirim jika data kosong (0 Unpaid RFP)` secara hardcoded pada panel jadwal, padahal panel ini dipakai bersama oleh `travel.outstanding_report`; serta spasi berlebih di awal kalimat pada `show.blade.php:633` (` Tabel ringkasan...`).

---

## 4. Masalah Typography dan Font

1. **Tidak ada family tipografi yang disengaja:** `layouts/app.blade.php` tidak mendefinisikan font interface maupun font monospace khusus sehingga jatuh ke system default browser.
2. **Hierarki berat font berlebihan:** Menggunakan `fw-bold` (700) pada judul `h4`, header card `h6`, angka KPI `fs-4`, nilai `Next Run`, dan nama penerima — mengurangi pembedaan antara judul halaman dan sub-bagian.
3. **Ukuran arbitrary di luar skala:** `style="font-size: 0.7rem;"` dan `0.72rem` dipakai inline di banyak tempat alih-alih skala yang konsisten (mis. `12px` / `13px` / `14px` / `16px` / `24px`).
4. **Angka belum `tabular-nums`:** Angka KPI (`1`, `0`), persentase threshold (`80%`, `75%`), dan kolom timestamp WIB (`03/12/2026 14:00`) tidak menggunakan `font-variant-numeric: tabular-nums`.
5. **Word-break di mobile (`390x844`):** Pada `/7`, token `rfp_due_date_reminder` terpotong di tengah kata (`rfp_due_date_reminde` / `r`) di dalam grid `col-6`.

---

## 5. Masalah Button dan Icon

1. **Header toolbar wrapping pada desktop (`1440px`):** Empat tombol aksi di kanan atas (`Delivery Log`, `Nonaktifkan Master Setting`, `Tambah Penerima`, `Kembali`) turun menjadi 2 baris (`Kembali` jatuh ke baris kedua pada ID 7, 8, 3, dan 2).
2. **Redundansi tombol `Tambah Penerima`:** Terdapat 3 tombol tambah penerima sekaligus di layar yang sama: `Tambah Penerima` di header halaman + `Tambah TO` dan `Tambah CC` di header card `Daftar Penerima Email`.
3. **Tombol `+ Tambah TO` & `+ Tambah CC` terjepit (`show.blade.php:292-306`):** Di dalam header card `Daftar Penerima Email`, kedua tombol terbungkus menjadi 3 baris vertikal (`+` / `Tambah` / `TO`), membuat tinggi header card janggal.
4. **Tombol simpan berwarna merah destruktif (`show.blade.php:617`):** Pada `/8`, `Simpan Ambang Batas` memakai `btn-danger` (merah penuh `#dc3545`), yang secara semantik terbaca sebagai aksi berbahaya/hapus, padahal ini adalah tombol simpan konfigurasi.
5. **Kontras lemah pada tombol `Nonaktifkan Jadwal` (`show.blade.php:464`):** Memakai `btn-outline-warning` (teks kuning terang di atas latar putih) pada `/7`, sehingga sulit dibaca.
6. **Inkonsistensi elevasi & keluarga ikon:** Tombol header memakai `shadow-sm` sedangkan tombol form tidak. Ikon Bootstrap Icons sudah satu keluarga (`bi-*`), namun ukurannya bervariasi antara `fs-5`, `fs-2`, `17px`, `15px`, dan default `1em` tanpa kotak ikon seragam.

---

## 6. Masalah Warna, Badge, Card, dan Spacing

1. **Penggunaan warna dekoratif:** Warna merah pada `Threshold` card (`/8`) dan biru/cyan pada `CC Aktif` (`text-info`, `bg-info`) terlalu mencolok dibanding status operasional yang seharusnya tenang.
2. **Shadow tanpa hairline border (`card border-0 shadow-sm`):** Di atas latar `#f5f7fb`, card putih tanpa border 1px tampak mengambang samar, kurang tegas untuk antarmuka operasional enterprise.
3. **Ritme spacing campuran:** Menggunakan `py-3`, `mb-4`, `g-3`, `g-4`, `p-2`, `py-0`, `px-1` tanpa konsistensi grid 4px yang seragam antara panel kiri dan kanan.
4. **Ketimpangan tinggi kolom (`col-lg-7` vs `col-lg-5`) pada `/7` dan `/8`:** Karena kolom kanan menumpuk 2 card form tinggi (`Jadwal`/`Threshold` + `Template Email`) sedangkan kolom kiri hanya berisi 1 baris penerima dan 2–3 baris audit, muncul ruang kosong (~500–700px) di bawah card `Audit Trail`.

---

## 7. Masalah Layout, Table, dan Form

1. **Horizontal clipping pada tabel desktop (`1280px` & `1440px`):**
   - Pada `Daftar Penerima Email (TO & CC)`, lebar tabel (`766–796px`) melebihi lebar kolom `col-lg-7`. Akibatnya, kolom **AKSI** (`Edit` / `Nonaktifkan`) tersembunyi di balik scrollbar horizontal pada `/7` dan `/8`, serta terpotong (`Ed...`) pada `/3`.
   - Pada `Riwayat Perubahan Konfigurasi (Audit Trail)`, kolom **Detail** terpotong (`De...`) pada `/7` di desktop `1280px` dan `1440px`.
2. **Glitch visual pada `<select>` Frekuensi (`/7`, `show.blade.php:480`):** Pada render aktual, dropdown `Harian (Daily)` menampilkan dua indikator panah (chevron kanan Bootstrap + segitiga `▼` yang turun ke baris kedua di sisi kiri), membuat tinggi input select membesar.
3. **Keterbacaan JSON diff di Audit Trail (`show.blade.php:427-436`):** `Before: {...}` dan `After: {...}` ditampilkan inline dalam satu string JSON terpotong 50 karakter berwarna pink `<code>`, sulit dipindai cepat oleh auditor.

---

## 8. Arah Desain yang Diusulkan

### Lima Baris Arah Desain (Unslop Direction)

- **Product.** Internal notification control center for EIMS administrators to govern recipients, delivery schedules, thresholds, and email templates across travel and finance workflows.
- **Character.** Calm, exact, operational.
- **World.** Ledger sheets, dispatch logs, and steel filing cabinets — crisp neutral paper surfaces, hairline borders, and disciplined blue operational ink.
- **Moments.** The **Recipient Readiness & Delivery Configuration Strip** (clear readiness state + compact TO/CC count) and the **Live Email Template Preview / Placeholder Map** where administrators verify exact dynamic variables.
- **Signature.** A crisp **1px status indicator dot + monospace technical key** (for `notification_type`, timestamps, and audit actions) styled in muted neutral ink instead of loud colored pills or magenta `<code>` tags.

### Prinsip Perbaikan Visual (Enterprise Operations Interface)

1. **Pertahankan Identitas EIMS:** Latar `#f5f7fb`, permukaan card `#ffffff`, aksen utama biru EIMS `#2563eb`, dan warna semantik terkendali (`#16a34a` sukses, `#d97706` peringatan, `#dc2626` bahaya hanya untuk status kritis/nonaktif—bukan tombol simpan).
2. **Satu Sistem Tipografi & Skala:** Gunakan `Inter` (atau sistem sans bersih yang konsisten) untuk UI dengan bobot `400`, `500`, `600` (hindari `700` berlebihan) + `JetBrains Mono` / `IBM Plex Mono` untuk kode tipe notifikasi, email, dan timestamp dengan `tabular-nums`. Hilangkan `0.7rem`/`0.72rem` inline dan `text-uppercase` berlebihan; gunakan sentence case yang tenang.
3. **Ikonografi Seragam:** Pertahankan **Bootstrap Icons** (keluarga ikon existing EIMS) pada ukuran seragam `16px` (`1rem`) dengan warna role teks sekunder/muted (`#64748b`).
4. **Button Hierarchy Konsisten:**
   - **Header bar:** Maksimal 1 tombol primary (`Tambah Penerima`), 1 tombol state toggle (`Aktifkan/Nonaktifkan Master` dengan gaya sekunder tenang), dan link navigasi (`Delivery Log`, `Kembali`) tanpa wrapping di desktop (`flex-nowrap` / label ringkas).
   - **Hapus tombol duplikat:** Jika tombol header tetap ada, sederhanakan `+ Tambah TO` / `+ Tambah CC` menjadi dropdown atau tombol kompak satu baris (`white-space: nowrap`).
   - **Tombol Simpan Form:** Semua form simpan (`Simpan Pengaturan Jadwal`, `Simpan Ambang Batas`, `Simpan Template`) wajib menggunakan `btn-primary` biru EIMS (bukan `btn-danger` pada threshold).
   - **Tombol `Nonaktifkan Jadwal`:** Ubah dari `btn-outline-warning` kontras rendah menjadi `btn-outline-secondary` atau teks netral dengan status dot.
5. **Card, Border, dan Proporsi Layout:**
   - Ganti `border-0 shadow-sm` + `border-start border-4` dengan border hairline konsisten `1px solid #e2e8f0`, radius `10px` (card) dan `6px` (kontrol/input), tanpa shadow berlebihan.
   - Seimbangkan layout 2 kolom: pertimbangkan meletakkan `Konfigurasi Jadwal` / `Ambang Batas` sejajar atau menata ulang proporsi `col-xl-7` / `col-xl-5` dengan padding tabel yang efisien agar kolom `Aksi` dan `Detail` **100% terlihat tanpa horizontal scroll** di desktop `1280px–1440px`.

---

## 9. Rencana Implementasi pada Komponen Bersama

Karena seluruh 8 notification type berbagi satu view utama, implementasi nantinya cukup difokuskan pada komponen bersama tanpa mengubah controller atau business logic:

1. **Scoped Stylesheet / CSS Tokens (`show.blade.php` `@push('styles')` atau partial CSS khusus admin notification):**
   - Definisikan token warna netral EIMS, hairline border (`#e2e8f0`), gaya `code` netral (slate `#334155` di atas `#f8fafc` menggantikan magenta `#d63384`), `tabular-nums`, dan class tombol/badge tenang.
2. **Refactor Markup `resources/views/admin/notification_settings/show.blade.php`:**
   - **Header & Action Bar:** Rapikan breadcrumb, judul bobot `600`, dan grup tombol agar tidak turun ke 2 baris pada desktop; pertahankan seluruh `id` dan `data-bs-*` hooks (`#btnOpenDeliveryLogs`, `#btnOpenAddRecipientModal`).
   - **Metadata Strip & 3 Summary Cards:** Ganti `border-start border-4` dan label uppercase `0.7rem` menjadi grid terstruktur dengan sentence case, status dot, dan tipografi tabular.
   - **Tabel Penerima (`Daftar Penerima Email`):** Ringkas kolom (gabungkan metadata audit singkat atau rapikan lebar kolom, `white-space: nowrap` pada tombol `Edit` / `Nonaktifkan` berbasis icon+text ringkas) sehingga nol horizontal scroll di `1280px+`.
   - **Tabel Audit Trail:** Format `Before/After` dengan `text-break` rapi dan pastikan tombol `Detail` selalu terlihat penuh.
   - **Panel Kanan (Jadwal, Threshold, Template):** Perbaiki glitch `<select>` `Frekuensi`, ganti `btn-danger` menjadi `btn-primary` pada `Simpan Ambang Batas`, ganti `btn-outline-warning` menjadi `btn-outline-secondary`, dan buat label `send_when_empty` generik/dinamis (tidak hardcoded `0 Unpaid RFP` untuk tipe non-RFP).
   - **Mobile (`390px`):** Tambahkan `text-break` pada token `notification_type` panjang di metadata grid.

---

## 10. Risiko Perubahan dan Cara Memastikan Business Logic Tetap Aman

| Risiko | Mitigasi |
|--------|----------|
| **Putusnya form submission / route binding** | Pertahankan 100% atribut `action`, `@method`, `name="..."`, `value="..."`, dan `id` elemen DOM yang dipakai oleh `NotificationSettingController` maupun inline JS (`adminFreqSelect`, `adminWeeklyFields`, `adminBiweeklyFields`, `adminMonthlyFields`, `adminMonthlyTypeSelect`, `adminEmpPreset`, `presetRecipientType()`). |
| **Putusnya modal Bootstrap** | Pertahankan `data-bs-toggle="modal"`, `data-bs-target="#addRecipientModal"`, dan `#editRecipientModal{{ $rec->id }}` tanpa mengubah struktur form modal. |
| **Putusnya automated Feature Tests** | Banyak test di `tests/Feature/Notification/` memeriksa teks label, status, atau tombol tertentu. Pastikan seluruh teks kunci dan ID elemen tetap hadir, lalu jalankan full suite `tests/Feature/Notification/` dan `tests/Unit/Notification/` setelah implementasi. |
| **Regresi otorisasi (`$canManage`)** | Pertahankan seluruh guard `@if($canManage)` dan `@disabled(!$canManage)` persis seperti kondisi saat ini. |

---

*Audit disusun berdasarkan observasi langsung terhadap kode sumber dan hasil render browser pada `http://127.0.0.1:8099`. Implementasi ditunda hingga arah desain ini disetujui.*
