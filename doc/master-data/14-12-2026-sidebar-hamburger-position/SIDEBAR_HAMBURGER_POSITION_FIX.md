# Perbaikan Posisi Logo EIMS & Tombol Hamburger di Header Panel Sidebar — EIMS

- **Tanggal:** 14 Desember 2026
- **Scope:** Header Panel Sidebar & Navigasi Global (`resources/views/layouts/app.blade.php`)
- **Status:** Completed & Verified

---

## 1. Tujuan Perubahan

Menempatkan logo **EIMS** dan tombol **Hamburger** (`#sidebarToggleBtn`) **tetap di dalam panel menu sidebar** (bukan di top navbar konten utama), sejajar secara horizontal:
- **Saat Sidebar Expanded (`250px`):** Logo **EIMS** tampil di sisi kiri (`x = 24px`) dan tombol Hamburger berada sejajar horizontal di sudut kanan header panel sidebar (`x = 198px`), tepat di dekat garis batas antara sidebar dan area konten/navbar utama (`x = 250px`).
- **Saat Sidebar Collapsed (`76px`):** Logo **EIMS** otomatis disembunyikan (`display: none`), sementara tombol Hamburger berada tepat di tengah header panel sidebar `76x64px` (`x = 18.5px`) lurus di atas kolom ikon menu.

---

## 2. File yang Diubah

- [`resources/views/layouts/app.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/layouts/app.blade.php)

*(Tidak ada perubahan pada halaman Index, Detail, Create, Dashboard, route, controller, service, role/permission, database, maupun `.env`.)*

---

## 3. Rincian Implementasi

1. **Full-Height Sidebar Panel (`#sidebar`, `top: 0; bottom: 0`):**
   - Panel `#sidebar` membentang penuh dari `top: 0` hingga `bottom: 0` dengan garis batas vertikal `border-right: 1px solid #e5e7eb` yang menyambung utuh dari atas ke bawah.
   - Di bagian atas `#sidebar` terdapat `.sidebar-brand-header` (`height: 64px; border-bottom: 1px solid #e5e7eb`) yang memuat `.brand` (**EIMS**) di kiri dan `#sidebarToggleBtn` di kanan (sejajar horizontal pada titik tengah vertikal `31.5px`), diikuti area menu scrollable `#sidebarBody` (`.sidebar-body`) di bawahnya.
2. **Perilaku Collapsed (`html.sidebar-collapsed` pada Desktop `>= 992px`):**
   - `#sidebar` mengecil menjadi `width: 76px`.
   - `.sidebar-brand-header .brand` disembunyikan (`display: none !important`) sehingga logo **EIMS** tidak terlihat saat sidebar ditutup.
   - `.sidebar-brand-header` memusatkan `#sidebarToggleBtn` (`bi-text-indent-right`) tepat di atas daftar ikon menu.
   - `.main-navbar` (`left: 76px; right: 0`) dan `.main-content` (`margin-left: 76px`) sama-sama melebar penuh secara sinkron dengan transisi halus `0.2s`.
3. **Perilaku Mobile & Tablet (`< 992px`):**
   - Saat drawer tertutup, `.main-navbar` (`left: 0; right: 0`) menampilkan `#mobileSidebarToggleBtn` dan `.brand` (`d-lg-none`).
   - Saat drawer dibuka (`#sidebar.show`), panel `#sidebar` penuh (`top: 0; bottom: 0; width: min(280px, 85vw)`) bergeser masuk menampilkan `[ EIMS ... X ]` pada `.sidebar-brand-header` tanpa duplikasi tombol.

---

## 4. Hasil Pengujian & Verifikasi

### A. Syntax & Regression Test
- `php -l resources/views/layouts/app.blade.php`: **No syntax errors detected**
- `php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/TravelRoleBasedNavigationTest.php`:
  - **Passed:** `5 tests, 5 passed, 52 assertions`

### B. Verifikasi Visual & Koordinat Browser (`1440x900`, `1366x768`, `390x844`)

| Kondisi / Viewport | Pengukuran Aktual | Status |
| :--- | :--- | :---: |
| **Desktop Expanded (`250px`)** | `#sidebar` `{ x: 0, y: 0, width: 250, height: 900 }`; `.sidebar-brand-header` (`height: 64px`) menampilkan **EIMS** (`x = 24px`, center Y `31.5px`) sejajar dengan `#sidebarToggleBtn` (`x = 198px`, center Y `31.5px`); `.main-navbar` mulai dari `x = 250px` | **PASS** |
| **Desktop Collapsed (`76px`)** | `#sidebar` `{ x: 0, y: 0, width: 76 }`; logo **EIMS** tersembunyi (`isVisible === false`); `#sidebarToggleBtn` (`bi-text-indent-right`) berada di tengah atas (`x = 18.5px, y = 12.5px`) lurus di atas ikon `Dashboard`; `.main-navbar` & `.main-content` melebar ke `x = 76px` (`0` overflow) | **PASS** |
| **Tooltip, Flyout, & Persistensi** | Tooltip hover, submenu flyout (`Leave`), dan `localStorage` (`page.reload()`) tetap berfungsi normal | **PASS** |
| **Mobile (`390x844`)** | Saat tertutup menampilkan `[≡] EIMS` di navbar; saat drawer terbuka (`280px`) menampilkan `[EIMS ... X]` di header panel drawer dan menutup bersih saat diklik | **PASS** |
| **Console Errors** | `0` JavaScript console error di seluruh viewport | **PASS** |

---

## 5. Bukti Screenshot

- **Desktop Expanded (`1440x900`):** [`screenshots/desktop-expanded-1440.png`](file:///c:/Users/it/Documents/projects/eims/doc/master-data/14-12-2026-sidebar-hamburger-position/screenshots/desktop-expanded-1440.png)
- **Desktop Collapsed — Logo EIMS Tersembunyi (`1440x900`):** [`screenshots/desktop-collapsed-1440.png`](file:///c:/Users/it/Documents/projects/eims/doc/master-data/14-12-2026-sidebar-hamburger-position/screenshots/desktop-collapsed-1440.png)
- **Mobile Open Drawer (`390x844`):** [`screenshots/mobile-drawer-open-390.png`](file:///c:/Users/it/Documents/projects/eims/doc/master-data/14-12-2026-sidebar-hamburger-position/screenshots/mobile-drawer-open-390.png)
