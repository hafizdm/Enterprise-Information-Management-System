# REGRESSION TEST REVIEW — UI/UX UNSLOP HANDOVER

**Tanggal:** 2026-12-03
**Disusun oleh:** Claude Code
**Acuan:** `CLAUDE_CODE_UI_HANDOVER.md` §4.1–§4.2 (full suite: 706 test, 701 lulus, 5 gagal)
**Sifat pemeriksaan:** Read-only. Tidak ada perubahan kode, test, migration, seeder, database, konfigurasi, atau `.env`. Diagnosis tambahan memakai 2 file test sementara di folder scratchpad sesi (di luar repository), yang mewarisi kelas test asli tanpa mengubahnya. Semua run memakai SQLite `:memory:`, `MAIL_MAILER=array`, dan `QUEUE_CONNECTION=sync` (dari `phpunit.xml`), sehingga tidak ada email sungguhan yang terkirim dan tidak ada data development yang tersentuh.

---

## 1. Ringkasan

| # | Test | Kategori | Terkait UI/UX Unslop? | Rekomendasi |
|---|---|---|---|---|
| 1 | `TravelRiiImplementationTest::test_travel_queue_ui_refinement_columns_buttons_and_dynamic_pagination` | **Regresi baru** | **Ya**: `travel/requests/index.blade.php` | Gabungan: kembalikan 2 header kolom di view, perbarui 2 assertion tombol di test |
| 2 | `TravelUiRbacAndDocumentTest::test_travel_queue_table_displays_all_10_columns_with_correct_requestor_and_traveler` | **Regresi baru** | **Ya** | Kembalikan 2 header kolom di view (test tidak perlu diubah) |
| 3 | `TravelUiRbacAndDocumentTest::test_travel_queue_table_renders_12_columns_with_clean_requestor_and_spd_reference` | **Regresi baru** | **Ya** | Sama dengan #2 |
| 4 | `TravelUiRbacAndDocumentTest::test_cancel_booking_button_hidden_and_controller_rejects_cancellation_when_confirmed` | **Kegagalan lama** (test usang terhadap aturan bisnis baru) | **Tidak** | Perbarui/ganti test sesuai aturan pembatalan yang berlaku. Perlu konfirmasi pemilik bisnis. |
| 5 | `ManualBookingCreditLimitGateTest::test_travel_request_behavior_remains_unchanged` | **Kegagalan lama** (payload test usang terhadap validasi baru) | **Tidak** | Tambahkan `travel_purpose` ke payload test |

**Tidak ada masalah lingkungan test.** Kelima kegagalan bersifat deterministik: hasilnya identik di full suite, run terfokus, dan run terisolasi.

**Kesimpulan:** empat halaman UI aman untuk dilanjutkan, **dengan syarat** regresi #1–#3 pada `/travel/requests` diperbaiki lebih dulu. Halaman `/travel/bookings`, `/travel/orders`, dan Notification Settings detail tidak punya kegagalan test sama sekali (§7).

---

## 2. Kegagalan #1–#3: Label `/travel/requests`

### 2.1 Error aktual

| Test | File:baris | Pesan (assertion pertama yang gagal) |
|---|---|---|
| #1 `test_travel_queue_ui_refinement_columns_buttons_and_dynamic_pagination` | `tests/Feature/Travel/TravelRiiImplementationTest.php:1289` | `Failed asserting that '<!DOCTYPE html>…' [UTF-8](length: 74272) contains "+ SPD Request Travel"` |
| #2 `test_travel_queue_table_displays_all_10_columns_with_correct_requestor_and_traveler` | `tests/Feature/Travel/TravelUiRbacAndDocumentTest.php:615` | `… [UTF-8](length: 49317) contains "Project/Departemen"` |
| #3 `test_travel_queue_table_renders_12_columns_with_clean_requestor_and_spd_reference` | `tests/Feature/Travel/TravelUiRbacAndDocumentTest.php:840` | `… [UTF-8](length: 49321) contains "Project/Departemen"` |

### 2.2 Cakupan sebenarnya: 4 label, bukan 2

PHPUnit berhenti pada assertion pertama yang gagal, sehingga pesan error hanya menyebut 1 label per test. Untuk mengetahui cakupan penuhnya, **setiap** `assertSee` / `assertDontSee` di ketiga test dicocokkan dengan HTML aktual yang dirender (diambil dari pesan kegagalan full suite):

| Assertion test | Label UI sekarang (`travel/requests/index.blade.php`) | #1 | #2 | #3 |
|---|---|---|---|---|
| `assertSee('+ SPD Request Travel')` | `<i class="bi bi-plus-lg"></i> <span>SPD Request Travel</span>` | gagal | — | — |
| `assertSee('+ Travel Project')` | `<i class="bi bi-plus-lg"></i> <span>Travel Project</span>` | gagal | — | — |
| `assertSee('Project/Departemen')` | `<th>Project / Dept</th>` (baris 415) | gagal | gagal | gagal |
| `assertSee('Jenis Pengajuan')` | `<th>Sumber</th>` (baris 417) | gagal | gagal | gagal |

**Semua assertion lain di ketiga test sudah lulus terhadap HTML sekarang**, termasuk judul dan deskripsi halaman, `1 SPD Available`, header `No. Permintaan`/`Requestor`/`Penumpang`/`Layanan`/`Status`/`Aksi`, `2 Orang`/`1 Orang`, nama requestor, badge `Proyek`/`SPD`, `Pesawat`, teks pagination `Showing 1–10 of 12 records`, scoping HR/GA Site, dan ketiadaan kolom yang sudah dihapus. Artinya **tidak ada regresi perilaku, data, pagination, filter, atau RBAC**. Yang berubah hanya teks label.

### 2.3 Asal perubahan

- Laporan audit Unslop (`TRAVEL_REQUEST_INDEX_UI_AUDIT.md` §1, §5) mencatat label sebelum implementasi: tombol `+ SPD Request Travel` / `+ Travel Project` dan header `Project/Departemen`, `Jenis Pengajuan`.
- Laporan implementasi (`TRAVEL_REQUEST_INDEX_UI_IMPLEMENTATION.md` §2.1, §2.5) menyatakan label diganti menjadi `Project / Dept` dan `Sumber`, dan karakter `+` diganti ikon `bi-plus-lg`. Tujuannya mengurangi lebar tabel (target 0px overflow) dan mengikuti aturan Unslop "ikon dari satu set, bukan karakter teks".
- Laporan implementasi mencatat test terfokus *PASS*, tetapi run tersebut tidak menyertakan `TravelUiRbacAndDocumentTest.php`, dan kegagalan `TravelRiiImplementationTest` salah dikaitkan dengan halaman lain (`TRAVEL_BOOKINGS_INDEX_UI_IMPLEMENTATION.md` §5).

### 2.4 Penilaian: test diperbarui atau label dikembalikan?

| Label | Pertimbangan | Rekomendasi |
|---|---|---|
| `Jenis Pengajuan` → `Sumber` | Halaman `/travel/bookings` (sudah di-unslop) **masih** memakai header `Jenis Pengajuan` (`travel/bookings/index.blade.php:439`) untuk data yang sama (SPD/Proyek). Penggantian ini menciptakan dua istilah untuk satu konsep antar-halaman. Dokumen fase sebelumnya (`PHASE_6.3.1_EXISTING_SYSTEM_INVESTIGATION.md:120`) juga memakai `Jenis Pengajuan`. | **Kembalikan label di view** menjadi `Jenis Pengajuan` |
| `Project/Departemen` → `Project / Dept` | Singkatan `Dept` adalah keputusan tata letak, bukan istilah bisnis. Istilah lengkap lebih jelas bagi pengguna HR/GA. | **Kembalikan label di view** menjadi `Project/Departemen` |
| `+ SPD Request Travel`, `+ Travel Project` | Teks tombol tetap sama; hanya karakter `+` yang diganti ikon `bi-plus-lg`. Mengembalikan `+` sebagai teks akan menghasilkan ikon + teks plus ganda, atau membatalkan perbaikan ikonografi. Test ini memverifikasi keberadaan tombol, bukan karakter `+`. | **Perbarui test**: `assertSee('SPD Request Travel')` dan `assertSee('Travel Project')`, bila perlu ditambah assertion `bi-plus-lg` |

**Dampak rekomendasi:**
- View: 2 baris teks `<th>` di `travel/requests/index.blade.php` (baris 415 dan 417). Tidak ada perubahan `name`, route, query, atau `@can`.
- Test: 2 baris di `TravelRiiImplementationTest.php` (baris 1289–1290). Test #2 dan #3 tidak perlu diubah.
- Proses bisnis tidak berubah.

**Risiko yang harus diverifikasi saat implementasi:** `Project/Departemen` dan `Jenis Pengajuan` lebih panjang daripada `Project / Dept` dan `Sumber`. Implementasi Unslop mengklaim tabel tanpa overflow pada 1280px (lebar wrapper 905px). Setelah label dikembalikan, perlu render ulang pada 1440 / 1280 / 390. Bila header membungkus, biarkan header wrap 2 baris (bukan memperlebar kolom), lalu jalankan ulang ketiga test.

**Alternatif bila pemilik project lebih memilih label baru:** perbarui ke-4 assertion di kedua file test (6 baris di 3 method). Sebaiknya ubah juga header `/travel/bookings` menjadi `Sumber` agar konsisten antar-halaman. Alternatif ini tidak direkomendasikan karena mengubah istilah yang sudah dipakai di dokumen fase sebelumnya.

---

## 3. Kegagalan #4: `Batalkan Booking` pada Detail Booking

### 3.1 Error aktual

`tests/Feature/Travel/TravelUiRbacAndDocumentTest.php:735`:
`Failed asserting that '<!DOCTYPE html>…' [UTF-8](length: 61017) does not contain "Batalkan Booking".`

### 3.2 Yang diharapkan test vs aturan yang berlaku

Test (ditulis 2026-11-17, docblock "15. Batalkan Booking button is hidden and controller rejects cancellation when status is confirmed") mengharapkan dua hal untuk booking berstatus `confirmed`:
1. Teks `Batalkan Booking` **tidak** tampil.
2. `POST travel.bookings.cancel` ditolak dengan **403**.

Aturan yang berlaku sekarang, `TravelBookingPolicy::cancel()` (`app/Policies/Travel/TravelBookingPolicy.php:92–107`, ditambahkan 2026-11-21 pada fase credit limit; method ini belum ada di commit `HEAD`), **mengizinkan** pembatalan booking `confirmed` yang belum memiliki tiket terverifikasi atau Travel Order, untuk HRD / GA HO / pemegang `travel.final-booking` / `travel.manage`. Aturan ini dicakup oleh `BookingCancellationCreditReleaseTest::test_confirmed_pre_ticketing_booking_can_be_cancelled_successfully` (lulus).

View `travel/bookings/show.blade.php` mengikuti policy tersebut: tombol (baris 82–86) dan modal (baris 1036–1101, judul `Batalkan Booking #…` di baris 1043) dibungkus `@can('cancel', $booking)`.

### 3.3 Bukti diagnostik (fixture yang sama dengan test)

Scratch test `DiagCancelBookingTest extends TravelUiRbacAndDocumentTest`:

```
[CANCEL] booking_status_before=confirmed policy_can_cancel=true occurrences('Batalkan Booking')=2
         trigger_button=true modal=true POST_status=302 booking_status_after=cancelled
```

Artinya, **kedua** harapan test bertentangan dengan aturan sekarang: teks tampil (tombol + judul modal), dan POST berhasil (302, status menjadi `cancelled`), bukan 403.

### 3.4 Klasifikasi

- **Kegagalan lama, bukan regresi baru.** Sudah tercatat di `doc/travel-booking/01-12-2026-phase-6-2/PHASE_6.2.4_TEST_REPORT.md:50–51` dengan diagnosis yang sama.
- **Tidak terkait UI/UX Unslop.** `travel/bookings/show.blade.php` tidak pernah disentuh pekerjaan Unslop (terakhir diubah 09:32 oleh pekerjaan fitur), dan perilakunya ditentukan oleh policy.
- **Bukan masalah lingkungan.**

### 3.5 Rekomendasi

Test ini usang terhadap aturan bisnis yang lebih baru. **Perlu konfirmasi pemilik bisnis** bahwa aturan "booking `confirmed` tanpa tiket terverifikasi/Travel Order boleh dibatalkan" adalah aturan final. Jika ya, ubah test (bukan kode) menjadi:
- Untuk booking `confirmed` **tanpa** tiket terverifikasi: tombol `Batalkan Booking` **tampil** bagi HRD (cakupan pembatalan sudah ada di `BookingCancellationCreditReleaseTest`).
- Untuk booking **dengan** tiket terverifikasi / Travel Order, atau berstatus selain `confirmed`: tombol **tidak tampil** dan POST mengembalikan **403**. Ini mempertahankan tujuan asli test, yaitu kontrol RBAC dan visibilitas.

---

## 4. Kegagalan #5: Validasi Passenger (`travel_purpose`)

### 4.1 Error aktual

`tests/Feature/Travel/ManualBookingCreditLimitGateTest.php:548`: `Failed asserting that null is not null.` Setelah `POST travel.requests.store`, tidak ada Travel Request baru yang terbentuk.

### 4.2 Penyebab

- `TravelRequestController::store()` (mode unified, saat passenger memiliki `service_type`) mewajibkan `passengers.*.travel_purpose` dengan `['required', Rule::enum(PassengerTravelPurpose::class)]` (`app/Http/Controllers/Travel/TravelRequestController.php`, blok `$rules` dalam `store()`). Aturan ini ditambahkan bersama fitur Travel Purpose (migration `2026_12_02_000030_add_travel_purpose_to_travel_request_passengers_table.php`, 2026-12-02).
- Payload test (`ManualBookingCreditLimitGateTest.php:528–544`, file terakhir diubah 2026-11-20) **tidak** menyertakan `travel_purpose`.
- Validasi gagal, controller redirect 302 tanpa menyimpan, sehingga `$newTr` bernilai `null`.

### 4.3 Bukti diagnostik (setUp dan payload identik)

Scratch test `DiagTravelPurposeTest extends ManualBookingCreditLimitGateTest`:

```
[ORIGINAL] status=302 created=0
  errors={"passengers.0.travel_purpose":["The passengers.0.travel_purpose field is required."]}
[WITH travel_purpose=rota_on] status=302 created=1 errors=null new_status=pending
```

Payload yang sama, ditambah satu field `travel_purpose`, langsung menghasilkan Travel Request berstatus `pending`. Ini persis yang diharapkan test. Maksud asli test ("pembuatan Travel Request tidak memeriksa credit limit vendor") **tetap terpenuhi** oleh kode.

### 4.4 Klasifikasi

- **Kegagalan lama, bukan regresi baru.** Sudah didiagnosis dengan kesimpulan sama di `doc/travel-booking/03-12-2026-phase-6-6/PHASE_6.6.3_REGRESSION_FAILURE_REVIEW.md`.
- **Tidak terkait UI/UX Unslop.** Kegagalan terjadi di validasi controller, bukan di view.
- **Bukan masalah lingkungan.**

### 4.5 Rekomendasi

Perbarui payload test dengan menambahkan `'travel_purpose' => 'rota_on'` (atau nilai enum lain yang valid: `rota_off`, `mobilization`, `demobilization`, `visit_on`, `visit_off`) pada `passengers[0]`. **Jangan** melonggarkan validasi controller, karena `travel_purpose` wajib adalah aturan bisnis fitur 6.x. Satu baris, hanya di file test.

---

## 5. Keterkaitan dengan Perubahan UI/UX

| # | File UI Unslop yang terlibat | Hubungan |
|---|---|---|
| 1–3 | `resources/views/travel/requests/index.blade.php` | **Langsung**: hanya teks label (2 header + 2 tombol) |
| 4 | Tidak ada (`travel/bookings/show.blade.php` bukan bagian Unslop) | Tidak ada; perilaku berasal dari `TravelBookingPolicy::cancel()` |
| 5 | Tidak ada | Tidak ada; validasi `TravelRequestController::store()` |

---

## 6. Test yang Dijalankan Ulang

| Run | Perintah | Hasil |
|---|---|---|
| Full suite (baseline) | `php -d memory_limit=2048M vendor/bin/phpunit` | 706 test, **701 lulus, 5 gagal**, 5.348 assertion, ±404 dtk |
| Dua file terkait UI | `vendor/bin/phpunit tests/Feature/Travel/TravelRiiImplementationTest.php tests/Feature/Travel/TravelUiRbacAndDocumentTest.php` | 35 test, 31 lulus, 4 gagal (#1–#4) |
| Lima test gagal, terisolasi | `vendor/bin/phpunit --filter '/(…5 nama method…)$/' TravelRiiImplementationTest.php TravelUiRbacAndDocumentTest.php ManualBookingCreditLimitGateTest.php` | 5 test, 0 lulus, 5 gagal. Pesan dan baris identik dengan full suite (deterministik). |
| Diagnostik #5 (scratchpad) | `DiagTravelPurposeTest` (2 method) | Lulus. Bukti pada §4.3. |
| Diagnostik #4 (scratchpad) | `DiagCancelBookingTest` (1 method) | Lulus. Bukti pada §3.3. |

File diagnostik berada di folder scratchpad sesi Claude Code (di luar repository) dan tidak menjadi bagian dari project.

---

## 7. Kesimpulan: Apakah Empat Halaman UI Aman untuk Dilanjutkan?

| Halaman | Test terkait di full suite | Status |
|---|---|---|
| `/admin/notification-settings/{id}` | `tests/Feature/Notification/*`, `tests/Unit/Notification/*`, `tests/Feature/Admin/*`: semua lulus | **Aman** |
| `/travel/bookings` | `BookingAndTicketTest`, `ManualBookingTest`, `CategoryBookingSeparationTest`, `TravelOrderStage4BIntegrationTest`, dan lainnya: semua lulus | **Aman** |
| `/travel/orders` | `TravelOrderFoundationTest`, `TravelOrderRegisterUiTest`, `TravelOrderRouteDisplayTest`, `TravelOrderStatusConsistencyTest`, `TravelOrderStage4BIntegrationTest`: semua lulus | **Aman** |
| `/travel/requests` | 3 test gagal, hanya karena teks label (§2). Perilaku, data, filter, pagination, dan RBAC terverifikasi lulus oleh assertion lain di test yang sama. | **Aman secara fungsional; perlu perbaikan label/test sebelum dianggap selesai** |

**Pekerjaan UI dapat dilanjutkan.** Urutan yang disarankan sebelum menambah halaman baru:

1. Perbaiki #1–#3 sesuai §2.4 (2 header di view + 2 assertion tombol di test), lalu render ulang `/travel/requests` pada 1440 / 1280 / 390.
2. Putuskan aturan pembatalan booking (#4) dan perbarui test sesuai keputusan (§3.5).
3. Tambahkan `travel_purpose` ke payload test #5 (§4.5).
4. Jalankan full suite. Target: **706 / 706 lulus**, sebagai baseline bersih untuk fase UI berikutnya.

Langkah 2 dan 3 berada di luar scope UI/UX dan sebaiknya dikerjakan atau disetujui oleh pemilik fitur Travel Booking.

---

_Laporan read-only. Tidak ada perubahan kode. Menunggu persetujuan sebelum implementasi._
