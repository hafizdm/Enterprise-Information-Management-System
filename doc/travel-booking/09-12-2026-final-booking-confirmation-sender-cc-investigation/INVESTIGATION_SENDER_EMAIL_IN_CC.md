# Investigation Report: Duplicate Sender Email in CC — Final Booking Confirmation

**Date:** 2026-12-09
**Scope:** `/travel/bookings/{id}` — Modal *Kirim Final Booking Confirmation ke Vendor*
**Mode:** READ-ONLY Investigation (no code, database, or configuration modified)

---

## 1. Alur Sender dan CC

Komunikasi email keluar ke vendor Travel pada EIMS (Inquiry, Revision, dan Final Booking Confirmation) menggunakan mailbox operasional HR/GA Head Office (`mia@rapidinfrastruktur.com`) melalui Microsoft Graph API:

1. **Sender (`From` / `Sender`):** Diambil melalui `MicrosoftGraphMailService::getHoMailbox()` (`app/Services/Travel/MicrosoftGraphMailService.php:59-72`), yang membaca `config('services.travel.vendor_mailbox')` → `config('services.travel.ho_mailbox')` → fallback konstanta `MicrosoftGraphMailService::HO_OPERATIONAL_MAILBOX` (`'mia@rapidinfrastruktur.com'`).
2. **Tembusan Internal (`CC Otomatis`):** Dikumpulkan oleh `MicrosoftGraphMailService::resolveRequesterCcRecipients(TravelRequest $tr)` (`app/Services/Travel/MicrosoftGraphMailService.php:163-222`).
3. **Tembusan Kategori Vendor (`Category CC`):** Digabung bersama CC internal saat pengiriman aktual melalui `MicrosoftGraphMailService::mergeCategoryCcRecipients()` (`app/Services/Travel/MicrosoftGraphMailService.php:262-296`).

---

## 2. File dan Method Terkait

| Komponen | File | Method / Baris | Peran |
| --- | --- | --- | --- |
| Booking Detail Controller | `app/Http/Controllers/Travel/TravelBookingController.php` | `show()` (L96–128) | Mengambil `$ccRecipients` via `resolveRequesterCcRecipients($booking->travelRequest)` untuk ditampilkan di halaman & modal. |
| Booking Confirmation Action | `app/Http/Controllers/Travel/TravelBookingController.php` | `sendFinalConfirmation()` (L429–452) | Memicu `MicrosoftGraphMailService::sendFinalBookingConfirmation()`. |
| Modal UI Final Confirmation | `resources/views/travel/bookings/show.blade.php` | `#finalConfirmModal` (L989–1034) | Merender daftar `$ccRecipients` pada blok *Penerima Tembusan (CC Otomatis)*. |
| Graph Mail Service (CC Resolver) | `app/Services/Travel/MicrosoftGraphMailService.php` | `resolveRequesterCcRecipients()` (L163–222) | Mengumpulkan email pemohon, creator SPD/TR, traveler, dan `STATIC_CC_MAILBOX`. |
| Graph Mail Service (Deduplication) | `app/Services/Travel/MicrosoftGraphMailService.php` | `mergeCategoryCcRecipients()` (L262–296) | Menggabungkan CC internal + CC kategori vendor sekaligus memfilter `$recipientEmail` dan `$senderEmail`. |
| Graph Mail Service (Sender) | `app/Services/Travel/MicrosoftGraphMailService.php` | `sendFinalBookingConfirmation()` (L702–830+) | Membentuk payload Graph (`from`, `sender`, `toRecipients`, `ccRecipients`) dan mengirim via Draft-to-Send Graph API. |

---

## 3. Sumber Alamat `mia@rapidinfrastruktur.com` Masuk ke CC

`mia@rapidinfrastruktur.com` **tidak** terdaftar sebagai konstanta CC (`STATIC_CC_MAILBOX` hanya berisi `'iwan.krisnawan@rapidinfrastruktur.com'` pada baris 41).

Alamat `mia@rapidinfrastruktur.com` (`Mia Agustina`) masuk ke daftar CC melalui `MicrosoftGraphMailService::resolveRequesterCcRecipients(TravelRequest $tr)` pada salah satu sumber berikut:
1. **Primary Requester (`resolveRequesterMailbox($tr)` — L189–197):** Jika `source_type === 'project'`, mengambil `$tr->creator?->employee?->email ?: $tr->creator?->email`. Jika `source_type === 'spd'`, mengambil `$tr->spd?->employee?->email ?: $tr->spds->first()?->employee?->email ?: $tr->creator?->employee?->email`.
2. **Creator / Employee pada SPD (`$tr->spds` dan `$tr->spd` — L200–209):** Memasukkan `$spd->employee?->email` dan **`$spd->creator?->employee?->email`**.
3. **Passenger (`$tr->passengers` — L212–216):** Memasukkan `$pax->employee->email`.

Ketika user HR/GA HO (**Mia Agustina**, email `mia@rapidinfrastruktur.com`) membuat `TravelRequest` atau `SPD` untuk perjalanan dinas (berperan sebagai `creator` pada `TravelRequest` atau `SPD`), `resolveRequesterCcRecipients()` otomatis memasukkan `mia@rapidinfrastruktur.com` ke array `$recipients` karena method tersebut **tidak mengecualikan** alamat sender (`$this->getHoMailbox()`).

---

## 4. Perbandingan CC pada Modal vs Payload Microsoft Graph

| Aspek | Daftar CC pada Modal (`#finalConfirmModal`) | Payload `ccRecipients` ke Microsoft Graph |
| --- | --- | --- |
| **Method Pembentuk** | `TravelBookingController::show()` langsung memanggil `resolveRequesterCcRecipients($booking->travelRequest)` (L118). | `sendFinalBookingConfirmation()` memanggil `resolveRequesterCcRecipients()` lalu **`mergeCategoryCcRecipients($internalCc, $categoryContact, $recipientEmail, $senderEmail)`** (L737–738). |
| **Filter Pengecualian Sender** | **Tidak ada.** `mia@rapidinfrastruktur.com` tetap muncul di modal jika menjadi `creator` / `employee`. | **Sudah ada.** `mergeCategoryCcRecipients()` menginisialisasi `$seenCc[strtolower(trim($senderEmail))] = true` (L271), sehingga `mia@rapidinfrastruktur.com` **dihapus** sebelum payload dikirim ke Graph. |
| **CC Kategori Vendor** | Tidak ditampilkan (hanya CC internal). | Digabung dari `$categoryContact?->cc_emails` (L282–293). |

**Kesimpulan Perbandingan:**
Daftar CC pada **modal UI berbeda** dengan daftar CC pada **payload Microsoft Graph**. Pada payload Graph aktual, `mia@rapidinfrastruktur.com` sebenarnya sudah terfilter oleh `mergeCategoryCcRecipients()`, namun pada modal UI ia tetap muncul karena `TravelBookingController::show()` membaca hasil mentah `resolveRequesterCcRecipients()`.

---

## 5. Penyebab Utama

1. `MicrosoftGraphMailService::resolveRequesterCcRecipients()` memasukkan email `creator` dari `TravelRequest` / `SPD` (`mia@rapidinfrastruktur.com` milik Mia Agustina) ke daftar CC internal **tanpa mengecualikan alamat mailbox pengirim (`$this->getHoMailbox()`)**.
2. Controller UI (`TravelBookingController::show()`, serta `TravelInquiryController::create()` dan `TravelInquiryController::show()`) menampilkan output mentah `resolveRequesterCcRecipients()` ke view/modal tanpa melalui filter pengecualian sender yang ada di `mergeCategoryCcRecipients()`.

---

## 6. Rekomendasi Perbaikan Paling Minimal dan Aman

Tambahkan pengecualian alamat mailbox sender (`$this->getHoMailbox()`) langsung di dalam `MicrosoftGraphMailService::resolveRequesterCcRecipients()` (`app/Services/Travel/MicrosoftGraphMailService.php`, sekitar baris 174–186):

```php
$senderMailbox = strtolower(trim($this->getHoMailbox()));

$addRecipient = function (?string $rawEmail, ?string $name) use (&$recipients, $senderMailbox): void {
    $email = strtolower(trim((string) $rawEmail));
    if (
        $email !== ''
        && $email !== $senderMailbox
        && filter_var($email, FILTER_VALIDATE_EMAIL)
        && !isset($recipients[$email])
    ) {
        $recipients[$email] = [
            'emailAddress' => [
                'address' => trim((string) $rawEmail),
                'name' => trim((string) $name) ?: 'Employee Pemohon',
            ],
        ];
    }
};
```

**Alasan desain ini minimal & aman:**
- Hanya mengubah 1 blok kecil di `resolveRequesterCcRecipients()` tanpa menyentuh database, migration, `.env`, controller, maupun view Blade.
- Otomatis menyinkronkan tampilan CC di modal Final Booking Confirmation (`/travel/bookings/{id}`), halaman Create Inquiry (`/travel/inquiries/create`), dan modal Revisi Inquiry (`/travel/inquiries/{id}`) agar sama-sama tidak menampilkan `mia@rapidinfrastruktur.com` di CC.
- Tetap mempertahankan `iwan.krisnawan@rapidinfrastruktur.com` (`STATIC_CC_MAILBOX`), email employee pemohon/penumpang lain, serta mempertahankan pengecualian `$senderEmail` di `mergeCategoryCcRecipients()` sebagai *defense-in-depth*.

---

## 7. Dampak Terhadap Fitur Email Lainnya

- **Inquiry (`sendInquiry`), Revision (`sendRevision`), dan Final Booking Confirmation (`sendFinalBookingConfirmation`):** Tetap mengirim menggunakan `mia@rapidinfrastruktur.com` sebagai `From`/`Sender`, tetap menyertakan `STATIC_CC_MAILBOX` (`iwan.krisnawan@rapidinfrastruktur.com`) dan seluruh pemohon/penumpang lain yang valid, serta UI preview CC menjadi akurat.
- **Tombol Submit di `inquiries/create.blade.php`:** Tetap aman karena `STATIC_CC_MAILBOX` selalu ditambahkan di langkah 5 `resolveRequesterCcRecipients()`, sehingga `$ccRecipients` tetap berisi minimal 1 penerima (`iwan.krisnawan@rapidinfrastruktur.com`).
- **Inbound Thread Notification (`sendInboundThreadNotification()`), Thread Matching, Sent Items Reconciliation, dan Internal Notification Engine (`eims-notification@rapidinfrastruktur.com`):** Tidak terdampak sama sekali karena tidak bergantung pada penambahan `mia@rapidinfrastruktur.com` di array CC.
