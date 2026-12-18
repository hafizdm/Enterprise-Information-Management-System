# Product Requirements Document (PRD)

## Travel Booking System — EIMS

**Organisasi:** Rapid Infrastruktur Indonesia (RII)  
**Versi:** 1.2  
**Tanggal:** 19 November 2026  
**Status:** Draft v1.2 untuk review bisnis — memuat keputusan Finance Stage 5 yang telah disepakati dan mempertahankan hal-hal yang belum final sebagai pending business decisions.

---

### Riwayat Perubahan Dokumen (Document Change History)

| Versi | Tanggal | Bagian / Seksi | Penulis / Sumber | Ringkasan Perubahan |
| :--- | :--- | :--- | :--- | :--- |
| **v1.0** | 16 Nov 2026 | Seluruh Dokumen | Tim Produk & Bisnis RII | Rilis baseline kebutuhan bisnis awal Travel Booking EIMS. |
| **v1.1** | 17 Nov 2026 | Seksi 1–4, 11, 13–19, 21–23 | Tim Produk & Bisnis RII | **Penambahan Kebutuhan Bisnis & Penyesuaian Roadmap:**<br>1. Penambahan dokumentasi dua metode pemesanan: **Vendor Email** dan **Manual Booking** (Seksi 11).<br>2. Penegasan aturan baku Travel Order 1:1, syarat verifikasi tiket, idempotensi, dan sequence safety (Seksi 13).<br>3. Penambahan spesifikasi **Vendor Credit Limit** & skema pembayaran Credit vs Direct (Seksi 15).<br>4. Penambahan spesifikasi **Travel Budget Allocation** per vendor (Seksi 16).<br>5. Penambahan spesifikasi **Payment Management** oleh Finance & transaksi multi-payment (Seksi 17).<br>6. Penambahan spesifikasi **Finance Dashboard** & 10 metrik utama pemantauan (Seksi 18).<br>7. Penyelarasan Roadmap Implementasi 6 Tahap (Tahap 4 sebagai fokus aktif; Tahap 5 dicatat sebagai pengembangan yang ditunda) (Seksi 22).<br>8. Dokumentasi **Pending Business Decisions** yang belum final (Seksi 23).<br>*Catatan: Perubahan versi 1.1 ini murni merupakan penambahan kebutuhan bisnis dan penyesuaian roadmap perencanaan, bukan perubahan implementasi yang sedang berjalan.* |
| **v1.2** | 19 Nov 2026 | Seksi 1–4, 13–25 | Tim Produk & Bisnis RII | **Pembaruan Finance Stage 5:** 1. RFP menjadi dokumen header yang dapat menggabungkan beberapa Travel Order dari satu vendor. 2. Nomor RFP diinput manual dan tanggal RFP dibuat otomatis; satu RFP memiliki satu nomor invoice. 3. DPP, PPN berbasis konfigurasi yang ketentuannya masih menunggu keputusan, dan Total Invoice. 4. Invoice dapat diunggah saat pembuatan RFP atau setelahnya (tidak wajib saat create). 5. Finance memonitor dan mengonfirmasi pembayaran pada tingkat RFP/Invoice dengan status awal Unpaid/Paid; Partial Payment tidak termasuk tahap awal. 6. Travel Order Register tetap memakai kolom Status Order yang sama dengan status operasional asli tetap dipertahankan. 7. Tahapan Stage 5 dipecah menjadi Phase 5.1–5.5. 8. Vendor Credit Limit dan Travel Budget Allocation tetap dipertahankan dalam ruang lingkup Stage 5; keputusan yang belum final tetap pending. |

---

## 1. Tujuan

Dokumen ini menjadi acuan tunggal kebutuhan bisnis dan fungsional untuk modul Travel Booking EIMS, mulai dari konsolidasi sumber permintaan perjalanan (SPD Request Travel dan Project Travel), inquiry dan quotation vendor, metode pemesanan (Vendor Email dan Manual Booking), pemesanan per kategori layanan, penerbitan dan verifikasi dokumen, Travel Order Register, pengelolaan RFP dan Invoice pada tingkat vendor, pemantauan pembayaran oleh Finance, integrasi status Finance pada Travel Order Register, serta pengembangan Vendor Credit Limit, Travel Budget Allocation, dan Finance Dashboard.

---

## 2. Latar Belakang dan Tujuan Bisnis

EIMS mengelola permintaan perjalanan dari dua pintu utama: **SPD Request Travel** dan **Project Travel** dalam satu alur booking standar yang terintegrasi. Dalam operasionalnya, pemesanan tiket pesawat, hotel, transportasi darat, dan layanan pendukung lainnya tidak selalu diproses secara bersamaan atau dikirim dalam satu email tunggal. Email konfirmasi pemesanan wajib dipisahkan berdasarkan kategori layanan meskipun menggunakan satu rekanan vendor aktif yang sama.

Selain pemesanan reguler melalui integrasi email, operasional di lapangan sering kali menghadapi situasi mendesak, lambatnya respons vendor pada akhir pekan (weekend), atau kendala operasional lain yang menuntut HR/GA melakukan **pemesanan manual (Manual Booking)** secara langsung di luar sistem (telepon, WhatsApp). Seluruh transaksi manual ini tetap wajib terdokumentasi secara tertib di dalam EIMS dengan standar pertanggungjawaban yang sama.

Setelah tiket atau voucher diterbitkan dan diverifikasi validitasnya, EIMS menerbitkan **Travel Order** per catatan layanan. GA HO kemudian mengelompokkan satu atau beberapa Travel Order dari vendor yang sama ke dalam satu **RFP**; satu RFP memiliki satu nomor invoice. Finance memantau dan mengonfirmasi pembayaran pada tingkat RFP/Invoice, bukan sebagai pembayaran terpisah per Travel Order. Travel Order Register tetap menampilkan perkembangan Finance pada kolom Status Order yang sudah ada, tanpa menghilangkan status operasional aslinya. Vendor Credit Limit, Travel Budget Allocation, dan Finance Dashboard tetap menjadi bagian ruang lingkup Stage 5.

**Tujuan Bisnis Utama:**
1. Menyatukan proses booking dari SPD Travel dan Project Travel dalam satu workflow terstandarisasi.
2. Mendukung dua metode pemesanan resmi: **Vendor Email** dan **Manual Booking**.
3. Memisahkan pemesanan, email, status, dan dokumen per kategori layanan (*Flight, Hotel, Ground Transport, Other*).
4. Mendukung perjalanan One Way dan PP dengan segmen Departure dan Return yang independen.
5. Menjamin penerbitan Travel Order hanya dilakukan setelah dokumen tiket/voucher diverifikasi keabsahannya.
6. Menyediakan pengelolaan RFP dan Invoice pada tingkat dokumen RFP yang dapat menggabungkan beberapa Travel Order dari satu vendor, serta monitoring dan konfirmasi pembayaran oleh Finance.
7. Menyediakan fondasi pemantauan Vendor Credit Limit, Travel Budget Allocation, dan status pembayaran pada tingkat RFP/Invoice.
8. Menjaga integritas data, idempotensi transaksi, dan audit trail menyeluruh di seluruh tahapan.

---

## 3. Ruang Lingkup

### 3.1 Termasuk dalam Ruang Lingkup
- Sumber permintaan perjalanan dari SPD Request Travel dan Project Travel.
- Travel Request, manifes data penumpang, Vendor Inquiry, penawaran harga (quotation), evaluasi, dan pemilihan paket.
- Dua metode pemesanan resmi: **Vendor Email** (via Microsoft Graph) dan **Manual Booking** (pencatatan pemesanan luar sistem).
- Service Booking yang dipisahkan berdasarkan kategori layanan (*Flight, Hotel, Ground Transport, Other*).
- Master Vendor dengan kontak PIC, email To, dan email CC per kategori layanan.
- Pengiriman email konfirmasi final terisolasi per kategori dan penautan balasan inbound email.
- Pengunggahan berkas tiket/voucher dan proses verifikasi dokumen keabsahan.
- **Travel Order Register** dengan penomoran otomatis berurutan (`ORD-YYYYMM-XXXX`) yang bersifat idempoten dan concurrency-safe.
- Pengelolaan RFP & Invoice oleh GA HO: pemilihan satu atau beberapa Travel Order dari Travel Order Register, satu vendor per RFP, input nomor RFP dan nomor invoice, perhitungan DPP/PPN/Total Invoice, serta unggah dokumen invoice yang tidak wajib dilakukan saat pembuatan RFP.
- Finance RFP & Invoice Monitoring: daftar dan detail RFP/Invoice, pemantauan status Unpaid/Paid, serta konfirmasi pembayaran pada tingkat RFP/Invoice.
- Integrasi tampilan status Finance pada kolom Status Order Travel Order Register tanpa menambah kolom Finance Status dan tanpa menghapus status operasional asli.
- *[Tahap 5]* Pengelolaan **Vendor Credit Limit** (Credit Limit, Credit Outstanding, Available Credit) dengan pemisahan skema pembayaran *Credit/Pay Later* vs *Direct Payment/Prepaid*.
- *[Tahap 5]* Pengelolaan **Travel Budget Allocation** per vendor dengan periode kustom dan pelacakan *Remaining Budget*.
- *[Tahap 5]* Konfirmasi pembayaran oleh Finance pada tingkat RFP/Invoice dengan status awal *Unpaid* dan *Paid*, termasuk audit trail pembayaran. *Partial Payment* tidak termasuk tahap awal.
- *[Tahap 5]* **Finance Dashboard & Outstanding Monitoring** dengan 10 metrik utama, filter komprehensif, dan ekspor data.
- *[Tahap 5]* Vendor Credit Limit dan Travel Budget Allocation tetap menjadi bagian ruang lingkup; aturan operasional yang belum disepakati tetap berstatus pending.

### 3.2 Di Luar Ruang Lingkup (Out of Scope)
- Perubahan pada workflow persetujuan (approval) SPD yang sudah berjalan di modul HR.
- Perubahan pada modul Leave, Employee Master, atau modul EIMS lain yang tidak terkait langsung.
- Portal eksternal khusus vendor; komunikasi vendor dilakukan melalui email M365 atau komunikasi langsung.
- Integrasi otomatis *payment gateway* perbankan (pencatatan pembayaran dilakukan secara administratif oleh staf Finance di EIMS).
- Workflow pembatalan atau *reschedule* otomatis yang kompleks di sisi maskapai/hotel.
- Implementasi fitur Vendor Budget, Credit Limit, dan Payment Recording pada Tahap 4 (fitur ini dialokasikan khusus pada Tahap 5).
- Deployment atau perubahan basis data production tanpa pengujian lokal dan persetujuan tertulis.

---

## 4. Pengguna dan Tanggung Jawab

| Peran (Role) | Tanggung Jawab Utama |
| :--- | :--- |
| **HR/GA Site** | Membuat dan mengelola pengajuan Project Travel sesuai kewenangan penugasan proyek; melihat status booking dan mengunduh tiket/voucher perjalanan proyek terkait. |
| **HR/GA HO** | Mengelola SPD Travel, konsolidasi pengajuan, pembuatan inquiry, penginputan alternatif quotation, pemilihan paket, eksekusi pemesanan (**Vendor Email** maupun **Manual Booking**), pengunggahan berkas tiket/voucher, verifikasi keabsahan dokumen, penerbitan Travel Order, membuat RFP dengan memilih satu atau beberapa Travel Order dari vendor yang sama, melengkapi nomor invoice dan nilai DPP/PPN, mengunggah dokumen invoice bila tersedia, serta memantau RFP. |
| **Employee / Requester** | Menyampaikan kebutuhan perjalanan dinas, memeriksa informasi jadwal yang disetujui, dan melihat/mengunduh dokumen tiket yang diterbitkan untuk dirinya. |
| **Vendor Rekanan** | Menerima email permintaan penawaran/konfirmasi pemesanan, memberikan alternatif jadwal/harga, menerbitkan tiket/voucher, serta mengirimkan invoice tagihan. |
| **Finance** | Memantau RFP/Invoice pada tingkat RFP, melihat rincian Travel Order yang tergabung, mengonfirmasi status pembayaran RFP (Unpaid/Paid), mengelola **Vendor Credit Limit**, memantau **Travel Budget Allocation**, dan menganalisis laporan pada **Finance Dashboard**. |
| **System Administrator** | Mengelola konfigurasi sistem, pemeliharaan koneksi Microsoft Graph, audit log, serta hak akses pengguna sesuai RBAC EIMS. |

Hak akses rinci pada setiap antarmuka dan endpoint backend tetap dikendalikan secara ketat melalui Spatie Role-Based Access Control (RBAC) EIMS existing.

---

## 5. Sumber Permintaan Perjalanan

### 5.1 SPD Request Travel
- Bersumber murni dari Surat Perjalanan Dinas (SPD) karyawan yang telah memperoleh persetujuan lengkap (*fully approved*).
- Dikelola sepenuhnya oleh HR/GA HO.
- Beberapa SPD dapat dikonsolidasikan ke dalam satu Travel Request sesuai aturan bisnis yang berlaku, termasuk penggabungan perjalanan lintas departemen atau lintas proyek.
- Setiap penumpang dalam manifes wajib terhubung secara eksplisit ke ID record SPD asalnya.
- Rute (asal-tujuan) dan tanggal perjalanan bersumber dari data masing-masing SPD penumpang.
- Atribut `ticket_booking_plan` menentukan rencana tiket: One Way atau Pulang-Pergi (PP).
- HR/GA Site tidak memiliki hak akses dalam workflow SPD Request Travel.

### 5.2 Project Travel
- Dibuat dan diajukan langsung oleh HR/GA Site untuk kebutuhan operasional proyek lapangan.
- Mendukung manifes penumpang karyawan (employee) maupun non-karyawan (kontraktor, konsultan, tamu teknis proyek).
- Rute dan tanggal perjalanan bersumber dari data input manifes masing-masing penumpang pada pengajuan Project Travel tersebut.
- Sistem dilarang keras mengambil rute atau tanggal dari data personal Employee Master maupun header Travel Request sebagai fallback.
- Workflow operasional Project Travel existing tetap dipertahankan.

### 5.3 Standarisasi Proses Lanjutan
Setelah permintaan perjalanan dinyatakan valid dan masuk ke tahap reservasi, baik pengajuan yang bersumber dari SPD Travel maupun Project Travel diperlakukan secara setara menggunakan standar inquiry, alternatif quotation, pembentukan Service Booking, verifikasi tiket, penerbitan Travel Order, dan serah terima Finance yang identik.

---

## 6. Manifes Penumpang dan Aturan Integritas Data

1. Satu Travel Request dapat memuat satu penumpang (single passenger) atau banyak penumpang (multi-passenger).
2. Setiap penumpang memiliki rekaman data identitas resmi (Nama KTP/Paspor, Nomor Identitas, Nomor Telepon), rute perjalanan, jadwal keberangkatan/kepulangan, dan rencana pemesanan tiket sendiri.
3. Backend wajib memvalidasi bahwa setiap penumpang yang dipilih dalam quotation atau booking merupakan manifes sah dari Travel Request terkait.
4. Jika rute atau jadwal spesifik penumpang belum terisi, sistem wajib menampilkan indikator *"Belum tersedia"* dan melarang penggunaan nilai fallback dari header Travel Request secara sembarangan.

---

## 7. Penanganan Rute One Way dan Pulang-Pergi (PP)

### 7.1 One Way (Sekali Jalan)
- Hanya memiliki satu segmen perjalanan resmi: `departure`.
- Rute perjalanan: Kota Asal (Origin) $\rightarrow$ Kota Tujuan (Destination).
- Jadwal mengacu pada tanggal keberangkatan penumpang.
- Segmen kepulangan (`return`) tidak diperbolehkan ada pada opsi One Way.

### 7.2 Pulang-Pergi (PP)
Setiap penumpang dengan rencana perjalanan PP memiliki dua segmen independen yang dikelola secara terpisah:

| Segmen Perjalanan | Arah Rute | Acuan Tanggal |
| :--- | :--- | :--- |
| **Departure (Keberangkatan)** | Asal (Origin) $\rightarrow$ Tujuan (Destination) | Tanggal berangkat spesifik penumpang |
| **Return (Kepulangan)** | Tujuan (Destination) $\rightarrow$ Asal (Origin) | Tanggal kembali spesifik penumpang |

**Aturan Bisnis PP:**
- Maskapai penerbangan, armada transportasi, jadwal jam terbang, nomor penerbangan, kelas layanan, dan harga antara segmen Departure dan Return diperbolehkan berbeda.
- Satu baris layanan tiket individual hanya boleh dipetakan ke tepat satu penumpang dan satu segmen perjalanan.
- Pemesanan tiket kepulangan (*Return Booking*) dapat dilakukan secara terpisah jika jadwal kepulangan belum pasti saat keberangkatan diproses.
- Penerbitan tiket Return tidak boleh mengubah, menimpa, atau merusak rekaman tiket Departure yang telah diterbitkan sebelumnya.

---

## 8. Klasifikasi Kategori Layanan

Setiap jenis layanan perjalanan diklasifikasikan ke dalam karakteristik operasionalnya masing-masing:

| Service Type | Kategori Layanan | Klasifikasi Pembebanan | Aturan Manifes Penumpang |
| :--- | :--- | :--- | :--- |
| `flight` | Flight | **Individual** | Tepat 1 penumpang per segmen perjalanan. |
| `train` | Ground Transport | **Individual** | Tepat 1 penumpang per segmen perjalanan. |
| `bus` | Ground Transport | **Individual** | Tepat 1 penumpang per segmen perjalanan. |
| `ferry` | Ground Transport | **Individual** | Tepat 1 penumpang per segmen perjalanan. |
| `hotel` | Hotel | **Shared-capable** | Dapat digunakan bersama oleh 1 atau beberapa penumpang. |
| `car_rental` | Ground Transport | **Shared-capable** | Dapat digunakan bersama oleh 1 atau beberapa penumpang. |
| `other` | Other | **Shared-capable** | Layanan pendukung untuk 1 atau beberapa penumpang. |

**Aturan Layanan Bersama (Shared Services):**
- Biaya layanan bersama (`actual_cost`) dihitung tepat **satu kali** (tidak digandakan) meskipun ditautkan ke banyak penumpang.
- Seluruh penumpang yang menikmati layanan bersama ditautkan melalui tabel relasi pivot manifes.

---

## 9. Master Vendor dan Kontak Kategori

- Sistem tetap beroperasi menggunakan kebijakan satu rekanan vendor aktif tunggal (*single active vendor*).
- Master Vendor menyimpan konfigurasi kontak operasional yang terpisah untuk empat kategori layanan:
  1. **Flight** (Pemesanan tiket pesawat)
  2. **Hotel** (Reservasi hotel dan akomodasi)
  3. **Ground Transport** (Tiket kereta, bus, kapal penyeberangan, dan sewa kendaraan)
  4. **Other** (Layanan penunjang perjalanan lainnya)
- Setiap kategori memiliki konfigurasi nama PIC, alamat email tujuan pemesanan (**Email To**), dan daftar tembusan (**Email CC**).
- Jika email To pada kategori tertentu tidak diisi, sistem secara otomatis menerapkan *fallback* ke alamat email utama vendor (`vendors.email`).
- Perubahan kontak pada Master Vendor hanya berlaku untuk transaksi baru dan dilindungi dari perubahan yang dapat merusak riwayat transaksi lama.

---

## 10. Vendor Inquiry dan Pengelolaan Alternatif Quotation

### 10.1 Permintaan Penawaran (Inquiry)
- HR/GA HO menerbitkan Vendor Inquiry berdasarkan kebutuhan perjalanan yang tercatat pada Travel Request.
- Email inquiry awal dapat memuat ringkasan seluruh kebutuhan perjalanan penumpang dalam satu dokumen RFQ.
- Komunikasi outbound dan inbound inquiry dikelola melalui integrasi Microsoft Graph API dengan pencatatan audit trail lengkap pada tabel komunikasi email.

### 10.2 Alternatif Penawaran (Quotation) & Pemilihan Paket
- HR/GA HO menginput rincian alternatif penawaran harga yang diterima dari rekanan vendor ke dalam EIMS.
- Layanan individual dicatat per penumpang dan per segmen perjalanan, sedangkan layanan bersama dicatat dengan pembebanan biaya tunggal.
- Pemilihan paket penawaran (*Quotation Selection*) mengunci harga yang disepakati dan membentuk baris Service Booking per kategori. Pemilihan penawaran ini merupakan kesepakatan harga dan **bukan** bukti bahwa tiket/voucher telah diterbitkan.

---

## 11. Metode Pemesanan dan Segmentasi Service Booking

### 11.1 Dua Metode Pemesanan (Booking Method)
EIMS mengakomodasi dua metode pemesanan resmi dengan ketentuan sebagai berikut:

```
                      ┌───────────────────────────────────────┐
                      │             Travel Request            │
                      └──────────────────┬────────────────────┘
                                         │
                    ┌────────────────────┴────────────────────┐
                    ▼                                         ▼
       ┌────────────────────────┐                ┌────────────────────────┐
       │   1. VENDOR EMAIL      │                │   2. MANUAL BOOKING    │
       │  (Integrasi MS Graph)  │                │  (Telepon / WhatsApp)  │
       └───────────┬────────────┘                └───────────┬────────────┘
                   │                                         │
                   │  - Outbound Category Email              │  - Pemesanan di luar sistem
                   │  - Inbound Reply Threading              │  - Lambat respons / Weekend
                   │  - Ticket Received via Email            │  - Catat detail & unggah bukti
                   │                                         │
                   └────────────────────┬────────────────────┘
                                        │
                                        ▼
                      ┌───────────────────────────────────────┐
                      │        Unggah & Verifikasi Tiket      │
                      └──────────────────┬────────────────────┘
                                         │
                                         ▼
                      ┌───────────────────────────────────────┐
                      │         TRAVEL ORDER REGISTER         │
                      │           (ORD-YYYYMM-XXXX)           │
                      └──────────────────┬────────────────────┘
                                         │
                                         ▼
                      ┌───────────────────────────────────────┐
                      │          Administrasi Finance         │
                      │    (RFP, Invoice, Handover, Bayar)    │
                      └───────────────────────────────────────┘
```

#### A. Metode Vendor Email (Standard Flow)
1. Pemesanan dilakukan secara terstruktur melalui sistem menggunakan integrasi Microsoft Graph Mail Service.
2. Mengirimkan email konfirmasi pemesanan final resmi dari mailbox operasional HR/GA HO ke alamat kontak kategori vendor.
3. Thread komunikasi outbound dan inbound tercatat otomatis pada sistem.

#### B. Metode Manual Booking (Direct / Urgent Flow)
1. HR/GA HO dapat melakukan pemesanan langsung kepada pihak vendor melalui telepon, pesan instan (WhatsApp), atau saluran komunikasi di luar EIMS.
2. Metode ini digunakan terutama pada kondisi mendesak (*urgent*), saat vendor lambat merespons email, atau saat kebutuhan perjalanan harus diproses pada akhir pekan (weekend) dan hari libur.
3. **Kewajiban Pencatatan:** Seluruh transaksi Manual Booking **wajib dicatat secara lengkap di dalam EIMS**.
4. Informasi yang wajib tercatat meliputi: identitas vendor rekanan, kategori dan jenis layanan, manifes penumpang, jadwal perjalanan/akomodasi, dan nominal harga final yang disepakati.
5. HR/GA HO wajib mengunggah bukti komunikasi/persetujuan pemesanan manual beserta berkas fisik e-ticket atau voucher yang diterima.
6. **Integrasi Register:** Transaksi Manual Booking bermuara pada **Travel Order Register yang sama** dengan pemesanan via email dan tunduk pada seluruh aturan verifikasi dokumen yang setara.

### 11.2 Segmentasi Booking per Kategori
Satu Travel Request dapat menghasilkan hingga 4 entitas Service Booking terpisah:
- **Flight Booking** (suffix: `-FLT`)
- **Hotel Booking** (suffix: `-HTL`)
- **Ground Transport Booking** (suffix: `-TRN`)
- **Other Booking** (suffix: `-OTH`)

### 11.3 Aturan Email Konfirmasi Final (Khusus Metode Vendor Email)
1. **Satu email final per kategori layanan:** Seluruh layanan dalam kategori yang sama pada satu Travel Request digabungkan ke dalam satu email konfirmasi final kategori tersebut.
2. **Isolasi kategori:** Layanan Pesawat dan Hotel dilarang keras digabungkan dalam satu email final.
3. Email dikirimkan ke alamat email To dan CC kategori yang bersangkutan dari Master Vendor.
4. Setiap kelompok booking kategori memiliki riwayat pesan, Graph Conversation ID, dan thread komunikasi mandiri.

---

## 12. Status Service Booking dan Dokumen Penerbitan

Status operasional dikelola secara independen pada setiap entitas booking kategori:

| Status Booking | Definisi Operasional |
| :--- | :--- |
| `Confirmed` | Booking kategori telah dikonfirmasi ke vendor; menunggu penerbitan dokumen fisik. |
| `Partially Issued` | Sebagian layanan aktif telah memiliki tiket yang diverifikasi validitasnya, namun masih ada layanan lain yang belum terbit. |
| `Ticket Issued` | Seluruh layanan aktif telah memiliki berkas tiket yang diunggah, namun belum seluruhnya diverifikasi. |
| `Verified` | **Seluruh** layanan aktif telah memiliki dokumen fisik tiket/voucher yang **terverifikasi keabsahannya** (`is_verified = true`). |
| `Completed` | Seluruh rangkaian perjalanan dinas pada kategori ini telah selesai dilaksanakan. |
| `Cancelled` | Booking kategori dibatalkan sesuai ketentuan. |

Dokumen penerbitan disimpan pada direktori privat sesuai kelompok layanan:
- **Flight:** Berkas e-ticket PDF / PNR itinerary resmi.
- **Hotel:** Berkas voucher hotel / bukti konfirmasi kamar.
- **Ground Transport:** Berkas tiket kereta api, bukti sewa armada, atau tiket penyeberangan.
- **Other:** Berkas tanda terima, surat konfirmasi layanan, atau bukti transaksi sah.

---

## 13. Travel Order Register

### 13.1 Prinsip Pembuatan & Hubungan 1:1
1. **Pemicu Resmi Pembuatan:** Travel Order **HANYA** dibuat setelah berkas fisik tiket/voucher tersedia dan telah **diverifikasi keabsahannya** (`is_verified = true`) oleh verifikator HR/GA HO.
2. Tindakan mengunggah berkas tiket saja (`uploadTicket`) **belum cukup** untuk menerbitkan Travel Order.
3. Travel Order **TIDAK PERNAH** dibuat pada saat quotation dipilih atau saat booking baru dikonfirmasi ke vendor.
4. **Hubungan 1:1 terhadap Layanan:** Satu baris catatan layanan pesanan (`travel_booking_services`) menghasilkan tepat **satu** Travel Order. Kolom `travel_booking_service_id` pada Travel Order memiliki constraint `UNIQUE`.
5. **Layanan Individual:** Satu layanan individual untuk satu penumpang dan satu segmen menghasilkan satu Travel Order mandiri.
6. **Layanan Bersama:** Satu layanan bersama (misal: 1 kamar hotel untuk 2 penumpang, atau 1 unit kendaraan sewa untuk 3 penumpang) menghasilkan **tepat satu Travel Order** dengan nominal biaya utuh yang dihitung satu kali. Seluruh penumpang terhubung melalui relasi pivot manifes.
7. **Idempotensi & Keamanan Transaksi:** Proses pembuatan Travel Order wajib concurrency-safe dan idempoten. Jika verifikasi ulang (*re-verification*) dijalankan atau terdapat berkas tiket revisi yang diverifikasi pada layanan yang sama, sistem **dilarang membuat nomor Travel Order baru**. Sistem hanya memperbarui pointer referensi tiket aktif pada Travel Order yang sudah ada.

### 13.2 Format Penomoran Baku
Format nomor Travel Order resmi EIMS adalah:

$$\mathbf{ORD\text{-}YYYYMM\text{-}XXXX}$$

Contoh: `ORD-202611-0001`, `ORD-202611-0002`.  
Penomoran bersifat sekuensial bulanan, bebas dari *race condition*, dan dikelola menggunakan counter sequence atomik ber-locking pesimistik.

### 13.3 Struktur Data Travel Order
Setiap record Travel Order menyimpan informasi:
- Order Number (`ORD-YYYYMM-XXXX`).
- Relasi ID: Travel Booking Service ID, Travel Booking ID, Travel Request ID, Vendor ID.
- Referensi Berkas Tiket/Voucher aktif terverifikasi (`travel_ticket_id`).
- Kategori Layanan (`service_category`) dan Jenis Layanan (`service_type`, `service_name`, `trip_segment`).
- Manifes Penumpang (diakses via relasi service).
- Nominal Biaya Layanan (`amount`).
- Cost Center dan Pembebanan Biaya Proyek.
- Metode Pemesanan (`Vendor Email` atau `Manual Booking`).
- Relasi ke RFP/Invoice: Travel Order dapat tergabung dalam satu RFP aktif; satu RFP hanya untuk satu vendor dan memiliki satu nomor invoice. Informasi nomor RFP, nomor invoice, DPP, PPN, total invoice, dan dokumen invoice dikelola pada tingkat RFP sesuai aturan bisnis yang disepakati.
- Data operasional Travel Order tetap menjadi sumber Passenger, Route, Departure Date, Vendor, Project/Cost Center, dan nilai Order; data tersebut tidak diinput ulang pada form RFP.
- Status operasional asli Travel Order harus tetap tersimpan dan tidak boleh ditimpa permanen oleh status Finance.

---

## 14. GA HO RFP & Invoice Management, Finance Monitoring, dan Integrasi Status

### 14.1 Pembuatan RFP oleh GA HO

1. GA HO memiliki halaman **RFP & Invoice** dengan aksi **Add RFP**.
2. GA HO memilih satu atau beberapa Travel Order yang sudah tercatat pada Travel Order Register EIMS.
3. Travel Order yang dipilih harus berasal dari satu vendor yang sama. **Satu RFP hanya untuk satu vendor.**
4. Travel Order yang sudah tergabung dalam RFP aktif tidak boleh dipilih kembali ke RFP lain.
5. Informasi berikut ditampilkan/diambil otomatis dari Travel Order dan tidak diinput ulang:
   - Travel Order Number.
   - Passenger / Employee.
   - Route.
   - Departure Date.
   - Vendor.
   - Project / Cost Center.
   - Nilai Order.
6. GA HO menginput **Nomor RFP** secara manual. **Tanggal RFP** dibuat otomatis oleh sistem.
7. Satu RFP memiliki **satu Nomor Invoice** yang diinput manual oleh GA HO.
8. GA HO memasukkan **Actual Amount sebelum PPN (DPP)**.
9. Sistem menghitung PPN berdasarkan konfigurasi dan ketentuan pajak yang berlaku, kemudian menghitung **Total Invoice**.
10. Dokumen Invoice boleh diunggah pada saat pembuatan RFP, tetapi **unggah invoice tidak wajib pada saat RFP dibuat**. Pengelolaan dokumen setelah pembuatan harus tetap dapat diaudit.
11. Ketentuan tarif PPN, jenis transaksi, dan konfigurasi pajaknya belum ditetapkan dalam PRD ini dan harus menunggu keputusan bisnis.

### 14.2 Relasi RFP, Invoice, dan Travel Order

- Satu RFP dapat mencakup beberapa Travel Order.
- Satu RFP hanya dapat memuat Travel Order dari satu vendor.
- Satu RFP memiliki satu Nomor Invoice.
- Satu Travel Order hanya boleh tergabung dalam satu RFP aktif pada satu waktu.
- Travel Order yang dipilih wajib berasal dari Travel Order Register EIMS; input Travel Order bebas/manual tidak diperbolehkan.
- Data Passenger, Route, Departure Date, Vendor, Cost Center, dan nilai Order bersumber dari Travel Order.
- Ketentuan pembatalan RFP dan pelepasan Travel Order agar dapat digunakan kembali belum ditetapkan dan dicatat sebagai pending business decision.

### 14.3 Finance — RFP & Invoice Monitoring

1. Finance memiliki halaman tersendiri untuk memantau RFP/Invoice.
2. Daftar utama Finance ditampilkan berdasarkan **RFP/Invoice**, bukan satu baris pembayaran untuk setiap Travel Order.
3. Informasi minimum pada daftar:
   - No. RFP.
   - Tanggal RFP.
   - No. Invoice.
   - Cost Center.
   - Total Amount.
   - Detail.
4. Ketika membuka Detail, Finance dapat melihat informasi RFP, invoice, vendor, Cost Center, DPP, PPN, Total Invoice, dokumen invoice jika tersedia, seluruh Travel Order yang tergabung, serta Passenger, Route, Departure Date, dan nilai Order setiap Travel Order.
5. Finance mengonfirmasi pembayaran pada tingkat **RFP/Invoice** melalui aksi **Mark as Paid**.
6. Status pembayaran tahap awal hanya:
   - `Unpaid`
   - `Paid`
7. Saat Finance menandai RFP sebagai Paid, sistem mencatat tanggal pembayaran, user Finance yang mengonfirmasi, dan riwayat perubahan status.
8. **Partial Payment / Partially Paid tidak diimplementasikan pada tahap awal** dan tidak boleh ditambahkan tanpa persetujuan business process lebih lanjut.

### 14.4 Integrasi Status pada Travel Order Register

1. Travel Order Register tetap menggunakan kolom **Status Order** yang sudah tersedia. Tidak ditambahkan kolom Finance Status baru.
2. Status operasional asli seperti `DRAFT`, `ISSUED`, dan `CANCELLED` harus tetap dipertahankan sebagai data operasional dan tidak ditimpa atau dihapus permanen.
3. Kolom Status Order menampilkan status efektif dengan aturan berikut:
   - Belum tergabung dalam RFP aktif: tampilkan status operasional asli yang berlaku.
   - Sudah tergabung dalam RFP aktif: tampilkan `RFP CREATED`.
   - RFP/Invoice masih menunggu pembayaran: tampilkan `UNPAID`.
   - RFP/Invoice sudah dikonfirmasi dibayar: tampilkan `PAID`.
   - RFP dibatalkan: tampilan kembali mengikuti kondisi/status operasional Travel Order setelah pembatalan.
4. Status Finance pada kolom tersebut merupakan representasi tampilan berdasarkan relasi RFP/Invoice, bukan pengganti permanen status operasional Travel Order.
5. Aturan transisi rinci ketika RFP dibatalkan, termasuk kapan status RFP CREATED/UNPAID dilepas dan bagaimana Travel Order dapat digunakan kembali, masih menunggu keputusan bisnis.

### 14.5 Hal yang Tidak Diubah / Belum Diputuskan

- Travel Order tetap diterbitkan hanya setelah dokumen tiket/voucher diverifikasi valid sesuai Seksi 13.
- Tahapan lama `Ready for Finance`, `Submitted to Finance`, dan `Received by Finance` pada blueprint teknis belum otomatis dianggap tetap berlaku untuk alur RFP baru. Kebutuhan mempertahankan, mengubah, atau menghapus workflow handover tersebut harus diputuskan sebelum implementasi.
- Mekanisme koreksi RFP/Invoice sebelum dan sesudah pembayaran belum ditetapkan.
- Penanganan satu RFP yang mencakup lebih dari satu Cost Center belum ditetapkan.

---

## 15. Vendor Credit Limit [Tahap 5]

Setiap rekanan vendor dapat memberikan plafon kredit (*Credit Limit*) kepada PT Rapid Infrastruktur Indonesia (RII) untuk jangka waktu tertentu.

### 15.1 Pengelolaan Parameter Kredit
1. Sistem mencatat besaran **Credit Limit** yang disetujui bersama untuk masing-masing vendor.
2. Periode kredit bersifat kustom dengan tanggal mulai (**Start Date**) dan tanggal berakhir (**End Date**) yang dapat ditentukan secara fleksibel.
3. Sistem secara otomatis menghitung dan menampilkan:
   - **Credit Limit:** Total pagu fasilitas kredit yang disetujui.
   - **Credit Outstanding:** Total nominal pemesanan berbasis kredit yang belum dibayarkan kepada vendor.
   - **Available Credit:** Sisa plafon kredit yang masih dapat digunakan untuk pemesanan baru.

### 15.2 Rumus Perhitungan Kredit

$$\text{Available Credit} = \text{Credit Limit} - \text{Credit Outstanding}$$

### 15.3 Pemisahan Skema Pembayaran
Tidak semua pesanan otomatis memotong fasilitas kredit vendor. Sistem wajib membedakan skema transaksi pemesanan:
1. **Credit / Pay Later:** Pesanan menggunakan fasilitas penagihan bertempo. Nominal pesanan diperhitungkan menambah *Credit Outstanding* dan mengurangi *Available Credit*.
2. **Direct Payment / Prepaid:** Pesanan dibayar di muka (misal: transfer langsung atau kartu korporat). Transaksi ini **tidak memotong** fasilitas Credit Limit vendor.

### 15.4 Pemulihan Plafon Kredit
Pembayaran invoice yang telah dibukukan secara sah oleh Finance akan mengurangi nilai *Credit Outstanding* dan secara otomatis **memulihkan** *Available Credit* sebesar pokok pembayaran yang diakui.

---

## 16. Travel Budget Allocation [Tahap 5]

Manajemen RII menetapkan alokasi pagu anggaran perjalanan dinas (*Travel Budget Allocation*) yang dikelola per rekanan vendor untuk mengendalikan pengeluaran operasional.

### 16.1 Ketentuan Alokasi Anggaran
1. Setiap vendor memiliki alokasi anggaran perjalanan yang ditentukan untuk periode kustom tertentu (*Start Date* s/d *End Date*).
2. **Saat Penggunaan Budget:** Anggaran dianggap terpakai (**Budget Utilized**) pada saat **Travel Order diterbitkan** secara sah ke sistem.
3. **Sifat Anggaran:** Pembayaran invoice oleh Finance **tidak mengembalikan** nilai budget yang telah digunakan. Nilai budget mencerminkan komitmen biaya yang telah dikeluarkan.
4. Sistem menghitung dan menampilkan secara transparan:
   - **Budget Allocation:** Total pagu anggaran yang dialokasikan pada periode tersebut.
   - **Budget Utilized:** Total komitmen biaya dari seluruh Travel Order yang telah terbit.
   - **Remaining Budget:** Sisa anggaran perjalanan yang masih tersedia.

### 16.2 Rumus Perhitungan Sisa Anggaran

$$\text{Remaining Budget} = \text{Budget Allocation} - \text{Budget Utilized}$$

### 16.3 Histori & Audit Trail Perubahan Budget
Setiap penyesuaian nilai alokasi anggaran (penambahan, pengurangan, perpanjangan periode) wajib memiliki catatan histori perubahan yang dapat diaudit, mencatat tanggal perubahan, nominal sebelum dan sesudah, staf pengubah, serta alasan perubahan tanpa menghilangkan data historis transaksi lama.

---

## 17. Payment Management [Tahap 5]

Pencatatan konfirmasi pembayaran tagihan vendor dikelola oleh Departemen Finance pada tingkat **RFP/Invoice**, bukan per Travel Order.

### 17.1 Status Pembayaran Tahap Awal

Setiap RFP/Invoice memiliki salah satu status:
1. `Unpaid`: RFP/Invoice belum dikonfirmasi telah dibayar oleh Finance.
2. `Paid`: Finance telah mengonfirmasi pembayaran RFP/Invoice.

Status `Partially Paid` tidak termasuk ruang lingkup tahap awal. Penambahan pembayaran parsial memerlukan persetujuan business process tersendiri.

### 17.2 Konfirmasi Pembayaran oleh Finance

Melalui aksi **Mark as Paid**, Finance mengonfirmasi pembayaran pada tingkat RFP/Invoice. Sistem wajib mencatat:
- Tanggal pembayaran.
- User Finance yang melakukan konfirmasi.
- Status sebelum dan sesudah perubahan.
- Timestamp perubahan.
- Catatan atau referensi pembayaran jika ditetapkan pada desain lanjutan.

### 17.3 Integritas Pembukuan & Audit Trail

1. Perubahan status pembayaran wajib memiliki audit trail dan tidak boleh dilakukan tanpa otorisasi Finance.
2. Riwayat perubahan status pembayaran tidak boleh dihapus sembarangan.
3. Pembatalan atau koreksi status pembayaran harus melalui mekanisme yang dapat diaudit. Detail otorisasi dan workflow koreksi masih perlu diputuskan.
4. Model pembayaran gabungan untuk beberapa RFP atau satu transfer yang dialokasikan ke beberapa RFP belum ditetapkan dan tetap menjadi pending business decision.

### 17.4 Hubungan dengan Vendor Credit Limit

Kebutuhan Vendor Credit Limit tetap termasuk Stage 5. Namun, karena konfirmasi pembayaran tahap awal dilakukan pada tingkat RFP/Invoice dan relasi RFP dapat mencakup beberapa Travel Order, rumus operasional Credit Outstanding, alokasi pembayaran untuk pemulihan kredit, dan keterkaitan skema Credit/Pay Later vs Direct Payment harus diselaraskan dalam desain bisnis/teknis sebelum implementasi. Tidak ada asumsi baru yang ditetapkan pada PRD ini.

---

## 18. Finance Dashboard & Outstanding Monitoring [Tahap 5]

Finance Dashboard menyediakan visibilitas menyeluruh bagi manajemen dan tim Finance untuk memonitor arus transaksi, kewajiban pembayaran, plafon kredit, dan realisasi anggaran perjalanan dinas.

### 18.1 Sepuluh (10) Metrik Utama Dashboard
Dashboard menyajikan ringkasan indikator kinerja keuangan (*financial KPI*):
1. **Total Travel Orders:** Total jumlah dokumen pesanan perjalanan yang telah diterbitkan.
2. **Total Order Amount:** Total akumulasi nominal biaya dari seluruh Travel Order.
3. **Total Paid:** Total nilai RFP/Invoice yang telah dikonfirmasi Paid oleh Finance; metode agregasi nominal wajib mengikuti keputusan dan desain final RFP.
4. **Total Outstanding:** Total nilai RFP/Invoice berstatus Unpaid yang masih menjadi kewajiban perusahaan pada model tahap awal (tanpa Partial Payment).
5. **Vendor Credit Limit:** Total plafon kredit yang disediakan oleh vendor rekanan.
6. **Credit Outstanding:** Total pemakaian kredit bertempo yang belum terbayar.
7. **Available Credit:** Sisa fasilitas kredit vendor yang siap digunakan.
8. **Travel Budget Allocation:** Total pagu anggaran perjalanan dinas yang ditetapkan.
9. **Budget Utilized:** Total anggaran yang telah terserap melalui penerbitan order.
10. **Remaining Budget:** Sisa pagu anggaran perjalanan dinas yang masih dapat dibelanjakan.

### 18.2 Fitur Filter Komprehensif
Dashboard dan laporan pendukung wajib dilengkapi parameter penyaringan data:
- **Vendor Rekanan** (Seluruh vendor aktif atau vendor tertentu).
- **Periode Waktu** (Bulan berjalan, kuartal, tahun buku, atau *custom date range*).
- **Metode Pemesanan** (*Vendor Email* vs *Manual Booking*).
- **Kategori Layanan** (*Flight, Hotel, Ground Transport, Other*).
- **Status Pembayaran RFP** (*Unpaid, Paid*) pada tahap awal.
- **Entitas Proyek** (Penyaringan berdasarkan proyek asal perjalanan dinas).
- **Cost Center** (Penyaringan berdasarkan nomor pusat biaya proyek).

### 18.3 Laporan Outstanding per Vendor & Ekspor Data
Sistem menyediakan antarmuka rekapitulasi kewajiban tagihan per rekanan vendor (*Outstanding per Vendor Report*) lengkap dengan umur piutang/utang serta tombol ekspor dokumen laporan dalam format spreadsheet resmi (**Ekspor Excel / .xlsx**).

---

## 19. Ringkasan Kebutuhan Fungsional (Functional Requirements)

| ID | Kebutuhan Fungsional | Cakupan Tahap |
| :--- | :--- | :---: |
| **FR-01** | Mendukung sumber pengajuan dari SPD Request Travel dan Project Travel secara setara. | Tahap 1–2 |
| **FR-02** | Mempertahankan integritas sumber data penumpang dan tanggal tanpa fallback sembarangan. | Tahap 1–2 |
| **FR-03** | Mendukung perjalanan One Way dan PP dengan segmen Departure/Return independen. | Tahap 1–2 |
| **FR-04** | Memungkinkan perbedaan maskapai, armada, jadwal, dan biaya antar segmen perjalanan. | Tahap 1–2 |
| **FR-05** | Master Vendor menyimpan kontak PIC, Email To, dan Email CC terpisah per 4 kategori layanan. | Tahap 1 |
| **FR-06** | Segmentasi Service Booking per kategori dengan penomoran bersuffix unik (`-FLT`, `-HTL`, dll.). | Tahap 2 |
| **FR-07** | Mendukung dua metode pemesanan resmi: **Vendor Email** dan **Manual Booking**. | Tahap 3–4 |
| **FR-08** | Mengirim satu email konfirmasi final terisolasi per kategori layanan per Travel Request. | Tahap 3 |
| **FR-09** | Mengelola thread komunikasi Microsoft Graph, retry draft idempoten, dan inbound matching. | Tahap 3 |
| **FR-10** | Mengakomodasi pencatatan pemesanan manual di luar sistem lengkap bukti dan tiket/voucher. | Tahap 4 |
| **FR-11** | Mengunggah berkas tiket/voucher pada direktori lokal privat dan mencatat riwayat verifikasi. | Tahap 4 |
| **FR-12** | **Travel Order HANYA dibuat setelah dokumen tiket/voucher diverifikasi validitasnya.** | Tahap 4 |
| **FR-13** | Penomoran Travel Order otomatis format `ORD-YYYYMM-XXXX` bebas race condition dan idempoten. | Tahap 4 |
| **FR-14** | Layanan individual menghasilkan 1 order; layanan bersama menghasilkan 1 order bernilai utuh. | Tahap 4 |
| **FR-15** | Verifikasi ulang atau tiket revisi tidak menggandakan nomor Travel Order. | Tahap 4 |
| **FR-16** | Tindakan `issueTicket()` dilarang membypass berkas fisik tiket/voucher. | Tahap 4 |
| **FR-17** | GA HO dapat membuat RFP dengan memilih satu atau beberapa Travel Order dari Register yang berasal dari satu vendor. | Phase 5.2 |
| **FR-18** | Satu RFP memiliki satu Nomor RFP, tanggal RFP otomatis, satu Nomor Invoice, DPP, PPN, dan Total Invoice. | Phase 5.2 |
| **FR-19** | Satu Travel Order hanya dapat tergabung dalam satu RFP aktif dan tidak dapat dipilih ulang selama masih tergabung. | Phase 5.2 |
| **FR-20** | Finance dapat memonitor daftar RFP/Invoice dan melihat seluruh Travel Order serta rinciannya pada halaman Detail. | Phase 5.3 |
| **FR-21** | Finance dapat mengonfirmasi pembayaran pada tingkat RFP/Invoice dengan status awal Unpaid/Paid dan audit trail. | Phase 5.3 |
| **FR-22** | Travel Order Register menampilkan status Finance pada kolom Status Order yang sama tanpa menghilangkan status operasional asli. | Phase 5.4 |
| **FR-23** | Mengelola Vendor Credit Limit dengan pelacakan Credit Limit, Credit Outstanding, dan Available Credit setelah aturan bisnis terkait disepakati. | Stage 5 |
| **FR-24** | Membedakan skema transaksi Credit/Pay Later dan Direct Payment/Prepaid setelah aturan bisnis terkait disepakati. | Stage 5 |
| **FR-25** | Mengelola Travel Budget Allocation per vendor dengan periode kustom dan audit trail setelah aturan bisnis terkait disepakati. | Stage 5 |
| **FR-26** | Menghitung Budget Utilized dan Remaining Budget berdasarkan aturan bisnis yang telah disepakati. | Stage 5 |
| **FR-27** | Menyediakan Finance Dashboard dengan 10 metrik finansial utama dan filter komprehensif. | Phase 5.5 |
| **FR-28** | Menyediakan laporan outstanding per vendor dan ekspor data ke Excel (.xlsx). | Phase 5.5 |

*Catatan:* Requirement lama mengenai status `Partially Paid` dan multi-payment per Travel Order tidak menjadi requirement pembayaran tahap awal setelah keputusan pembayaran pada tingkat RFP/Invoice. Requirement tersebut hanya dapat diaktifkan kembali melalui keputusan bisnis baru. Vendor Credit Limit dan Travel Budget Allocation tetap berada dalam ruang lingkup Stage 5, tetapi aturan yang belum disepakati tidak boleh diasumsikan.

---

## 20. Kebutuhan Non-Fungsional (Non-Functional Requirements)

1. **Security & Authorization:** Seluruh aksi, mutasi data, dan unduhan berkas tiket/invoice dilindungi otorisasi Policy berbasis Spatie RBAC dan pembatasan akses data proyek (*project scoping*).
2. **Data Integrity & Consistency:** Seluruh pembaruan status, pencatatan sequence, pembuatan Travel Order, dan pembukuan pembayaran wajib dieksekusi di dalam transaksi basis data (`DB::transaction`).
3. **Idempotency & Concurrency Safety:** Operasi retry pengiriman email, verifikasi dokumen berulang, dan pembuatan Travel Order dijamin tidak menghasilkan duplikasi record atau duplikasi nomor urut saat diakses bersamaan.
4. **Auditability & Traceability:** Seluruh mutasi status penting, serah terima dokumen, riwayat versi invoice, dan pencatatan pembayaran mencatat identitas pengguna (`user_id`) dan timestamp presisi.
5. **Storage Privacy:** Seluruh berkas tiket, voucher, dokumen invoice vendor, dan bukti transfer pembayaran disimpan pada direktori penyimpanan lokal privat yang tidak dapat diakses langsung oleh publik.
6. **Backward Compatibility:** Perubahan dan penambahan fitur baru dijamin tidak merusak alur transaksi legacy maupun modul terkait lainnya (SPD Approval, Project Travel, Employee Master, Leave).
7. **Reliability & Resilience:** Sistem memiliki penanganan kegagalan sementara (*transient errors*), *deadlock retry loop*, dan penanganan *timeout* koneksi eksternal yang tangguh.

---

## 21. Kriteria Penerimaan Sistem (Acceptance Criteria)

1. Pengajuan SPD Travel dan Project Travel berjalan mulus melalui standar proses pemesanan yang sama.
2. Segmen Departure dan Return pada perjalanan PP dapat memiliki maskapai, rute, dan harga yang berbeda.
3. Master Vendor menyimpan konfigurasi kontak operasional yang terpisah untuk 4 kategori layanan.
4. Metode **Vendor Email** mengirimkan email final terisolasi per kategori dengan thread Microsoft Graph yang akurat.
5. Metode **Manual Booking** memungkinkan HR/GA mencatat pemesanan telepon/WhatsApp ke dalam sistem lengkap dengan data harga, layanan, penumpang, jadwal, dan unggahan bukti.
6. **Travel Order Register hanya menerbitkan nomor pesanan `ORD-YYYYMM-XXXX` setelah berkas tiket/voucher diverifikasi keabsahannya (`is_verified = true`).**
7. Tindakan mengunggah berkas tiket saja tidak menerbitkan Travel Order baru.
8. Verifikasi ulang atau pembaruan berkas tiket revisi tidak menghasilkan nomor Travel Order baru.
9. Layanan bersama (Shared Service) menghasilkan tepat satu Travel Order dengan pembebanan biaya tunggal.
10. Tombol penetapan `issueTicket()` menolak proses jika terdapat layanan aktif yang belum memiliki berkas tiket fisik.
11. GA HO dapat membuat satu RFP dengan memilih satu atau beberapa Travel Order yang sudah ada dan seluruhnya berasal dari vendor yang sama.
12. Satu RFP memiliki satu Nomor RFP, tanggal RFP otomatis, satu Nomor Invoice, DPP, perhitungan PPN berbasis konfigurasi yang telah disetujui, dan Total Invoice.
13. Upload dokumen invoice tidak wajib pada saat pembuatan RFP; dokumen dapat tersedia kemudian sesuai alur yang ditetapkan.
14. Travel Order yang sudah tergabung dalam RFP aktif tidak dapat dimasukkan ke RFP lain.
15. Finance dapat melihat daftar RFP/Invoice dan detail seluruh Travel Order yang tergabung.
16. Finance dapat mengubah status RFP/Invoice dari Unpaid menjadi Paid dan sistem mencatat tanggal, user, serta riwayat perubahan.
17. Travel Order Register tetap menggunakan kolom Status Order yang sama; status operasional asli tidak terhapus atau tertimpa permanen oleh status Finance.
18. Status RFP dibatalkan menyebabkan tampilan Travel Order mengikuti kondisi operasional setelah pembatalan sesuai aturan pembatalan yang telah disetujui.
19. Vendor Credit Limit dan Travel Budget Allocation tetap tersedia dalam ruang lingkup Stage 5 setelah aturan bisnis pending disepakati.
20. Finance Dashboard menampilkan metrik yang telah disepakati dan laporan outstanding per vendor dapat difilter serta diekspor ke Excel (.xlsx).
21. Seluruh rangkaian automated test suite Feature Travel berjalan 100% lulus (*zero failures, zero errors*).

---

## 22. Roadmap Implementasi Enam Tahap

Roadmap modul Travel Booking & Finance tetap terdiri dari Stage 1–6. Stage 1–4 telah selesai dan tidak dibuka kembali tanpa alasan teknis konkret. Pekerjaan Finance Stage 5 dipecah menjadi Phase 5.1–5.5.

### Stage 1 — Master Vendor Category Contacts
* **Status:** **Selesai (Completed)**.
* **Ruang Lingkup:** Skema kontak kategori vendor, UI PIC/Email To/Email CC per kategori, fallback email, dan preservasi histori transaksi.

### Stage 2 — Service Booking per Category
* **Status:** **Selesai (Completed)**.
* **Ruang Lingkup:** Segmentasi Service Booking per kategori, penomoran booking bersuffix, sequence counter, dan isolasi data layanan.

### Stage 3 — Microsoft Graph Outbound & Inbound Email per Category
* **Status:** **Selesai (Completed)**.
* **Ruang Lingkup:** Integrasi Microsoft Graph, email final per kategori, threading, retry/reconciliation, inbound matching, dan manual review.

### Stage 4 — Travel Order Register & Idempotent Trigger
* **Status:** **Selesai (Completed)**.
* **Ruang Lingkup:** Travel Order Register, nomor `ORD-YYYYMM-XXXX`, trigger setelah verifikasi dokumen, relasi 1:1 dengan service item, idempotensi, dan automated test. Jangan membuka ulang Stage 1–4 tanpa bukti masalah teknis konkret.

### Stage 5 — Finance & Vendor Budget Management
* **Status:** **Tahap aktif berikutnya; Phase 5.1 merupakan desain dan penyelarasan PRD sebelum coding.**
* **Ruang Lingkup:** RFP & Invoice Management, Finance monitoring, integrasi status pada Travel Order Register, Vendor Credit Limit, Travel Budget Allocation, Payment Management, dan Finance Dashboard.

#### Phase 5.1 — Finance Business & Technical Design
- Memperbarui dan menyepakati PRD Finance Stage 5.
- Menyelaraskan business process RFP, Invoice, Travel Order, pembayaran, status Register, dan kebutuhan Finance.
- Memetakan implementasi aktual berdasarkan laporan read-only; tidak mengubah kode/database.
- Menetapkan daftar keputusan bisnis yang masih pending sebelum desain teknis final.

#### Phase 5.2 — GA HO RFP & Invoice Management
- Halaman GA HO RFP & Invoice dan form Add RFP.
- Pemilihan satu atau beberapa Travel Order dari Register.
- Validasi satu vendor per RFP dan pencegahan penggunaan ulang Travel Order pada RFP aktif.
- Input Nomor RFP, tanggal RFP otomatis, Nomor Invoice, DPP, perhitungan PPN berdasarkan konfigurasi, dan Total Invoice.
- Upload dokumen invoice bersifat opsional pada saat pembuatan RFP.

#### Phase 5.3 — Finance RFP & Invoice Monitoring
- Halaman Finance berdasarkan RFP/Invoice, bukan daftar pembayaran per Travel Order.
- Detail RFP, invoice, vendor, DPP, PPN, total, dokumen invoice, dan seluruh Travel Order yang tergabung.
- Aksi Mark as Paid pada tingkat RFP/Invoice dengan status Unpaid/Paid dan audit trail.

#### Phase 5.4 — HRD HO Travel Order Status Integration
- Memakai kembali kolom Status Order pada Travel Order Register; tidak menambahkan kolom Finance Status baru.
- Mempertahankan status operasional asli dan menampilkan status Finance sebagai status efektif/presentasi berdasarkan relasi RFP.
- Mengakomodasi tampilan kembali ke status operasional setelah RFP dibatalkan sesuai aturan pembatalan yang disetujui.

#### Phase 5.5 — Finance Dashboard & Reporting
- Finance Dashboard dan laporan outstanding.
- Filter berdasarkan vendor, periode, metode booking, kategori layanan, status pembayaran, proyek, dan Cost Center.
- Ekspor Excel (.xlsx).
- Mengintegrasikan metrik Vendor Credit Limit dan Travel Budget Allocation setelah aturan bisnis pending disepakati.
- Rincian implementasi Vendor Credit Limit dan Travel Budget Allocation tetap termasuk Stage 5 dan tidak dihapus; urutan teknis final ditentukan setelah keputusan bisnisnya disepakati.

### Stage 6 — Final Testing, Security Audit & Regression
* **Status:** **Belum Dimulai (Planned)**.
* **Ruang Lingkup:** Pengujian integrasi, regression test SPD/Project Travel/Employee/Leave, concurrency, otorisasi, audit trail, dan keamanan file storage privat.

## 23. Keputusan Bisnis yang Masih Ditunda (Pending Business Decisions)

Keputusan berikut belum final. PRD ini tidak menetapkan jawaban sepihak. Keputusan harus disepakati sebelum bagian implementasi yang terdampak dimulai.

1. **Ketentuan PPN dan Konfigurasi Tarif:**
   - Tarif PPN yang berlaku dan apakah konfigurasi berbeda berdasarkan jenis transaksi.
   - Dasar perhitungan, pembulatan, tanggal efektif konfigurasi, dan pihak yang berwenang mengubah konfigurasi.
   - Sampai keputusan ditetapkan, PRD hanya mensyaratkan sistem menghitung PPN berdasarkan konfigurasi yang disetujui; tarif atau rumus spesifik tidak diasumsikan.
2. **Pembatalan RFP dan Pengembalian Travel Order:**
   - Siapa yang berwenang membatalkan RFP dan pada status apa pembatalan diperbolehkan.
   - Apakah pembatalan melepaskan Travel Order sehingga dapat dimasukkan ke RFP lain.
   - Bagaimana histori RFP dan status operasional Travel Order dipertahankan setelah pembatalan.
3. **Koreksi RFP dan Invoice:**
   - Mekanisme koreksi sebelum pembayaran dan setelah pembayaran.
   - Apakah koreksi memerlukan persetujuan Finance, pembuatan versi invoice baru, pembatalan dan pembuatan ulang RFP, atau mekanisme lain.
   - Blueprint teknis lama yang membahas koreksi pasca `Received by Finance` tidak otomatis dianggap berlaku pada alur RFP baru sampai disepakati.
4. **RFP dengan Beberapa Cost Center:**
   - Apakah satu RFP boleh memuat beberapa Cost Center.
   - Jika diperbolehkan, bagaimana daftar utama Finance menampilkan Cost Center dan bagaimana filter/agregasi dilakukan.
5. **Vendor Credit Limit:**
   - Keputusan sistem saat Available Credit tidak mencukupi: hard block atau warning/approval.
   - Definisi Credit Outstanding dan kapan komitmen kredit timbul pada model RFP yang mencakup beberapa Travel Order.
   - Mekanisme pemulihan Available Credit setelah RFP dibayar/dikoreksi/dibatalkan.
   - Kebutuhan Vendor Credit Limit tetap termasuk Stage 5; tidak dihapus oleh PRD v1.2.
6. **Travel Budget Allocation:**
   - Keputusan sistem saat budget habis: hard block atau warning/approval.
   - Apakah budget yang terserap oleh Travel Order yang kemudian dibatalkan dikembalikan atau tetap tercatat terpakai.
   - Penetapan periode, basis penghitungan, dan penanganan RFP dengan beberapa Cost Center bila relevan.
   - Kebutuhan Travel Budget Allocation tetap termasuk Stage 5; tidak dihapus oleh PRD v1.2.
7. **Workflow Handover Lama:**
   - Apakah `Ready for Finance`, `Submitted to Finance`, dan `Received by Finance` tetap diperlukan pada proses baru yang menggunakan RFP sebagai unit pengelolaan Finance, atau disederhanakan/diganti.
   - Keberadaan field/status tersebut pada implementasi saat ini tidak dengan sendirinya berarti workflow lama harus dipertahankan sebagai business requirement.
8. **Pembayaran Gabungan (Consolidated Payment):**
   - Apakah satu transaksi bank dapat digunakan untuk membayar beberapa RFP sekaligus.
   - Jika ya, bagaimana referensi pembayaran dialokasikan dan diaudit per RFP.
9. **Partial Payment:**
   - Partial Payment/Partially Paid tidak termasuk tahap awal.
   - Jika kebutuhan pembayaran bertahap muncul, definisi dan approval business process harus disepakati terlebih dahulu.

## 24. Aturan Preservasi Kode dan Implementasi Teknis

1. PRD dan kode repository aktual adalah sumber kebenaran teknis implementasi EIMS.
2. Setiap tahapan implementasi wajib diawali dengan verifikasi kondisi lokal melalui pemeriksaan read-only.
3. Seluruh arsitektur, struktur MVC Laravel, dan konvensi penamaan existing wajib dipelihara.
4. Dilarang melakukan refactoring massal, pembersihan kode (*cleanup*), atau perubahan di luar lingkup instruksi pekerjaan yang sedang aktif.
5. Modul-modul lain di luar Travel Booking (SPD Approval, Leave Management, Employee Master, Auth) dilindungi dari segala bentuk mutasi kode.
6. Migrasi basis data harus dirancang secara non-destruktif, menaati urutan integritas foreign key, dan hanya dieksekusi pada database lokal setelah konfirmasi.
7. Tidak ada pengiriman email nyata ke pihak luar selama proses development dan testing (seluruh komunikasi Microsoft Graph wajib menggunakan *mocking / fake*).

---

## 25. Hal yang Harus Divalidasi melalui Audit Teknis Lanjutan

Sebelum memulai pengkodean pada tahapan baru, detail teknis berikut wajib divalidasi melalui pemeriksaan repository/database read-only dan setelah business process disepakati:
1. Laporan mapping Phase 5.1 menyatakan field `rfp_number`, `invoice_number`, `invoice_file_path`, dan `invoice_file_name` saat ini tersedia pada `travel_orders`. Karena business process baru menetapkan satu RFP dapat mencakup banyak Travel Order, field per-Travel-Order tersebut tidak boleh langsung dianggap sebagai struktur final header RFP. Tentukan strategi relasi/header RFP dan kompatibilitas data existing sebelum migration.
2. Kesesuaian struktur aktual database terhadap kebutuhan relasi satu RFP ke banyak Travel Order dan aturan satu vendor per RFP.
3. Constraint untuk mencegah satu Travel Order tergabung dalam lebih dari satu RFP aktif.
4. Mekanisme mempertahankan status operasional asli dan menampilkan status Finance pada kolom Status Order tanpa overwrite permanen.
5. Validasi nilai DPP, konfigurasi PPN, pembulatan, dan Total Invoice setelah keputusan pajak disepakati.
6. Penyimpanan privat dan otorisasi dokumen invoice.
7. Audit trail perubahan status pembayaran RFP dan pencegahan konfirmasi pembayaran tanpa otorisasi.
8. Dampak terhadap workflow lama `Ready for Finance`, `Submitted to Finance`, dan `Received by Finance` setelah keputusan bisnis ditetapkan.
9. Integritas pembatalan RFP, pelepasan Travel Order, serta koreksi sebelum/sesudah pembayaran.
10. Kesesuaian desain Vendor Credit Limit dan Travel Budget Allocation dengan model RFP baru setelah seluruh keputusan bisnis terkait disepakati.

---

**Akhir Dokumen — Product Requirements Document (PRD) Travel Booking System EIMS Versi 1.2**
