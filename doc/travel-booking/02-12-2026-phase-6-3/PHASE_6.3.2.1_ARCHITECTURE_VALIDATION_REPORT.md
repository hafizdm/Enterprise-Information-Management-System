# PHASE 6.3.2.1 — ARCHITECTURE VALIDATION & OPEN DECISION RESOLUTION REPORT
## Passenger Travel Purpose & Independent SPD Journey Processing

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.3.2.1 (Architecture Validation & Database Audit — Strictly Read-Only)  
**Tanggal:** `2026-12-02` (`02-12-2026`)  
**Dokumen yang Diaudit:**
- [PHASE_6.3.2_BUSINESS_RULES.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_BUSINESS_RULES.md)
- [PHASE_6.3.2_TECHNICAL_DESIGN.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_TECHNICAL_DESIGN.md)
- [PHASE_6.3.2_DATABASE_DESIGN.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_DATABASE_DESIGN.md)
- [PHASE_6.3.2_UI_UX_DESIGN.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_UI_UX_DESIGN.md)
- [PHASE_6.3.2_IMPACT_AND_RISK_ANALYSIS.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.2_IMPACT_AND_RISK_ANALYSIS.md)

---

## 1. Executive Summary

Validasi mendalam terhadap kode sumber Laravel aktual, migrasi database, serta 5 dokumen desain Phase 6.3.2 membuktikan bahwa **konsep inti pemisahan SPD `PP` menjadi dua perjalanan independen (`outbound` & `inbound` masing-masing dengan `ticket_booking_plan = 'one_way'`) serta penyimpanan `travel_purpose` di level `travel_request_passengers` secara fundamental KOMPATIBEL** dengan alur Booking, Ticket, Travel Order, dan Finance.

Namun, audit teknis menemukan **5 ketidaksesuaian / celah kritis** antara rancangan Phase 6.3.2 dengan kode aktual yang **wajib diselesaikan pada revisi desain sebelum masuk ke tahap implementasi**:
1. **Audit Penggunaan Langsung `travel_requests.spd_id`:** Menetapkan `travel_requests.spd_id = NULL` pada request hasil Modal memengaruhi **`ReconcileSpdRequestsCommand`** (berisiko membuat duplikasi auto-sync), **`TravelRequestController::cancel()`** (membatalkan `Spd` induk secara global), **`show.blade.php`** (badge SPD tunggal tidak tampil jika `spds->count() === 1` dan `spd_id === NULL`), **`index.blade.php`**, **`TravelInquiryController::create()`**, dan **`TravelOrder::getProjectAttribute()`**.
2. **Risiko Backfill `DEFAULT 'outbound'` pada `travel_request_spds`:** Nilai default `'outbound'` pada data historis `PP` keliru karena transaksi lama mewakili perjalanan penuh (`'full'`). Jika diisi `'outbound'`, seluruh SPD `PP` historis yang sudah selesai di 2026 akan muncul kembali seolah-olah leg `'inbound'`-nya belum diproses!
3. **Konflik Auto-Sync vs Pemrosesan Parsial Modal:** Pada kode aktual, `syncFromApprovedSpd()` tidak mengecek apakah hanya `outbound` yang sudah diproses dan `inbound` belum, serta `deleteTravelRequest()` langsung me-reset `spd_id = null` dan men-detach `spds`.
4. **Penguncian Level Booking vs Level Passenger:** Mengunci `Travel Purpose` memakai `TravelBooking::hasVerifiedTicketsOrOrders()` secara langsung akan ikut mengunci Passenger B meskipun baru tiket Passenger A yang diverifikasi dalam booking yang sama. Penguncian harus diturunkan ke level **`TravelRequestPassenger`** melalui `bookingServices` & `travel_tickets`.
5. **Konsekuensi Pembatalan Request Parsial terhadap Status `Spd`:** Di kode aktual (`TravelRequestController::cancel()` L654–655), membatalkan `TravelRequest` ikut mengubah `spds.status = 'cancelled'`. Jika `SPD #10` (`PP`) dipisah menjadi `TR-1` (`outbound`) dan `TR-2` (`inbound`), aturan apakah pembatalan `TR-2` membatalkan `Spd` induk atau hanya melepaskan segmen `'inbound'` membutuhkan keputusan bisnis User.

---

## 2. Current Architecture Findings (Fakta Kode Aktual)

1. **`SpdObserver` → `SyncApprovedSpdToTravelJob` → `TravelRequestService::syncFromApprovedSpd()`:**
   - Saat `Spd` mencapai `status = 'approved'`, `SpdObserver` ([SpdObserver.php](file:///c:/Users/it/Documents/projects/eims/app/Observers/SpdObserver.php#L14-L33)) men-dispatch `SyncApprovedSpdToTravelJob` pasca-commit.
   - `syncFromApprovedSpd()` ([TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php#L17-L115)) membuat 1 `TravelRequest` dengan `source_type = 'spd'`, `spd_id = $spd->id`, `is_auto_synced = true`, `status = 'pending'`, lalu menautkan `travel_request_spds` (`syncWithoutDetaching([$spd->id])`).
2. **`TravelRequestController::index()` & `TravelRequestService::mergeApprovedSpds()`:**
   - Query `$mergeableSpds` ([TravelRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelRequestController.php#L113-L135)) menampilkan `Spd` `approved` yang belum terhubung ke `TravelRequest` non-cancelled yang sudah diproses (`is_auto_synced = false` atau `status != 'pending'` atau punya `inquiries`/`bookings`).
   - `mergeApprovedSpds()` ([TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php#L130-L159)) menghapus paksa (`forceDelete`) wrapper auto-sync `pending` yang belum tersentuh, lalu membuat `TravelRequest` baru (`is_auto_synced = false`, `spd_id = $firstSpd->id`).

---

## 3. Auto-Sync vs Modal Processing (Matriks Kondisi & Ketidaksesuaian)

| No | Kondisi Aktual SPD | Status Wrapper Auto-Sync | Status Outbound | Status Inbound | Perilaku Kode Aktual Saat Ini | Tindakan Sistem yang Seharusnya (Target Desain) |
|---|---|---|---|---|---|---|
| 1 | SPD baru `approved`, belum ada TR | Belum ada (Job akan jalan) | `available` | `available` (jika PP) | `syncFromApprovedSpd()` membuat wrapper `pending` (`is_auto_synced=true`) | Tetap kompatibel; di Modal, kedua segmen tampil `available`. |
| 2 | SPD PP punya wrapper `pending` untouched | `pending`, `is_auto_synced=true`, 0 inq/bkg | `available` | `available` | Modal menampilkan 1 baris SPD; `mergeApprovedSpds()` menghapus wrapper | Modal menampilkan 2 baris (`Berangkat` & `Pulang`). Saat salah satu/keduanya diproses via Modal, wrapper `full` dihapus. |
| 3 | `outbound` diproses via Modal (`TR-1`), `inbound` belum | Dihapus | `processed` (`TR-1`) | `available` | **GAP:** `mergeApprovedSpds()` membuat `TR-1.spd_id = 10` sehingga `outbound` hilang sekaligus `inbound` juga hilang dari Modal! | `TR-1` hanya mencatat `(TR-1, spd=10, 'outbound')` dengan `TR-1.spd_id = NULL`. `inbound` tetap `available` di Modal. |
| 4 | Wrapper `is_auto_synced=true` sudah punya Inquiry atau Booking | `in_inquiry` / `booked` (atau `pending` + inquiry) | `locked_by_full` | `locked_by_full` | Tidak muncul di `$mergeableSpds` | Pivot `'full'` mengunci baik `outbound` maupun `inbound` agar tidak terjadi booking ganda. |
| 5 | Wrapper `is_auto_synced=true` sudah `approved` | `approved` | `locked_by_full` | `locked_by_full` | Tidak muncul di `$mergeableSpds` | Tetap terkunci untuk kedua segmen. |
| 6 | Retry `SyncApprovedSpdToTravelJob` saat `outbound` sudah diproses | Tidak ada | `processed` (`TR-1`) | `available` | **GAP:** `syncFromApprovedSpd()` menemukan `TR-1` via `whereHas('spds')` lalu menjalankan `syncPassengerFromEmployee($TR1, $spd)` yang bisa menganggap `TR-1` sebagai `PP` penuh! | `syncFromApprovedSpd()` harus mengecek `whereHas('spds')` / `spd_id` aktif: jika sudah ada TR aktif (termasuk `TR-1`), **jangan buat wrapper baru** dan **jangan ubah** `TR-1` yang `is_auto_synced = false`. |
| 7 | `ReconcileSpdRequestsCommand` dijalankan saat `outbound` diproses (`TR-1.spd_id = NULL`) | Tidak ada | `processed` (`TR-1`) | `available` | **BUG KRITIS:** Query line 32 hanya mengecek `whereNotNull('spd_id')`, sehingga SPD dianggap hilang dan dibuatkan wrapper duplikat! | Wajib diperbaiki agar mengecek `whereDoesntHave('travelRequests', active)` dan `whereDoesntHave('travelRequest', active)`. |

---

## 4. Direct `travel_requests.spd_id` Usage Audit

Seluruh penggunaan `travel_requests.spd_id` dan relasi `$tr->spd` pada aplikasi aktual:

| File & Method / Baris | Cara Penggunaan | Dampak Jika `travel_requests.spd_id = NULL` | Sudah Pakai Pivot `spds()`? | Perubahan yang Dibutuhkan |
|---|---|---|---|---|
| [ReconcileSpdRequestsCommand.php](file:///c:/Users/it/Documents/projects/eims/app/Console/Commands/Travel/ReconcileSpdRequestsCommand.php#L32) (`handle`) | `TravelRequest::whereNotNull('spd_id')->pluck('spd_id')` | **RUSAK KRITIS:** SPD hasil Modal dianggap belum tersinkron dan dibuatkan wrapper duplikat. | **BELUM** | **WAJIB:** Gunakan `whereHas('travelRequests', ...)` + `whereHas('travelRequest', ...)` atau `DB::table('travel_request_spds')`. |
| [TravelRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelRequestController.php#L654-L655) (`cancel`) | `if ($tr->spd && $tr->spd->status !== 'cancelled') { $tr->spd->update(['status' => 'cancelled']); }` | `$tr->spd` bernilai `null` sehingga `Spd` tidak ikut dibatalkan (dan jika dibatalkan, berisiko mematikan segmen `inbound` yang belum diproses!). | **BELUM** | **WAJIB:** Tentukan aturan bisnis pembatalan segmen parsial vs pembatalan penuh SPD (lihat Seksi 11). |
| [TravelInquiryController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelInquiryController.php#L107) (`create`) | `$requesterName = $travelRequest->spd?->employee?->full_name;` | Menampilkan `null` pada preview halaman `inquiries/create`. | **BELUM** | **WAJIB:** Tambah fallback `?: $travelRequest->spds->first()?->employee?->full_name`. |
| [TravelOrder.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Travel/TravelOrder.php#L313) (`getResolvedProjectAttribute`) | `?? $this->travelRequest?->spd?->project;` | Fallback ke `null` bila `travel_requests.project_id` kosong. | **BELUM** | **DISARANKAN:** Tambah fallback `?? $this->bookingService?->passengers?->first()?->spd?->project ?? $this->travelRequest?->spds?->first()?->project`. |
| [resources/views/travel/requests/show.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/requests/show.blade.php#L32-L35) & [L143-L156](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/requests/show.blade.php#L143-L156) | `requestorName` hanya cek `$travelRequest->spd`; tampilan No. SPD hanya cek `spds->count() > 1` atau `$travelRequest->spd`. | **RUSAK UI:** Jika 1 segmen SPD diproses via Modal (`spds->count() === 1`, `spd_id === NULL`), nomor SPD dan nama requestor tidak tampil! | **SEBAGIAN** | **WAJIB:** Ubah kondisi `@elseif($travelRequest->spds->count() === 1)` dan fallback `requestorName` ke `$travelRequest->spds->first()`. |
| [resources/views/travel/requests/index.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/requests/index.blade.php#L121-L186) | L146 cek `$tr->spd?->employee?->division`; L171–186 cek `$tr->spd?->transportation`. | Kolom divisi/layanan kurang fallback saat `project_id` null atau transport non-plane. | **SEBAGIAN** (L123 sudah) | **WAJIB:** Tambah fallback `$tr->spds?->first()` pada L146 dan L171–186. |
| [Spd.php](file:///c:/Users/it/Documents/projects/eims/app/Models/Spd.php#L123) (`travelRequest`) | `hasOne(TravelRequest::class, 'spd_id')` | Mengembalikan `null` untuk request hasil Modal. | **SUDAH** (`travelRequests()` di L131) | Pertahankan `travelRequest()` untuk auto-sync wrapper; gunakan `travelRequests()` untuk semua query ketersediaan. |
| [TravelRequestPolicy.php](file:///c:/Users/it/Documents/projects/eims/app/Policies/Travel/TravelRequestPolicy.php#L34-L39), `TravelBookingPolicy`, `TravelOrderPolicy`, `TravelTicketPolicy` | Cek `$tr->spd` lalu `$tr->spds()` | **AMAN** karena sudah mengecek `spds()->where('spds.employee_id', ...)` dan `passengers()`. | **SUDAH** | Tidak perlu diubah. |
| [MicrosoftGraphMailService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/MicrosoftGraphMailService.php#L139-L172) & [TravelRequestNotificationService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Notification/TravelRequestNotificationService.php) | Sudah memakai `spds` dan `passengers` sebagai fallback/utama. | **AMAN.** | **SUDAH** | Tidak perlu diubah (minor: `context_meta.spd_id` bisa diisi `spds->first()?->id` jika tunggal). |
| [TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php#L826-L831) (`deleteTravelRequest`) | `$travelRequest->spds()->detach(); $travelRequest->update(['spd_id' => null]);` | **AMAN** dan langsung melepaskan segmen di `travel_request_spds`. | **SUDAH** | Tidak perlu diubah. |
| [resources/views/travel/bookings/index.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/bookings/index.blade.php#L79-L83) | Sudah fallback ke `spds?->first()?->employee?->full_name`. | **AMAN.** | **SUDAH** | Tidak perlu diubah. |

---

## 5. Segment State Transition Matrix & Satu Sumber Kebenaran

Satu-satunya sumber kebenaran (*Single Source of Truth*) status segmen adalah **`travel_request_spds.journey_direction`** (`'full'`, `'outbound'`, `'inbound'`) yang bergabung dengan `travel_requests` (`deleted_at IS NULL AND status != 'cancelled'`).

| Status Saat Ini pada SPD (`ticket_booking_plan`) | Keadaan di `travel_request_spds` + `travel_requests` | Ketersediaan `'outbound'` di Modal | Ketersediaan `'inbound'` di Modal | Catatan Transisi |
|---|---|---|---|---|
| Belum memiliki Travel Request | Kosong | **TERSEDIA** | **TERSEDIA** *(jika PP)* | Siap dipilih terpisah/bersamaan. |
| Wrapper auto-sync `pending` (untouched) | 1 baris `'full'` pada TR (`is_auto_synced=true`, `status='pending'`, 0 inq, 0 bkg) | **TERSEDIA** | **TERSEDIA** *(jika PP)* | Wrapper `'full'` dihapus otomatis saat Modal memproses segmen. |
| Wrapper punya Inquiry / Booking / `approved` | 1 baris `'full'` pada TR (`status!='pending'` atau ada inq/bkg) | **TERKUNCI** | **TERKUNCI** | Mencegah duplikasi; seluruh SPD sudah ditangani di wrapper. |
| `outbound` diproses via Modal (`TR-1`) | 1 baris `'outbound'` pada `TR-1` (`status!='cancelled'`) | **TERKUNCI** | **TERSEDIA** *(jika PP)* | `inbound` tetap aktif menunggu diproses kapan saja. |
| `outbound` (`TR-1`) & `inbound` (`TR-2` atau `TR-1`) diproses | Baris `'outbound'` & `'inbound'` aktif | **TERKUNCI** | **TERKUNCI** | Kedua perjalanan selesai dipetakan. |
| Salah satu segmen dibatalkan (`TR-2.status = 'cancelled'`) | `'outbound'` aktif (`TR-1`), `'inbound'` hanya ada di `TR-2` (`cancelled`) | **TERKUNCI** | **TERSEDIA KEMBALI** *(menunggu konfirmasi BR pembatalan SPD)* | Hanya segmen `'inbound'` yang kembali tersedia; `'outbound'` tetap terkunci. |
| Seluruh segmen dibatalkan / TR dihapus (`forceDelete`) | Tidak ada baris non-cancelled di `travel_request_spds` | **TERSEDIA** | **TERSEDIA** *(jika PP)* | Kembali bersih seperti awal (kecuali jika `spds.status` diubah menjadi `cancelled`). |
| Retry `SyncApprovedSpdToTravelJob` | Sudah ada `'full'`, `'outbound'`, atau `'inbound'` aktif | Tidak berubah | Tidak berubah | Job idempoten: **skip**, tidak membuat wrapper baru. |

---

## 6. Historical Data & Migration Strategy (MySQL & SQLite Safe)

### 6.1 Koreksi Kritis terhadap Rancangan 6.3.2 Sebelumnya
Pada `PHASE_6.3.2_DATABASE_DESIGN.md`, penggunaan `DEFAULT 'outbound'` untuk `travel_request_spds.journey_direction` **terbukti berisiko tinggi** karena seluruh baris pivot historis untuk SPD `PP` sesungguhnya mewakili perjalanan penuh (`'full'`), bukan `'outbound'` saja.

### 6.2 Strategi Migrasi & Backfill Aman
1. **Kolom `travel_request_spds.journey_direction`:**
   - Tambahkan `journey_direction VARCHAR(20) NOT NULL DEFAULT 'full'` *(nilai aman untuk semua data historis)*.
   - **Backfill Deterministik saat Migrasi:**
     - Jika `spds.ticket_booking_plan = 'one_way'`: update `journey_direction = 'outbound'`.
     - Jika `spds.ticket_booking_plan != 'one_way'` (`'pp'`): pertahankan `journey_direction = 'full'` (sehingga **0 data historis `PP` muncul ulang secara palsu di Modal!**).
2. **Urutan DDL Index di MySQL & SQLite:**
   - Pada `travel_request_spds`, MySQL melarang `DROP INDEX travel_request_spds_travel_request_id_spd_id_unique` apabila tidak ada index lain yang mendukung FK `travel_request_id`.
   - **Urutan wajib:**
     1. `$table->unique(['travel_request_id', 'spd_id', 'journey_direction'], 'uk_tr_spds_req_spd_dir');` *(dibuat lebih dulu sehingga FK `travel_request_id` tetap memiliki index!)*
     2. `$table->dropUnique('travel_request_spds_travel_request_id_spd_id_unique');`
   - Pola ini berjalan mulus baik di **MySQL 8.0** maupun **SQLite `:memory:`** (Laravel Schema Builder).
3. **Kolom `spds.travel_purpose` & `travel_request_passengers`:**
   - `spds`: `travel_purpose VARCHAR(30) NULL` + index `idx_spds_travel_purpose`.
   - `travel_request_passengers`: `journey_direction VARCHAR(20) NULL`, `travel_purpose VARCHAR(30) NULL`, `travel_purpose_source VARCHAR(30) NULL`, plus index `idx_trp_spd_journey (spd_id, journey_direction)` dan `idx_trp_travel_purpose`.
   - **Data Lama `travel_request_passengers`:** Dibiarkan `NULL` (`Belum Ditentukan`) tanpa menebak nilai, agar 100% akurat secara audit.

---

## 7. Travel Purpose Locking Validation (Level Passenger, Bukan Booking)

Audit terhadap relasi aktual `TravelRequestPassenger → TravelBookingService → TravelTicket → TravelOrder`:
- Pada `TravelBookingController::verifyTicket()` ([TravelBookingController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelBookingController.php#L374-L408)), verifikasi tiket menandai `TravelTicket.is_verified = true`, mengubah `TravelBookingService.status = 'ticketed'`, dan memanggil `TravelOrderService::createOrUpdateFromVerifiedTicket($service, $ticket)` yang menerbitkan `TravelOrder` untuk `travel_booking_service_id` tersebut.
- **Kelemahan Menggunakan `TravelBooking::hasVerifiedTicketsOrOrders()` Langsung:** Dalam 1 `TravelBooking` multi-penumpang, bila tiket Penumpang A sudah diverifikasi sementara Penumpang B belum, `booking->hasVerifiedTicketsOrOrders()` bernilai `true` untuk seluruh booking, sehingga **salah mengunci Penumpang B**.
- **Implementasi Tepat pada `TravelRequestPassenger::isTravelPurposeLocked(): bool`:**
  1. Jika `$this->travelRequest?->status` berada di `['completed', 'cancelled']` → **`true` (Terkunci)**.
  2. Jika `$this->bookingServices()` memiliki baris di mana `status === 'ticketed'` **atau** `travelOrder()->exists()` **atau** `tickets()->where('is_verified', true)->exists()` → **`true` (Terkunci)**.
  3. Jika terdapat `TravelTicket::where('travel_request_passenger_id', $this->id)->where('is_verified', true)->exists()` → **`true` (Terkunci)**.
  4. Selain kondisi di atas → **`false` (Dapat dikoreksi HRD HO)** melalui Policy `TravelRequestPolicy::updatePassengerPurpose(User $user, TravelRequest $travelRequest, TravelRequestPassenger $passenger)`.

---

## 8. Passenger Identity Validation & Konsistensi Multi-Layanan

1. **Jalur SPD:** Setiap baris penumpang berasal dari `Spd` sehingga memiliki pasangan kunci stabil `(spd_id, journey_direction)`. Apabila 1 segmen memiliki baris Flight dan Hotel (misal pada `outbound`), keduanya berbagi `(spd_id, 'outbound')` sehingga koreksi HRD HO pada `outbound` dapat menjaga konsistensi pada segmen tersebut tanpa memengaruhi `inbound`.
2. **Jalur Project Travel:** Pada `travel_request_passengers`, kolom `employee_id` bersifat `NULLABLE` dan UI `/travel/requests/create` saat ini tidak mengisi `employee_id` (input manual nama + KTP/Paspor). Pencocokan berdasarkan `passenger_name` **dilarang** karena berisiko salah menggabungkan dua orang bernama sama atau penulisan berbeda.
3. **Kesimpulan:** Menyimpan `travel_purpose` dan `travel_purpose_source` **per baris `TravelRequestPassenger`** adalah satu-satunya desain yang tepat secara data model. Pada Project Travel, setiap baris layanan memegang nilainya masing-masing secara independen.

---

## 9. Cross-Module Impact Summary

| Modul | Kategori Dampak | Ringkasan |
|---|---|---|
| SPD Approval | **Tidak Diperlukan** | Workflow Manager & Cost Control serta notifikasi SPD tetap 100% utuh. |
| Project Travel Request | **Wajib** | Tambah dropdown `passengers[i][travel_purpose]` per kartu peserta tanpa field global. |
| Vendor Inquiry & Quotation | **Tidak Diperlukan** | Email ke `mia@rapidinfrastruktur.com` tidak menampilkan `travel_purpose`; validasi `one_way` pada leg terpisah bekerja otomatis. |
| Booking, Ticket Verification, Travel Order | **Minimal (Helper Lock)** | Tidak mengubah alur booking/verifikasi/penerbitan `TravelOrder`; hanya dibaca oleh `isTravelPurposeLocked()`. |
| Booking Cancellation & Vendor Credit Limit | **Tidak Diperlukan** | Perhitungan `Reserved Credit` & `Used Credit` murni dari `actual_cost` & `total_dpp`. |
| RFP & Finance Reporting | **Tidak Diperlukan** | Agregasi header `travel_rfps` bebas *double-counting* dan format VOR/Payment Report tidak berubah. |
| Notification Engine Phase 6.1 & 6.2 | **Tidak Diperlukan (Opsional di UI/Template)** | Pengiriman via `eims-notification@rapidinfrastruktur.com` berjalan normal dengan relasi `spds()`. |
| Travel Order Register | **Opsional** | Hanya apabila User menghendaki kolom/filter `Travel Purpose`. |

---

## 10. Critical Risks & Mitigations

1. **`ReconcileSpdRequestsCommand` membuat duplikasi TR** bila masih memakai `whereNotNull('spd_id')` → **Mitigasi wajib:** perbarui query menggunakan relasi `travelRequests` (`travel_request_spds`).
2. **`TravelRequestController::cancel()` membatalkan `Spd` induk** saat hanya 1 leg (`outbound` atau `inbound`) dibatalkan → **Mitigasi wajib:** sesuaikan logika pembatalan sesuai keputusan bisnis User.
3. **Backfill `DEFAULT 'outbound'`** memunculkan ulang SPD `PP` historis di Modal → **Mitigasi wajib:** backfill `PP` historis sebagai `'full'`.
4. **`show.blade.php` gagal menampilkan badge SPD** saat `spds->count() === 1` dan `spd_id === NULL` → **Mitigasi wajib:** perbarui kondisi Blade agar membaca `$travelRequest->spds`.
5. **Drop Unique Index MySQL gagal** karena dipakai FK `travel_request_id` → **Mitigasi wajib:** buat `uk_tr_spds_req_spd_dir` terlebih dahulu sebelum drop index lama.

---

## 11. Open Business Decisions (Keputusan yang Membutuhkan Konfirmasi User)

Selain pertanyaan definisi 6 kategori, berikut **keputusan bisnis spesifik** hasil audit arsitektur ini:
1. **Pembatalan `TravelRequest` Hasil Split (`TravelRequestController::cancel()`):** Apabila `SPD #10` (`PP`) dipisah menjadi `TR-1` (`outbound`) dan `TR-2` (`inbound`), lalu HRD HO membatalkan `TR-2`, apakah **`Spd` asli tetap `approved`** (sehingga `inbound` bisa dijadwalkan ulang lewat Modal), atau seluruh `Spd` ikut menjadi `cancelled`?
2. **Kebutuhan Hotel pada SPD `PP` yang Dipisah:** Apakah baris hotel (`preferred_hotel`) otomatis ditempatkan pada perjalanan `outbound` saja (agar tidak ganda)?
3. **Definisi Operasional & Aturan Tiket 6 Kategori:** Arti bisnis `ROTA ON/OFF`, `MOBILIZATION/DEMOBILIZATION`, `VISIT ON/OFF`, aturan wajib `One Way`/`PP`, serta keterkaitan dengan `LeaveRequest`.
4. **Visibilitas di Travel Order Register & Notifikasi Internal:** Apakah `Travel Purpose` perlu ditampilkan pada tabel `TravelOrder` dan ringkasan email internal Phase 6.2?

---

## 12. Implementation Readiness Assessment

**Kesimpulan Kesiapan:** Desain **Phase 6.3.2** sudah **matang secara arsitektural**, namun **BELUM DAPAT LANGSUNG DIIMPLEMENTASIKAN** sebelum 5 perbaikan desain wajib pada laporan ini (revisi query `ReconcileSpdRequestsCommand`, fallback UI `show.blade.php`/`index.blade.php`/`TravelInquiryController`, backfill `'full'` pada `travel_request_spds`, penguncian level `TravelRequestPassenger`, serta keputusan pembatalan segmen SPD oleh User) dimasukkan ke dalam revisi final rencana implementasi.
