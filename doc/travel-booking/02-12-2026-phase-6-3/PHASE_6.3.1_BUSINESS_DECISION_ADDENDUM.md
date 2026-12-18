# PHASE 6.3.1 — BUSINESS DECISION ADDENDUM
## Pembaruan Keputusan Bisnis & Penyesuaian Rekomendasi — Passenger Travel Purpose

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.3.1 (Business Decision Update — Read-Only)  
**Tanggal:** `2026-12-02` (`02-12-2026`)  
**Dokumen Acuan Sebelumnya:**
- [PHASE_6.3.1_EXISTING_SYSTEM_INVESTIGATION.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.1_EXISTING_SYSTEM_INVESTIGATION.md)
- [PHASE_6.3.1_DATABASE_MAPPING.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.1_DATABASE_MAPPING.md)
- [PHASE_6.3.1_BUSINESS_PROCESS_MAPPING.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.1_BUSINESS_PROCESS_MAPPING.md)
- [PHASE_6.3.1_RECOMMENDATION.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.1_RECOMMENDATION.md)
- [PHASE_6.3.1_SPD_FORM_AND_SYNC_VALIDATION.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.1_SPD_FORM_AND_SYNC_VALIDATION.md)

---

## 1. Keputusan Bisnis User yang Telah Dikonfirmasi

Pembaruan keputusan bisnis berikut telah ditetapkan oleh User dan **mengunci ruang lingkup struktural** untuk Phase 6.3:

| No | Area Keputusan | Keputusan Bisnis Resmi | Konsekuensi Teknis Langsung |
|---|---|---|---|
| **A** | **Daftar Resmi 6 Pilihan Travel Purpose** | `ROTA ON`, `ROTA OFF`, `MOBILIZATION`, `DEMOBILIZATION`, `VISIT ON`, `VISIT OFF` | Divalidasi menggunakan 6 nilai kanonik (`rota_on`, `rota_off`, `mobilization`, `demobilization`, `visit_on`, `visit_off`). |
| **B** | **Pengisian pada Project Travel Request (`/travel/requests/create`)** | - `HRD Site` (`HR/GA Site`) memilih `Travel Purpose` secara **manual**.<br>- Pilihan dilakukan **untuk setiap Passenger**.<br>- Satu `TravelRequest` dapat berisi beberapa Passenger dengan `Travel Purpose` **berbeda**.<br>- **DILARANG** membuat satu pilihan `Travel Purpose` di level header `TravelRequest` yang berlaku untuk seluruh request. | Tidak ada dropdown `Travel Purpose` di header Card 1 (`Data Proyek & Kebutuhan Layanan`). Input `travel_purpose` wajib berada di dalam **setiap kartu peserta** pada Card 2 (`Daftar Penumpang`) tanpa nilai default otomatis. |
| **C** | **Pengisian pada SPD (`/spds/create`)** | - Form pembuatan SPD (`spds.create`) **wajib memiliki** pilihan `Travel Purpose` secara **manual**.<br>- Pemohon memilih `Travel Purpose` ketika membuat SPD.<br>- **DILARANG** menetapkan nilai default otomatis (misalnya otomatis `VISIT`).<br>- Saat SPD disetujui dan disinkronkan ke `TravelRequest`, `Travel Purpose` dari SPD diteruskan ke `TravelRequestPassenger` terkait. | Tabel **`spds` wajib memiliki kolom `travel_purpose`** (`VARCHAR(30) NULL` untuk kompatibilitas data historis, divalidasi `required` pada pengajuan SPD baru di `SpdController::store()`). |
| **D** | **Travel Request Hasil SPD & Koreksi HRD HO** | - `HRD HO` (`HRD`) dapat memeriksa dan mengoreksi `Travel Purpose` pada `TravelRequest` hasil SPD **sebelum tiket diverifikasi**.<br>- Sinkronisasi SPD berikutnya **tidak boleh menimpa** koreksi yang sudah dilakukan `HRD HO`.<br>- Jika 1 `TravelRequest` menggabungkan beberapa SPD (`mergeApprovedSpds`), setiap `Passenger` harus mempertahankan `Travel Purpose` dari SPD asalnya masing-masing. | - `TravelRequestService::syncPassengerFromEmployee()` **harus melindungi** `travel_purpose` yang sudah ada/dikoreksi agar tidak tertimpa saat `show()` atau retry job.<br>- `spds.travel_purpose` (sumber asli SPD) dan `travel_request_passengers.travel_purpose` (nilai operasional Travel Request yang dapat dikoreksi HRD HO) tetap terpisah sehingga nilai asli SPD tidak hilang dan koreksi HRD HO tidak tertimpa. |
| **E** | **Granularitas Data** | `Travel Purpose` adalah informasi **per Passenger dalam konteks perjalanan**, bukan atribut permanen `Employee` dan bukan atribut umum `TravelRequest`. | Disimpan per baris perjalanan pada `travel_request_passengers` (dan `spds` sebagai sumber pengajuan SPD), **tidak** pada tabel `employees` maupun `travel_requests`. |
| **F** | **External Guest** | **Tidak membuat asumsi atau aturan bisnis khusus** mengenai *External Guest* untuk `Travel Purpose`. Fokus pada `Passenger` dan form aktual EIMS yang ada saat ini. | Tidak ada validasi pembeda antara *Employee* dan *Non-Employee* pada form `create.blade.php`; seluruh baris peserta pada form menggunakan mekanisme pemilihan `Travel Purpose` yang sama. |

---

## 2. Perbedaan terhadap Rekomendasi Sebelumnya (`PHASE_6.3.1_RECOMMENDATION.md`)

Sesuai instruksi untuk tidak memaksakan desain lama apabila terdapat keputusan baru dari User, berikut adalah **3 penyesuaian penting** dibandingkan rekomendasi awal pada [PHASE_6.3.1_RECOMMENDATION.md](file:///c:/Users/it/Documents/projects/eims/doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.1_RECOMMENDATION.md):

| Aspek | Rekomendasi Awal (`RECOMMENDATION.md`) | Penyesuaian Wajib Berdasarkan Keputusan Baru User |
|---|---|---|
| **1. Kolom pada Tabel `spds`** | Sempat dinyatakan *kondisional* ("hanya jika User memutuskan SPD memakai Travel Purpose"). | **WAJIB ADA:** Keputusan `C` memastikan SPD wajib memiliki pilihan manual `Travel Purpose` saat dibuat dan diteruskan saat sinkronisasi. |
| **2. Helper "Terapkan ke Semua Peserta" di UI `travel/requests/create`** | Sempat diusulkan opsi dropdown cepat *"Set Default Purpose untuk Semua Peserta"* di atas daftar peserta. | **DIHAPUS / TIDAK DIGUNAKAN:** Keputusan `B` menegaskan secara eksplisit: *"Jangan membuat satu pilihan Travel Purpose yang berlaku untuk seluruh Travel Request"*. Setiap peserta dipilih langsung per baris peserta tanpa kontrol global di header. |
| **3. Analisis External Guest** | Sempat menyertakan pertanyaan bisnis khusus kelayakan *External Guest* pada daftar pertanyaan terbuka. | **DIKELUARKAN DARI SCOPE:** Keputusan `F` mengarahkan untuk tidak membuat asumsi/aturan bisnis khusus *External Guest* dan berfokus pada struktur Passenger serta form aktual EIMS. |

---

## 3. Pertanyaan Bisnis yang Masih Belum Terjawab (*Remaining Open Questions*)

Meskipun alur pengisian, sumber data, granularitas, dan hak koreksi sudah jelas, **definisi operasional dan aturan validasi lanjutan** untuk keenam kategori masih belum ditemukan di kode maupun `PRD.md`, sehingga tetap dicatat sebagai *open business questions* (tanpa mengarang asumsi):

1. **Definisi Operasional Resmi 6 Kategori:**
   Mohon konfirmasi arti bisnis dan pembeda operasional masing-masing dari `ROTA ON`, `ROTA OFF`, `MOBILIZATION`, `DEMOBILIZATION`, `VISIT ON`, dan `VISIT OFF` (untuk dokumentasi resmi sistem & panduan pengguna).
2. **Aturan Rencana Pemesanan Tiket (`PP` vs `One Way`):**
   Apakah seluruh 6 kategori tetap bebas memilih `PP` atau `One Way` pada form SPD maupun Project Travel, atau ada kategori tertentu yang secara aturan bisnis harus `One Way` / `PP`?
3. **Keterkaitan dengan Modul Cuti HR (`LeaveRequest`):**
   Apakah pengajuan dengan `ROTA OFF` atau `DEMOBILIZATION` berdiri independen di modul SPD/Travel, atau memerlukan referensi/validasi terhadap `leave_requests` (`site` / `demobilization`)?
4. **Klasifikasi Data Historis (`NULL`):**
   Untuk data SPD dan `TravelRequestPassenger` lama sebelum Phase 6.3 dirilis (`travel_purpose = NULL`), apakah cukup ditampilkan sebagai `-` / `Belum Ditentukan`, atau apakah HRD HO perlu diberi izin mengisi nilai untuk data lama yang masih aktif (`pending`/`approved`/`booked` sebelum tiket diverifikasi)?
5. **Tampilan di Email Vendor & Notifikasi Internal:**
   - Konfirmasi apakah `Travel Purpose` hanya untuk internal EIMS (tidak ditampilkan pada email inquiry/konfirmasi ke vendor eksternal `mia@rapidinfrastruktur.com`).
   - Konfirmasi apakah `Travel Purpose` perlu ditampilkan pada ringkasan email notifikasi internal Phase 6.2 dan filter/kolom halaman **Register Travel Order** (`travel.orders.index`).
6. **Pengelolaan Daftar Pilihan (Enum vs Master Data):**
   Apakah ke-6 pilihan (`ROTA ON`, `ROTA OFF`, `MOBILIZATION`, `DEMOBILIZATION`, `VISIT ON`, `VISIT OFF`) bersifat baku melalui PHP Enum, atau memerlukan menu Master Data dinamis oleh System Administrator?
