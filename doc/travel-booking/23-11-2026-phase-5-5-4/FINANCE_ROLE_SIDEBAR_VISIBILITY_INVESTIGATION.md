# LAPORAN INVESTIGASI (READ-ONLY)
## FINANCE ROLE SIDEBAR VISIBILITY INVESTIGATION
### EIMS Travel Management – Finance Sidebar & Multi-Role Conflict Analysis

**Mode:** READ-ONLY INVESTIGATION  
**Tanggal Investigasi:** 2026-11-23  
**Proyek:** EIMS – Rapid Infrastruktur Indonesia  

---

### 1. Executive Summary & Root Cause

Berdasarkan audit kode pada `resources/views/layouts/app.blade.php`, `app/Policies/Travel/TravelRfpPolicy.php`, `database/seeders/RolePermissionSeeder.php`, serta pemeriksaan langsung (read-only) terhadap data user dan role di database MySQL lokal, ditemukan **3 akar penyebab (Root Causes)** yang saling berkaitan mengapa section **Travel Management** dan menu **Vendor Payment Report** menghilang pada akun Finance di screenshot:

#### Root Cause #1 (Penyebab Utama Hilangnya Seluruh Section "Travel Management"):
- Akun Finance yang sedang digunakan login di browser (`ID: 7 | Username: cinangka234 | Name: cinangka depok`) memiliki **multi-role**:
  `[Employee, Employee Approval, Finance, Board of Director]`
- Pada Step 2, di `resources/views/layouts/app.blade.php` baris 824 & 830 ditambahkan:
  ```php
  $isBod = $user->hasRole('Board of Director');

  $canSeeTravelSection = !$isAdmin && !$isBod && (
      $isHrd || $isSite || $isGaHo || $isFinance || ...
  );
  ```
- Karena akun `cinangka234` memiliki role `Finance` **sekaligus** role `Board of Director`, maka `$isBod` bernilai `true` dan ekspresi `!$isBod` langsung menggugurkan `$canSeeTravelSection` menjadi **`false`**!
- Akibatnya, seluruh blok `<div class="sidebar-section">Travel Management</div>` beserta seluruh menunya (`Monitoring RFP & Invoice`, `Vendor Payment Report`, dan `Vendor Travel`) **hilang total** dari sidebar akun tersebut, sementara menu `HR` (`Leave`, `SPD`) tetap tampil karena akun tersebut juga memiliki role `Employee` dan `Employee Approval`.

#### Root Cause #2 (Konflik Guard `!$isBod` pada Submenu & Policy untuk User Multi-Role `Finance + BOD`):
- Pada `resources/views/layouts/app.blade.php` baris 908:
  ```blade
  @if(!$isAdmin && !$isBod && !$isGaHo && !$isHrd && !$isSite && ($isFinance || $user->can('travel.vendor-payment-report-view')))
  ```
- Dan pada `app/Policies/Travel/TravelRfpPolicy.php` baris 206:
  ```php
  public function viewVendorPaymentReport(User $user): bool
  {
      if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management', 'Board of Director'])) {
          return false;
      }
      ...
  ```
- Pengecekan negatif `$user->hasRole('Board of Director')` tanpa mengecualikan pemilik role `Finance` (`!$isFinance`) menyebabkan user yang memiliki **kedua role** (`Finance` + `Board of Director`) ikut terblokir. Padahal secara aturan bisnis:
  - User yang **hanya** `Board of Director` (seperti `ID: 5 | Adi Sutopo Suharyo | Roles: [Employee, Employee Approval, Board of Director]`) memang tidak memiliki role `Finance` dan tidak memiliki permission `travel.vendor-payment-report-view`.
  - Sedangkan user yang memiliki role **`Finance`** (walaupun juga merangkap role lain seperti `Employee`, `Employee Approval`, atau `Board of Director`) tetap harus mendapatkan hak akses penuh sebagai **Finance**.

#### Root Cause #3 (`RolePermissionSeeder` Belum Dijalankan ke Database MySQL Lokal):
- Di file `database/seeders/RolePermissionSeeder.php` (baris 106, 162, dan 231), permission `'travel.vendor-payment-report-view'` sudah ditambahkan ke kode seeder pada Step 1.
- Namun, seeder tersebut baru dijalankan oleh `RefreshDatabase` di database testing in-memory selama PHPUnit test, dan **belum di-seed ke database MySQL lokal** (`php artisan db:seed --class=RolePermissionSeeder`).
- Akibatnya, di tabel `role_has_permissions` MySQL lokal saat ini, role `Finance` baru memiliki:
  `[dashboard.view, employee.view-own, employee.update-own, spd.view-own, ca.view-own, ca.approve, rfp.view-own, rfp.approve, report.view, report.export, travel.rfp-view, travel.rfp-monitor, travel.rfp-mark-paid, travel.vendor-credit-limit-view, travel.finance-dashboard-view]`
  dan belum memiliki row `travel.vendor-payment-report-view` di database MySQL.

---

### 2. Bukti dari File, Baris Kode, dan Database Aktual

#### A. Bukti Data User & Role di Database MySQL Lokal
Hasil pembacaan read-only terhadap tabel `users`, `model_has_roles`, dan `role_has_permissions`:
1. **User ID 5 (`HO20220606` – Adi Sutopo Suharyo)**:
   - Roles: `[Employee, Employee Approval, Board of Director]`
   - Permissions Travel: `[travel.finance-dashboard-view]`
2. **User ID 7 (`cinangka234` – cinangka depok)**:
   - Roles: `[Employee, Employee Approval, Finance, Board of Director]`
   - Permissions Travel di DB saat ini: `[travel.rfp-view, travel.rfp-monitor, travel.rfp-mark-paid, travel.vendor-credit-limit-view, travel.finance-dashboard-view]`

#### B. Bukti Kode di `resources/views/layouts/app.blade.php` (Baris 821–929)
- **Baris 824 & 830 (Parent Section `Travel Management`)**:
  ```php
  $isBod = $user->hasRole('Board of Director');
  ...
  $canSeeTravelSection = !$isAdmin && !$isBod && (
      $isHrd ||
      $isSite ||
      $isGaHo ||
      $isFinance ||
      $user->can('travel.view-queue') ||
      $user->can('travel.site-request') ||
      $user->can('travel.rfp-create') ||
      $user->can('travel.rfp-monitor') ||
      $user->can('travel.vendor-payment-report-view') ||
      $user->can('travel.vendor-credit-limit-view')
  );
  ```
  - **Analisis**: Sebelum Step 2, kondisi `$canSeeTravelSection` adalah `!$isAdmin && (...)`. User yang murni `Board of Director` (User ID 5) secara alami **sudah tidak melihat** section `Travel Management` karena `Board of Director` tidak memiliki `$isHrd`, `$isSite`, `$isGaHo`, `$isFinance`, maupun satupun permission operasional di dalam daftar tersebut (BOD hanya punya `travel.finance-dashboard-view` yang tidak ada di daftar `$canSeeTravelSection`).
  - Penambahan `&& !$isBod` pada Step 2 justru tidak diperlukan untuk memblokir BOD murni, dan malah merusak visibilitas bagi user `Finance` yang juga memiliki role `Board of Director` (User ID 7).

- **Baris 908 (Submenu `Vendor Payment Report`)**:
  ```blade
  @if(!$isAdmin && !$isBod && !$isGaHo && !$isHrd && !$isSite && ($isFinance || $user->can('travel.vendor-payment-report-view')))
  ```
  - **Analisis**: Sama seperti di atas, syarat `!$isBod` memblokir akun Finance yang merangkap role `Board of Director`. Cukup menggunakan pola yang sama persis dengan menu `Monitoring RFP & Invoice` di baris 897:
    `@if(!$isAdmin && !$isGaHo && !$isHrd && !$isSite && ($isFinance || $user->can('travel.vendor-payment-report-view')))`
    karena BOD murni (`$isFinance === false` dan tidak punya permission `travel.vendor-payment-report-view`) sudah otomatis bernilai `false`.

#### C. Bukti Kode di `app/Policies/Travel/TravelRfpPolicy.php` (Baris 204–216)
```php
public function viewVendorPaymentReport(User $user): bool
{
    if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management', 'Board of Director'])) {
        return false;
    }

    if ($user->hasRole(['GA HO', 'HRD', 'HR/GA Site']) && !$user->can('travel.vendor-payment-report-view')) {
        return false;
    }

    return $user->hasRole('Finance')
        || $user->can('travel.vendor-payment-report-view');
}
```
- **Analisis**: Bandingkan dengan `TravelRfpPolicy::monitor(User $user)` pada baris 145–165:
  ```php
  public function monitor(User $user): bool
  {
      // 1. Admin roles do not have operational Finance monitoring access
      if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management'])) {
          return false;
      }
      ...
      // 4. Finance role or user with explicit travel.rfp-monitor permission
      return $user->hasRole('Finance')
          || $user->can('travel.rfp-monitor');
  }
  ```
  Pada `monitor()`, `Board of Director` tidak dimasukkan ke blok `if ($user->hasRole([...])) return false;` di awal, karena di baris akhir hanya `return $user->hasRole('Finance') || $user->can('travel.rfp-monitor')`. Dengan demikian:
  - User yang **hanya** `Board of Director` otomatis mendapat `false` (`403 Forbidden`).
  - User yang memiliki role `Finance` (meskipun merangkap `Board of Director` seperti `cinangka234`) tetap mendapat `true` (`200 OK`), sama seperti saat membuka `/travel/finance/rfps`.

---

### 3. Jawaban atas 5 Pertanyaan Investigasi

1. **Mengapa Travel Management tidak terlihat pada sidebar akun Finance?**
   - Karena akun Finance yang digunakan login (`cinangka234`) di database memiliki multi-role `[Employee, Employee Approval, Finance, Board of Director]`, dan pada Step 2 ditambahkan syarat `&& !$isBod` pada `$canSeeTravelSection` di `resources/views/layouts/app.blade.php` baris 830. Syarat `!$isBod` tersebut mengevaluasi `false` sehingga menyembunyikan seluruh section `Travel Management`.
2. **Apakah permission Vendor Payment Report sudah benar diberikan kepada Finance?**
   - Di dalam kode `database/seeders/RolePermissionSeeder.php` (baris 106, 162, 231), permission `travel.vendor-payment-report-view` **sudah benar** hanya diberikan kepada role `Finance` dan dikecualikan dari `System Administrator`. Namun seeder tersebut **belum dijalankan** (`php artisan db:seed --class=RolePermissionSeeder`) pada database MySQL lokal.
3. **Apakah parent menu Travel Management menggunakan permission yang tidak dimiliki Finance?**
   - Daftar permission/role di dalam `(...)` pada `$canSeeTravelSection` sudah mencakup `$isFinance`, `$user->can('travel.rfp-monitor')`, `$user->can('travel.vendor-payment-report-view')`, dan `$user->can('travel.vendor-credit-limit-view')` yang semuanya dimiliki Finance. Masalahnya bukan pada daftar OR tersebut, melainkan pada klausa pengecualian `&& !$isBod` di depannya.
4. **Apakah perubahan Step 2 menyebabkan kondisi sidebar menjadi terlalu ketat?**
   - **Ya.** Penambahan `&& !$isBod` pada baris 830 dan 908 di `resources/views/layouts/app.blade.php` (serta `'Board of Director'` di blok penolakan awal `TravelRfpPolicy::viewVendorPaymentReport()`) membuat kondisi terlalu ketat bagi user Finance yang memiliki multi-role `Finance + Board of Director`.
5. **Apa perubahan paling minimal untuk memperbaikinya tanpa memengaruhi role lain?**
   - Tiga langkah minimal berikut akan memperbaikinya secara tuntas tanpa memengaruhi role lain:
     1. Di `resources/views/layouts/app.blade.php` (baris 824, 830, dan 908): Hapus variabel/syarat `!$isBod` sehingga kembali selaras dengan `Monitoring RFP & Invoice`. (BOD murni yang tidak memiliki role `Finance` tetap tidak akan melihat section Travel Management maupun menu Vendor Payment Report).
     2. Di `app/Policies/Travel/TravelRfpPolicy.php` (baris 206): Hapus `'Board of Director'` dari array blok penolakan pertama agar sama persis dengan `TravelRfpPolicy::monitor()` (BOD murni tetap ditolak `403` karena tidak memiliki role `Finance` dan tidak memiliki permission `travel.vendor-payment-report-view`, sedangkan user multi-role `Finance + BOD` tetap diizinkan sebagai Finance).
     3. Jalankan `php artisan db:seed --class=RolePermissionSeeder` (dan `php artisan permission:cache-reset`) agar permission `travel.vendor-payment-report-view` terdaftar di database MySQL lokal untuk role `Finance`.

---

### 4. Dampak terhadap Role Lain

| Role | Melihat Section `Travel Management`? | Melihat Menu `Vendor Payment Report`? | Akses `/travel/finance/payment-report` | Dampak Perbaikan |
|---|---|---|---|---|
| **Finance** (Single-role maupun Multi-role `Finance + Employee/BOD`) | **YA** | **YA** | **200 OK** | **Terperbaiki**: Section Travel Management dan menu Vendor Payment Report tampil normal |
| **Board of Director** (Murni / tanpa role Finance, misal User ID 5) | **TIDAK** | **TIDAK** | **403 Forbidden** | Tetap aman 100%, tidak melihat menu Travel Management maupun Vendor Payment Report |
| **System Administrator** | **TIDAK** | **TIDAK** | **403 Forbidden** | Tetap aman 100%, ditolak oleh `!$isAdmin` dan Policy |
| **GA HO** | **YA** (RFP & Invoice, Vendor Travel) | **TIDAK** | **403 Forbidden** | Tidak berubah |
| **HRD HO** | **YA** (Antrean, Booking, Travel Orders, Vendor Travel) | **TIDAK** | **403 Forbidden** | Tidak berubah |
| **HR/GA Site** | **YA** (Antrean Travel) | **TIDAK** | **403 Forbidden** | Tidak berubah |
| **Employee / Employee Approval** | **TIDAK** | **TIDAK** | **403 Forbidden** | Tidak berubah |

---

### 5. Rekomendasi Perbaikan Minimal (Menunggu Persetujuan)

1. **`resources/views/layouts/app.blade.php`**:
   - Kembalikan `$canSeeTravelSection` (baris 830) menjadi `!$isAdmin && (...)` (tanpa `!$isBod`).
   - Ubah kondisi menu `Vendor Payment Report` (baris 908) menjadi:
     ```blade
     @if(!$isAdmin && !$isGaHo && !$isHrd && !$isSite && ($isFinance || $user->can('travel.vendor-payment-report-view')))
     ```
2. **`app/Policies/Travel/TravelRfpPolicy.php`**:
   - Pada `viewVendorPaymentReport(User $user)` (baris 206), gunakan pengecekan admin yang identik dengan `monitor()`:
     ```php
     if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management'])) {
         return false;
     }
     ```
3. **Database Seeding**:
   - Jalankan `php artisan db:seed --class=RolePermissionSeeder` agar permission `travel.vendor-payment-report-view` tersinkronisasi ke database MySQL lokal.

---

**STATUS: READ-ONLY INVESTIGATION COMPLETE & STOP. Tidak ada file proyek atau database yang diubah selama investigasi ini. Menunggu persetujuan user untuk menerapkan perbaikan minimal di atas.**
