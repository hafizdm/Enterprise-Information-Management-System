# Implementasi Redesign UI/UX — Project Travel Request Create (`/travel/requests/create`)

**Tanggal:** 3 Desember 2026  
**Halaman:** `/travel/requests/create` (`Buat Permintaan Perjalanan Proyek`)  
**File Diubah:** [`resources/views/travel/requests/create.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/requests/create.blade.php)  
**Design Standard:** Enterprise Operations Interface (konsisten dengan `Notification Settings`, `/travel/requests`, `/travel/requests/{id}`, `/travel/bookings`, `/travel/orders`, dan `/travel/inquiries/{id}`).

---

## 1. Ringkasan Perubahan UI/UX

Redesign difokuskan pada penyelarasan visual, kerapian kontrol formulir, dan konsistensi hierarki aksi tanpa mengubah business flow, nama field, validasi, maupun logika multi-passenger (`1 baris = 1 peserta untuk 1 jenis layanan`).

### Perbaikan Utama
1. **Typography & Data Teknis (`Inter` + `JetBrains Mono`)**
   - Memuat font `Inter` (`400`, `500`, `600`, `700`) dan `JetBrains Mono` (`400`, `500`, `600`) pada `@push('styles')` scoped di `.travel-request-create-shell`.
   - Menggunakan `JetBrains Mono` (`tabular-nums`) untuk input tanggal (`request_date`, `date_of_birth`, jadwal berangkat/kembali, check-in/check-out), `NIK/Paspor`, `Nomor Telepon`, jumlah kamar, badge nomor langkah (`01`, `02`), serta judul kartu `Peserta #1`, `Peserta #2`.

2. **Header, Breadcrumb, & Hierarki Halaman**
   - Menyelaraskan baris navigasi atas dengan tombol `Kembali ke Antrean` (`.trc-btn-quiet.trc-btn-sm`) dan breadcrumb `/ Buat Permintaan Perjalanan Proyek`.
   - Judul halaman (`h1.trc-page-title`) menggunakan `21px`, `600`, tracking `-0.02em` dengan subjudul deskriptif yang tenang (`#64748b`).

3. **Card Surface & Step Structure**
   - Mengganti `shadow-sm border-0` dengan surface `.trc-card` (`1px solid #e2e8f0`, `border-radius: 12px`, shadow minimal `rgba(15, 23, 42, 0.03)`).
   - Menambahkan penomoran langkah operasional (`01` untuk *Data Proyek & Kebutuhan Layanan*, `02` untuk *Daftar Penumpang & Layanan*).
   - Memperbaiki header card `02` agar tombol `+ Tambah Peserta` tetap satu baris (`white-space: nowrap; flex-shrink: 0`) pada desktop (`1440px`, `1280px`) dan tampil penuh (`width: 100%`) secara rapi pada mobile (`< 576px`).

4. **Perbaikan `<select>` Double Caret & Kontrol Formulir**
   - Menghilangkan double dropdown caret pada browser Chromium/Edge dengan `select::picker-icon { display: none !important; content: none !important; }` dan `appearance: none !important;` pada `.form-select`.
   - Menyeragamkan tinggi kontrol: `36px` pada form proyek & sidebar kanan, `34px` pada grid identitas & layanan peserta, border `1px solid #cbd5e1`, `border-radius: 8px`, serta focus ring biru disiplin (`#2563eb`, `0 0 0 3px rgba(37, 99, 235, 0.14)`).
   - Menghapus emoji Unicode dari `<select class="service-type-select">` sehingga pilihan layanan tampil bersih dan profesional.

5. **Passenger Card, Status Pill (`8px` dot), & Section Headings**
   - Mengubah heading sub-bagian (`Identitas Peserta`, `Rute & Jadwal Perjalanan`, `Rincian Kebutuhan Hotel`, dll.) dari `text-uppercase fw-bold` menjadi sentence-case (`12.5px`, `600`, `#334155`) dengan hairline bottom border `#e2e8f0`.
   - Memperbarui `.service-badge` dan `badgeMap` JS untuk menggunakan komponen `.trc-tag` dengan `8px` status dot (`.trc-dot`) serta warna operasional terkendali (`trc-tag-blue`, `trc-tag-green`, `trc-tag-sky`, `trc-tag-amber`, `trc-tag-slate`).
   - Merapikan kotak pemilih layanan (`Jenis Layanan untuk Baris Ini`) ke surface `#f8fafc` berborder `#e2e8f0` (menggantikan kotak border biru berat).
   - Menyesuaikan placeholder yang sebelumnya terpotong (`Nomor KTP / Paspor`, `Misal: Bagasi ekstra, kursi roda`, `Misal: 07:00 - 10:00`, `Misal: 16:00 - 19:00`).

6. **Button System & Sticky Right Panel**
   - Menerapkan kelas tombol standar `.trc-btn` (`height: 36px`, `border-radius: 8px`, `13px`, `500`) untuk varian `.trc-btn-primary`, `.trc-btn-quiet`, dan `.trc-btn-danger-ghost` (`.trc-btn-sm` `32px`), lengkap dengan state `:hover`, `:active`, `:focus-visible`, dan `:disabled`.
   - Mengganti `alert-info` cyan Bootstrap di panel kanan dengan `.trc-info-note` netral (`#f8fafc`, `1px solid #e2e8f0`).
   - Mengatur `.trc-sticky-panel` pada `top: 84px` agar tidak bertabrakan dengan navbar tetap (`64px`) saat scroll di desktop.

---

## 2. Verifikasi Browser & Responsivitas (`http://127.0.0.1:8099/travel/requests/create`)

Verifikasi dilakukan menggunakan Browser Subagent terautentikasi (`HO20221212`) tanpa mengirimkan formulir (`Simpan & Kirim Permintaan` tidak diklik).

| Viewport | Status Overflow | Double Caret `<select>` | Tombol `Tambah Peserta` | Console Errors |
|---|---|---|---|---|
| Desktop `1440x900` | `0px` overflow (`htmlBox.width === bodyBox.width = 1425px`) | Tidak ada (single chevron rapi) | Satu baris (`36px`) | `0` |
| Desktop `1280x800` | `0px` overflow (`htmlBox.width === bodyBox.width = 1265px`) | Tidak ada (single chevron rapi) | Satu baris (`36px`) | `0` |
| Mobile `390x844` | `0px` overflow (`htmlBox.width === bodyBox.width = 375px`) | Tidak ada (single chevron rapi) | Full-width `36px` | `0` |

### Uji Interaksi Aman (Non-Destruktif)
- Pemilihan `Proyek` (`Head Office - Head Office`), `Kategori Perjalanan` (`Internasional`), pengisian `Maskapai yang Diinginkan` dan `Nama Hotel yang Diinginkan`, serta `Travel Purpose` (`ROTA ON`) berjalan normal.
- Klik `Tambah Peserta` menambahkan kartu `Peserta #2` dengan tombol `Hapus`; perubahan `Jenis Layanan untuk Baris Ini` ke `Hotel / Penginapan` memperbarui pill status menjadi hijau (`Hotel / Penginapan`) dan menampilkan seksi `Rincian Kebutuhan Hotel`; klik `Hapus` menghapus `Peserta #2` dengan bersih.

---

## 3. Verifikasi Otomatis (PHPUnit)

Perintah yang dijalankan setelah edit final:

```powershell
php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/TravelRequestTest.php tests/Feature/Travel/PassengerTravelPurposeTest.php tests/Feature/Travel/PassengerBirthInformationTest.php
```

- **Hasil:** **Lulus seluruhnya** (`34 tests`, `244 assertions`, `0 failures`).
- *(Catatan: Pengujian terpisah `TravelUiRbacAndDocumentTest.php` gagal pada 4 assertion lama milik halaman indeks `/travel/requests` yang mengharapkan string `"Project/Departemen"` tanpa spasi, bukan bagian dari halaman `/travel/requests/create`.)*
