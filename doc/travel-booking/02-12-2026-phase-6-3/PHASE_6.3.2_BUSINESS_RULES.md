# PHASE 6.3.2 — BUSINESS RULES FINALIZATION (ALIGNED 6.3.2.4)
## Passenger Travel Purpose for Project Travel Request & SPD

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.3.2 (Final Design Alignment 6.3.2.4 — Strictly Read-Only)  
**Tanggal:** `2026-12-02` (`02-12-2026`)  
**Status:** **FINAL DESIGN ALIGNED — READY FOR IMPLEMENTATION REVIEW**

---

## 1. Prinsip Utama & Ruang Lingkup Final Phase 6.3

**Prinsip Utama:** Menambahkan fitur **Travel Purpose** pada **Project Travel Request** dan **SPD** tanpa mengubah, merefactor, atau merusak proses bisnis EIMS yang sudah berjalan.

### BR-01 — Daftar Resmi 6 Kategori `Travel Purpose`
Sistem menyediakan tepat **6 pilihan resmi** (dikelola melalui PHP Backed Enum tanpa tabel master/seeder baru):

| Kode Database / Enum (`snake_case`) | Label Tampilan UI |
|---|---|
| `rota_on` | `ROTA ON` |
| `rota_off` | `ROTA OFF` |
| `mobilization` | `MOBILIZATION` |
| `demobilization` | `DEMOBILIZATION` |
| `visit_on` | `VISIT ON` |
| `visit_off` | `VISIT OFF` |

---

### BR-02 — Aturan Project Travel Request (`/travel/requests/create`)
1. Field `Travel Purpose` ditambahkan pada **masing-masing kartu Passenger** (`.passenger-item`), **bukan** pada header `TravelRequest`.
2. `HRD Site` mengisi `Travel Purpose` secara **manual** untuk setiap kartu Passenger (`passengers[i][travel_purpose]`).
3. Jika satu `TravelRequest` memiliki beberapa kartu (misalnya kartu Flight dan kartu Hotel), **masing-masing kartu diisi secara manual**.
4. **Tidak ada** pencocokan identitas penumpang antar-kartu dan **tidak ada** sinkronisasi otomatis antar-kartu.
5. Satu `TravelRequest` boleh berisi beberapa kartu Passenger dengan `Travel Purpose` berbeda.
6. Saat tombol `+ Tambah Peserta` ditekan di UI, pilihan `Travel Purpose` pada kartu baru harus kembali kosong (`-- Pilih Travel Purpose --`).
7. Alur pengajuan Project Travel Request eksisting tidak diubah selain penambahan field ini.

---

### BR-03 — Aturan SPD (`source_type = 'spd'`)
1. `Travel Purpose` SPD ditentukan **secara otomatis** berdasarkan pemetaan **eksplisit** `spds.ticket_booking_plan`:

| Jenis SPD (`ticket_booking_plan`) | Perjalanan | `Travel Purpose` | Kode |
|---|---|---|---|
| `pp` | Keberangkatan (`departure`) | **VISIT ON** | `visit_on` |
| `pp` | Kepulangan (`return`) | **VISIT OFF** | `visit_off` |
| `one_way` | Keberangkatan (`departure`) | **VISIT ON** | `visit_on` |

*(Nilai `ticket_booking_plan` selain `'pp'` dan `'one_way'` tidak boleh diasumsikan sebagai `'pp'`.)*

2. HRD dan HRD HO **tidak dapat mengubah** `Travel Purpose` SPD.
3. Kolom `spds.purpose` yang sudah ada tetap menjadi keterangan bebas seperti sekarang.
4. Form pembuatan SPD (`/spds/create`) dan proses approval 2 tahap SPD (`Manager` → `Cost Control`) **tidak diubah**.

---

### BR-04 — Proses Bisnis Eksisting yang Dipertahankan Utuh
Seluruh proses berikut dipertahankan 100% tanpa perubahan atau refactoring:
1. Central Travel Queue (`/travel/requests`) dan Modal `+ SPD Request Travel` (`#mergeSpdsModal`).
2. Proses pembuatan dan approval SPD.
3. Proses SPD auto-sync (`SpdObserver` → `SyncApprovedSpdToTravelJob` → `syncFromApprovedSpd()`), selain pengisian nilai `travel_purpose` dan `return_travel_purpose`.
4. Alur Project Travel Request selain penambahan field `Travel Purpose`.
5. Vendor Inquiry & Vendor Quotation.
6. Booking & Ticket Verification.
7. Travel Order.
8. Finance, RFP, Vendor Credit Limit, dan Payment.
9. Notification Engine Phase 6.1–6.2 (`eims-notification@rapidinfrastruktur.com`) dan email vendor (`mia@rapidinfrastruktur.com`).

---

## 2. Catatan Historis Desain Sebelumnya (*Superseded — Di Luar Scope Phase 6.3*)

Untuk menjaga catatan historis keputusan sebelumnya, rancangan pada fase desain awal berikut dinyatakan **SUPERSEDED (Tidak Menjadi Scope Implementasi Phase 6.3 Saat Ini)**:
- ~~Pemisahan SPD `PP` menjadi dua baris pilihan pada Central Travel Queue / Modal `#mergeSpdsModal`.~~
- ~~Kolom `journey_direction` dan perubahan unique index pivot `travel_request_spds` untuk pemrosesan perjalanan terpisah.~~
- ~~Perubahan `travel_requests.spd_id = NULL` untuk mendukung pemisahan perjalanan.~~
- ~~**BR-08** (mekanisme pembatalan parsial per segmen SPD) dan fitur edit/koreksi HRD HO terhadap `Travel Purpose` SPD.~~
