# PHASE 6.4.2 — RFP DUE DATE MANAGEMENT
## Business & Technical Design

**Tanggal:** 3 Desember 2026  
**Project:** EIMS — PT Rapid Infrastruktur Indonesia  
**Dasar Investigasi:** `PHASE_6.4.1_RFP_DUE_DATE_INVESTIGATION.md`  
**Mode:** Design Only (Tanpa Perubahan Kode, Migration, maupun Database)

---

## 1. Business Requirements

1. Menyediakan pencatatan **Tanggal Jatuh Tempo (`due_date`)** pada setiap dokumen Request for Payment (`travel_rfps`) untuk memantau kewajiban pembayaran kepada rekanan vendor.
2. Mendukung dua titik input yang saling melengkapi:
   - **GA HO** dapat mengisi `due_date` secara **opsional** saat membuat RFP (`/travel/rfps/create`) atau saat mengunggah/memperbarui berkas invoice (`/travel/rfps/{rfp}/invoice`) apabila tanggal jatuh tempo sudah tercantum pada invoice vendor.
   - **Finance** memiliki wewenang utama untuk **menetapkan, mengubah, atau mengosongkan `due_date`** pada halaman Finance Monitoring selama RFP berstatus `unpaid`.
3. Menyediakan indikator status jatuh tempo (`No Due Date`, `Upcoming`, `Due Today`, `Overdue`) untuk RFP berstatus `unpaid` pada halaman monitoring Finance, detail RFP, serta informasi pendukung pada Finance Dashboard dan Vendor Outstanding Report.
4. Menjaga kelangsungan operasional dan akuntansi:
   - RFP tanpa `due_date` (`NULL`) tetap dapat diproses dan dibayar.
   - RFP yang sudah melewati `due_date` (`Overdue`) tetap dapat dibayar melalui `Mark as Paid`.
   - Rumus **Outstanding** dan **Aging (`rfp_date`)** tetap tidak berubah.

---

## 2. Business Rules

| Kode | Aturan Bisnis |
| :--- | :--- |
| **BR-01** | `due_date` disimpan pada header `travel_rfps` sebagai tipe `DATE NULL` (opsional). |
| **BR-02** | Validasi input: `nullable|date`. Jika diisi, `due_date` wajib `>= rfp_date` (`after_or_equal:rfp_date`), kecuali untuk pengosongan (`null`). |
| **BR-03** | GA HO hanya dapat mengisi/memperbarui `due_date` saat membuat RFP (`store`) atau saat `uploadInvoice` pada RFP berstatus `unpaid`. Jika tidak diisi, tersimpan `NULL`. |
| **BR-04** | Finance berwenang menetapkan dan mengubah `due_date` melalui aksi khusus di Finance Monitoring selama RFP berstatus `unpaid`. |
| **BR-05** | `due_date` **terkunci permanen (read-only)** apabila `status === 'paid'` atau `status === 'cancelled'`. Segala permintaan update wajib ditolak (`403` / `422`). |
| **BR-06** | Setiap penetapan atau perubahan `due_date` oleh Finance (maupun perubahan nilai oleh GA HO saat `uploadInvoice`) wajib dicatat ke `SystemActivityLogger` (`old_values`, `new_values`, aktor, timestamp). |
| **BR-07** | Status jatuh tempo (`due_status`) hanya dievaluasi ketika `status === 'unpaid'` berdasarkan tanggal lokal aplikasi (`Asia/Jakarta` / `Carbon::today()`): `no_due_date` (`due_date === null`), `overdue` (`due_date < today`), `due_today` (`due_date == today`), `upcoming` (`due_date > today`). |
| **BR-08** | Untuk RFP berstatus `paid` atau `cancelled`, indikator jatuh tempo tidak boleh menampilkan status `Overdue`; tanggal `due_date` historis tetap ditampilkan sebagai referensi arsip. |
| **BR-09** | Proses `Mark as Paid` tidak boleh diblokir oleh nilai `due_date` (baik `NULL` maupun `Overdue`). |
| **BR-10** | Rumus `Outstanding` (`SUM(total_expenses)` untuk `unpaid`) dan `Aging` (selisih hari dari `rfp_date`) tidak boleh diubah. |

---

## 3. Role & Permission Matrix

Menggunakan Role & Permission eksisting pada `TravelRfpPolicy` tanpa membuat role baru:

| Aksi | GA HO | Finance | HRD / HR/GA Site | System Admin / Admin / Management |
| :--- | :---: | :---: | :---: | :---: |
| Lihat `Due Date` pada daftar & detail RFP GA HO (`/travel/rfps*`) | Ya | Ya (view) | Tidak | Tidak |
| Input `Due Date` opsional saat `Create RFP` | Ya | Tidak | Tidak | Tidak |
| Input/ubah `Due Date` saat `Upload Invoice` (`unpaid`) | Ya | Tidak | Tidak | Tidak |
| Lihat `Due Date` pada Finance Monitoring (`/travel/finance/rfps*`) | Tidak | Ya | Tidak | Tidak |
| Tetapkan / ubah `Due Date` di Finance Monitoring (`unpaid`) | Tidak | **Ya** | Tidak | Tidak |
| Ubah `Due Date` ketika RFP `paid` atau `cancelled` | Tidak | Tidak | Tidak | Tidak |
| `Mark as Paid` (termasuk `NULL` / `Overdue`) | Tidak | **Ya** | Tidak | Tidak |

Implementasi Policy pada `TravelRfpPolicy`:
- Tambahkan method `updateDueDate(User $user, TravelRfp $rfp): bool`:
  - Kembalikan `false` jika `$rfp->status !== 'unpaid'`.
  - Kembalikan `false` untuk `System Administrator`, `Super Admin`, `Admin`, `Management`, `GA HO`, `HRD`, `HR/GA Site` (kecuali memiliki permission eksplisit `travel.rfp-manage-due-date` / `travel.rfp-monitor` sesuai pola `TravelRfpPolicy::monitor`).
  - Izinkan `Finance` (`$user->hasRole('Finance') || $user->can('travel.rfp-monitor')`).

---

## 4. Database Design

### Migration Baru
File terencana: `database/migrations/2026_12_03_000032_add_due_date_to_travel_rfps_table.php` (belum dibuat pada tahap desain).

- **Tabel:** `travel_rfps`
- **Kolom Baru:**
  - `due_date`: `DATE NULL` setelah kolom `rfp_date`.
- **Index Baru:**
  - `idx_rfp_due_date` pada kolom `due_date` (mendukung filter/sorting jatuh tempo dan query *Overdue* pada Finance Monitoring & Dashboard).
- **`down()`:**
  - Hapus index `idx_rfp_due_date`, lalu hapus kolom `due_date` dengan guard `Schema::hasColumn`.
- **Kompatibilitas Data Lama:**
  - Seluruh record `travel_rfps` historis otomatis bernilai `due_date = NULL` (`No Due Date`) tanpa backfill paksa.
  - Tidak ada perubahan pada `travel_rfp_orders`, `travel_orders`, `travel_rfp_status_histories`, maupun relasi Eloquent eksisting.

---

## 5. UI/UX Design

### A. GA HO — Create RFP (`resources/views/travel/rfps/create.blade.php`)
- Pada kartu *Informasi RFP & Invoice*, tambahkan input opsional:
  - Label: `Tanggal Jatuh Tempo (Due Date) (Opsional)`
  - Input: `<input type="date" name="due_date" ...>` dengan helper text: *"Isi sesuai tanggal jatuh tempo pada invoice vendor jika tersedia. Dapat ditetapkan atau diubah oleh Finance nanti."*
- Tidak menggunakan atribut `required`.

### B. GA HO — RFP Detail & Upload Invoice (`resources/views/travel/rfps/show.blade.php` & `index.blade.php`)
- Pada `index.blade.php`: tambahkan kolom `Due Date` menampilkan tanggal `d/m/Y` (atau `-`) + badge indikator bila `unpaid`.
- Pada `show.blade.php` kartu *Informasi Pengajuan RFP & Tagihan Invoice*: tampilkan field `Due Date` + badge status jatuh tempo (`Overdue X hari`, `Jatuh Tempo Hari Ini`, `H-X`, atau `Belum Ditetapkan`).
- Pada modal *Upload / Update Invoice* (`travel.rfps.invoice.upload`): sertakan input opsional `due_date` (`value="{{ old('due_date', $rfp->due_date?->format('Y-m-d')) }}"`) untuk RFP `unpaid`.

### C. Finance Monitoring Index (`resources/views/travel/finance/rfps/index.blade.php`)
- Tambahkan filter opsional **Due Status** (`Semua`, `Overdue`, `Due Today`, `Upcoming`, `No Due Date`) di form filter atas.
- Tambahkan kolom **Due Date** setelah `Tgl RFP` / `No. Invoice`:
  - `unpaid` + `due_date` tersedia: tampilkan tanggal (`d/m/Y`) + badge (`Overdue`, `Due Today`, `Upcoming`).
  - `unpaid` + `due_date NULL`: tampilkan `-` dengan badge netral `No Due Date`.
  - `paid` / `cancelled`: tampilkan tanggal (`d/m/Y`) atau `-` secara netral tanpa badge peringatan overdue.

### D. Finance Monitoring Detail (`resources/views/travel/finance/rfps/show.blade.php`)
- Pada kartu *Informasi Pengajuan RFP & Tagihan Invoice*: tampilkan `Due Date` beserta badge status jatuh tempo.
- Untuk RFP `status === 'unpaid'` dan `@can('updateDueDate', $rfp)`:
  - Sediakan tombol/modal **Atur / Ubah Due Date** (`PATCH /travel/finance/rfps/{rfp}/due-date`) berisi input `due_date` (`type="date"`, opsional boleh dikosongkan) dan field `reason / notes` opsional untuk keperluan audit log.
- Untuk RFP `paid` / `cancelled`: form/tombol edit tidak ditampilkan (terkunci penuh).

---

## 6. Technical Architecture

### A. Model (`App\Models\Travel\TravelRfp`)
- Tambahkan `'due_date'` ke `$fillable` dan `'due_date' => 'date'` ke `casts()`.
- Tambahkan konstanta & accessor helper read-only:
  - `DUE_STATUS_NO_DUE_DATE = 'no_due_date'`
  - `DUE_STATUS_UPCOMING = 'upcoming'`
  - `DUE_STATUS_DUE_TODAY = 'due_today'`
  - `DUE_STATUS_OVERDUE = 'overdue'`
  - `getDueStatusAttribute(): ?string` — mengembalikan `null` jika `status !== 'unpaid'`; selain itu mengevaluasi `due_date` terhadap `Carbon::today()`.
  - `getDueStatusMetaAttribute(): array` — mengembalikan `[key, label, badge_class, days_diff]` untuk rendering seragam di seluruh Blade & Report tanpa duplikasi logika.

### B. Route (`routes/web.php`)
- Tambahkan di dalam group `travel.`:
  ```php
  Route::patch('finance/rfps/{rfp}/due-date', [TravelFinanceRfpController::class, 'updateDueDate'])
      ->name('finance.rfps.due-date.update');
  ```

### C. Controller & Service
- **`TravelRfpController::store()` & `uploadInvoice()`:** terima `'due_date' => ['nullable', 'date', 'after_or_equal:rfp_date']` (pada `store()`, bandingkan terhadap tanggal RFP hari ini `now()->toDateString()`). Teruskan ke `TravelRfpService::createRfp()` dan `uploadInvoice()`.
- **`TravelFinanceRfpController::index()`:** tambahkan filter `due_status` (`overdue`, `due_today`, `upcoming`, `no_due_date`) yang hanya memfilter record `status = 'unpaid'` sesuai kategori tanggal terhadap `Carbon::today()->toDateString()`.
- **`TravelFinanceRfpController::updateDueDate(Request $request, TravelRfp $rfp)`:**
  - `Gate::authorize('updateDueDate', $rfp)`
  - Validasi `due_date` (`nullable|date|after_or_equal:...`) dan `notes` (`nullable|string|max:500`)
  - Panggil `TravelRfpService::updateDueDate($rfp, $dueDate, $request->user(), $notes)`
  - Catat ke `SystemActivityLogger`
- **`TravelRfpService::updateDueDate()`:** gunakan `DB::transaction` + `lockForUpdate()`, pastikan ulang `status === 'unpaid'`, simpan `due_date`, dan kembalikan perubahan lama/baru untuk audit.
- **`TravelRfpService::markAsPaid()`:** **tidak diubah**.

---

## 7. Audit Logging Design

Setiap penetapan/perubahan `due_date` oleh Finance (dan perubahan saat `uploadInvoice` bila `due_date` berubah) dicatat menggunakan `App\Services\SystemActivityLogger`:
- `module`: `'Finance'`
- `feature`: `'Travel RFP Due Date'`
- `action`: `SystemActivityLogger::ACTION_UPDATE`
- `subject`: `$rfp`
- `status`: `SystemActivityLogger::STATUS_SUCCESS`
- `old_values`: `['due_date' => $oldDueDate?->toDateString()]`
- `new_values`: `['due_date' => $newDueDate?->toDateString(), 'notes' => $notes]`
- `properties`: `['rfp_number' => $rfp->rfp_number, 'invoice_number' => $rfp->invoice_number]`

---

## 8. Dashboard & Reporting Impact

1. **Finance Dashboard (`TravelFinanceDashboardService` & View):**
   - **5 KPI utama, Expense Trend, dan Cost Center Breakdown TIDAK diubah.**
   - Dapat ditambahkan ringkasan kartu/indikator sekunder read-only untuk status jatuh tempo tagihan `unpaid` saat ini (`Overdue`, `Due Today`, `Upcoming`, `No Due Date`: jumlah RFP + nominal `total_expenses`), dihitung terpisah agar tidak mengubah `current_outstanding` maupun `historical_outstanding`.
2. **Vendor Outstanding Report (`VendorOutstandingReportService` & Views Web/PDF/Excel):**
   - **Rumus `age_days` dan `aging_bucket` (`0_30`, `31_60`, `61_90`, `over_90`) tetap memakai `rfp_date`.**
   - Tambahkan kolom informasi `Due Date` (dan badge status jatuh tempo) pada tabel detail RFP unpaid, menampilkan `-` jika `NULL`.
3. **Payment Management (`TravelFinanceRfpController` & `VendorPaymentReportService`):**
   - `VendorPaymentReportService` tetap berfokus pada histori pembayaran (`paid_at` / `rfp_date`), dengan opsi menampilkan `due_date` sebagai kolom informasi read-only bila dibutuhkan tanpa mengubah filter `date_basis`.

---

## 9. Edge Cases

| Skenario | Perilaku yang Ditetapkan |
| :--- | :--- |
| **Due Date kosong (`NULL`)** | Diperbolehkan pada create & finance; status = `No Due Date`, tampil `-`; RFP tetap dapat dibayar kapan saja. |
| **Perubahan Due Date setelah invoice diterima** | Diperbolehkan bagi Finance (dan GA HO via `uploadInvoice`) selama `status === 'unpaid'`; perubahan tercatat di `SystemActivityLogger`. |
| **Perubahan Due Date saat RFP sudah `paid`** | Ditolak oleh `TravelRfpPolicy::updateDueDate()` (`403`) dan dicek ulang di `TravelRfpService` (`ValidationException`); UI menyembunyikan tombol edit. |
| **RFP `cancelled`** | Ditolak untuk diubah (`403`/`422`); UI read-only dan tidak menampilkan badge overdue. |
| **RFP `Overdue` lalu dibayar (`Mark as Paid`)** | Diperbolehkan penuh; setelah `status === 'paid'`, badge `Overdue` hilang dan berubah menjadi status `PAID` dengan `paid_at`. |
| **Perbedaan tanggal & timezone** | Seluruh evaluasi `today` menggunakan timezone aplikasi (`config('app.timezone')` / `Carbon::today()`) dengan perbandingan tanggal kalender `Y-m-d` (bukan jam-menit), sehingga tidak terjadi salah status akibat jam server. |
| **Validasi `due_date < rfp_date`** | Ditolak validasi request (`after_or_equal:rfp_date`) agar tidak ada jatuh tempo sebelum tanggal penerbitan RFP. |

---

## 10. Implementation Plan (Rekomendasi Tahapan Phase 6.4)

1. **Phase 6.4.3 — Core Implementation:**
   - Buat migration `add_due_date_to_travel_rfps_table` (tanpa eksekusi otomatis).
   - Update `TravelRfp` model (`$fillable`, `casts`, `due_status` & `due_status_meta`).
   - Update `TravelRfpPolicy` (`updateDueDate`).
   - Update `TravelRfpService`, `TravelRfpController`, `TravelFinanceRfpController`, dan `routes/web.php`.
   - Update Blade views (`travel/rfps/create`, `travel/rfps/show`, `travel/rfps/index`, `travel/finance/rfps/index`, `travel/finance/rfps/show`, serta indikator non-intrusif di Finance Dashboard & Vendor Outstanding Report).
   - Buat suite test `RfpDueDateManagementTest` dan jalankan seluruh regression test Finance/RFP.
2. **Phase 6.4.4 — Migration Preflight & Local Execution:**
   - Preflight read-only pada DB lokal, lalu eksekusi migration setelah persetujuan user.
3. **Phase 6.4.5 (Opsional) — Notification Engine Integration:**
   - Daftarkan tipe notifikasi pengingat jatuh tempo RFP ke `NotificationTypeRegistry` (Phase 6.1) bila disetujui pada fase terpisah.

---

## 11. Test Scenarios (Rencana Pengujian Phase 6.4.3)

1. GA HO membuat RFP tanpa `due_date` -> tersimpan `NULL`, status `No Due Date`, tetap bisa dibayar.
2. GA HO membuat RFP dengan `due_date` valid -> tersimpan benar; ditolak jika `due_date < rfp_date`.
3. GA HO memperbarui invoice + `due_date` pada RFP `unpaid` -> berhasil dan tercatat di log.
4. Finance menetapkan dan mengubah `due_date` pada RFP `unpaid` -> berhasil, tercatat di `SystemActivityLogger` (`old_values` & `new_values`).
5. Non-Finance (`GA HO`, `HRD`, `HR/GA Site`, `System Administrator`) mencoba endpoint Finance `updateDueDate` -> ditolak (`403`).
6. Finance mencoba mengubah `due_date` pada RFP `paid` atau `cancelled` -> ditolak (`403` / `422`).
7. Evaluasi indikator: `NULL` (`No Due Date`), `> today` (`Upcoming`), `== today` (`Due Today`), `< today` (`Overdue`).
8. Filter `due_status` di `/travel/finance/rfps` memfilter masing-masing kategori dengan akurat dan hanya mengembalikan `unpaid` untuk `overdue`/`due_today`/`upcoming`.
9. RFP berstatus `Overdue` tetap berhasil diproses via `Mark as Paid`, berubah menjadi `paid`, dan tidak lagi menampilkan indikator `Overdue`.
10. Regression test: `TravelFinanceDashboardService` KPI & `VendorOutstandingReportService` bucket aging (`rfp_date`) tetap menghasilkan angka identik sebelum dan sesudah penambahan `due_date`.

---

## 12. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Filter `due_status` salah mengikutsertakan RFP `paid` | RFP lunas muncul sebagai `Overdue` | Query filter `overdue`/`due_today`/`upcoming` selalu mengunci `where('status', 'unpaid')` |
| Race condition antara `Mark as Paid` dan `updateDueDate` | `due_date` berubah saat tagihan dilunasi | Kedua method di `TravelRfpService` menggunakan `DB::transaction` + `lockForUpdate()` dan cek ulang `status === 'unpaid'` |
| Kebingungan user antara Aging (`rfp_date`) vs Due Status (`due_date`) | Salah baca laporan keuangan | Pertahankan label jelas di UI/PDF (*Umur Dokumen sejak Tgl RFP* vs *Status Jatuh Tempo*) |
| Perubahan pada rumus KPI / VOR | Regresi data akuntansi | Dilarang menyentuh query agregasi KPI & aging bucket eksisting; wajib diverifikasi via regression test |
