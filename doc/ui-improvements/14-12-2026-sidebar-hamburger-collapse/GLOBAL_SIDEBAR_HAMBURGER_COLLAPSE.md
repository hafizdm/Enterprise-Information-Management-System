# Global Sidebar Hamburger Collapse & Expand — EIMS

- **Tanggal:** 14 Desember 2026
- **Scope:** Navigasi Global EIMS (`resources/views/layouts/app.blade.php`)
- **Status:** Completed & Verified

---

## 1. Hasil Audit Teknis

Sebelum implementasi, dilakukan pemeriksaan menyeluruh terhadap seluruh struktur Blade dan navigasi EIMS:

1. **Single Global Layout:** Seluruh halaman terautentikasi di EIMS menggunakan satu layout utama `resources/views/layouts/app.blade.php` (`@extends('layouts.app')`). Tidak ada halaman yang menduplikasi `<aside id="sidebar">` atau meng-override struktur `.sidebar` / `.main-content`.
2. **Tombol Hamburger Existing:** Sudah tersedia di top navbar (`.main-navbar`), namun sebelumnya memiliki class `d-lg-none` sehingga hanya muncul pada layar `< 992px` untuk membuka/menutup drawer mobile.
3. **Mekanisme Submenu & Active State:**
   - Menggunakan Bootstrap 5 Collapse (`data-bs-toggle="collapse"`) pada 3 grup menu:
     - `#vendorFinancialReportsSubmenu` (Finance: *Payment Report*, *Outstanding Report*)
     - `#leaveSubmenu` (HR: *My Leave*, *Leave Monitoring*, *Leave Approval*)
     - `#spdSubmenu` (HR: *Add SPD*, *SPD Approval*, *Add SPD Report*, *SPD Report Approval*, *SPD Report Monitoring*)
   - Visibilitas seluruh section dan item dikontrol melalui Blade Spatie Role/Permission (`@if(auth()->user()->hasRole(...))` dan `@can(...)`).

---

## 2. File yang Diubah

- [`resources/views/layouts/app.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/layouts/app.blade.php)

*(Tidak ada perubahan pada desain halaman Index/Detail/Create/Dashboard, route, controller, service, role/permission, database, migration, seeder, maupun `.env`.)*

---

## 3. Cara Kerja Implementasi

### A. Tombol Hamburger Global (`#sidebarToggleBtn`)
- Menggunakan kembali tombol Hamburger yang sudah ada di `.main-navbar` dengan menghapus `d-lg-none` sehingga aktif di seluruh ukuran layar.
- Ikon (`#sidebarToggleIcon`) dan atribut aksesibilitas (`aria-expanded`, `title`) menyesuaikan kondisi secara otomatis:
  - **Desktop Expanded (`>= 992px`):** `bi-list` (`aria-expanded="true"`).
  - **Desktop Collapsed (`>= 992px`):** `bi-text-indent-right` (`aria-expanded="false"`).
  - **Mobile/Tablet Drawer Closed (`< 992px`):** `bi-list` (`aria-expanded="false"`).
  - **Mobile/Tablet Drawer Open (`< 992px`):** `bi-x-lg` (`aria-expanded="true"`).

### B. Desktop Expanded & Collapsed Mode (`>= 992px`)
- **Expanded Mode (Default):**
  - Lebar `.sidebar`: `250px` (`--eims-sidebar-width`), `.main-content`: `margin-left: 250px`.
  - Menampilkan ikon, nama menu (`.nav-link-text`), label kategori (`.sidebar-section`), dan panah submenu (`.nav-group-arrow`).
- **Collapsed Mode (`html.sidebar-collapsed`):**
  - Lebar `.sidebar`: `76px` (`--eims-sidebar-collapsed-width`), `.main-content`: `margin-left: 76px` (area konten otomatis melebar penuh `100% - 76px` tanpa ruang kosong dan tanpa horizontal overflow).
  - Transisi halus `0.2s cubic-bezier(0.4, 0, 0.2, 1)` pada `width` dan `margin-left` (diaktifkan setelah paint awal melalui `html.sidebar-transitions` agar perpindahan halaman tidak mengalami *layout flicker*).
  - Menyembunyikan teks menu (`.nav-link-text`), label kategori (`.sidebar-section`), panah submenu (`.nav-group-arrow`), dan inline `.submenu`, serta memusatkan ikon dalam kotak `44x44px` dengan garis pemisah tipis antar-kelompok navigasi.
  - Indikator menu aktif tetap terlihat jelas pada `.nav-link.active` maupun parent `.nav-group-button.has-active-child` menggunakan latar `#eff6ff`, warna ikon `#2563eb`, dan aksen vertikal `3px` di sisi kiri.
  - Setelah transisi selesai (`220ms`), sistem memicu event `window.resize` agar komponen grafik/tabel responsif (seperti pada Finance Dashboard) menyesuaikan lebar secara otomatis.

### C. Floating Tooltip & Submenu Popover Flyout (Collapsed Mode)
- Menggunakan dua elemen portal fixed di luar `<aside id="sidebar">` agar tidak terpotong oleh `overflow-y: auto` / `overflow-x: hidden`:
  1. **`#sidebarFloatingTooltip`:** Muncul di samping kanan ikon (`left: 86px`) saat hover, focus keyboard, atau sentuhan pada menu tunggal di mode collapsed.
  2. **`#sidebarFloatingFlyout`:** Muncul di samping kanan grup submenu (`left: 84px`) saat hover atau klik pada tombol grup (`Vendor Financial Reports`, `Leave`, `SPD`) di mode collapsed. Daftar item flyout dibaca langsung dari elemen `<a class="nav-link">` hasil render Blade pada `#vendorFinancialReportsSubmenu`, `#leaveSubmenu`, atau `#spdSubmenu`, sehingga **100% mengikuti role/permission dan status aktif** tanpa menduplikasi aturan otorisasi.

### D. Persistensi (`localStorage`) Tanpa Flicker
- Menyimpan preferensi pengguna di `localStorage` dengan key `eims_sidebar_collapsed` (`'1'` = collapsed, `'0'` = expanded).
- Script inisialisasi sinkron ringan di dalam `<head>` membaca `eims_sidebar_collapsed` sebelum `<body>` dirender sehingga state collapsed bertahan saat berpindah halaman maupun refresh tanpa *Flash of Unstyled Content (FOUC)*.

### E. Perilaku Responsive Tablet & Mobile (`< 992px`)
- Seluruh aturan CSS collapsed di-scope khusus `@media (min-width: 992px)`, sehingga pada layar `< 992px` (Tablet `768px` & Mobile `390px`) sidebar **tidak pernah dipaksa menjadi icon-only** meskipun `eims_sidebar_collapsed === '1'` tersimpan di desktop.
- Sidebar tetap berfungsi sebagai off-canvas drawer (`width: min(280px, 85vw)`) lengkap dengan backdrop (`#sidebarBackdrop`), ikon + nama menu + label kategori + inline submenu collapse, dan otomatis menutup drawer ketika link navigasi diklik atau tombol `Escape` ditekan.

---

## 4. Hasil Pengujian & Verifikasi

### A. Syntax & Regression Test (RBAC Navigasi)
- `php -l resources/views/layouts/app.blade.php`: **No syntax errors detected**
- PHPUnit Regression Suite (`TravelRoleBasedNavigationTest`, `VendorPaymentReportTest`, `VendorOutstandingReportTest`, `TravelNotificationSettingWebTest`):
  - **Passed:** `36 tests, 36 passed, 533 assertions` (memastikan seluruh pembatasan menu berbasis role Admin, HRD, GA HO, Finance, Site, BOD, dan Employee tetap utuh).

### B. Pengujian Interaktif & Responsive Browser
Diperiksa pada `1440x900`, `1366x768`, `768x1024`, dan `390x844`:

| Aspek Pengujian | Hasil Pengukuran Aktual | Status |
| :--- | :--- | :---: |
| **Desktop Expanded (`1440x900`)** | `#sidebar` `250px`, `.main-content` `margin-left: 250px` (`width: 1190px`), kategori & label tampil, inline submenu `Leave` berfungsi | **PASS** |
| **Desktop Collapsed (`1440x900`)** | `#sidebar` `76px`, `.main-content` `margin-left: 76px` (`width: 1364px`, melebar penuh tanpa celah), `0` horizontal overflow | **PASS** |
| **Laptop Collapsed (`1366x768`)** | `#sidebar` `76px`, `.main-content` `margin-left: 76px` (`width: 1290px`), `0` horizontal overflow pada halaman Finance & Admin | **PASS** |
| **Tooltip & Active State** | Ikon rata tengah (`center: 37.5px`), menu aktif & parent grup aktif menampilkan indikator biru + bar kiri `3px`, `#sidebarFloatingTooltip` tampil di `x: 86px` tanpa terpotong | **PASS** |
| **Submenu Flyout (Collapsed)** | Flyout `Leave`, `SPD`, dan `Vendor Financial Reports` terbuka di `left: 84px` dengan seluruh link sesuai role dan dapat diklik untuk navigasi | **PASS** |
| **Persistensi Navigasi & Refresh** | Navigasi antarhalaman dan `page.reload()` mempertahankan `html.sidebar-collapsed` (`76px`) secara konsisten | **PASS** |
| **Tablet (`768x1024`) & Mobile (`390x844`)** | Tidak memaksa icon-only; konten `width: 100%` (`margin-left: 0`), Hamburger membuka drawer penuh `280px` (`bi-x-lg`), klik submenu membuka daftar di dalam drawer, klik link menutup drawer | **PASS** |
| **JavaScript Console Errors** | `0` console error di seluruh halaman, interaksi, dan viewport | **PASS** |

---

## 5. Bukti Screenshot

- **Desktop Expanded Mode (`1440x900`):** [`screenshots/desktop-expanded-1440.png`](file:///c:/Users/it/Documents/projects/eims/doc/ui-improvements/14-12-2026-sidebar-hamburger-collapse/screenshots/desktop-expanded-1440.png)
- **Desktop Collapsed Mode + Tooltip (`1440x900`):** [`screenshots/desktop-collapsed-tooltip-1440.png`](file:///c:/Users/it/Documents/projects/eims/doc/ui-improvements/14-12-2026-sidebar-hamburger-collapse/screenshots/desktop-collapsed-tooltip-1440.png)
- **Desktop Collapsed Mode + Submenu Flyout (`1440x900`):** [`screenshots/desktop-collapsed-submenu-flyout-1440.png`](file:///c:/Users/it/Documents/projects/eims/doc/ui-improvements/14-12-2026-sidebar-hamburger-collapse/screenshots/desktop-collapsed-submenu-flyout-1440.png)
- **Mobile Open Drawer (`390x844`):** [`screenshots/mobile-drawer-open-390.png`](file:///c:/Users/it/Documents/projects/eims/doc/ui-improvements/14-12-2026-sidebar-hamburger-collapse/screenshots/mobile-drawer-open-390.png)
- **Mobile Drawer Auto-Close After Navigation (`390x844`):** [`screenshots/mobile-drawer-closed-after-nav-390.png`](file:///c:/Users/it/Documents/projects/eims/doc/ui-improvements/14-12-2026-sidebar-hamburger-collapse/screenshots/mobile-drawer-closed-after-nav-390.png)
