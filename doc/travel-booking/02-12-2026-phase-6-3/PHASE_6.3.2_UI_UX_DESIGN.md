# PHASE 6.3.2 — UI / UX DESIGN SPECIFICATION (ALIGNED 6.3.2.4)
## Passenger Travel Purpose for Project Travel Request & SPD

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.3.2 (Final Design Alignment 6.3.2.4 — Strictly Read-Only, No Blade/CSS Changes)  
**Tanggal:** `2026-12-02` (`02-12-2026`)

---

## 1. Halaman yang TIDAK DIUBAH
1. **Form Create SPD ([resources/views/hr/spds/create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/spds/create.blade.php)):** Tidak ada input manual `Travel Purpose`; `spds.purpose` tetap sebagai keterangan bebas.
2. **Central Travel Queue & Modal `+ SPD Request Travel` ([resources/views/travel/requests/index.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/requests/index.blade.php)):** Tidak ada pemisahan baris outbound/inbound dan tidak ada input `Travel Purpose` di Modal.
3. **Email Outbound ke Vendor (`emails/travel/*`):** Tidak menampilkan `Travel Purpose` (atribut internal EIMS).

---

## 2. Form Create Project Travel Request (`/travel/requests/create`)
- **File:** [resources/views/travel/requests/create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/requests/create.blade.php#L103-L140).
- **Perubahan UI:**
  - Card 1 (`Data Proyek & Kebutuhan Layanan`) tetap **tanpa** field global `Travel Purpose`.
  - Di dalam setiap kartu `.passenger-item` (blok **`Identitas Peserta`**), ditambahkan dropdown wajib `passengers[i][travel_purpose]`:
    - Opsi index `0`: `<option value="">-- Pilih Travel Purpose --</option>` (`required`).
    - 6 pilihan: `ROTA ON`, `ROTA OFF`, `MOBILIZATION`, `DEMOBILIZATION`, `VISIT ON`, `VISIT OFF`.
  - Masing-masing kartu (misal kartu Flight dan kartu Hotel) diisi manual oleh HRD Site tanpa sinkronisasi otomatis antar-kartu. Saat tombol `+ Tambah Peserta` diklik (`sel.selectedIndex = 0`), pilihan pada kartu baru kembali kosong.

```text
+-----------------------------------------------------------------------------------+
| Peserta #1  [Pesawat (Flight)]                                          [Hapus]   |
|-----------------------------------------------------------------------------------|
| IDENTITAS PESERTA                                                                 |
|  Nama Lengkap *     [                    ] | Jenis ID * [KTP v] | No. ID [      ] |
|  Jenis Kelamin      [-- Pilih --        v] | No. HP     [      ]                  |
|  Travel Purpose *   [-- Pilih Travel Purpose -- v] | Kebutuhan Khusus [         ] |
|-----------------------------------------------------------------------------------|
| Jenis Layanan untuk Baris Ini: [✈️ Flight / Tiket Pesawat                      v] |
| ... (Rute & Jadwal Dinamis Eksisting) ...                                         |
+-----------------------------------------------------------------------------------+
```

---

## 3. Tampilan Read-Only pada Detail Travel Request & Booking
1. **Detail Travel Request ([resources/views/travel/requests/show.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/requests/show.blade.php)):**
   - Menambahkan kolom **`Travel Purpose`** (*read-only*, tanpa tombol edit/koreksi):
     - **Project Travel:** Badge pilihan manual HRD Site (atau `-` untuk data lama).
     - **SPD `One Way`:** Badge `VISIT ON`.
     - **SPD `PP`:** Badge `VISIT ON` (Berangkat) & `VISIT OFF` (Pulang).
2. **Detail Booking ([resources/views/travel/bookings/show.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/bookings/show.blade.php)):**
   - Pada rincian layanan, menampilkan badge read-only hasil `resolveTravelPurposeForSegment($svc->trip_segment)` (`VISIT ON` untuk `departure`, `VISIT OFF` untuk `return` pada SPD `PP`).
