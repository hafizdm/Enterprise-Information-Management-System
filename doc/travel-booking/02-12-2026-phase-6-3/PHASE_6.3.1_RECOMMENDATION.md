# PHASE 6.3.1 — ARCHITECTURE RECOMMENDATION & OPEN QUESTIONS
## Passenger Travel Purpose — EIMS Travel Management

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.3.1 (Architecture Recommendation — Read-Only, Pre-Implementation)  
**Tanggal:** `2026-12-02` (`02-12-2026`)  
**Status:** **MENUNGGU KEPUTUSAN BISNIS USER SEBELUM PHASE 6.3.2 (TECHNICAL DESIGN)**

---

## 1. Perbandingan Alternatif Desain Arsitektur

Terdapat tiga alternatif arsitektur nyata dengan *trade-off* yang berbeda. Ketiganya dievaluasi secara objektif terhadap struktur kode EIMS aktual:

### Alternatif A — Header-Level Only (Kolom `travel_purpose` pada `travel_requests`)
- **Konsep:** Menambahkan satu kolom `travel_purpose` hanya pada tabel induk `travel_requests` (sebagaimana draf awal `EIMS_DATABASE_DESIGN_P0.3.md`).
- **Kelebihan:** Perubahan UI paling sedikit (cukup 1 dropdown per form pengajuan).
- **Kelemahan Fatal:**
  1. **Tidak mendukung pengajuan tim campuran:** Dalam 1 *Project Travel Request*, HR/GA Site tidak dapat menggabungkan peserta dengan tujuan berbeda (misal 2 karyawan `ROTA ON` + 1 karyawan baru `MOBILIZATION` + 1 konsultan `VISIT ON` dalam penerbangan yang sama), sehingga memaksa pembuatan banyak dokumen `TravelRequest` terpisah.
  2. **Bertabrakan dengan fitur `mergeApprovedSpds()`:** Saat HR/GA HO menggabungkan beberapa SPD ke dalam 1 `TravelRequest`, atribut level header tidak mampu merepresentasikan perbedaan per pelaku perjalanan.
- **Keputusan Evaluasi:** **DITOLAK** (tidak memenuhi kebutuhan *Passenger Travel Purpose*).

---

### Alternatif B — Passenger-Level Column + PHP Backed Enum (`VARCHAR(30) NULL` pada `travel_request_passengers`) **[REKOMENDASI UTAMA]**
- **Konsep:**
  - Menyimpan kolom **`travel_purpose VARCHAR(30) NULL`** (dengan index `idx_trp_travel_purpose`) langsung pada tabel **`travel_request_passengers`** (dan secara kondisional pada `spds` hanya jika user memutuskan SPD ikut menggunakan kategori ini).
  - Memvalidasi dan mengelola daftar nilai resmi melalui **PHP 8.1+ Backed Enum** (`App\Enums\Travel\PassengerTravelPurpose`: `'rota_on'`, `'rota_off'`, `'mobilization'`, `'demobilization'`, `'visit_on'`, `'visit_off'`) alih-alih MySQL `ENUM(...)` maupun tabel master database tersendiri.
  - Menyediakan dropdown cepat *"Terapkan Tujuan ke Semua Peserta"* di UI `create.blade.php` agar HR/GA Site tetap dapat mengisi 10 peserta seragam dalam 1 klik, namun tetap bebas membedakan peserta tertentu pada barisnya masing-masing.
  - Mencatat histori perubahan menggunakan infrastruktur audit existing **`SystemActivityLogger` (`system_activity_logs`)** dengan `old_values` dan `new_values`.
- **Kelebihan:**
  1. **Presisi Granularitas 100%:** Mendukung tujuan berbeda antar-penumpang dalam 1 `TravelRequest` sekaligus menjaga histori berbeda untuk karyawan yang sama pada perjalanan yang berbeda.
  2. **Lintas Database & Tanpa Risiko Lock DDL:** Menggunakan `VARCHAR(30)` + PHP Enum (pola yang sama dengan Phase 6.1 `frequency_type` & `trigger_type`) bekerja identik di MySQL lokal/Production dan SQLite `:memory:` PHPUnit, serta tidak memerlukan `ALTER TABLE MODIFY ENUM` jika kelak kategori ke-7 ditambahkan.
  3. **Zero N+1 Query & Ringan:** Tidak memerlukan `JOIN` ke tabel master baru pada setiap halaman antrean, detail booking, dan Travel Order.
- **Kelemahan:** Daftar kategori dikelola melalui kode aplikasi (PHP Enum), sehingga penambahan kategori baru di masa depan memerlukan deployment kode (bukan tambah baris via UI Admin). Mengingat keenam kategori memiliki semantik bisnis yang spesifik (dan berpotensi memiliki aturan validasi berbeda seperti `One Way` vs `PP`), pengelolaan via PHP Enum justru lebih aman daripada master tabel bebas.
- **Keputusan Evaluasi:** **DIREKOMENDASIKAN SEBAGAI ARSITEKTUR UTAMA.**

---

### Alternatif C — Passenger-Level Foreign Key ke Tabel Master Baru (`travel_purposes`) + Tabel Histori Khusus
- **Konsep:** Membuat tabel master baru `travel_purposes` (`id`, `code`, `name`, `is_active`, dst.), halaman CRUD Admin, FK `travel_purpose_id` pada `travel_request_passengers`, serta tabel `travel_request_passenger_purpose_histories`.
- **Kelebihan:** System Administrator dapat mengubah label atau menonaktifkan opsi kategori dari UI tanpa deployment kode.
- **Kelemahan:**
  1. **Over-engineering bila daftar 6 kategori sudah baku:** Membutuhkan 2 tabel baru, seeder wajib di semua environment/test (berisiko mematahkan puluhan test Travel existing yang tidak menjalankan seeder master baru), serta relasi `eager loading` tambahan di lebih dari 12 controller/view.
  2. Aturan validasi spesifik per kategori (misal jika `MOBILIZATION` wajib `One Way`) tetap membutuhkan logika kode terhadap `code`, sehingga kebebasan tambah baris dari UI tetap terbatas.
- **Keputusan Evaluasi:** **ALTERNATIF CADANGAN** *(hanya dipilih apabila User secara eksplisit menginginkan pengelolaan daftar Travel Purpose secara dinamis oleh Admin melalui UI)*.

---

## 2. Rincian Rekomendasi Arsitektur (9 Aspek Teknis)

Berdasarkan **Alternatif B (Rekomendasi Utama)**, berikut adalah panduan arsitektur untuk tahap desain berikutnya setelah pertanyaan bisnis dikonfirmasi:

1. **Lokasi Penyimpanan Utama:**
   - Tabel `travel_request_passengers`, kolom `travel_purpose VARCHAR(30) NULL` dengan index `idx_trp_travel_purpose`.
   - Nilai kanonik `snake_case`: `rota_on`, `rota_off`, `mobilization`, `demobilization`, `visit_on`, `visit_off` dengan label tampilan resmi `ROTA ON`, `ROTA OFF`, `MOBILIZATION`, `DEMOBILIZATION`, `VISIT ON`, `VISIT OFF`.
   - *Kondisional:* Jika User menetapkan SPD juga memilih Travel Purpose, tambahkan `travel_purpose VARCHAR(30) NULL` pada tabel `spds` yang disalin otomatis oleh `TravelRequestService::syncPassengerFromEmployee()`.
2. **Relasi Data & Konsistensi Multi-Layanan:**
   - Tetap melekat pada `TravelRequestPassenger`.
   - Apabila dalam 1 `TravelRequest` satu peserta yang sama memiliki baris Pesawat dan baris Hotel:
     - Pada jalur SPD (`syncPassengerFromEmployee()`): salin nilai `travel_purpose` yang sama ke `$flightData` dan `$hotelData`, serta **jangan pernah menimpa** `travel_purpose` yang sudah terisi dengan `null` saat `syncPassengersForRequest()` dipanggil ulang di `show()`.
     - Pada UI `create.blade.php`: sediakan helper opsional di bagian atas daftar peserta untuk mengisi cepat tujuan default saat menambah baris peserta baru.
3. **Master Data vs Enum:**
   - Gunakan **PHP Backed Enum** (`App\Enums\Travel\PassengerTravelPurpose`) + kolom DB `VARCHAR(30) NULL` (kecuali User meminta CRUD master data dinamis).
4. **Histori Perubahan:**
   - Gunakan `SystemActivityLogger` (`system_activity_logs` dengan `module = 'Travel'`, `feature = 'Passenger Travel Purpose'`, `old_values`, `new_values`, `user_id`, dan timestamp) setiap kali `travel_purpose` diubah pasca-pembuatan `TravelRequest`.
5. **Aturan Validasi (Menunggu Konfirmasi User):**
   - Server-side validation `Rule::enum(PassengerTravelPurpose::class)` (wajib diisi pada pengajuan *Project Travel Request* baru setelah fitur rilis; opsional/`nullable` pada jalur yang ditentukan User).
   - Validasi silang opsional (misal keterkaitan dengan `ticket_booking_plan = 'one_way'` / `'pp'` atau keterkaitan dengan `employee_id`) **hanya diterapkan setelah dikonfirmasi User**.
6. **Hak Akses Penentuan & Perubahan (Authorization):**
   - Saat pembuatan *Project Travel Request*: `HR/GA Site` (`travel.site-request`) dan `HRD` (`travel.manage`).
   - Koreksi pasca-submit sebelum terkunci: `HRD` (`travel.manage`) — serta pemohon asli (`created_by`) apabila status masih `pending`.
7. **Titik Penguncian Kategori (*Locking Boundary*):**
   - Selaras dengan aturan penguncian `TravelBooking` eksisting: `travel_purpose` **wajib dikunci (read-only)** begitu `TravelRequest` berstatus `completed` / `cancelled`, **atau** penumpang tersebut telah terhubung ke booking yang memiliki **tiket terverifikasi / `TravelOrder` terbit** (`hasVerifiedTicketsOrOrders() === true`).
8. **Isolasi Data Antar-Perjalanan:**
   - Karena `travel_purpose` disimpan pada `travel_request_passengers` (bukan pada tabel `employees`), seorang karyawan dapat tercatat `MOBILIZATION` pada `TR-0001`, `ROTA OFF` pada `TR-0045`, `ROTA ON` pada `TR-0052`, dan `DEMOBILIZATION` pada `TR-0120` dengan histori yang 100% utuh dan tidak saling menimpa.
9. **Dampak Data Lama & Strategi Backward Compatibility:**
   - Kolom dibuat `NULLABLE` tanpa mengubah baris historis secara paksa.
   - Seluruh `TravelRequest` dan `TravelRequestPassenger` lama yang bernilai `travel_purpose = NULL` tetap valid 100%, ditampilkan dengan aman di UI sebagai `-` (atau `Legacy / Belum Diklasifikasi`), dan tidak mematahkan satu pun alur booking, tiket, `TravelOrder`, maupun `TravelRfp` yang sedang berjalan.

---

## 3. Pertanyaan Bisnis Terbuka (Wajib Dikonfirmasi User Sebelum Phase 6.3.2)

Karena tidak ditemukan definisi bisnis formal di kode maupun `PRD.md` untuk keenam kategori (khususnya `VISIT ON` dan `VISIT OFF`), mohon konfirmasi Bapak/Ibu atas **8 keputusan bisnis** berikut sebelum memasuki tahap *Technical Design*:

1. **Definisi Bisnis Resmi 6 Kategori:**
   Mohon konfirmasi arti operasional masing-masing dari:
   - `ROTA ON` dan `ROTA OFF`
   - `MOBILIZATION` dan `DEMOBILIZATION`
   - `VISIT ON` dan `VISIT OFF` *(apakah `VISIT ON` berarti keberangkatan kunjungan singkat ke site/HO dan `VISIT OFF` kepulangan dari kunjungan singkat tersebut, atau memiliki arti lain?)*
2. **Cakupan Sumber Permintaan (`Project Travel` saja vs `Project Travel + SPD`):**
   Apakah ke-6 kategori Travel Purpose ini **hanya berlaku pada `Project Travel Request`**, atau **juga wajib/opsional dipilih saat pembuatan `SPD`** (dan disinkronkan otomatis ke penumpang Travel Request)?
3. **Kelayakan Peserta (`Employee` vs `External Guest / Non-Employee`):**
   Apakah keenam kategori berlaku untuk seluruh penumpang (baik karyawan internal maupun tamu/konsultan/kontraktor non-employee), atau ada kategori tertentu yang hanya boleh dipilih untuk karyawan internal (misal `ROTA ON` / `ROTA OFF`)?
4. **Aturan Rencana Tiket (`One Way` vs `PP`) & Jenis Layanan (`Hotel`):**
   Apakah terdapat aturan validasi khusus antara Travel Purpose dan `ticket_booking_plan`? *(Misalnya: apakah karena adanya pasangan `ON` dan `OFF` terpisah seperti `ROTA ON`/`ROTA OFF` dan `VISIT ON`/`VISIT OFF`, kategori tertentu wajib menggunakan tiket `One Way`, atau tetap bebas memilih `PP` maupun `One Way`? Dan bagaimana perlakuannya untuk baris layanan `Hotel`?)*
5. **Keterkaitan dengan Modul Cuti HR (`LeaveRequest`):**
   Di modul HR ditemukan `leave_type = 'site'` (*Site Leave*) dan `'demobilization'` (*Demobilization Leave*). Apakah Travel Purpose berdiri sendiri sebagai klasifikasi pada modul Travel (tanpa memblokir pengajuan jika belum ada dokumen cuti), atau perlu validasi/referensi ke `LeaveRequest`?
6. **Hak Koreksi & Titik Penguncian (*Locking Rule*):**
   Siapa saja yang berhak mengubah `travel_purpose` setelah `TravelRequest` dikirim (apakah `HRD / HR/GA HO` saja, atau juga `HR/GA Site` saat diminta revisi), dan pada tahap status apa kategori tersebut dikunci permanen (saat `Approved`, saat `Booking Confirmed`, atau saat `Ticket Verified / Travel Order Issued`)?
7. **Kebutuhan Tampilan pada Laporan, Export, Email Vendor & Notifikasi:**
   - Apakah `Travel Purpose` perlu ditampilkan/difilter juga pada halaman **Register Travel Order** (`travel.orders.index`) atau laporan tertentu?
   - Konfirmasi bahwa `Travel Purpose` **hanya untuk internal EIMS** (tidak perlu dicantumkan pada email inquiry/konfirmasi ke vendor `mia@rapidinfrastruktur.com`), serta apakah perlu disertakan dalam ringkasan email notifikasi internal Phase 6.2?
8. **Sifat Daftar Kategori (Tetap via Enum vs Dinamis via Master UI):**
   Apakah daftar 6 kategori ini bersifat baku sesuai kebijakan perusahaan (sehingga cukup dikelola dengan aman melalui kode/Enum), atau ke depannya System Administrator perlu menambah/mengubah daftar kategori sendiri melalui menu Master Data?
