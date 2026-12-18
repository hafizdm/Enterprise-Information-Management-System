# PHASE 6.3.2 — DATABASE DESIGN SPECIFICATION (ALIGNED 6.3.2.4)
## Passenger Travel Purpose for Project Travel Request & SPD

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.3.2 (Final Design Alignment 6.3.2.4 — Strictly Read-Only, No Migration Executed)  
**Tanggal:** `2026-12-02` (`02-12-2026`)

---

## 1. Prinsip Rancangan Database

- **Minimal & Additive Only:** Hanya menambah 2 kolom `NULLABLE` pada tabel **`travel_request_passengers`**.
- **Tidak mengubah tabel lain:** Tabel `spds`, `travel_requests`, `travel_request_spds`, `travel_bookings`, `travel_orders`, dan `travel_rfps` **tidak diubah**.
- **Tanpa master table atau seeder baru:** 6 pilihan `Travel Purpose` dikelola melalui PHP Backed Enum dan disimpan sebagai `VARCHAR(30) NULL` (kompatibel penuh dengan MySQL 8.0 dan SQLite `:memory:`).

---

## 2. Spesifikasi Perubahan Skema (`travel_request_passengers`)

| Kolom Baru | Tipe Data | Nullable / Default | Index | Keterangan |
|---|---|---|---|---|
| `travel_purpose` | `VARCHAR(30)` | `NULL` *(setelah `specific_needs`)* | `INDEX idx_trp_travel_purpose` | - **Project Travel:** Pilihan manual HRD Site per kartu Passenger.<br>- **SPD (`pp` / `one_way`):** Otomatis `'visit_on'` (untuk Keberangkatan).<br>- **Data Historis:** `NULL`. |
| `return_travel_purpose` | `VARCHAR(30)` | `NULL` *(setelah `travel_purpose`)* | — | - **SPD `pp`:** Otomatis `'visit_off'` (untuk Kepulangan).<br>- **SPD `one_way`, Project Travel, Data Historis:** `NULL`. |

---

## 3. Penanganan Data Historis

- Kedua kolom dibuat **`NULLABLE`** agar data lama tetap 100% aman.
- **Tidak ada backfill asumtif** pada data historis Project Travel maupun SPD saat migrasi (`NULL` dibiarkan apa adanya dan ditampilkan aman sebagai `-` di UI menggunakan `PassengerTravelPurpose::tryFrom()`).

---

## 4. Rancangan Database Lama yang Dinyatakan Superseded

Seluruh rancangan database lama (6.3.2–6.3.2.2) berupa `spds.travel_purpose`, `travel_request_spds.journey_direction`, `uk_tr_spds_req_spd_dir`, `travel_request_passengers.journey_direction`, dan `travel_request_passengers.travel_purpose_source` **dinyatakan superseded dan tidak diterapkan**.
