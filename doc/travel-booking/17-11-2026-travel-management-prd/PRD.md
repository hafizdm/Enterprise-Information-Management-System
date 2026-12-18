# Product Requirements Document (PRD)

## Travel Booking System — EIMS

**Organisasi:** Rapid Infrastruktur Indonesia (RII)  
**Versi:** 1.1  
**Tanggal:** 17 November 2026  
**Status:** Baseline Kebutuhan Bisnis Resmi — Diperbarui dengan Keputusan Bisnis Terkini (Manual Booking, Vendor Credit Limit, Travel Budget Allocation, Payment Management, Finance Dashboard, Penyelarasan Roadmap, dan Pending Business Decisions).

---

### Riwayat Perubahan Dokumen (Document Change History)

| Versi | Tanggal | Bagian / Seksi | Penulis / Sumber | Ringkasan Perubahan |
| :--- | :--- | :--- | :--- | :--- |
| **v1.0** | 16 Nov 2026 | Seluruh Dokumen | Tim Produk & Bisnis RII | Rilis baseline kebutuhan bisnis awal Travel Booking EIMS. |
| **v1.1** | 17 Nov 2026 | Seksi 1–4, 11, 13–19, 21–23 | Tim Produk & Bisnis RII | **Penambahan Kebutuhan Bisnis & Penyesuaian Roadmap:**<br>1. Penambahan dokumentasi dua metode pemesanan: **Vendor Email** dan **Manual Booking** (Seksi 11).<br>2. Penegasan aturan baku Travel Order 1:1, syarat verifikasi tiket, idempotensi, dan sequence safety (Seksi 13).<br>3. Penambahan spesifikasi **Vendor Credit Limit** & skema pembayaran Credit vs Direct (Seksi 15).<br>4. Penambahan spesifikasi **Travel Budget Allocation** per vendor (Seksi 16).<br>5. Penambahan spesifikasi **Payment Management** oleh Finance & transaksi multi-payment (Seksi 17).<br>6. Penambahan spesifikasi **Finance Dashboard** & 10 metrik utama pemantauan (Seksi 18).<br>7. Penyelarasan Roadmap Implementasi 6 Tahap (Tahap 4 sebagai fokus aktif; Tahap 5 dicatat sebagai pengembangan yang ditunda) (Seksi 22).<br>8. Dokumentasi **Pending Business Decisions** yang belum final (Seksi 23).<br>*Catatan: Perubahan versi 1.1 ini murni merupakan penambahan kebutuhan bisnis dan penyesuaian roadmap perencanaan, bukan perubahan implementasi yang sedang berjalan.* |

---

## 1. Tujuan

Dokumen ini menjadi acuan tunggal kebutuhan bisnis dan fungsional untuk modul Travel Booking EIMS, mulai dari konsolidasi sumber permintaan perjalanan (SPD Request Travel dan Project Travel), inquiry dan quotation vendor, metode pemesanan (Vendor Email dan Manual Booking), pemesanan per kategori layanan, penerbitan dan verifikasi dokumen, Travel Order Register, serah terima administrasi kepada Finance, hingga pemantauan Vendor Credit Limit, Travel Budget Allocation, dan pencatatan pembayaran (Payment Management).

---

## 2. Latar Belakang dan Tujuan Bisnis

EIMS mengelola permintaan perjalanan dari dua pintu utama: **SPD Request Travel** dan **Project Travel** dalam satu alur booking standar yang terintegrasi. Dalam operasionalnya, pemesanan tiket pesawat, hotel, transportasi darat, dan layanan pendukung lainnya tidak selalu diproses secara bersamaan atau dikirim dalam satu email tunggal. Email konfirmasi pemesanan wajib dipisahkan berdasarkan kategori layanan meskipun menggunakan satu rekanan vendor aktif yang sama.

Selain pemesanan reguler melalui integrasi email, operasional di lapangan sering kali menghadapi situasi mendesak, lambatnya respons vendor pada akhir pekan (weekend), atau kendala operasional lain yang menuntut HR/GA melakukan **pemesanan manual (Manual Booking)** secara langsung di luar sistem (telepon, WhatsApp). Seluruh transaksi manual ini tetap wajib terdokumentasi secara tertib di dalam EIMS dengan standar pertanggungjawaban yang sama.

Setelah tiket atau voucher diterbitkan dan diverifikasi validitasnya, EIMS menerbitkan **Travel Order** per catatan layanan untuk pencatatan RFP, Invoice vendor, dan penyerahan kepada Finance. Pada pengembangan berikutnya, manajemen memerlukan visibilitas keuangan yang menyeluruh melalui pemantauan plafon kredit vendor (**Vendor Credit Limit**), alokasi pagu anggaran perjalanan (**Travel Budget Allocation**), pencatatan realisasi pembayaran (**Payment Management**), serta pemantauan kewajiban yang belum terselesaikan (**Outstanding Monitoring**) melalui Finance Dashboard.

**Tujuan Bisnis Utama:**
1. Menyatukan proses booking dari SPD Travel dan Project Travel dalam satu workflow terstandarisasi.
2. Mendukung dua metode pemesanan resmi: **Vendor Email** dan **Manual Booking**.
3. Memisahkan pemesanan, email, status, dan dokumen per kategori layanan (*Flight, Hotel, Ground Transport, Other*).
4. Mendukung perjalanan One Way dan PP dengan segmen Departure dan Return yang independen.
5. Menjamin penerbitan Travel Order hanya dilakukan setelah dokumen tiket/voucher diverifikasi keabsahannya.
6. Menyediakan pencatatan administrasi RFP, Invoice, dan serah terima dokumen yang akuntabel kepada Finance.
7. Menyediakan fondasi pemantauan Vendor Credit Limit, Travel Budget Allocation, dan histori pembayaran multi-transaksi.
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
- Administrasi serah terima ke Finance: input RFP, input Invoice, unggah berkas faktur, dan konfirmasi penerimaan (*Receipt Confirmation*).
- *[Tahap 5]* Pengelolaan **Vendor Credit Limit** (Credit Limit, Credit Outstanding, Available Credit) dengan pemisahan skema pembayaran *Credit/Pay Later* vs *Direct Payment/Prepaid*.
- *[Tahap 5]* Pengelolaan **Travel Budget Allocation** per vendor dengan periode kustom dan pelacakan *Remaining Budget*.
- *[Tahap 5]* **Payment Management** oleh Finance (status *Unpaid, Partially Paid, Paid* dan pencatatan multi-payment ber-audit trail).
- *[Tahap 5]* **Finance Dashboard & Outstanding Monitoring** dengan 10 metrik utama, filter komprehensif, dan ekspor data.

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
| **HR/GA HO** | Mengelola SPD Travel, konsolidasi pengajuan, pembuatan inquiry, penginputan alternatif quotation, pemilihan paket, eksekusi pemesanan (**Vendor Email** maupun **Manual Booking**), pengunggahan berkas tiket/voucher, verifikasi keabsahan dokumen, penerbitan Travel Order, melengkapi administrasi RFP/Invoice, dan melakukan serah terima (*Submit*) ke Finance. |
| **Employee / Requester** | Menyampaikan kebutuhan perjalanan dinas, memeriksa informasi jadwal yang disetujui, dan melihat/mengunduh dokumen tiket yang diterbitkan untuk dirinya. |
| **Vendor Rekanan** | Menerima email permintaan penawaran/konfirmasi pemesanan, memberikan alternatif jadwal/harga, menerbitkan tiket/voucher, serta mengirimkan invoice tagihan. |
| **Finance** | Memeriksa kelengkapan administrasi Travel Order, mengonfirmasi penerimaan berkas (*Confirm Receipt*), mengelola **Vendor Credit Limit**, memantau **Travel Budget Allocation**, mencatat realisasi pembayaran (**Payment Recording**), memantau **Credit Outstanding**, dan menganalisis laporan pada **Finance Dashboard**. |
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
- Data Administrasi Finance: Nomor RFP, Nomor Invoice Vendor, Berkas Pindaian Invoice, Catatan Administrasi.
- Data Riwayat Serah Terima: Staf yang menyerahkan (`submitted_by`, `submitted_at`), staf Finance yang menerima (`received_by`, `received_at`).
- Status Administrasi Finance dan Status Pembayaran.

---

## 14. Proses Administrasi Serah Terima Finance

### 14.1 Empat Status Utama Administrasi
Travel Order diserahterimakan kepada Finance melalui 4 siklus status:

| Status Administrasi | Definisi | Aksi Pemicu |
| :--- | :--- | :--- |
| `Draft` | Travel Order otomatis terbit setelah verifikasi tiket; administrasi belum lengkap. | Verifikasi tiket / bulk verification berhasil. |
| `Ready for Finance` | Dokumen persyaratan administrasi telah lengkap (Nomor RFP terisi, Nomor Invoice terisi, berkas invoice terunggah). | Validasi kelengkapan sistem berhasil. |
| `Submitted to Finance` | HR/GA HO telah menyerahkan berkas Travel Order secara resmi kepada Finance. | Tombol *Submit to Finance* ditekan oleh HR/GA HO. |
| `Received by Finance` | Finance telah memeriksa berkas fisik/digital dan mengonfirmasi penerimaan dokumen. | Tombol *Confirm Receipt* ditekan oleh staf Finance. |

### 14.2 Matriks Kewenangan Administrasi

| Aktivitas Operasional | HR/GA HO | Finance | Keterangan |
| :--- | :---: | :---: | :--- |
| Melihat Daftar & Detail Travel Order | Ya | Ya | Sesuai lingkup otorisasi proyek/departemen. |
| Mengisi / Mengubah Nomor RFP | Ya | Hanya Lihat | Sebelum status *Received by Finance*. |
| Mengisi / Mengubah Nomor Invoice & File | Ya | Hanya Lihat | Dicatat riwayat versi invoice-nya. |
| Melakukan Submit to Finance | Ya | Tidak | Mengubah status menjadi *Submitted to Finance*. |
| Mengonfirmasi Penerimaan (*Confirm Receipt*) | Tidak | Ya | Mengubah status menjadi *Received by Finance*. |
| Mengajukan Koreksi Pasca Received | Ya | Tidak | Memerlukan persetujuan Finance. |
| Menyetujui / Menolak Koreksi | Tidak | Ya | Persetujuan mengembalikan status ke *Ready for Finance*. |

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

Pencatatan realisasi pembayaran tagihan vendor dikelola secara terpusat oleh Departemen Finance.

### 17.1 Status Pembayaran (Payment Status)
Setiap Travel Order memiliki status pembayaran independen:
1. `Unpaid`: Travel Order belum memiliki catatan realisasi pembayaran dari Finance.
2. `Partially Paid`: Sebagian nominal Travel Order telah dibayar, namun masih memiliki sisa tagihan.
3. `Paid`: Seluruh nominal Travel Order telah lunas dibayarkan.

### 17.2 Transaksi Multi-Pembayaran (Multi-Payment)
Satu Travel Order dapat memiliki beberapa kali transaksi pembayaran bertahap (*installment/partial payment*). Setiap transaksi pembayaran mencatat informasi:
- Tanggal Pembayaran (*Payment Date*).
- Nominal Pembayaran (*Payment Amount*).
- Nomor Referensi Pembayaran (*Payment Reference* / Nomor Bukti Transfer / Giro).
- Metode Pembayaran (*Payment Method* — Bank Transfer, Corporate Card, dll.).
- Berkas Unggahan Bukti Pembayaran (*Payment Receipt / Slip Transfer*).
- Staf Pembukuan (*Recorded By* — User Finance).
- Catatan Transaksi (*Transaction Notes*).

### 17.3 Kalkulasi Nominal Pembayaran
Sistem secara otomatis menghitung saldo kewajiban setiap Travel Order:
- **Order Amount:** Nilai total pesanan pada Travel Order.
- **Paid Amount:** Akumulasi total nominal pembayaran yang telah tercatat dan berstatus valid.
- **Outstanding Amount:** Sisa kewajiban yang belum dibayar:

$$\text{Outstanding Amount} = \text{Order Amount} - \text{Paid Amount}$$

### 17.4 Integritas Pembukuan & Audit Trail
Seluruh transaksi pembayaran yang telah dibukukan oleh Finance bersifat permanen dan tidak dapat dihapus sembarangan (*hard delete dilarang*). Pembatalan atau koreksi pembayaran wajib melalui alur audit trail koreksi yang mencatat alasan serta persetujuan supervisor Finance.

---

## 18. Finance Dashboard & Outstanding Monitoring [Tahap 5]

Finance Dashboard menyediakan visibilitas menyeluruh bagi manajemen dan tim Finance untuk memonitor arus transaksi, kewajiban pembayaran, plafon kredit, dan realisasi anggaran perjalanan dinas.

### 18.1 Sepuluh (10) Metrik Utama Dashboard
Dashboard menyajikan ringkasan indikator kinerja keuangan (*financial KPI*):
1. **Total Travel Orders:** Total jumlah dokumen pesanan perjalanan yang telah diterbitkan.
2. **Total Order Amount:** Total akumulasi nominal biaya dari seluruh Travel Order.
3. **Total Paid:** Total nominal kas yang telah dibayarkan kepada vendor rekanan.
4. **Total Outstanding:** Total sisa tagihan yang masih menjadi kewajiban perusahaan.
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
- **Status Pembayaran** (*Unpaid, Partially Paid, Paid*).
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
| **FR-17** | HR/GA HO dapat menginput Nomor RFP, Nomor Invoice, dan mengunggah pindaian faktur. | Tahap 4–5 |
| **FR-18** | Mendukung 4 siklus status administrasi serah terima: *Draft, Ready, Submitted, Received*. | Tahap 4–5 |
| **FR-19** | Mencatat audit trail pengguna dan timestamp serah terima dokumen secara akuntabel. | Tahap 4–5 |
| **FR-20** | Mengelola **Vendor Credit Limit** dengan pelacakan *Available Credit* dan *Credit Outstanding*. | Tahap 5 |
| **FR-21** | Membedakan transaksi skema *Credit / Pay Later* vs *Direct Payment / Prepaid*. | Tahap 5 |
| **FR-22** | Mengelola **Travel Budget Allocation** per vendor dengan periode kustom dan audit log. | Tahap 5 |
| **FR-23** | Komitmen budget terserap saat Travel Order terbit dan tidak pulih saat pembayaran dibukukan. | Tahap 5 |
| **FR-24** | Pencatatan transaksi realisasi pembayaran (**Payment Management**) oleh Finance. | Tahap 5 |
| **FR-25** | Mendukung transaksi multi-pembayaran bertahap untuk satu Travel Order. | Tahap 5 |
| **FR-26** | Menghitung otomatis status pembayaran (*Unpaid, Partially Paid, Paid*) dan sisa outstanding. | Tahap 5 |
| **FR-27** | Menyediakan **Finance Dashboard** dengan 10 metrik finansial utama dan filter komprehensif. | Tahap 5 |
| **FR-28** | Menyediakan laporan rekapitulasi outstanding per vendor dan ekspor data ke Excel (.xlsx). | Tahap 5 |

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
11. HR/GA HO dapat menyerahkan dokumen administrasi (*Submit to Finance*) dan Finance dapat mengonfirmasi penerimaan (*Confirm Receipt*).
12. *[Tahap 5]* Finance Dashboard menampilkan 10 indikator utama secara akurat dan sinkron dengan realisasi transaksi.
13. *[Tahap 5]* Plafon kredit vendor berkurang saat pesanan kredit dibuat dan pulih kembali saat pembayaran dibukukan.
14. *[Tahap 5]* Alokasi anggaran vendor terpotong saat Travel Order terbit dan sisa pagu anggaran terpantau akurat.
15. *[Tahap 5]* Finance dapat mencatat transaksi pembayaran multi-tahap dan status pembayaran berubah sesuai nominal.
16. *[Tahap 5]* Rekapitulasi outstanding per vendor dapat difilter dan diekspor ke dalam format file Excel (.xlsx).
17. Seluruh rangkaian automated test suite Feature Travel berjalan 100% lulus (*zero failures, zero errors*).

---

## 22. Roadmap Implementasi Enam Tahap

Roadmap implementasi modul Travel Booking & Finance Handover dibagi secara terstruktur ke dalam 6 tahapan kerja:

### Tahap 1 — Master Vendor Category Contacts
* **Status:** **Selesai (Completed)**.
* **Ruang Lingkup:** Skema basis data kontak kategori vendor (`vendor_category_contacts`), UI form Master Vendor (PIC, Email To, Email CC per kategori), penanganan fallback email, dan isolasi perubahan kontak.

### Tahap 2 — Service Booking per Category
* **Status:** **Selesai (Completed)**.
* **Ruang Lingkup:** Segmentasi Service Booking per kategori saat quotation dipilih, penomoran booking bersuffix (`-FLT`, `-HTL`, `-TRN`, `-OTH`), atomic monthly sequence counter (`travel_booking_sequences`), pencegahan duplikasi package, dan isolasi data layanan.

### Tahap 3 — Microsoft Graph Outbound & Inbound Email per Category
* **Status:** **Selesai (Completed)**.
* **Ruang Lingkup:** Integrasi Microsoft Graph Draft-to-Send aktual, isolasi pengiriman email konfirmasi final per kategori, penanganan timeout & rekonsiliasi Sent Items multi-kriteria, penanganan kondisi ambiguous, validasi ketat alamat pengirim (*strict exact match*), proteksi spoofing display name, dan penautan balasan inbound email ke thread kategori.

### Tahap 4 — Travel Order Register & Idempotent Trigger
* **Status:** **Sedang Berjalan & Menjadi Fokus Aktif Saat Ini (In Progress / Active Focus)**.
* **Ruang Lingkup:**
  1. Pengetatan proses verifikasi berkas tiket/voucher individual (`verifyTicket`).
  2. Pengetatan aksi manual penetapan tiket (`issueTicket`) melarang bypass berkas dokumen fisik.
  3. Pembuatan skema tabel sequence bulanan `travel_order_sequences` dan tabel register `travel_orders`.
  4. Implementasi `TravelOrderService::createOrUpdateFromVerifiedTicket()` bebas race condition dengan pessimistic locking dan 3x retry loop.
  5. Penegasan hubungan 1:1 antara catatan layanan (`travel_booking_services`) dan Travel Order.
  6. Integrasi pencatatan transaksi **Manual Booking** ke dalam Travel Order Register.
  7. Penyempurnaan agregasi status booking kategori dan travel request.
  8. Pembangunan automated test suite komprehensif untuk pengujian Travel Order Register.
* *Batasan Ketat:* **Dilarang** memasukkan implementasi Vendor Budget, Credit Limit, atau Payment Recording ke dalam Tahap 4.

### Tahap 5 — Finance & Vendor Budget Management
* **Status:** **Ditunda (Postponed / Deferred)** — *Akan dimulai setelah seluruh alur Travel Booking Tahap 4 beroperasi stabil*.
* **Ruang Lingkup:**
  1. Pengelolaan Vendor Credit Limit (*Credit Limit, Credit Outstanding, Available Credit*).
  2. Pemisahan skema pembayaran *Credit / Pay Later* vs *Direct Payment / Prepaid*.
  3. Pengelolaan Travel Budget Allocation per vendor dengan periode kustom dan audit trail riwayat perubahan pagu.
  4. Modul Payment Recording oleh Finance (status *Unpaid, Partially Paid, Paid*, pencatatan transaksi multi-payment, bukti bayar).
  5. Pengelolaan Invoice Vendor dan riwayat versi invoice (`travel_order_invoice_histories`).
  6. Workflow permohonan koreksi pasca *Received by Finance* (`travel_order_correction_histories`).
  7. Finance Dashboard & Outstanding Monitoring dengan 10 metrik utama, filter data, dan ekspor Excel.

### Tahap 6 — Final Testing, Security Audit & Regression
* **Status:** **Belum Dimulai (Planned)**.
* **Ruang Lingkup:** Pengujian integrasi menyeluruh antar-seluruh tahapan, regression test lengkap untuk memastikan zero regression pada modul SPD, Project Travel, Employee, dan Leave, verifikasi keandalan concurrent load, serta audit keamanan file storage privat.

---

## 23. Keputusan Bisnis yang Masih Ditunda (Pending Business Decisions)

Berikut adalah daftar keputusan bisnis yang **belum final** dan sengaja **tidak diasumsikan** jawabannya dalam dokumen ini. Poin-poin ini akan didiskusikan dan diputuskan secara resmi bersama pemangku kepentingan bisnis sebelum implementasi Tahap 5 dimulai:

1. **Konsekuensi Sistem saat Travel Budget Allocation Habis:**
   - Apakah sistem wajib memblokir (*hard block*) penerbitan Travel Order baru secara total ketika alokasi anggaran vendor telah terserap 100%, ATAU sistem tetap mengizinkan penerbitan dengan memberikan peringatan (*warning alert*) dan mewajibkan persetujuan khusus (*over-budget approval*) dari manajemen Finance?
2. **Konsekuensi Sistem saat Vendor Credit Limit Terlampaui:**
   - Apakah pemesanan berbasis kredit (*Pay Later*) otomatis ditolak oleh sistem saat *Available Credit* tidak mencukupi, ATAU sistem mengizinkan pemesanan dengan syarat *bypass approval* berjenjang dari Manajemen Direksi/Finance?
3. **Mekanisme Pelepasan Budget saat Travel Order Dibatalkan:**
   - Jika suatu Travel Order yang telah terbit dibatalkan secara sah (*cancelled*), apakah nilai pagu anggaran yang telah terserap (*Budget Utilized*) dikembalikan secara otomatis menambah *Remaining Budget*, ATAU nilai tersebut tetap diakui terpakai dengan catatan jurnal pembatalan tersendiri?
4. **Mekanisme Pembayaran Gabungan (Consolidated Payment):**
   - Bagaimana tata kelola pencatatan jika staf Finance melakukan satu kali pembayaran perbankan gabungan untuk melunasi banyak Travel Order sekaligus dalam satu faktur tagihan berkala vendor rekanan? Apakah menggunakan mekanisme alokasi parsial otomatis, atau pemetaan manual baris-per-baris?

---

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

Sebelum memulai pengkodean pada tahapan baru, detail teknis berikut wajib divalidasi:
1. Kesesuaian kolom database lokal terhadap rancangan tabel baru (`travel_orders` dan `travel_order_sequences`).
2. Kesiapan penautan manifes penumpang layanan bersama pada tampilan antarmuka Travel Order.
3. Struktur form input Manual Booking agar harmonis dengan alur verifikasi dokumen existing.
4. Kompatibilitas indeks unik dan penanganan deadlock database pada saat pembuatan nomor urut berkecepatan tinggi.

---

**Akhir Dokumen — Product Requirements Document (PRD) Travel Booking System EIMS Versi 1.1**
