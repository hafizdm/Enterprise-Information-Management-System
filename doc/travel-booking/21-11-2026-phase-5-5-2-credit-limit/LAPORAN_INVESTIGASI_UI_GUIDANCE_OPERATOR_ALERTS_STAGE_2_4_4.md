# LAPORAN INVESTIGASI TEKNIS READ-ONLY
## EIMS Travel Management — Phase 5.5.2
### Stage 2.4.4: UI Guidance & Operator Alerts

**Dokumen:** Laporan Investigasi UI Travel Booking, Vendor Credit Limit, dan Cancellation Alerts  
**Status:** READ-ONLY INVESTIGATION COMPLETE  
**Tanggal:** 21 November 2026  
**Penulis:** Senior Laravel Software Architect & Backend Engineer  
**Lokasi Dokumen:** `docs/travel-booking/LAPORAN_INVESTIGASI_UI_GUIDANCE_OPERATOR_ALERTS_STAGE_2_4_4.md`  

---

## DAFTAR ISI
1. [Executive Summary](#1-executive-summary)
2. [Kondisi UI Booking Detail Saat Ini](#2-kondisi-ui-booking-detail-saat-ini)
3. [Kondisi UI Price Adjustment Saat Ini](#3-kondisi-ui-price-adjustment-saat-ini)
4. [Kondisi UI Cancellation Saat Ini](#4-kondisi-ui-cancellation-saat-ini)
5. [Kondisi Pesan Validasi dan Error](#5-kondisi-pesan-validasi-dan-error)
6. [Pemetaan Permission dan Role](#6-pemetaan-permission-dan-role)
7. [Identifikasi Data yang Tersedia dari Controller/Service](#7-identifikasi-data-yang-tersedia-dari-controllerservice)
8. [Rekomendasi Perubahan UI](#8-rekomendasi-perubahan-ui)
9. [Daftar File yang Perlu Diubah](#9-daftar-file-yang-perlu-diubah)
10. [Rencana Feature Test](#10-rencana-feature-test)
11. [Risiko Kebocoran Informasi Kredit](#11-risiko-kebocoran-informasi-kredit)
12. [Konfirmasi Integritas Sistem](#12-konfirmasi-integritas-sistem)

---

## 1. EXECUTIVE SUMMARY

Investigasi teknis terhadap antarmuka pengguna (*User Interface*) pada modul Travel Booking telah selesai dilakukan secara menyeluruh dan murni **READ-ONLY**.

Tujuan utama investigasi Stage 2.4.4 adalah memetakan kondisi eksisting UI Booking Detail, modal Price Adjustment, dan modal Cancellation, serta merancang panduan visual (*UI Guidance*) dan peringatan operator (*Operator Alerts*) yang informatif bagi operator GA HO tanpa membebani performa aplikasi dan tanpa mengorbankan keamanan data finansial vendor.

### Temuan Utama:
1. **Absennya Metrik Kredit pada Booking Detail:**  
   Saat ini, halaman detail booking (`travel.bookings.show`) tidak menampilkan informasi Credit Limit, Reserved Credit, Used Credit, maupun Available Credit vendor rekanan sama sekali. Operator GA HO harus berpindah secara manual ke menu Master Vendor untuk memeriksa kuota kredit.
2. **Ketiadaan Preview Perubahan Biaya pada Modal Edit Booking:**  
   Pada modal `#editBookingModal`, operator hanya menginput biaya riil per baris layanan tanpa ringkasan total biaya baru, delta perubahan (selisih kenaikan/penurunan), maupun status kecukupan Available Credit. Operator baru mengetahui penolakan saat backend validation memblokir permintaan setelah tombol simpan ditekan.
3. **Modal Pembatalan Belum Menampilkan Rincian Nominal Kredit:**  
   Modal `#cancelBookingModal` saat ini hanya memuat teks umum pembatalan dan input alasan tanpa menampilkan nominal Reserved Credit spesifik yang akan dilepaskan ke vendor terkait.
4. **Validasi Backend Tetap Menjadi Pengaman Utama:**  
   Pengamanan kredit pada Stage 2.2 (Quotation Selection Gate), Stage 2.3 (Manual Booking Gate), Stage 2.4.2 (Price Adjustment Gate), dan Stage 2.4.3 (Cancellation & Credit Release) bekerja dengan sempurna di layer database transaction dan pessimistic locking. Panduan UI yang dirancang pada tahap ini murni bersifat *client-side assistance* dan tidak menggantikan validasi backend.
5. **Kepatuhan Hak Akses Ketat (Zero Information Leak):**  
   Informasi kuota kredit vendor wajib dibatasi secara ketat hanya untuk role yang memiliki izin (`travel.vendor-credit-limit-view`): System Administrator, GA HO, HRD, dan Finance. Role pemohon biasa (Employee), Atasan (Approval), Site, dan pihak eksternal sama sekali tidak boleh melihat angka-angka kredit tersebut.

---

## 2. KONDISI UI BOOKING DETAIL SAAT INI

### 2.1. Fakta Hasil Pemeriksaan Repository
- **File Tampilan:** `resources/views/travel/bookings/show.blade.php`
- **Controller Terkait:** `TravelBookingController::show()`
- **Struktur Halaman Saat Ini:**
  - **Header Halaman:** Menampilkan nomor booking (`$booking->booking_number`), badge kategori layanan (`flight`, `hotel`, dll.), badge status booking (`confirmed`, `ticket_issued`, `verified`, `completed`, `cancelled`), nama vendor rekanan (`$booking->vendor->name`), dan waktu konfirmasi.
  - **Action Buttons Bar:** Tombol *Periksa Email / Tiket Masuk*, *Kirim Final Confirmation*, *Tetapkan Ticket Issued*, *Batalkan Booking*, *Tambah Penumpang*, *Edit Booking*, dan *Lihat Permintaan*.
  - **Alert Container:** Menampilkan flash message `session('success')`, `session('error')`, dan validasi `$errors->any()`.
  - **Card 1 — Rincian Booking & Rekanan:** Menampilkan Vendor Rekanan, Total Biaya Aktual (`$booking->total_actual_amount`), No. Permintaan (`$travelRequest->request_number`), Paket Penawaran Terpilih, serta Catatan & Histori Booking.
  - **Card 2 — Layanan Dipesan:** Tabel responsif rincian layanan (penerbangan, hotel, atau rute darat/laut).
  - **Card 3 & 4:** Riwayat komunikasi email vendor dan dokumen tiket/voucher yang terlampir.

### 2.2. Fitur yang Belum Tersedia
- Tidak ada widget atau panel ringkasan Vendor Credit Limit pada halaman booking detail.
- Operator GA HO yang sedang memeriksa pemesanan tidak dapat melihat berapa sisa Available Credit vendor saat ini.
- Tidak ada indikasi status kesehatan kredit vendor (apakah kredit sudah mendekati batas maksimum atau masih longgar).

### 2.3. Rekomendasi Implementasi
- Menambahkan **Vendor Credit Limit Mini-Card (Widget)** pada baris atas halaman booking detail (tepat di bawah Card *Rincian Booking & Rekanan* atau pada kolom sidebar).
- Widget ini menampilkan:
  1. **Credit Limit (Plafon):** Total batas kredit yang disepakati dengan vendor.
  2. **Reserved Credit (Terpesan):** Total pemesanan confirmed yang belum dibuatkan tagihan RFP.
  3. **Used Credit (Tagihan Berjalan):** Total tagihan RFP yang belum lunas (UNPAID).
  4. **Available Credit (Sisa Plafon):** Sisa kredit yang dapat digunakan untuk pemesanan baru atau kenaikan harga.
  5. **Visual Progress Bar:** Persentase pemakaian kredit dengan warna dinamis (Hijau < 70%, Kuning 70-89%, Merah >= 90%).
- **Proteksi Akses:** Seluruh widget wajib dibungkus dengan direktif Blade:
  `@if($creditSummary && (auth()->user()->can('travel.vendor-credit-limit-view') || auth()->user()->can('travel.vendor-credit-limit-manage')))`

---

## 3. KONDISI UI PRICE ADJUSTMENT SAAT INI

### 3.1. Fakta Hasil Pemeriksaan Repository
- **File Modal:** `resources/views/travel/bookings/show.blade.php` (baris 1110–1233, `#editBookingModal`).
- **Endpoint:** `PUT {{ route('travel.bookings.update', $booking) }}`.
- **Mekanisme Input Saat Ini:**
  - Modal me-looping baris layanan aktif (`$activeBookingServices`).
  - Setiap layanan memiliki input numerik biaya riil:
    ```blade
    <input type="number" step="0.01" min="0" name="services[{{ $idx }}][actual_cost]" class="form-control form-control-sm" value="{{ $svc->actual_cost }}" required>
    ```
  - Form tidak memiliki elemen kalkulasi ringkasan biaya di sisi client.
  - Tidak ada script JavaScript yang memantau perubahan nilai pada input biaya tersebut.

### 3.2. Fitur yang Belum Tersedia
- Operator tidak dapat melihat perbandingan antara Total Biaya Saat Ini dan Total Biaya Baru sebelum form disubmit.
- Tidak ada indikator nilai kenaikan biaya (delta: `New Total - Current Total`).
- Tidak ada indikasi apakah kenaikan biaya yang sedang diinput masih berada di bawah Available Credit vendor atau melampaui batas.
- Operator baru mengetahui bahwa kenaikan biaya melampaui plafon setelah form dikirim dan halaman direfresh dengan error dari backend.

### 3.3. Rekomendasi Implementasi
- Menambahkan **Panel Kalkulasi & Indikator Kredit Real-Time** pada modal `#editBookingModal`:
  - **Tabel Ringkasan Biaya:**
    - Biaya Booking Saat Ini: `Rp X`
    - Estimasi Total Biaya Baru: `Rp Y` (dihitung otomatis via JS)
    - Selisih Biaya (Delta): `+Rp Z` (Kenaikan) atau `-Rp Z` (Penurunan)
    - Sisa Available Credit Vendor: `Rp A`
  - **Interactive Operator Alert (Real-Time Badge):**
    - *Kasus A (Biaya Turun atau Tetap, Delta <= 0):*  
      Tampilkan badge/alert hijau: *"Tidak ada kenaikan biaya. Plafon kredit aman."*
    - *Kasus B (Kenaikan Aman, 0 < Delta <= Available Credit):*  
      Tampilkan badge/alert info/hijau: *"Kenaikan biaya sebesar Rp Z dapat dipenuhi oleh sisa Available Credit (Rp A)."*
    - *Kasus C (Kenaikan Melebihi Plafon, Delta > Available Credit):*  
      Tampilkan alert peringatan merah: *"Peringatan: Kenaikan biaya sebesar Rp Z melebihi sisa Available Credit (Rp A). Kekurangan: Rp [Z - A]. Perubahan akan ditolak oleh sistem saat disimpan."*
- **Implementasi Script:** Menggunakan script Vanilla JavaScript ringan (~35 baris) yang mendengarkan event `'input'` pada seluruh elemen `input[name*="[actual_cost]"]`. Tidak memerlukan dependensi library eksternal.
- **Prinsip Keamanan:** Panel Available Credit di modal HANYA dirender jika user memiliki izin `travel.vendor-credit-limit-view`. Nilai Available Credit tidak boleh di-render ke atribut HTML atau JS jika user tidak berhak.

---

## 4. KONDISI UI CANCELLATION SAAT INI

### 4.1. Fakta Hasil Pemeriksaan Repository
- **File Modal:** `resources/views/travel/bookings/show.blade.php` (baris 929–957, `#cancelBookingModal`).
- **Endpoint:** `POST {{ route('travel.bookings.cancel', $booking) }}`.
- **Isi Modal Saat Ini:**
  ```blade
  <div class="modal-body">
      <p class="small text-muted mb-2">
          Pembatalan booking akan membatalkan seluruh layanan terkait dan melepaskan alokasi Reserved Credit rekanan vendor.
      </p>
      <div class="mb-3">
          <label class="form-label fw-bold">Alasan Pembatalan <span class="text-danger">*</span></label>
          <textarea name="cancellation_reason" class="form-control" rows="3" placeholder="Masukkan alasan pembatalan booking..." required></textarea>
      </div>
  </div>
  ```

### 4.2. Fitur yang Belum Tersedia
- Tidak menampilkan nama rekanan vendor yang bersangkutan secara spesifik.
- Tidak menampilkan angka nominal Reserved Credit yang akan dilepaskan (dikembalikan) ke kuota vendor.
- Tidak ada informasi penjelas bahwa Used Credit (tagihan RFP) tidak mengalami perubahan karena belum ada RFP terbit.
- Tidak ada peringatan tegas mengenai batasan pra-tiket (bahwa pembatalan hanya diizinkan bila belum ada tiket terverifikasi atau Travel Order).

### 4.3. Rekomendasi Implementasi
- Memperkaya badan modal `#cancelBookingModal` dengan:
  1. **Tabel Ringkasan Dampak Pembatalan (Operator Notice):**
     - Vendor Rekanan: `{{ $booking->vendor->name }}`
     - Estimasi Kredit Dilepaskan: `Rp {{ number_format($booking->total_actual_amount, 0, ',', '.') }}` *(hanya untuk role dengan izin kredit)*
     - Status Used Credit (RFP): *Tidak Berubah (Rp 0 / Belum Ditagihkan)*
  2. **Alert Peringatan Proteksi:**
     - Kotak alert kuning/info: *"Pembatalan hanya dapat diproses untuk pemesanan yang belum memiliki tiket fisik terverifikasi atau Travel Order yang diterbitkan."*
  3. **Proteksi RBAC:**
     - Nominal kredit dilepaskan hanya ditampilkan kepada user dengan izin `travel.vendor-credit-limit-view`.
     - Untuk user tanpa izin tersebut, modal menampilkan penjelasan operasional tanpa rincian angka saldo kredit.

---

## 5. KONDISI PESAN VALIDASI DAN ERROR

### 5.1. Pemeriksaan Pesan Backend Eksisting

#### A. Pada `TravelBookingController::update()` (Stage 2.4.2 Gate):
Jika kenaikan harga melebihi Available Credit, backend melempar `ValidationException` dengan pesan:
> *"Perubahan harga tidak dapat disimpan karena kenaikan biaya sebesar Rp {requiredAmount} melebihi sisa Available Credit rekanan vendor {vendorName} (Rp {availableCredit}). Kekurangan plafon: Rp {shortage}. Silakan hubungi GA HO atau System Administrator."*

- **Evaluasi:** Sangat jelas, informatif, dan menyebutkan nominal kenaikan, sisa kuota, serta nilai kekurangan secara transparan kepada operator.
- **Kerahasiaan Data:** Karena aksi edit booking hanya diizinkan untuk GA HO, HRD, dan Admin (`TravelBookingPolicy::update`), pesan ini tidak akan pernah dilihat oleh pemohon biasa.

#### B. Pada `TravelBookingController::cancel()` (Stage 2.4.3 Gate):
Jika booking memiliki tiket terverifikasi atau Travel Order:
> *"Booking tidak dapat dibatalkan karena telah memiliki tiket terverifikasi atau Travel Order."*

Jika booking sudah dibatalkan sebelumnya:
> *"Booking sudah dibatalkan sebelumnya."*

- **Evaluasi:** Konsisten, singkat, dan tepat sasaran.

#### C. Pada `TravelRequestController::cancel()` (Stage 2.4.3 All-or-Nothing Gate):
Jika salah satu child booking memiliki tiket terverifikasi atau Travel Order:
> *"Travel Request tidak dapat dibatalkan karena Booking #{bookingNumber} telah memiliki tiket terverifikasi atau Travel Order."*

- **Evaluasi:** Sangat membantu operator mengetahui secara spesifik nomor booking mana yang menahan pembatalan Travel Request.

### 5.2. Rekomendasi Peningkatan Penyajian Error pada UI
- Pastikan alert error pada `resources/views/travel/bookings/show.blade.php` mempertahankan rendering icon Bootstrap (`<i class="bi bi-exclamation-triangle-fill me-2"></i>`) dengan style kontras tinggi agar langsung menarik perhatian operator.

---

## 6. PEMETAAN PERMISSION DAN ROLE

Berdasarkan `database/seeders/RolePermissionSeeder.php` dan `app/Policies/Travel/VendorPolicy.php`:

### 6.1. Matriks Hak Akses Informasi Vendor Credit Limit

| Role Pengguna | Permission `travel.vendor-credit-limit-view` | Permission `travel.vendor-credit-limit-manage` | Akses UI Widget Kredit | Akses UI Preview Kredit pada Modal |
|---|:---:|:---:|:---:|:---:|
| **System Administrator** | **YA** | **YA** | **Lihat & Kelola Plafon** | **Lihat** |
| **GA HO** | **YA** | Tidak | **Lihat Saja (Read-Only)** | **Lihat** |
| **HRD** | **YA** | Tidak | **Lihat Saja (Read-Only)** | **Lihat** |
| **Finance** | **YA** | Tidak | **Lihat Saja (Read-Only)** | **Lihat** |
| **Employee (Pemohon)** | **TIDAK** | Tidak | **DILARANG (Sembunyikan)** | **DILARANG (Sembunyikan)** |
| **Employee Approval (Atasan)** | **TIDAK** | Tidak | **DILARANG (Sembunyikan)** | **DILARANG (Sembunyikan)** |
| **Document Control** | **TIDAK** | Tidak | **DILARANG (Sembunyikan)** | **DILARANG (Sembunyikan)** |
| **Board of Director** | **TIDAK** | Tidak | **DILARANG (Sembunyikan)** | **DILARANG (Sembunyikan)** |
| **HR/GA Site** | **TIDAK** | Tidak | **DILARANG (Sembunyikan)** | **DILARANG (Sembunyikan)** |

### 6.2. Aturan Pengendalian Blade
```blade
{{-- Hanya render widget atau metrik jika user memiliki izin dan creditSummary tersedia --}}
@if(!empty($creditSummary) && (auth()->user()->can('travel.vendor-credit-limit-view') || auth()->user()->can('travel.vendor-credit-limit-manage')))
    {{-- Tampilkan Informasi Plafon Kredit --}}
@endif
```

---

## 7. IDENTIFIKASI DATA YANG TERSEDIA DARI CONTROLLER / SERVICE

### 7.1. Method Service yang Siap Digunakan
Service `App\Services\Travel\VendorCreditLimitService` telah memiliki method teruji:
```php
public function getCreditSummary(Vendor|int $vendor): array
```
Method ini mengembalikan struktur array:
```php
[
    'has_limit' => bool,              // true jika vendor memiliki konfigurasi credit limit
    'credit_limit' => float,          // Plafon nominal (misal Rp 50.000.000)
    'reserved_credit' => float,       // Nominal pemesanan confirmed belum ditagihkan RFP
    'used_credit' => float,           // Nominal RFP berstatus unpaid
    'available_credit' => float,      // Sisa plafon: max(0, Plafon - Reserved - Used)
    'effective_date' => ?string,      // Format tanggal efektif (d/m/Y)
    'notes' => ?string,               // Catatan limit
    'usage_percentage' => float,      // Persentase pemakaian (0 - 100%)
]
```

### 7.2. Kebutuhan pada `TravelBookingController::show()`
Saat ini, `TravelBookingController::show()` **belum** memanggil service tersebut.
Untuk menyediakan data ke view tanpa duplikasi query, controller perlu disesuaikan:
```php
public function show(TravelBooking $booking, VendorCreditLimitService $creditLimitService): View
{
    Gate::authorize('view', $booking);

    $booking->load([...]); // Relasi eksisting

    $ccRecipients = [...]; // Logika eksisting

    // Siapkan creditSummary HANYA jika vendor ada dan user berhak melihat kredit
    $creditSummary = null;
    $user = auth()->user();
    if ($booking->vendor && $user && ($user->can('travel.vendor-credit-limit-view') || $user->can('travel.vendor-credit-limit-manage'))) {
        $creditSummary = $creditLimitService->getCreditSummary($booking->vendor);
    }

    return view('travel.bookings.show', compact('booking', 'ccRecipients', 'creditSummary'));
}
```

---

## 8. REKOMENDASI PERUBAHAN UI

### 8.1. Komponen 1: Vendor Credit Limit Mini-Card (Halaman Utama Booking)
- **Penempatan:** Ditambahkan di bawah Card *Rincian Booking & Rekanan*.
- **Desain UI:**
  - Menggunakan komponen Bootstrap 5.3 Card dengan border subtle.
  - Membagi dalam 4 kolom metrik:
    - **Plafon Kredit Vendor:** Font monospace tebal warna gelap.
    - **Reserved Credit (Terpesan):** Font monospace warna biru/primer.
    - **Used Credit (RFP Berjalan):** Font monospace warna oranye/warning.
    - **Available Credit (Sisa Plafon):** Font monospace warna hijau (jika > 0) atau merah (jika 0).
  - Tampilkan Progress Bar pemakaian kredit dengan warna indikator dinamis.

### 8.2. Komponen 2: Dynamic Cost & Credit Preview pada `#editBookingModal`
- **Penempatan:** Di atas footer modal `#editBookingModal`.
- **Desain UI:**
  - Menampilkan box informasi berlatar `bg-light border rounded p-3 mb-3`:
    - Total Biaya Lama: `Rp <old_total>`
    - Estimasi Total Biaya Baru: `<span id="newTotalDisplay">Rp <current_total></span>`
    - Selisih Biaya (Delta): `<span id="deltaDisplay">Rp 0</span>`
    - Sisa Available Credit: `Rp <available_credit>` *(hanya dirender jika user berhak)*
  - Elemen Alert Dinamis:
    `<div id="creditGateAlert" class="alert py-2 px-3 small mt-2 mb-0">...</div>`
- **Logika Script Vanilla JS:**
  - Event listener pada setiap `input[name*="[actual_cost]"]`.
  - Setiap perubahan input, script menghitung jumlah seluruh actual cost baru.
  - Menghitung `delta = newTotal - oldTotal`.
  - Jika user berhak melihat kredit (`availableCredit` terdefinisi):
    - Jika `delta > availableCredit`: Tampilkan alert bahaya merah (*Over-limit warning*).
    - Jika `delta > 0 && delta <= availableCredit`: Tampilkan alert info biru (*Within credit limit*).
    - Jika `delta <= 0`: Tampilkan alert hijau (*Safe / Price reduction*).

### 8.3. Komponen 3: Enhanced Credit Impact Notice pada `#cancelBookingModal`
- **Penempatan:** Di dalam modal `#cancelBookingModal` sebelum input textarea alasan.
- **Desain UI:**
  - Tabel ringkas dampak pembatalan:
    - Rekanan Vendor: `{{ $booking->vendor->name }}`
    - @if($canViewCredit) Estimasi Kredit Dipulihkan: `Rp {{ number_format($booking->total_actual_amount, 0, ',', '.') }}` @endif
    - Status Tagihan (Used Credit): *Tidak Berubah (Belum Ditagihkan)*
  - Alert teks kecil: *"Pembatalan hanya dapat diproses untuk pemesanan yang belum memiliki tiket fisik terverifikasi atau Travel Order."*

---

## 9. DAFTAR FILE YANG PERLU DIUBAH PADA TAHAP IMPLEMENTASI

Pada saat implementasi disetujui, hanya **2 file** yang perlu disesuaikan:

1. **`app/Http/Controllers/Travel/TravelBookingController.php`**
   - Menambahkan dependency injection `VendorCreditLimitService $creditLimitService` pada method `show()`.
   - Mengambil data `$creditSummary` secara kondisional jika user memiliki hak akses kredit.
   - Mengirimkan variabel `compact('booking', 'ccRecipients', 'creditSummary')` ke view.

2. **`resources/views/travel/bookings/show.blade.php`**
   - Menyisipkan komponen *Vendor Credit Limit Card* ber-guard otorisasi.
   - Menyisipkan panel kalkulasi biaya dan indikator kredit pada `#editBookingModal`.
   - Menyisipkan rincian dampak pembatalan dan nama vendor pada `#cancelBookingModal`.
   - Menyertakan script Vanilla JS inline sederhana untuk event listener perhitungan harga.

---

## 10. RENCANA FEATURE TEST

Akan dibuat suite feature test baru yang berdedikasi:  
**`tests/Feature/Travel/BookingUiGuidanceAndOperatorAlertsTest.php`**  
Mencakup **10 skenario pengujian komprehensif**:

1. **`test_ga_ho_sees_vendor_credit_limit_widget_on_booking_detail`**  
   Memverifikasi bahwa GA HO dapat melihat informasi Plafon, Reserved Credit, Used Credit, dan Available Credit pada halaman booking detail.
2. **`test_finance_and_hrd_see_vendor_credit_limit_widget_on_booking_detail`**  
   Memverifikasi bahwa role Finance dan HRD dapat melihat widget kredit pada halaman booking detail.
3. **`test_regular_employee_does_not_see_vendor_credit_limit_widget`**  
   Memverifikasi bahwa user karyawan biasa (pemohon) tidak melihat informasi kredit atau nominal plafon apa pun.
4. **`test_site_user_does_not_see_vendor_credit_limit_widget`**  
   Memverifikasi bahwa user HR/GA Site tidak melihat widget kredit vendor.
5. **`test_price_adjustment_modal_displays_available_credit_to_authorized_user`**  
   Memverifikasi bahwa modal edit booking memuat informasi Available Credit untuk user yang berhak.
6. **`test_price_adjustment_modal_hides_credit_data_from_unauthorized_user`**  
   Memverifikasi bahwa modal edit booking sama sekali tidak merender elemen atau atribut kredit jika dibuka oleh user tanpa izin.
7. **`test_cancellation_modal_displays_vendor_name_and_released_credit_to_authorized_user`**  
   Memverifikasi bahwa modal pembatalan menampilkan nama vendor dan estimasi kredit yang akan dilepaskan bagi GA HO.
8. **`test_cancellation_modal_hides_credit_amount_from_unauthorized_user`**  
   Memverifikasi bahwa modal pembatalan tidak merender angka nominal kredit bagi role tanpa izin kredit.
9. **`test_booking_detail_handles_vendor_without_credit_limit_gracefully`**  
   Memverifikasi bahwa halaman booking detail tetap render secara aman tanpa error jika vendor belum memiliki konfigurasi Credit Limit.
10. **`test_backend_validation_error_alert_is_rendered_properly_on_rejection`**  
    Memverifikasi bahwa jika perubahan harga ditolak oleh backend, pesan flash error ditampilkan secara utuh pada alert container Blade.

---

## 11. RISIKO KEBOCORAN INFORMASI KREDIT

### 11.1. Analisis Vektor Kebocoran Data Finansial
- **Vektor 1 — HTML Data Attributes:**  
  Jika nilai kredit disematkan ke dalam atribut HTML (contoh: `<div data-available-credit="50000000">`), user mana pun yang membuka Developer Tools (Inspect Element) dapat membaca nilai tersebut meskipun elemen disembunyikan via CSS (`display: none`).  
  *Mitigasi:* Nilai kredit HANYA boleh di-render oleh Blade jika user lolos `@can('travel.vendor-credit-limit-view')`. Untuk user tanpa izin, atribut HTML tersebut **tidak boleh di-generate sama sekali**.
- **Vektor 2 — Global JavaScript Scope:**  
  Menyimpan nilai kredit ke dalam objek global window (contoh: `window.vendorCredit = {...}`) membuka akses via console browser.  
  *Mitigasi:* Nilai kredit diisolasi di dalam scope fungsi lokal atau langsung dibaca dari elemen DOM terproteksi.
- **Vektor 3 — Endpoint API / AJAX:**  
  Membuat endpoint AJAX publik untuk mengambil saldo kredit vendor tanpa middleware otorisasi dapat dieksploitasi oleh pihak luar.  
  *Mitigasi:* **Tidak ada endpoint baru yang dibuat**. Data kredit diambil langsung di sisi server oleh controller saat rendering halaman pertama kali.

---

## 12. KONFIRMASI INTEGRITAS SISTEM

1. **Read-Only Strict Compliance:**  
   Pemeriksaan ini dilakukan murni secara **READ-ONLY**.  
   - Tidak ada file aplikasi, controller, policy, model, migration, seeder, maupun Blade yang dimodifikasi.  
   - Tidak ada migration yang dibuat atau dijalankan.  
   - Tidak ada perubahan konfigurasi atau data database.  
   - Tidak ada Git commit, push, atau deployment.
2. **Kesiapan Implementasi:**  
   Seluruh spesifikasi UI, komponen Blade, logika kalkulasi JavaScript, matriks RBAC, dan skenario feature test telah terdefinisi secara presisi dan siap diimplementasikan setelah mendapat persetujuan pengguna.
