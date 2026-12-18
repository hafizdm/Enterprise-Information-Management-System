# BUTTON CONSISTENCY REPORT — TRAVEL ORDER REGISTER (`/travel/orders`) vs `/travel/bookings`

**Tanggal:** 2026-12-03
**Halaman Target:** `/travel/orders` (`resources/views/travel/orders/index.blade.php`)
**Referensi Visual:** `/travel/bookings` (`resources/views/travel/bookings/index.blade.php`)

---

## 1. Hasil Audit Perbandingan Button (`/travel/bookings` vs `/travel/orders` Sebelumnya)

| Aspek | Referensi (`/travel/bookings`) | `/travel/orders` (Sebelum) | Penyelarasan yang Diterapkan |
|-------|--------------------------------|----------------------------|------------------------------|
| **Header Navigation (`Antrean Travel` vs `Ke Booking & Tiket`)** | `.tb-btn.tb-btn-quiet` (`36px`, `0 14px`, `8px` radius, `13px` weight `500`, `bi-arrow-left` `15px`) | `.to-btn.to-btn-quiet` (sudah identik) | Dipertahankan + ditambahkan `:focus-visible`, `:active`, `:disabled`. |
| **Filter Submit (`Filter` vs `Terapkan Filter`)** | `.tb-btn.tb-btn-quiet` (`#ffffff`, border `#cbd5e1`, teks `#475569`, `36px`, `8px` radius) | `btn-primary` (biru solid `#2563eb`, terlalu menonjol dibanding tombol utilitas filter) | Diselaraskan menjadi `.to-btn.to-btn-quiet` (`#ffffff`, `#cbd5e1`, `#475569`, `36px`, `8px` radius). |
| **Reset Filter** | Icon-only `.tb-btn-quiet` (`36px`) | `.to-btn.to-btn-quiet` (setara dengan tombol filter) | Menggunakan `.to-btn.to-btn-ghost` (transparan netral `#64748b`, hover `#f8fafc`) agar hierarki di bawah `Terapkan Filter` jelas. |
| **Table Row Action (`Detail & Verifikasi` vs `Detail`)** | `.tb-action-btn.btn-outline-primary` (`min-height: 28px`, `padding: 4px 10px`, `6px` radius, `12px` weight `500`, `line-height: 1.2`) | `.to-btn.to-btn-sm.btn-outline-primary` (`height: 28px`, `padding: 0 10px`) | Diselaraskan ke `height: auto; min-height: 28px; padding: 4px 10px; line-height: 1.2; border-radius: 6px; font-size: 12px; font-weight: 500;` dengan ikon `bi-eye` `13px`. |
| **Interactive States (`hover`, `focus-visible`, `active`, `disabled`)** | Hanya `:hover` pada `.tb-btn-quiet` | Hanya `:hover` pada `.to-btn-quiet` | Ditambahkan `:focus-visible` (`0 0 0 3px rgba(37,99,235,0.16)`), `:active` (`scale(0.98)`), `:disabled`/`.disabled` (`opacity: 0.55; pointer-events: none`), dan `:active` pada `.to-btn-quiet`. |

---

## 2. File yang Diubah

- **Dimodifikasi:** `resources/views/travel/orders/index.blade.php` (hanya CSS button tokens `.to-btn`, `.to-btn-sm`, `.to-btn-quiet`, `.to-btn-ghost` serta class tombol `Reset Filter` & `Terapkan Filter`).
- **Tidak Diubah:** `resources/views/travel/bookings/index.blade.php` (referensi visual tidak disentuh), `TravelOrderController.php`, route, permission, filter query, maupun komponen global `layouts/app.blade.php`.

---

## 3. Pengukuran & Verifikasi Lintas Viewport (`1440px`, `1280px`, `390px`)

Seluruh tombol terverifikasi tampil **1 baris utuh (`white-space: nowrap`)** dengan ukuran identik di `1440x1900`, `1280x800`, dan `390x844`:

| Tombol | Ukuran (`W × H`) | Padding | Radius | Font & Weight | Ikon |
|--------|------------------|---------|--------|---------------|------|
| `Ke Booking & Tiket` | `167.41 × 36px` | `0 14px` | `8px` | `13px`, `500` | `bi-arrow-left` (`15px`) |
| `Reset Filter` | `120.77 × 36px` | `0 14px` | `8px` | `13px`, `500` | `bi-arrow-counterclockwise` (`15px`) |
| `Terapkan Filter` | `143.80 × 36px` | `0 14px` | `8px` | `13px`, `500` | `bi-funnel` (`15px`) |
| `Detail` (tabel) | `72.72 × 28px` | `4px 10px` | `6px` | `12px`, `500` | `bi-eye` (`13px`) |

### Verifikasi Fungsional & Regression Test
- **Interaksi Browser:**
  - `Terapkan Filter` (`Kategori = flight`) → memfilter ke `Total: 13 order`.
  - `Reset Filter` → mengembalikan ke `/travel/orders` (`Total: 14 order`).
  - `Detail` (baris 1 `ORD-202612-0001`) → membuka `/travel/orders/19` (`HTTP 200`).
- **PHPUnit (`TravelOrderFoundationTest`, `TravelOrderRegisterUiTest`, `TravelOrderRouteDisplayTest`, `TravelOrderStatusConsistencyTest`, `TravelOrderStage4BIntegrationTest`):**
  - **PASS** — `46 tests, 46 passed, 291 assertions, 0 failures` (durasi `14114 ms`).
- **Screenshot Verifikasi:** `step_241_shot_1_orders_btn_1440_full.png`, `step_241_shot_2_orders_btn_1280_top.png`, `step_241_shot_3_orders_btn_390_top.png`, `step_241_shot_4_orders_btn_390_table.png`.
