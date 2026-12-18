# Audit UI/UX — Vendor Travel Index & Vendor Detail

**Tanggal:** 4 Desember 2026  
**Target Halaman:**
- `/travel/vendors` ([`resources/views/travel/vendors/index.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/vendors/index.blade.php))
- `/travel/vendors/{id}` ([`resources/views/travel/vendors/show.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/vendors/show.blade.php))

---

## 1. Temuan Audit — Vendor Travel Index (`/travel/vendors`)

1. **`<select name="status">` Double Caret:** Dropdown status tampil setinggi `62px` dengan dua panah (`▼` + chevron Bootstrap), tidak sejajar dengan input pencarian dan tombol `Filter`.
2. **Page Header & Active Vendor Banner:**
   - Heading masih memakai `<h4>` Bootstrap default tanpa font `Inter` / token EIMS.
   - Banner *Rekanan Aktif Saat Ini* memakai `border-start border-4 border-success` dan tombol `Lihat Detail Rekanan` (`btn-outline-success btn-sm`) yang terbungkus menjadi 3 baris pada viewport `390px`.
3. **Filter & Tombol:** Tombol `Filter` memakai `btn-secondary` abu-abu gelap (`#6c757d`) dan `Reset` memakai `btn-outline-secondary`, belum selaras dengan tombol `.tq-btn.tq-btn-quiet` (`36px`, radius `8px`) pada `/travel/requests` dan `/travel/rfps`.
4. **Tabel Daftar Vendor:**
   - Badge `Aktif` (`bg-success`) dan `Akun Portal` (`bg-info-subtle`) belum memakai signature `8px` status dot EIMS.
   - Pada mobile `390px`, tabel (`480.98px`) melampaui wrapper (`334px`) dan menyembunyikan kolom `Status`, `Akun Portal`, dan `Aksi`.

---

## 2. Temuan Audit — Vendor Detail (`/travel/vendors/{id}`)

1. **Horizontal Overflow pada Mobile `390px`:**
   - Card `Informasi Rekanan` memakai `<table class="table table-sm table-borderless">` dengan `<td width="180">` dan awalan titik dua (`:`), sehingga nilai email panjang (`hafizdmuhammad1996@gmail.com`) menembus batas kanan card dan memicu scrollbar horizontal di level halaman.
   - Box `alert-info` pada `Saluran Komunikasi Resmi Vendor` juga terpotong/meluber di sisi kanan pada `390px`.
2. **Header & Tombol:** Tombol `Kembali ke Daftar Vendor` (`btn-sm`), `Edit Data`, dan badge `Rekanan Utama Aktif` (`fs-6`) belum memakai sistem tombol (`36px`, radius `8px`) dan pill `8px` status dot EIMS.
3. **Card Key-Value (`Informasi Rekanan` & `Rekening Bank Pembayaran`):** Penggunaan `table-borderless` dengan tanda `:` terasa kaku seperti form/tabel Bootstrap lama; perlu diganti ke grid label/nilai yang bersih (`overflow-wrap: anywhere`) dan `JetBrains Mono` untuk nomor rekening.
4. **Saluran Komunikasi Resmi Vendor:** `alert-info` cyan Bootstrap perlu diganti ke surface netral `.vd-info-note` (`#f8fafc`, border `#e2e8f0`).
5. **Vendor Credit Limit & Tabel Bawah:**
   - 4 metrik plafon (`Credit Limit`, `Used Credit`, `Available Credit`, `Tanggal Efektif Limit`), progress bar, `Riwayat Perubahan Credit Limit`, `Kontak Pemesanan Per Kategori Layanan`, dan `Riwayat Status Aktivasi Rekanan` masih memakai kombinasi badge Bootstrap solid/tebal dan teks biru `text-primary` berlebihan pada nominal tabel.

---

## 3. Rencana Perbaikan

1. Menerapkan scoped stylesheet `.vendor-index-shell` (`index.blade.php`) dan `.vendor-detail-shell` (`show.blade.php`) dengan `Inter` + `JetBrains Mono` (`tabular-nums`).
2. Memperbaiki double caret `<select>` (`select::picker-icon { display: none; }`) dan menyamakan tombol `Filter` / `Reset` dengan pola `.tq-btn-quiet` (`36px`, `8px` radius).
3. Mengganti layout tabel titik-dua di `Informasi Rekanan` & `Rekening Bank Pembayaran` menjadi grid responsif agar `0px` horizontal page overflow pada `390px`.
4. Menjaga seluruh business logic, policy `@can`, perhitungan `VendorCreditLimitService`, modal aktivasi/credit limit, dan fungsi pencarian/filter tetap 100% utuh.
