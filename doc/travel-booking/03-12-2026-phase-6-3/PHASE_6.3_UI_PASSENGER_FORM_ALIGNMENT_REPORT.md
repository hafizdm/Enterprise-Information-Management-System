# PERBAIKAN UI — PERATAAN FORM IDENTITAS PESERTA
## Laporan Penyesuaian UI & CSS (`/travel/requests/create`)

**Tanggal:** 3 Desember 2026  
**Halaman Target:** `/travel/requests/create`  
**File yang Diubah:** `resources/views/travel/requests/create.blade.php`  
**Ruang Lingkup:** **UI / CSS & Grid Layout Saja** (Tanpa Perubahan Fungsi, JavaScript, Backend, maupun Database)

---

## 1. File yang Diubah

- `resources/views/travel/requests/create.blade.php` (hanya penambahan blok `<style>` scoped `.pax-identity-grid` dan wrapper grid kolom pada bagian **Identitas Peserta**).

Tidak ada perubahan pada Controller, Service, Model, Route, Migration, Database, JavaScript, validasi, atribut `name`, `id`, `data-*`, maupun class yang dipakai oleh JavaScript.

---

## 2. Detail Penataan Grid & Perataan Elemen

Bagian **Identitas Peserta** di setiap `.passenger-item` diatur menggunakan CSS Grid responsif (`.pax-identity-grid`):

### Desktop (`>= 992px` — 4 Kolom)
- **Baris 1:**
  - `Nama Lengkap (Sesuai KTP/Paspor)` — **2 kolom** (`grid-column: span 2`)
  - `Jenis Identitas` — **1 kolom**
  - `Nomor Identitas (NIK/Paspor)` — **1 kolom**
- **Baris 2:**
  - `Jenis Kelamin` — **1 kolom**
  - `Tempat Lahir (Opsional)` — **1 kolom**
  - `Tanggal Lahir (Opsional)` — **1 kolom**
  - `Nomor Telepon / WhatsApp` — **1 kolom**
- **Baris 3:**
  - `Travel Purpose` — **2 kolom** (`grid-column: span 2`)
  - `Kebutuhan Khusus (Opsional)` — **2 kolom** (`grid-column: span 2`)

### Tablet (`768px` – `991.98px` — 2 Kolom)
- Grid 2 kolom merata (`repeat(2, minmax(0, 1fr))`), dengan `Nama Lengkap` merentang 2 kolom pada baris pertama dan 8 field berikutnya berpasangan rapi masing-masing 2 kolom per baris tanpa ruang kosong ganjil.

### Mobile (`< 768px` — 1 Kolom)
- Seluruh field tersusun vertikal 1 kolom penuh (`minmax(0, 1fr)`).

### Konsistensi Tinggi & Alignment
- Setiap `.pax-identity-field` menggunakan `display: flex; flex-direction: column;` dengan `margin-top: auto` dan tinggi seragam (`height: 34px; min-height: 34px;`) pada `.form-control-sm` dan `.form-select-sm`, sehingga seluruh kotak input/select pada baris yang sama selalu sejajar rata bawah meskipun panjang teks label berbeda.
- Jarak antar-baris dan antar-kolom seragam (`gap: 0.875rem 1rem`).

---

## 3. Hasil Verifikasi & Pengujian

Perintah:
```sh
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/Travel/PassengerBirthInformationTest.php tests/Feature/Travel/PassengerTravelPurposeTest.php tests/Feature/Travel/TravelRequestTest.php
```

Hasil: **`34 tests, 34 passed, 244 assertions, 0 failures, 0 errors`**.

Seluruh fungsi form, penambahan/penghapusan kartu peserta (`#addPassengerBtn` / cloning), penamaan payload `passengers[i][...]`, bagian Rute & Jadwal Perjalanan, serta tombol Simpan & Kirim Permintaan tetap berjalan identik seperti sebelumnya.
