# PHASE 6.3.4 — MIGRATION PREFLIGHT REPORT
## Migration Preflight & Local Database Verification

**Waktu Pemeriksaan:** 2026-12-02 16:52:30 WIB (`2026-12-02T09:52:30+00:00`)  
**Migration Diperiksa:** `database/migrations/2026_12_02_000030_add_travel_purpose_to_travel_request_passengers_table.php`  
**Mode:** STRICTLY READ-ONLY (Tanpa eksekusi migration, seeder, maupun perubahan database/kode)

---

## 1. Identifikasi Lingkungan & Driver Database (Tanpa Credential)

| Parameter | Nilai Terbaca |
| :--- | :--- |
| `app.env` | `local` |
| `app.url` | `http://localhost:8000` |
| `database.default` | `mysql` |
| Driver | `mysql` |
| Host | `127.0.0.1` |
| Port | `3306` |
| Nama Database | `eims` |

*(Username dan password tidak dibaca maupun ditampilkan sesuai ketentuan keamanan.)*

---

## 2. Verifikasi Koneksi Lokal

- Koneksi aktif menunjuk ke `127.0.0.1:3306` pada database `eims` dengan `APP_ENV=local` dan `APP_URL=http://localhost:8000`.
- Tidak ada indikasi koneksi ke `eims.rapidinfrastruktur.com` atau host/database Production mana pun.
- **Status:** **AMAN — Terverifikasi terhubung ke database lokal.**

---

## 3. Status Migration (`php artisan migrate:status`)

- Total seluruh migration sebelumnya (`0001_01_01_000001` s.d. `2026_12_01_000029`, Batch 1–34): **`Ran`**.
- Target migration Phase 6.3.3 (`2026_12_02_000030_add_travel_purpose_to_travel_request_passengers_table`): **`Pending`**.

---

## 4. Struktur Tabel `travel_request_passengers` & Pemeriksaan Konflik

- **Keberadaan Tabel:** Tersedia (`Schema::hasTable('travel_request_passengers') === true`).
- **Jumlah Record Baseline:** **14 baris** (read-only count).

### Daftar Kolom Saat Ini (22 kolom)
| Kolom | Tipe | Nullable | Default |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | `NO` | `null` (auto_increment) |
| `travel_request_id` | `bigint unsigned` | `NO` | `null` |
| `spd_id` | `bigint unsigned` | `YES` | `null` |
| `employee_id` | `bigint unsigned` | `YES` | `null` |
| `project_id` | `bigint unsigned` | `YES` | `null` |
| `passenger_name` | `varchar(255)` | `NO` | `null` |
| `id_card_type` | `varchar(20)` | `NO` | `ktp` |
| `id_card_number` | `varchar(50)` | `YES` | `null` |
| `phone_number` | `varchar(50)` | `YES` | `null` |
| `gender` | `enum('male','female')` | `YES` | `null` |
| `specific_needs` | `text` | `YES` | `null` |
| `origin` | `varchar(255)` | `YES` | `null` |
| `destination` | `varchar(255)` | `YES` | `null` |
| `departure_date` | `date` | `YES` | `null` |
| `departure_time_window` | `varchar(100)` | `YES` | `null` |
| `return_date` | `date` | `YES` | `null` |
| `return_time_window` | `varchar(100)` | `YES` | `null` |
| `ticket_booking_plan` | `varchar(20)` | `NO` | `pp` |
| `preferred_airline` | `varchar(100)` | `YES` | `null` |
| `preferred_hotel` | `varchar(100)` | `YES` | `null` |
| `created_at` | `timestamp` | `YES` | `null` |
| `updated_at` | `timestamp` | `YES` | `null` |

### Daftar Index Saat Ini (6 index)
- `primary` (`id`, unique/primary)
- `travel_request_passengers_employee_id_foreign` (`employee_id`)
- `travel_request_passengers_passenger_name_index` (`passenger_name`)
- `travel_request_passengers_project_id_foreign` (`project_id`)
- `travel_request_passengers_spd_id_foreign` (`spd_id`)
- `travel_request_passengers_travel_request_id_foreign` (`travel_request_id`)

### Hasil Pemeriksaan Konflik
- Kolom `travel_purpose`: **Belum ada** (aman ditambahkan; kolom referensi `->after('specific_needs')` tersedia).
- Kolom `return_travel_purpose`: **Belum ada** (aman ditambahkan setelah `travel_purpose`).
- Index `idx_trp_travel_purpose`: **Belum ada** (tidak ada konflik nama index).

---

## 5. Review File Migration (`up()` dan `down()`)

File: `database/migrations/2026_12_02_000030_add_travel_purpose_to_travel_request_passengers_table.php` (42 baris)

1. Hanya memodifikasi tabel `travel_request_passengers` — **Sesuai**.
2. Pada `up()`, hanya menambahkan `travel_purpose` (`string(..., 30)->nullable()->after('specific_needs')`), index `idx_trp_travel_purpose` pada `travel_purpose`, dan `return_travel_purpose` (`string(..., 30)->nullable()->after('travel_purpose')`), lengkap dengan guard `Schema::hasColumn(...)` — **Sesuai**.
3. Kedua kolom bersifat `nullable` — **Sesuai** (aman untuk 14 record baseline yang sudah ada).
4. Index hanya diterapkan pada `travel_purpose` (`idx_trp_travel_purpose`) — **Sesuai**.
5. Pada `down()`, hanya menghapus `return_travel_purpose`, lalu `dropIndex('idx_trp_travel_purpose')` dan `dropColumn('travel_purpose')` dengan guard `Schema::hasColumn(...)` — **Sesuai**.
6. Tidak ada penghapusan atau perubahan data, serta tidak menyentuh tabel lain — **Sesuai**.
7. Kompatibel penuh dengan driver `mysql` lokal (termasuk modifier `->after(...)` dan nama index `idx_trp_travel_purpose` yang di bawah batas 64 karakter MySQL) — **Sesuai**.

---

## 6. Status Git (Sebelum & Sesudah Pemeriksaan)

- **Sebelum pemeriksaan (`git status --short`):** Working tree berisi perubahan kerja lokal Phase 6.3.3 dan fase sebelumnya (file modified `M` serta file untracked `??` termasuk migration `2026_12_02_000030` dan folder `doc/`).
- **Sesudah pemeriksaan (`git status --short`):** Tidak ada file source code, `.env`, maupun `PRD.md` yang berubah; satu-satunya penambahan adalah dokumen laporan preflight ini di `doc/travel-booking/02-12-2026-phase-6-3/PHASE_6.3.4_MIGRATION_PREFLIGHT_REPORT.md`.

---

## 7. Daftar Risiko atau Ketidaksesuaian

- **Tidak ditemukan ketidaksesuaian maupun konflik skema.**
- Catatan minor yang perlu diperhatikan saat eksekusi nanti: terdapat 14 baris existing pada `travel_request_passengers` yang akan otomatis memiliki nilai `NULL` pada `travel_purpose` dan `return_travel_purpose` setelah migrasi dijalankan (sudah ditangani dengan aman oleh tampilan read-only dan helper model).

---

## 8. Kesimpulan

**READY FOR LOCAL MIGRATION**

Menunggu persetujuan pengguna sebelum menjalankan `php artisan migrate` pada database lokal.
