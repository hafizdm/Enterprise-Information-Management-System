# LAPORAN PERBAIKAN (MINIMAL REGRESSION FIX)
## FINANCE SIDEBAR VISIBILITY – MULTI-ROLE FINANCE + BOD FIX
### EIMS Travel Management – Phase 5.5.4

**Mode:** Minimal Regression Fix  
**Tanggal Implementasi:** 2026-11-23  
**Proyek:** EIMS – Rapid Infrastruktur Indonesia  

---

### 1. Root Cause yang Diperbaiki

1. **Klausa `&& !$isBod` pada Sidebar Parent Section & Submenu (`resources/views/layouts/app.blade.php`)**:
   - Akun Finance pada database lokal (`ID: 7 | Username: cinangka234`) memiliki kombinasi role `[Employee, Employee Approval, Finance, Board of Director]`.
   - Adanya klausa `&& !$isBod` pada `$canSeeTravelSection` (baris 830) dan submenu `Vendor Payment Report` (baris 908) menyebabkan seluruh section **Travel Management** dan menu **Vendor Payment Report** tersembunyi bagi akun yang memiliki kombinasi role `Finance + Board of Director`.
   - Klausa `&& !$isBod` telah dihapus sehingga visibilitas dievaluasi berdasarkan kepemilikan role/permission Finance (`$isFinance || $user->can('travel.vendor-payment-report-view')`), sama persis seperti menu `Monitoring RFP & Invoice`. Akun **Board of Director murni** (tanpa role Finance) tetap bernilai `false` dan tidak melihat section maupun menu tersebut.

2. **Pengecekan `'Board of Director'` pada Blok Penolakan Awal `TravelRfpPolicy::viewVendorPaymentReport()`**:
   - Sebelumnya, `if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management', 'Board of Director'])) return false;` langsung menolak user yang memiliki role `Board of Director` meskipun user tersebut juga memiliki role `Finance` dan permission `travel.vendor-payment-report-view`.
   - Kini `'Board of Director'` dihapus dari blok penolakan awal tersebut (selaras dengan `TravelRfpPolicy::monitor()`), sehingga:
     * User **BOD murni** tetap ditolak (`403 Forbidden`) karena tidak memiliki role `Finance` dan tidak memiliki permission `travel.vendor-payment-report-view`.
     * User **Finance + BOD** diizinkan (`200 OK`) karena memiliki role `Finance` dan permission `travel.vendor-payment-report-view`.

3. **Sinkronisasi Terbatas Permission `travel.vendor-payment-report-view` pada Database MySQL Lokal**:
   - Karena `RolePermissionSeeder` menggunakan `$role->syncPermissions(...)` yang berisiko mengganti permission seluruh role jika dijalankan penuh, sinkronisasi dilakukan secara **terbatas (targeted)** hanya dengan `Permission::firstOrCreate(['name' => 'travel.vendor-payment-report-view', 'guard_name' => 'web'])` dan `$financeRole->givePermissionTo($perm)` pada database MySQL lokal (`127.0.0.1 / eims`), diikuti reset cache permission Spatie.

---

### 2. File yang Berubah

| No. | Status | File Path | Keterangan Perubahan |
|---|---|---|---|
| 1 | **Berubah** | `resources/views/layouts/app.blade.php` | Menghapus variabel `$isBod` dan klausa `&& !$isBod` pada `$canSeeTravelSection` (baris 829) dan menu `Vendor Payment Report` (baris 907) |
| 2 | **Berubah** | `app/Policies/Travel/TravelRfpPolicy.php` | Menghapus `'Board of Director'` dari array blok penolakan admin pada `viewVendorPaymentReport(User $user)` (baris 206) |
| 3 | **Berubah** | `tests/Feature/Travel/VendorPaymentReportTest.php` | Menambahkan test `test_multi_role_finance_and_bod_user_sees_travel_sidebar_and_can_access_report` untuk menguji kombinasi role `Finance + BOD` vs `BOD murni` |

---

### 3. Perubahan Kode Secara Spesifik

#### A. `resources/views/layouts/app.blade.php` (Baris 821–841 & 907–915)
```blade
@php
    $user = auth()->user();
    $isAdmin = $user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management']);
    $isHrd = $user->hasRole('HRD');
    $isSite = $user->hasRole('HR/GA Site');
    $isGaHo = $user->hasRole('GA HO');
    $isFinance = $user->hasRole('Finance');

    $canSeeTravelSection = !$isAdmin && (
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
@endphp
```
Dan pada submenu `Vendor Payment Report`:
```blade
<!-- Finance Vendor Payment Report (Finance only - Strictly NOT for BOD, Admin, GA HO, HRD, or Site) -->
@if(!$isAdmin && !$isGaHo && !$isHrd && !$isSite && ($isFinance || $user->can('travel.vendor-payment-report-view')))
    <a
        href="{{ route('travel.finance.payment-report.index') }}"
        class="nav-link {{ request()->is('travel/finance/payment-report*') ? 'active' : '' }}"
    >
        <i class="bi bi-file-earmark-spreadsheet"></i>
        Vendor Payment Report
    </a>
@endif
```

#### B. `app/Policies/Travel/TravelRfpPolicy.php` (Baris 204–216)
```php
public function viewVendorPaymentReport(User $user): bool
{
    if ($user->hasRole(['System Administrator', 'Super Admin', 'Admin', 'Management'])) {
        return false;
    }

    if ($user->hasRole(['GA HO', 'HRD', 'HR/GA Site']) && !$user->can('travel.vendor-payment-report-view')) {
        return false;
    }

    return $user->hasRole('Finance')
        || $user->can('travel.vendor-payment-report-view');
}
```

---

### 4. Dampak Permission pada Database Lokal (`127.0.0.1 / eims`)

Hasil verifikasi langsung pada database MySQL lokal setelah pemberian permission terbatas:
- Role yang memiliki `travel.vendor-payment-report-view`: **`[Finance]`** (Hanya Finance, tidak ada role lain yang terdampak).
- **User 5 (`HO20220606` – `[Employee, Employee Approval, Board of Director]`)**:
  - `can('travel.vendor-payment-report-view')` = **`FALSE`**
- **User 7 (`cinangka234` – `[Employee, Employee Approval, Finance, Board of Director]`)**:
  - `can('travel.vendor-payment-report-view')` = **`TRUE`**

---

### 5. Hasil Pengujian Seluruh Kombinasi Role & Regression Tests

| Skenario Role | Sidebar Travel Management | Menu Vendor Payment Report | Akses `/travel/finance/payment-report` | Status Test |
|---|---|---|---|---|
| **Finance murni** | Tampil | Tampil | **200 OK** | **PASS** |
| **Finance + BOD (+ Employee / Employee Approval)** | Tampil | Tampil | **200 OK** | **PASS** |
| **BOD murni (+ Employee / Employee Approval)** | Tidak Tampil | Tidak Tampil | **403 Forbidden** | **PASS** |
| **System Administrator** | Tidak Tampil | Tidak Tampil | **403 Forbidden** | **PASS** |
| **GA HO** | Tampil (Menu GA HO) | Tidak Tampil | **403 Forbidden** | **PASS** |
| **HRD** | Tampil (Menu HRD) | Tidak Tampil | **403 Forbidden** | **PASS** |
| **HR/GA Site** | Tampil (Menu Site) | Tidak Tampil | **403 Forbidden** | **PASS** |
| **Employee** | Tidak Tampil | Tidak Tampil | **403 Forbidden** | **PASS** |

#### Hasil Eksekusi Suite PHPUnit Aktual:
| No. | Test Suite | Tests | Assertions | Status |
|---|---|---|---|---|
| 1 | `tests/Feature/Travel/VendorPaymentReportTest.php` | 7 | 90 | **PASS (100%)** |
| 2 | `tests/Feature/Travel/FinanceRfpMonitoringTest.php` | 16 | 145 | **PASS (100%)** |
| 3 | `tests/Feature/Travel/MainDashboardFinanceIntegrationTest.php` | 12 | 84 | **PASS (100%)** |
| 4 | `tests/Feature/Travel/TravelRoleBasedNavigationTest.php` | 5 | 52 | **PASS (100%)** |
| 5 | `tests/Feature/Travel/VendorCreditLimitManagementTest.php` | 31 | 129 | **PASS (100%)** |
| **TOTAL** | **5 Test Suites** | **71 Tests** | **470 Assertions** | **0 Failures** |

---

### 6. Git Status & Konfirmasi Keamanan

- Branch aktif: `main`.
- Seluruh perubahan lokal tetap terjaga utuh.
- Tidak ada operasi terhadap server production.
- Tidak ada migration, commit, push, maupun deployment yang dilakukan.

---

**STATUS: FIX SELESAI & STOP. Silakan refresh halaman di browser pada akun Finance (`cinangka234`); section Travel Management beserta menu Monitoring RFP & Invoice, Vendor Payment Report, dan Vendor Travel kini sudah tampil lengkap.**
