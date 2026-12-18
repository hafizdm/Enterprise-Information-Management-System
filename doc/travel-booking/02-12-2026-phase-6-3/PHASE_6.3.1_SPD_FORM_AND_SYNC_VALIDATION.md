# PHASE 6.3.1 — SPD FORM, PROJECT TRAVEL FORM & SYNC VALIDATION
## Validasi Teknis Mendalam Alur Pengajuan, Sinkronisasi & Merge SPD — Passenger Travel Purpose

**Project:** EIMS – PT Rapid Infrastruktur Indonesia  
**Phase:** 6.3.1 (Technical Flow Validation — Read-Only)  
**Tanggal:** `2026-12-02` (`02-12-2026`)  
**Mode:** **STRICTLY READ-ONLY** *(0 perubahan source code, view, route, maupun database)*

---

## 1. Hasil Investigasi Form SPD Aktual (`/spds/create`)

### 1.1 Route, Controller, Middleware & View
- **Route Definisi** ([routes/web.php](file:///c:/Users/it/Documents/projects/eims/routes/web.php#L226-L246)):
  - `GET /spds/create` (`spds.create`) → `SpdController@create` (middleware `auth`, permission `spd.create`).
  - `POST /spds` (`spds.store`) → `SpdController@store` (middleware `auth`, permission `spd.create`).
- **View Form:** [resources/views/hr/spds/create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/spds/create.blade.php).
- **View Detail & PDF:** [resources/views/hr/spds/show.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/spds/show.blade.php) & `resources/views/hr/spds/pdf.blade.php`.

### 1.2 Struktur Field & Identitas Employee pada Form SPD
Form terdiri dari **5 Card** berurutan:
1. **Card 1 — `Employee Information`** ([create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/spds/create.blade.php#L47-L148)):
   - `employee_id` (`required|exists:employees,id`): Dipilih dari daftar `Employee` (`employees` table).
   - Field tampilan otomatis (*readonly*): `manager_display` (`employee->manager->full_name`), `spd_limit_display` (`employee->spd_limit`), `cost_level_display` (`employee->costLevel->name`).
   - **Relasi SPD dengan Employee:** `spds.employee_id` (`NOT NULL`, `restrictOnDelete` → `employees.id`), ditambah `manager_id` dan `approval_document_id` (Cost Control proyek) serta `created_by` (`users.id`).
2. **Card 2 — `Project Information`** ([create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/spds/create.blade.php#L152-L236)):
   - `project_id` (`required|exists:projects,id`), ditambah tampilan `cost_center_display` dan `cost_control_display`.
3. **Card 3 — `Travel Information`** ([create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/spds/create.blade.php#L240-L516)):
   - Baris 1: `travel_type` (`domestic`/`international`, `col-md-4`), `transportation` (`car`/`plane`/`ship`/`other`, `col-md-4`), `advance_payment` (`1`/`0`, `col-md-4`).
   - Baris 2: `from` (`col-md-6`), `destination` (`col-md-6`).
   - Baris 3: `date_departure` (`col-md-6`), `date_return` (`col-md-6`).
   - Baris 4: `total_days_display` (`col-md-4`), `preferred_airline` (`col-md-4`), `preferred_hotel` (`col-md-4`).
   - Baris 5: `ticket_booking_plan` (`pp`/`one_way`, `col-md-6`). **Saat ini sisi kanan (`col-md-6`) pada baris ini kosong.**
4. **Card 4 — `Cost & Allowance`** ([create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/spds/create.blade.php#L520-L657)):
   - `meals_per_day_display`, `allowance_per_day_display`, `local_transport`, `contingencies`, `total_meals_display`, `total_allowance_display`, `balance_received_display`.
5. **Card 5 — `Purpose & Note`** ([create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/spds/create.blade.php#L661-L712)):
   - `purpose` (`TEXT NOT NULL`, narasi bebas alasan perjalanan dinas), `note` (`TEXT NULL`).

### 1.3 Validasi, Penyimpanan & Approval SPD
- Pada `SpdController::store()` ([SpdController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdController.php#L83-L443)), sistem memvalidasi seluruh input, mengunci baris `Employee` dengan `lockForUpdate()`, memeriksa `spd_limit > 0`, `manager`, `costLevel`, dan `approvalEmployee` proyek, menghitung `total_days` dan `balance_received`, men-generate `spd_number` (`RII/HC-SPD/MM/YYYY/NNN`), menyimpan `Spd` dengan `status = 'pending_manager'`, dan mengurangi `employee->spd_limit` sebanyak `1`.
- **Approval 2 Tahap** ([SpdApprovalController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/HR/SpdApprovalController.php#L189-L336)):
  - Tahap 1 (`pending_manager` → `pending_document`): Manager (`manager_id`).
  - Tahap 2 (`pending_document` → `approved`): Cost Control (`approval_document_id`).
- **Titik Penambahan `Travel Purpose` pada Form SPD:**
  - Lokasi paling tepat adalah di **Card 3 (`Travel Information`)**, tepat di sebelah **`ticket_booking_plan`** (`col-md-6` + `col-md-6` pada baris ke-5), dengan `<select name="travel_purpose" id="travel_purpose" required>` dan opsi kosong `-- Select Travel Purpose --` (wajib dipilih manual oleh pemohon, **tanpa** auto-select `VISIT`).
  - Kolom narasi `purpose` pada Card 5 tetap dipertahankan utuh sebagai penjelasan detail kegiatan dinas.

---

## 2. Hasil Investigasi Form Project Travel Request Aktual (`/travel/requests/create`)

### 2.1 Struktur Form Aktual
- **Route:** `GET /travel/requests/create` → `TravelRequestController@create`, `POST /travel/requests` → `TravelRequestController@store`.
- **View:** [resources/views/travel/requests/create.blade.php](file:///c:/Users/it/Documents/projects/eims/resources/views/travel/requests/create.blade.php).
- **Card 1 — `1. Data Proyek & Kebutuhan Layanan`** (L34–72): `project_id`, `travel_category` (`Domestik`/`Internasional`), `preferred_airline`, `preferred_hotel`, `notes`. *(Sesuai Keputusan User B, tidak ada pilihan Travel Purpose di Card 1).*
- **Card 2 — `2. Daftar Penumpang (Multi-Passenger — Pengisian Manual)`** (L75–292):
  - Penambahan peserta dilakukan secara dinamis via tombol `#addPassengerBtn` yang meng-klon elemen `.passenger-item` dan me-reindex `passengers[idx][...]`.
  - Setiap `.passenger-item` memiliki:
    1. **Blok `Identitas Peserta`** (L103–140):
       - `passengers[i][passenger_name]` (`col-md-6`, required)
       - `passengers[i][id_card_type]` (`col-md-3`, `ktp`/`passport`, required)
       - `passengers[i][id_card_number]` (`col-md-3`)
       - `passengers[i][gender]` (`col-md-3`)
       - `passengers[i][phone_number]` (`col-md-3`)
       - `passengers[i][specific_needs]` (`col-md-6`)
    2. **Blok `Jenis Layanan untuk Baris Ini`** (L143–162): `passengers[i][service_type]` (`flight`, `hotel`, `train`, `bus`, `car_rental`, `ferry`, `other`).
    3. **Blok Dinamis Rute & Jadwal** (L165–288):
       - `service-section-flight`: `origin`, `destination`, `ticket_booking_plan` (`pp`/`one_way`), `departure_date`, `departure_time_window`, `return_date`, `return_time_window`.
       - `service-section-hotel`: `hotel_city`, `hotel_check_in`, `hotel_check_out`, `hotel_rooms`.
       - `service-section-ground` & `service-section-other`.

### 2.2 Cara Penambahan Beberapa Layanan untuk Orang yang Sama & Pembedaannya
- Pada UI saat ini, bila 1 orang membutuhkan **Tiket Pesawat** dan **Hotel**, `HRD Site` menekan `+ Tambah Peserta` untuk membuat 2 kartu `.passenger-item` terpisah dengan nama & identitas yang sama: satu memilih `service_type = flight` dan satu memilih `service_type = hotel`.
- Pada `TravelRequestService::createProjectTravelRequest()` ([TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php#L287-L599)), sistem membedakannya pada tabel `travel_request_passengers` melalui kolom `ticket_booking_plan`:
  - Baris **Hotel** selalu disimpan dengan `ticket_booking_plan = 'hotel'`, `origin = null`, `destination = hotel_city`, `return_time_window = (string) $rooms`.
  - Baris **Pesawat / Transportasi** disimpan dengan `ticket_booking_plan = 'pp'` atau `'one_way'` (atau `'car_rental'` / `'other'`).

### 2.3 Lokasi Field `Travel Purpose` pada Form Project Travel
- Ditempatkan di dalam **setiap kartu `.passenger-item`**, pada akhir blok **`Identitas Peserta`** (mengubah `specific_needs` atau menaruh `travel_purpose` sebagai dropdown `col-md-4` / `col-md-6` di dalam `row g-2` Identitas Peserta dengan label `Tujuan Perjalanan (Travel Purpose) *` dan opsi awal kosong `-- Pilih Travel Purpose --`, `required`).
- **Perhatian JavaScript Clone (`addBtn` L581–591):** Pastikan `<option value="">-- Pilih Travel Purpose --</option>` berada pada indeks `0`, sehingga saat tombol `+ Tambah Peserta` diklik (`sel.selectedIndex = 0`), baris peserta baru selalu kembali ke placeholder kosong dan wajib dipilih manual oleh HRD Site.

---

## 3. Audit Mendalam Sinkronisasi & Merge SPD (8 Pertanyaan Faktual)

Hasil pemeriksaan baris per baris pada [SpdObserver.php](file:///c:/Users/it/Documents/projects/eims/app/Observers/SpdObserver.php), [SyncApprovedSpdToTravelJob.php](file:///c:/Users/it/Documents/projects/eims/app/Jobs/Travel/SyncApprovedSpdToTravelJob.php), [TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php), dan [TravelRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelRequestController.php):

### 1) Bagaimana satu SPD menghasilkan Passenger pada Travel Request?
- Ketika `Spd->status` berubah menjadi `'approved'`, `SpdObserver` memanggil `SyncApprovedSpdToTravelJob::dispatch($spd->id)` di dalam `DB::afterCommit()`.
- Job memanggil `TravelRequestService::syncFromApprovedSpd($spd)` yang membuat 1 header `TravelRequest` (`source_type = 'spd'`, `spd_id = $spd->id`, `is_auto_synced = true`), mengisi pivot `travel_request_spds`, lalu memanggil `syncPassengerFromEmployee($travelRequest, $spd)` ([TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php#L646-L779)) untuk membentuk baris `travel_request_passengers`.

### 2) Bagaimana beberapa SPD digabung menjadi satu Travel Request?
- Dilakukan oleh HR/GA HO via `TravelRequestController::mergeSpds()` → `TravelRequestService::mergeApprovedSpds($spdIds, $userId, $notes)` ([TravelRequestService.php](file:///c:/Users/it/Documents/projects/eims/app/Services/Travel/TravelRequestService.php#L97-L252)).
- Sistem mengunci dan menghapus *wrapper auto-sync* tunggal yang masih `pending` dan belum tersentuh inquiry/booking, membuat 1 `TravelRequest` baru (`source_type = 'spd'`, `spd_id = $firstSpd->id`, `is_auto_synced = false`), menyinkronkan seluruh `$spdIds` ke pivot **`travel_request_spds`**, lalu menjalankan loop `foreach ($spds as $spd) { $this->syncPassengerFromEmployee($mergedRequest, $spd); }`.

### 3) Bagaimana sistem membedakan Passenger dari SPD yang berbeda?
- **Berdasarkan kode & skema aktual:** Setiap baris `travel_request_passengers` yang berasal dari SPD menyimpan kolom **`spd_id`** (`nullable FK -> spds.id`, ditambahkan pada migrasi `000013`) bersama `employee_id`.
- Pada `syncPassengerFromEmployee()` (baris 690–698 & 739–747), sistem mencocokkan baris dengan kondisi:
  `where('spd_id', $spd->id)` *(atau fallback legacy `whereNull('spd_id')->where('employee_id', $spd->employee_id)`).*
- Jadi dalam 1 `TravelRequest` gabungan 3 SPD, masing-masing penumpang tetap terikat ke `spd_id` asalnya sendiri-sendiri.

### 4) Bagaimana beberapa baris layanan untuk satu Passenger direpresentasikan?
- `syncPassengerFromEmployee()` memisahkan **Flight Passenger** (`ticket_booking_plan != 'hotel'`) dan **Hotel Guest** (`ticket_booking_plan = 'hotel'`) apabila satu SPD memiliki pesawat sekaligus `preferred_hotel` (baris 676–776). Keduanya merupakan 2 record terpisah di `travel_request_passengers` yang sama-sama membawa `spd_id = $spd->id` dan `employee_id = $spd->employee_id`.

### 5) Apakah proses sinkronisasi dapat menimpa nilai Travel Purpose?
- **YA — RISIKO NYATA JIKA TIDAK DIPROTEKSI.**
- Pada [TravelRequestController.php](file:///c:/Users/it/Documents/projects/eims/app/Http/Controllers/Travel/TravelRequestController.php#L420-L422), method `show()` mengeksekusi:
  ```php
  if ($travelRequest->source_type === 'spd') {
      app(TravelRequestService::class)->syncPassengersForRequest($travelRequest);
  }
  ```
- `syncPassengersForRequest()` memanggil `syncPassengerFromEmployee()` untuk setiap SPD, yang melakukan **`$flightPassenger->update($flightData)`** dan **`$hotelGuest->update($hotelData)`** setiap kali halaman detail dibuka!
- Jika `$flightData` / `$hotelData` memasukkan `'travel_purpose' => $spd->travel_purpose` tanpa pengecekan, maka **setiap kali HRD HO membuka halaman detail setelah mengoreksi `Travel Purpose`, koreksi HRD HO akan langsung tertimpa kembali oleh nilai dari SPD!**

### 6) Bagaimana sistem mempertahankan koreksi HRD HO?
- Dengan mengikuti dan memperkuat pola proteksi yang **sudah terbukti** digunakan pada `id_card_number` di `syncPassengerFromEmployee()` (baris 701–709 & 750–758):
  - **Saat baris passenger baru dibuat (`create`):** `travel_purpose` diisi dari `$spd->travel_purpose`.
  - **Saat baris passenger sudah ada (`update`):** apabila `travel_purpose` pada `TravelRequestPassenger` sudah terisi (tidak `null`/kosong) **atau** memiliki penanda/sumber koreksi HRD HO, maka `unset($flightData['travel_purpose'])` dan `unset($hotelData['travel_purpose'])` agar sinkronisasi ulang tidak pernah menimpa nilai pada `TravelRequestPassenger`.
  - Nilai asli pada tabel `spds.travel_purpose` tetap utuh dan tidak ikut berubah saat HRD HO mengoreksi `travel_request_passengers.travel_purpose`, sehingga jejak asal SPD tetap terjaga.

### 7) Bagaimana menangani sinkronisasi ulang dan retry?
- `syncFromApprovedSpd()` sudah memiliki 2 lapis idempotency (`$existing` di baris 24–34, dan `$locked` dengan `lockForUpdate()` di baris 38–48), serta `SyncApprovedSpdToTravelJob` melakukan retry hingga 3 kali.
- Apabila kedua cabang `$existing` dan `$locked` memanggil `syncPassengerFromEmployee()`, aturan anti-overwrite pada poin 6 di atas menjamin:
  - Retry job atau `travel:reconcile-spd-requests` tidak akan membuat passenger ganda dan tidak akan menimpa koreksi HRD HO.
  - Notifikasi Phase 6.2 (`travel.spd_synced_to_travel`) tetap hanya terpicu saat `$wasCreated === true`.

### 8) Apa konsekuensi jika satu SPD memiliki Travel Purpose berbeda dari SPD lain dalam satu Travel Request?
- Karena `travel_purpose` disimpan di level **`travel_request_passengers`** (bukan di header `travel_requests`), penggabungan SPD A (`ROTA ON`) dan SPD B (`VISIT ON`) ke dalam 1 `TravelRequest` berjalan **100% alami tanpa konflik**:
  - Penumpang dari SPD A menyimpan `spd_id = A` dan `travel_purpose = 'rota_on'`.
  - Penumpang dari SPD B menyimpan `spd_id = B` dan `travel_purpose = 'visit_on'`.
  - Tidak ada data yang tertimpa atau dipaksa seragam.

---

## 4. Analisis Aturan Konsistensi Multi-Layanan & Identifikasi Asal Nilai

### 4.1 Konsistensi Ketika Satu Orang Memiliki >1 Baris Layanan (Misal Pesawat + Hotel)
1. **Pada Jalur SPD:** `syncPassengerFromEmployee()` membuat baris Pesawat (`$flightData`) dan baris Hotel (`$hotelData`) dari objek `$spd` yang sama, sehingga keduanya otomatis menerima `travel_purpose` identik dari `$spd->travel_purpose`. Apabila HRD HO mengoreksi `travel_purpose` untuk seorang penumpang SPD (berdasarkan `spd_id` atau `passenger_id`), endpoint koreksi HRD HO sebaiknya menyinkronkan pembaruan ke seluruh baris layanan yang berpasangan (`spd_id` yang sama pada request tersebut) atau mengizinkan penyesuaian per baris dengan peringatan visual bila berbeda.
2. **Pada Jalur Project Travel:** Karena form `create.blade.php` menggunakan input per baris layanan, satu orang yang diinput 2 kali (baris Flight & baris Hotel) idealnya memiliki `travel_purpose` yang sama. UI `create.blade.php` tetap mengizinkan pilihan per baris, namun pada halaman detail `show.blade.php` koreksi HRD HO berlaku langsung pada baris `TravelRequestPassenger` yang dituju (dengan opsi menerapkan ke seluruh baris milik nama/employee yang sama dalam 1 `TravelRequest` bila relevan).

### 4.2 Membedakan 4 Status Asal Nilai `Travel Purpose`
Prompt menuntut kejelasan bagaimana sistem membedakan:
1. **Nilai belum ditentukan**
2. **Nilai asli dari SPD**
3. **Nilai yang dipilih HRD Site pada Project Travel**
4. **Nilai yang dikoreksi HRD HO**

**Analisis Pembuktian Kebutuhan Teknis:**
- Jika hanya mengandalkan 1 kolom `travel_purpose` pada `travel_request_passengers` + `SystemActivityLog`:
  - `travel_purpose === null` → **Belum ditentukan**.
  - `travelRequest->source_type === 'project'` (dan belum ada log koreksi) → **Dipilih HRD Site**.
  - `travelRequest->source_type === 'spd'` → **Dari SPD**, namun jika `spds.travel_purpose` bernilai `null` pada data lama lalu diisi oleh HRD HO, atau dikoreksi dengan nilai tertentu, membedakan "dari SPD" vs "dikoreksi HRD HO" membutuhkan pengecekan silang ke `$passenger->spd?->travel_purpose` atau query ke `system_activity_logs` (kurang efisien untuk tampilan tabel daftar).
- **Solusi Teknis Paling Bersih & Minimalis:**
  Tambahkan hanya **1 kolom metadata ringan nullable** pada `travel_request_passengers`, atau gunakan pasangan status yang eksplisit:
  - `travel_purpose VARCHAR(30) NULL` — nilai efektif saat ini (`rota_on`, `rota_off`, `mobilization`, `demobilization`, `visit_on`, `visit_off`, atau `NULL`).
  - `travel_purpose_source VARCHAR(30) NULL` — penanda asal nilai kanonik:
    - `NULL` (ketika `travel_purpose` masih `NULL`) → **Belum ditentukan**
    - `'spd'` → **Nilai asli dari SPD** (diisi saat `syncPassengerFromEmployee()`)
    - `'project_request'` → **Nilai yang dipilih pemohon/HRD Site saat pengajuan Project Travel** (diisi saat `createProjectTravelRequest()`)
    - `'hrd_ho_correction'` → **Nilai yang dikoreksi oleh HRD HO** (diisi saat HRD HO melakukan koreksi sebelum tiket diverifikasi; plus audit lengkap `old_values`/`new_values`/`actor_id` di `system_activity_logs`).
- **Keuntungan Mekanisme `travel_purpose_source`:**
  1. `syncPassengerFromEmployee()` memiliki guard yang 100% deterministik: apabila `$existingPassenger->travel_purpose_source === 'hrd_ho_correction'` (atau `!empty($existingPassenger->travel_purpose)`), sinkronisasi SPD **tidak akan pernah menimpa** koreksi HRD HO.
  2. Di UI `travel/requests/show.blade.php`, HRD HO dan auditor langsung melihat badge informatif (*"Dari SPD"*, *"Input Project"*, *"Dikoreksi HRD HO"*, atau *"Belum Ditentukan"*) **tanpa query tambahan** ke `system_activity_logs`.
  3. Tetap menjaga `spds.travel_purpose` utuh sebagai rekam jejak dokumen asli SPD.
