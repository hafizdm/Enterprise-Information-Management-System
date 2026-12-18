# Implementasi Redesign UI/UX — SPD Detail (`/spds/{id}`)

**Tanggal:** 4 Desember 2026
**Halaman:** `/spds/{id}` (route `spds.show`, view `hr.spds.show`)
**Sampel verifikasi:** `http://127.0.0.1:8099/spds/33` (status Approved)

---

## 1. File yang Berubah

- [`resources/views/hr/spds/show.blade.php`](file:///c:/Users/it/Documents/projects/eims/resources/views/hr/spds/show.blade.php) — satu-satunya file yang diubah. CSS di-scope pada `.spd-detail-shell` lewat `@push('styles')`.
- Tidak ada perubahan pada controller (`HR/SpdController.php`), model, service, policy, route, database, sidebar/navbar.

## 2. Ringkasan Redesign

- **Header:** `h1` `SPD Detail` + pill status berdot 8px (Pending Manager/Pending Cost Control = amber, Approved = hijau, Rejected = merah, lainnya = slate; sumber status tetap `$spd->status`). Tombol `Back` memakai standar tombol quiet EIMS (36px, radius 8px, state hover/active/focus-visible); full-width di mobile. Halaman SPD tidak memiliki nomor SPD pada data yang ditampilkan, sehingga tidak ada nomor yang ditambahkan.
- **Employee & Project Information:** kartu hairline (`1px #e2e8f0`, radius 12px), grid label/nilai 2 kolom (1 kolom di mobile). Label abu-abu 12px, nilai 13.5px; NIK, Cost Center, Created By, dan SPD Limit memakai JetBrains Mono. Ikon dekoratif pada judul kartu dihapus.
- **Travel Information:** ditambahkan strip rute `From → Destination` sebagai fokus utama (vertikal di mobile), diikuti grid meta (Travel Type, Transportation, Date Departure/Return, Duration, Advance Payment, Rencana Pemesanan Tiket). Advance Payment dan Rencana Pemesanan Tiket memakai pill berdot; emoji/badge Bootstrap solid dihilangkan.
- **Financial Information:** nominal bermono `tabular-nums`; kotak Total Balance Received netral dengan angka proporsional (22px) menggantikan `fs-4 fw-bold text-primary`.
- **Purpose & Note:** tinggi kartu sejajar, padding konsisten (sebelumnya ada ruang kosong di atas isi Purpose).
- **Approval & Monitoring:** dua langkah dengan pill status berdot, tanggal bermono, kotak Rejection Reason dengan tone merah tertahan.
- **Request Information:** Created By dan Created At tetap, gaya sama.

## 3. Business Flow yang Dipastikan Tidak Berubah

Semua field, kondisi `@if/@switch`, format angka (`number_format`) dan tanggal (`d M Y`, `d M Y, H:i`), simbol mata uang berdasarkan `travel_type`, logika status (`pending_manager`, `pending_document`, `approved`, `rejected`), logika langkah approval (`manager_approved_at`, `document_approved_at`, alasan penolakan), serta link Back ke `spds.index` dipertahankan identik. Authorization (`spd.view-any`) dan data yang di-load controller tidak disentuh. Tidak ada tombol aksi bisnis di halaman ini sebelum maupun sesudah redesign.

## 4. Screenshot Sebelum dan Sesudah

Sebelum (di `browser_sandbox/screenshots` subagent 499a855c):
`step_155_shot_1_spds33_before_1440_top.png`, `step_155_shot_2_spds33_before_1440_bottom.png`, `step_155_shot_3_spds33_before_1280.png`, `step_157_shot_1..3_spds33_before_390_*.png`

Sesudah:
`step_168_shot_1_spds33_after_1440_top.png`, `step_168_shot_2_spds33_after_1440_bottom.png`, `step_168_shot_3_spds33_after_1280_top.png`, `step_168_shot_4_spds33_after_1280_bottom.png`, `step_170_shot_1..3_spds33_after_390_*.png`

Dari screenshot yang saya lihat langsung sendiri (1440 atas/bawah dan 390 atas), hasilnya sesuai laporan subagent. Screenshot 1280 sesudah, serta 390 tengah dan bawah, hanya saya dasarkan pada laporan subagent.

## 5. Hasil Responsive Check

| Viewport | html vs body width | Overflow | Console error |
|---|---|---|---|
| 1440×900 | 1425 / 1425 | tidak ada | 0 |
| 1280×800 | 1265 / 1265 | tidak ada | 0 |
| 390×844 | 375 / 375 | tidak ada | 0 |

## 6. Hasil Browser Subagent

Sesi login yang ada dipakai, tanpa aksi bisnis. Tombol Back menuju `/spds` dan kembali ke `/spds/33` dengan benar. Semua bagian (Employee, Project, Travel, Financial, Purpose/Note, Approval, Request Information) menampilkan seluruh field tanpa terpotong.

## 7. Regression Test dan Hasilnya

Tidak ditemukan test yang me-render `spds.show` / `hr.spds.show`. Pengecekan sintaks Blade: `php -l` tanpa error (catatan: ini hanya cek sintaks PHP, bukan render).

Test terdekat yang menyentuh route `spds.*` dijalankan:
`php -d memory_limit=1024M vendor/bin/phpunit tests/Feature/Travel/PassengerTravelPurposeTest.php tests/Feature/Travel/TravelRiiImplementationTest.php`

**Hasil: 24 test, 22 lulus, 2 GAGAL.**
- `TravelRiiImplementationTest::test_travel_queue_ui_refinement_columns_buttons_and_dynamic_pagination`
- `TravelRiiImplementationTest::test_project_travel_request_supports_per_passenger_routes_schedules_and_mixed_plans` — gagal pada assertion teks `1. Data Proyek & Kebutuhan Layanan`.

Kedua kegagalan bukan berasal dari SPD Detail. Setidaknya yang kedua sangat mungkin disebabkan redesign halaman Project Travel Request Create sebelumnya (teks judul kartu diubah menjadi `Data Proyek & Kebutuhan Layanan` dengan penomoran `01`). Penyebab kegagalan pertama belum saya selidiki lebih lanjut.

## 8. Temuan yang Membutuhkan Persetujuan

1. Dua test di `TravelRiiImplementationTest` (di atas) gagal; kemungkinan assertion lama yang mengharapkan teks UI sebelum redesign Create/Queue. Perlu keputusan: perbarui assertion test atau sesuaikan teks view. Tidak saya ubah karena di luar lingkup SPD Detail.
2. Halaman SPD Detail tidak menampilkan nomor SPD; jika diinginkan, perlu konfirmasi field mana yang menjadi nomor SPD.
