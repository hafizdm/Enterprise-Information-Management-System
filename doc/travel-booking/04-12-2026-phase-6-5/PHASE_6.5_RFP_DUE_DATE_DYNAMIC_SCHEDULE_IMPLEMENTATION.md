# PHASE 6.5 — IMPLEMENTATION REPORT: RFP DUE DATE REMINDER DYNAMIC SCHEDULE

**Tanggal:** 4 Desember 2026  
**Target Fitur:** Dynamic Schedule (`Daily`, `Weekly`, `Monthly`) untuk `finance.rfp_due_date_reminder.email` melalui `/admin/notification-settings/{id}`

---

## 1. File yang Diubah

1. `app/Services/Notification/NotificationTypeRegistry.php`
   - Mengaktifkan `allowed_frequencies` untuk `finance.rfp_due_date_reminder.email`: `daily`, `weekly`, `monthly`.
   - Menyesuaikan `name`, `description`, `default_template` (`subject`, `intro`), serta `allowed_placeholders` (`reminder_title`, `period_label`) agar selaras untuk Daily, Weekly, dan Monthly RFP Payment Reminder.
2. `routes/console.php`
   - Mengubah jadwal `travel:dispatch-rfp-due-date-reminders` dari `->dailyAt('08:00')->timezone('Asia/Jakarta')` menjadi `->everyMinute()->withoutOverlapping()->runInBackground()` (tanpa mengubah scheduler notifikasi lainnya).
3. `app/Services/Notification/RfpDueDateReminderService.php`
   - Memperbarui `collectDigestData()` untuk mendukung parameter `$frequencyType` (`daily`, `weekly`, `monthly`) dengan zona waktu `Asia/Jakarta` dan klasifikasi `if / elseif` yang *mutually exclusive*:
     - **Daily:** `Overdue` (`< today`), `Due Today` (`== today`), `Upcoming` (`today+1 .. today+N`).
     - **Weekly:** `Overdue` (`< today`), `Due This Week` (`today .. endOfWeek(Minggu)`).
     - **Monthly:** `Overdue` (`< today`), `Due This Month` (`today .. endOfMonth`).
   - Memperbarui `buildTemplateData()` dan `buildCoreBodyHtml()` agar judul, ringkasan, dan tabel email menyesuaikan frekuensi (`Daily / Weekly / Monthly RFP Payment Reminder`).
   - Menambahkan `buildPeriodDeliveryKey()` dan `hasActiveDeliveryInPeriod()` untuk idempotency berbasis periode (`daily:{Y-m-d}`, `weekly:{o-W}`, `monthly:{Y-m}`) serta proteksi duplikasi lintas perubahan frekuensi di tengah periode menggunakan transaksi DB + `lockForUpdate()`.
4. `tests/Feature/Notification/RfpDueDateReminderTest.php`
   - Memperbarui assertion registry & period key dan menambahkan skenario test lengkap untuk Daily, Weekly, Monthly, Next Run WIB, monthly boundary (29–31 pada bulan pendek), `everyMinute()` safety, concurrent execution, perubahan frekuensi di tengah periode, serta `send_when_empty = false`.

---

## 2. Mekanisme Idempotency & Monthly Boundary

### Idempotency Berbasis Periode
`RfpDueDateReminderService::buildPeriodDeliveryKey()` membentuk `delivery_request_key` berbasis periode kalender `Asia/Jakarta`:
- **Daily:** `sched:finance:rfp_due_date_reminder:email:daily:{Y-m-d}`
- **Weekly:** `sched:finance:rfp_due_date_reminder:email:weekly:{o-W}` (ISO-8601 Senin–Minggu)
- **Monthly:** `sched:finance:rfp_due_date_reminder:email:monthly:{Y-m}`

Selain *unique constraint* pada `notification_delivery_logs.delivery_request_key`, `dispatchScheduledSlot()` mengunci baris `NotificationSchedule` dengan `lockForUpdate()` dan menjalankan `hasActiveDeliveryInPeriod()` untuk memeriksa apakah sudah ada pengiriman aktif (`queued`, `processing`, `accepted_by_graph`) yang periodenya bertumpukan dengan periode target. Dengan demikian:
- Eksekusi `everyMinute()` tidak mengirim email berulang.
- Eksekusi konkuren pada slot yang sama terkunci aman (`locked_out`).
- Perubahan frekuensi di tengah periode (mis. Daily → Weekly pada hari yang sama) tidak mengirim email ganda.

### Monthly Schedule Boundary (Tanggal 29–31)
`NotificationScheduleCalculator::buildMonthlyCandidate()` sudah melakukan *short-month clamping* (`min($dayOfMonth, $firstOfMonth->daysInMonth)`), sehingga tanggal 31 otomatis dijalankan pada hari terakhir bulan berjalan (28/29 Februari, 30 April, dll.) tanpa perlu mengubah calculator global.

---

## 3. Contoh Next Run (Asia/Jakarta)

Misalkan waktu referensi **Jumat, 4 Desember 2026 pukul 09:00 WIB**:
- **Daily** (setiap hari pukul `10:00 WIB`): `2026-12-04 10:00:00 WIB`
- **Weekly** (setiap Senin pukul `10:00 WIB`): `2026-12-07 10:00:00 WIB`
- **Monthly** (setiap tanggal 1 pukul `10:00 WIB`): `2027-01-01 10:00:00 WIB`
- **Monthly tanggal 31 pada bulan pendek** (referensi 1 Feb 2026 `09:00 WIB`): `2026-02-28 10:00:00 WIB`

---

## 4. Konfirmasi Batasan & Status Notifikasi

- Tidak ada perubahan pada Notification Engine global, penerima email, perhitungan Outstanding RFP, proses pembayaran RFP, Credit Limit Warning Phase 6.6, maupun `.env`.
- Tidak ada migration atau seeder baru.
- `default_active` untuk `finance.rfp_due_date_reminder.email` tetap `false`; status aktivasi notifikasi di database tidak diubah secara otomatis.
