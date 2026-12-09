# PRD — Website Monitoring Crew, Dokumen & Asuransi

> Dokumen ini disusun dari file `KONSEP_DASAR_PROGRAM.xlsx` (sheet: *crew*, *monitoring dokumen*, *monitoring asuransi*).
> Bagian yang masih berupa asumsi atau butuh konfirmasi ditandai **[ASUMSI]** / **[TANYA]** dan dikumpulkan di bagian 13.

---

## 1. Ringkasan

Website internal untuk memantau tiga hal utama perusahaan armada/kapal:

1. **Crew** — master crew, alokasi ke armada & proyek, absensi harian, mutasi, kasbon/cicilan, dan perhitungan gaji (slip) per periode cut off.
2. **Dokumen armada** — masa berlaku sertifikat/dokumen tiap armada, beserta dashboard dokumen yang sudah/akan expired.
3. **Asuransi** — polis asuransi untuk aset crane dan aset kapal, beserta dashboard polis expired dan armada yang belum punya asuransi.

Setiap modul memiliki **master data sendiri-sendiri**. **Admin** dapat mengatur halaman mana saja yang boleh diakses oleh pegawai, baik pegawai berperan **Input** maupun **Acc (approver)**.

## 2. Tujuan

- Menggantikan pencatatan manual di Excel dengan sistem terpusat.
- Memastikan tidak ada dokumen atau asuransi armada yang lewat masa berlaku tanpa terpantau.
- Mempercepat input absensi harian crew (data default mengikuti hari sebelumnya) dan menghitung gaji otomatis berdasarkan armada, proyek, dan status kehadiran.
- Memberi kontrol akses fleksibel: admin menentukan halaman apa yang bisa dibuka per pegawai/peran.

## 3. Di Luar Lingkup (Fase Ini)

- **Pengelolaan cuti** (di Excel tertulis *"ttg cuti… pending dulu"*). Field jatah cuti tetap disimpan di master crew, tetapi logika saldo/pengajuan cuti ditunda.
- Integrasi mesin absensi, payroll bank, atau e-Faktur/pajak otomatis. **[ASUMSI]**
- Aplikasi mobile native (cukup website responsif). **[ASUMSI]**

## 4. Pengguna & Peran

| Peran | Deskripsi | Kemampuan inti |
|---|---|---|
| **Admin** | Pengelola sistem | Akses semua halaman, kelola user, atur hak akses halaman, kelola semua master, konfigurasi periode cut off |
| **Pegawai – Input** | Menginput data harian/master | Menambah & mengubah data pada halaman yang diizinkan admin; tidak bisa approve |
| **Pegawai – Acc (Approver)** | Menyetujui data yang sudah diinput | Melihat & meng-approve data pada halaman yang diizinkan admin; dapat menolak/mengembalikan data |

Catatan: satu pegawai dapat memiliki peran Input, Acc, atau keduanya (dikonfirmasi di bagian 13).

## 5. Manajemen Hak Akses (Fitur Kunci)

Admin memilih halaman apa saja yang dapat diakses oleh pegawai.

### 5.1 Kebutuhan

- **FR-ACC-01** Admin dapat membuat/menonaktifkan akun pegawai dan menetapkan peran (Input / Acc).
- **FR-ACC-02** Admin melihat **daftar seluruh halaman** sistem dan dapat mencentang halaman mana yang boleh diakses per **pegawai** (opsional: per **peran/grup** sebagai template, lalu bisa di-override per pegawai).
- **FR-ACC-03** Hak akses per halaman dipisah menjadi aksi: **Lihat**, **Tambah**, **Ubah**, **Hapus**, **Approve**. Aksi Approve hanya bisa diberikan kepada pegawai berperan Acc.
- **FR-ACC-04** Menu navigasi hanya menampilkan halaman yang diizinkan; akses langsung via URL ke halaman yang tidak diizinkan ditolak (403) — pengecekan dilakukan di sisi server, bukan hanya di tampilan.
- **FR-ACC-05** Perubahan hak akses berlaku di sesi berikutnya (atau langsung, bila memungkinkan) dan tercatat di **audit log** (siapa mengubah, kapan, sebelum/sesudah).
- **FR-ACC-06** Halaman sensitif (gaji pokok, slip gaji, PIN crew) hanya tampil bila secara eksplisit diizinkan.

### 5.2 Contoh Matriks Hak Akses (diatur admin)

| Halaman | Admin | Pegawai Input A | Pegawai Acc B |
|---|:-:|:-:|:-:|
| Master Crew | L/T/U/H | L/T/U | L |
| Absensi Harian | L/T/U/H/A | L/T/U | L/A |
| Slip Gaji / Cut Off | L/T/U/H | — | L |
| Master Dokumen | L/T/U/H | L/T/U | — |
| Dashboard Dokumen | L | L | L |
| Master Asuransi | L/T/U/H | — | L |
| Dashboard Asuransi | L | — | L |
| Pengaturan Hak Akses | L/T/U/H | — | — |

*(L = Lihat, T = Tambah, U = Ubah, H = Hapus, A = Approve)*

## 6. Modul Crew

### 6.1 Master Crew
Field (dari Excel): **nama, jabatan, PIN, gaji pokok, tanggal hired, jatah cuti, jatah cuti extra bila eligible**.

### 6.2 Master Proyek/Status & Komponen Tunjangan
Setiap proyek/status memiliki komponen upah harian yang berbeda-beda:

| Proyek / Status | Komponen yang melekat |
|---|---|
| Proyek A | tunjangan proyek, premi laut, uang makan |
| Proyek B | tunjangan proyek, premi laut, uang makan |
| Alfa | tunjangan proyek, premi laut, uang makan (nilai dapat 0 — **[TANYA]**) |
| Cuti | tunjangan proyek, premi laut, uang makan (nilai dapat 0 — **[TANYA]**) |
| Mutasi | (perpindahan armada/proyek) |

Admin dapat menambah proyek/status baru dan mengatur nilai tiap komponen.

**Status kehadiran/penempatan** yang dikenali: *not recruited, rumah, HO,* dan *armada terkait* (mis. asp23, asp25, mwt06, dst).

### 6.3 Aturan Bisnis Crew (dari Excel)

1. Semua crew **default berada di Rumah atau HO**.
2. Crew dialokasikan ke **armada** dan **proyek** masing-masing.
3. Tanggal *on hire* tercatat dan menjadi acuan tanggal cuti.
4. Crew **hanya mengikuti upah (tunjangan proyek, premi laut, uang makan) apabila berada di armada dan di proyek**; bila di rumah/HO tidak mendapat komponen tersebut.
5. Kehadiran crew **diinput harian**.
6. Bila ada **mutasi**, dibuat transaksi mutasi di program yang mengubah status/armada/proyek crew (*mutasi out* dari armada lama, *mutasi in* ke armada baru).

### 6.4 Input Harian Kehadiran
- **FR-CRW-01** Halaman input dikelompokkan **per armada** (contoh di Excel: asp23, asp25, mwt06), menampilkan daftar crew, lokasi/proyek (contoh: Dumai, Padang, Samarinda), dan kolom per tanggal.
- **FR-CRW-02** Saat membuka tanggal baru, isian **otomatis terisi default dari hari kemarin** ("sudah muncul default hari kemarin"); petugas hanya mengubah yang berbeda.
- **FR-CRW-03** Status harian yang tersedia: hadir di proyek/lokasi, **alfa**, **cuti**, **mutasi out**, **mutasi in**, rumah, HO.
- **FR-CRW-04** Setelah diisi, data harian **di-approve** oleh pegawai Acc (tombol approve per tanggal per armada). Data yang sudah di-approve terkunci; perubahan hanya oleh admin/dengan pembukaan kunci yang tercatat di audit log.
- **FR-CRW-05** Input dapat **harian atau mingguan** (log mingguan = pengisian beberapa tanggal sekaligus).
- **FR-CRW-06** Mutasi: saat crew di-mutasi, status di hari tersebut berubah menjadi *mutasi out/in* dan penempatan baru berlaku sesuai tanggal efektif.

### 6.5 Kasbon & Cicilan
- **FR-CRW-07** Input **kasbon pribadi** per crew (tanggal, nominal, keterangan).
- **FR-CRW-08** Input **cicilan** per crew (total pinjaman, nominal cicilan per periode, sisa) yang otomatis menjadi potongan per periode.
- **FR-CRW-09** Input **claim** sebagai potongan.

### 6.6 Cut Off & Slip Gaji
- **FR-CRW-10** Perusahaan menentukan **periode cut off**. Pada akhir periode, sistem menarik seluruh dana yang perlu dibayarkan dari data kehadiran yang sudah di-approve.
- **FR-CRW-11** Sistem membuat **slip gaji** per crew dengan struktur berikut (contoh dari Excel):

**Pendapatan**
| Komponen | Contoh |
|---|---:|
| Upah | 5.000.000 |
| Premi laut | 500.000 |
| Tunjangan A | 1.000.000 |
| Tunjangan B | 0 |
| Tunjangan C | 0 |
| **Total pendapatan** | **6.500.000** |

**Pengurang**
| Komponen | Contoh |
|---|---:|
| BPJS | 100.000 |
| Kasbon | 2.000.000 |
| Claim | 500.000 |
| Cicilan | 0 |
| PPh | 100.000 |
| **Total pengurang** | **2.700.000** |

**Gaji bersih (diterima): 3.800.000** (= pendapatan − pengurang)

- **FR-CRW-12** Slip dapat dilihat dan dicetak/diunduh (PDF) oleh pihak yang diizinkan.
- **FR-CRW-13** Setelah periode di-*close*, data absensi dan slip periode itu terkunci.

## 7. Modul Monitoring Dokumen Armada

### 7.1 Master
- **Master Dokumen**: daftar jenis dokumen (contoh: sertifikat konstruksi, sertifikat anti fouling, dst).
- **Master Armada** beserta **jenis aset**: **TB** (tugboat) dan **TK** (tongkang) **[ASUMSI]**.
- **Standar Dokumen per Jenis Aset**: daftar dokumen wajib untuk setiap jenis aset (TB: hingga ±6 dokumen; TK: hingga ±9 dokumen, sesuai Excel; jumlah bisa diubah admin).
- Penanda **"kepentingan untuk SPB"** pada tiap dokumen standar, yaitu dokumen mana yang dibutuhkan untuk penerbitan SPB **[ASUMSI: SPB = Surat Persetujuan Berlayar — TANYA]**.

### 7.2 Data Dokumen per Armada
Untuk tiap armada (contoh: asp23, tk2711) dan tiap dokumen standar, simpan:

| Field | Keterangan |
|---|---|
| Masa berlaku **on** | Tanggal mulai berlaku |
| Masa berlaku **off** | Tanggal berakhir |
| No dokumen | Nomor dokumen |
| Agen pengurus | Pihak yang mengurus perpanjangan |
| Biaya terakhir | Biaya pengurusan terakhir |

- **FR-DOK-01** Saat armada dibuat/dipilih jenis asetnya, daftar dokumen otomatis terbentuk sesuai standar dokumen jenis aset tersebut.
- **FR-DOK-02** Dokumen tambahan di luar standar boleh ditambahkan per armada.
- **FR-DOK-03** (Opsional) Unggah file scan dokumen. **[ASUMSI]**
- **FR-DOK-04** Riwayat perpanjangan tersimpan (masa berlaku, biaya, agen) sehingga "biaya terakhir" dapat dilacak.

### 7.3 Dashboard Monitoring Dokumen
1. **Semua dokumen yang sudah expired.**
2. **Semua dokumen yang akan expired bulan depan** — sebagai **filter utama** (rentang waktu dapat diubah).

Fitur dashboard: filter per armada / jenis aset / jenis dokumen / agen pengurus, penanda warna (expired, segera expired), ekspor ke Excel.

## 8. Modul Monitoring Asuransi

### 8.1 Jenis Aset Crane
Data aset: **merk, tipe, no lambung terdaftar, serial number, no lambung sejenis** (contoh: Kato KR25HV, K19, serial L1234AJ, sejenis K20–K24).

Jenis asuransi crane: **CPM** dan **Marine**, serta **WOB** (sesuai contoh Excel; daftar jenis dapat ditambah admin).

### 8.2 Jenis Aset Kapal
Data aset: **tipe** (TB), **no lambung** (contoh: asp23).

Jenis asuransi kapal: **MHL** dan **PNI** (daftar jenis dapat ditambah admin).

### 8.3 Data Polis (berlaku untuk crane & kapal)

| Field | Contoh |
|---|---|
| Nilai pertanggungan | 1.000.000.000 |
| Masa berlaku **on** | 46388 (tanggal) |
| Masa berlaku **off** | 46752 (tanggal) |
| Nama asuransi | Aswata, MSIG |
| Agen | kbru |

- **FR-ASR-01** Satu aset dapat memiliki beberapa polis (satu per jenis asuransi, mis. CPM + Marine).
- **FR-ASR-02** Master perusahaan asuransi dan master agen dikelola terpisah dan dipilih lewat dropdown.
- **FR-ASR-03** Validasi: tanggal *off* tidak boleh lebih awal dari tanggal *on*.
- **FR-ASR-04** Riwayat polis tersimpan setiap kali diperpanjang.

### 8.4 Dashboard Asuransi
1. **Dashboard Expired** — polis yang sudah expired dan yang akan expired (rentang dapat dipilih).
2. **Dashboard Armada Belum Ada Insurance** — daftar armada/aset yang belum memiliki polis aktif (contoh di Excel: K25, K27, K28).

## 9. Manajemen Sesi & Keamanan (Session & Security)

Karena sistem ini merupakan aplikasi internal yang menyimpan data sensitif (gaji pokok, slip gaji, PIN crew, dokumen kapal, dan polis asuransi), seluruh aspek manajemen sesi dan keamanan wajib diterapkan sejak **Fase 1** (*security by default*).

### 9.1 Manajemen Sesi (Session Management)

- **FR-SEC-01 (Autentikasi & Session Cookie Aman)**: Sesi dikelola di sisi server (*server-side session* atau token dengan mekanisme revokasi di server). Cookie sesi wajib menggunakan flag `HttpOnly`, `Secure` (HTTPS), dan `SameSite=Lax` (atau `Strict`). *Session ID* wajib di-regenerate setiap kali login berhasil dan saat terjadi perubahan hak akses (*anti-session fixation*).
- **FR-SEC-02 (Idle Timeout & Absolute Timeout)**: Sesi otomatis berakhir jika tidak ada aktivitas (*idle timeout*, default 30 menit — dapat dikonfigurasi) dan memiliki batas durasi maksimal (*absolute timeout*, mis. 8–12 jam). Saat sesi habis, pengguna otomatis diarahkan ke halaman login.
- **FR-SEC-03 (Logout & Force Logout)**: Logout wajib menghancurkan sesi di sisi server dan menghapus cookie di browser. Saat admin menonaktifkan akun, mereset password, atau mencabut hak akses sensitif, seluruh sesi aktif akun tersebut langsung di-invalidasi (*force logout*).
- **FR-SEC-04 (Pemantauan & Batas Sesi Aktif)**: Sistem mencatat sesi aktif (IP address, perangkat/User-Agent, waktu login, aktivitas terakhir) agar admin dapat memantau dan memutus sesi mencurigakan. Opsi pembatasan login bersamaan (*single/limited concurrent session*) dikonfirmasi di bagian 13 **[TANYA]**.

### 9.2 Anti Tembak Domain / URL Langsung (Auth Guard & Proteksi Endpoint)

- **FR-SEC-05 (Default-Deny Auth Middleware)**: Seluruh halaman, endpoint API, dan route ekspor (Excel/PDF) wajib dijaga middleware autentikasi di sisi server (*default-deny*). Hanya halaman `/login` (beserta aset minimal untuk login) yang dapat diakses tanpa sesi aktif.
  - Akses langsung ke URL halaman terproteksi tanpa login wajib di-redirect ke `/login` (dengan validasi parameter redirect hanya ke path internal — *anti-open redirect*).
  - Akses langsung ke endpoint API/AJAX tanpa login wajib ditolak dengan status `401 Unauthorized` tanpa mengembalikan payload data apa pun.
- **FR-SEC-06 (Proteksi File Privat — Anti Direct File Access)**: File scan dokumen armada, polis asuransi, dan PDF slip gaji **tidak boleh disimpan di folder publik** yang dapat diakses langsung lewat URL. Setiap preview/unduhan file wajib melewati endpoint terproteksi yang memeriksa status login dan hak akses halaman sebelum mengirimkan file (*streamed download*).
- **FR-SEC-07 (Anti-IDOR / Validasi Akses per Objek)**: Setiap permintaan data berdasarkan ID (mis. slip gaji, dokumen, polis) wajib memverifikasi hak akses di sisi server agar pengguna tidak dapat menebak atau memanipulasi ID di URL untuk mengakses data di luar wewenangnya.
- **FR-SEC-08 (Cache-Control Anti Back-Button Leak)**: Seluruh halaman terautentikasi dan respons API sensitif mengirim header `Cache-Control: no-store, no-cache, must-revalidate, private` dan `Pragma: no-cache` agar halaman sensitif tidak muncul kembali saat tombol *Back* browser ditekan setelah logout.

### 9.3 Anti-Dorking & Penyembunyian Jejak (Anti-Reconnaissance)

- **FR-SEC-09 (Blokir Indexing Mesin Pencari)**:
  - Menyediakan file `robots.txt` dengan aturan `User-agent: *` dan `Disallow: /` agar seluruh domain internal tidak di-crawl mesin pencari.
  - Mengirim header HTTP `X-Robots-Tag: noindex, nofollow, noarchive, nosnippet` di seluruh respons serta tag `<meta name="robots" content="noindex, nofollow">` di seluruh halaman HTML.
- **FR-SEC-10 (Disable Directory Listing & Blokir File Sensitif)**:
  - *Directory listing* (`Options -Indexes` / `autoindex off`) wajib dimatikan di web server.
  - Akses ke file/direktori sensitif (`.env`, `.git`, `.agents`, file konfigurasi, `composer.json`/`package.json`, file backup `.sql`/`.zip`/`.bak`, dan file log) diblokir total di level web server (mengembalikan `404` atau `403`).
- **FR-SEC-11 (Hardening Error Page & Anti-Fingerprinting)**:
  - Mode debug (`APP_DEBUG`, stack trace, detail query database) wajib nonaktif di lingkungan produksi.
  - Menggunakan halaman error kustom yang generik (`403`, `404`, `500`) tanpa membocorkan versi framework, path server, atau pesan error internal.
  - Menyembunyikan/menghapus header identitas server (`Server`, `X-Powered-By`) agar tidak mudah terdeteksi oleh Google Dorking maupun automated scanner.
- **FR-SEC-12 (Proteksi Endpoint Sensitif & Anti-User Enumeration)**:
  - Tidak mengekspos halaman dokumentasi API (Swagger/OpenAPI), `phpinfo`, atau tool debug di produksi.
  - Pesan gagal login bersifat generik (*"Username atau password salah"*) tanpa memberi tahu apakah akun terdaftar atau tidak.

### 9.4 Keamanan Aplikasi Web & Data (Defense in Depth)

- **FR-SEC-13 (Anti Brute-Force & Rate Limiting)**: Menerapkan *rate limiting* pada endpoint login (mis. maksimal 5 percobaan gagal per IP/akun dalam 15 menit → lockout sementara dan dicatat di audit log) serta *rate limiting* umum pada API/ekspor.
- **FR-SEC-14 (Proteksi OWASP Top 10)**:
  - **SQL Injection**: seluruh akses database wajib menggunakan *parameterized query* / ORM (*prepared statements*).
  - **XSS**: auto-escaping pada tampilan dan sanitasi input.
  - **CSRF**: token CSRF wajib pada seluruh form dan request pengubah data (`POST`, `PUT`, `PATCH`, `DELETE`).
  - **Keamanan Upload File**: validasi ekstensi dan MIME type asli (hanya PDF/JPG/PNG), batas ukuran file, rename file secara acak di server, dan simpan di luar webroot.
- **FR-SEC-15 (HTTPS & HTTP Security Headers)**:
  - Wajib HTTPS (TLS) dengan HSTS (`Strict-Transport-Security`).
  - Menerapkan header keamanan: `Content-Security-Policy (CSP)`, `X-Frame-Options: DENY` (anti-clickjacking), `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer` (atau `strict-origin-when-cross-origin`), dan `Permissions-Policy`.
- **FR-SEC-16 (Kebijakan Password & Perlindungan Data Sensitif)**:
  - Password di-hash menggunakan algoritma kuat (*Argon2id* atau *bcrypt*) dengan kebijakan kompleksitas minimum dan opsi wajib ganti password pada login pertama.
  - PIN crew dan data gaji dienkripsi/di-hash sesuai kebutuhan dan tidak pernah dicatat dalam plaintext pada log aplikasi maupun parameter URL (*query string*).

## 10. Kebutuhan Non-Fungsional

- **Keamanan**: seluruh standar pada bagian 9 (manajemen sesi, auth guard, anti-dorking, enkripsi data sensitif, dan proteksi OWASP) wajib terpenuhi dan diuji sebelum rilis produksi.
- **Audit log**: semua perubahan penting (login gagal berulang, force logout, hak akses, approve, perubahan gaji, perubahan dokumen/polis) mencatat siapa, kapan, IP address, dan nilai lama → baru.
- **Kinerja**: halaman input harian dengan puluhan crew termuat < 3 detik.
- **Responsif**: dapat dipakai dari laptop dan HP (khususnya input & dashboard).
- **Ekspor**: tabel dan dashboard dapat diekspor ke Excel/PDF.
- **Backup**: backup database terjadwal (terenkripsi dan tidak disimpan di folder publik web).
- **Notifikasi** *(opsional, fase lanjut)*: pengingat otomatis dokumen/asuransi menjelang expired lewat email/WhatsApp.

## 11. Struktur Halaman / Menu

| Grup | Halaman |
|---|---|
| Dashboard | Dashboard Dokumen Expired · Dashboard Asuransi Expired · Dashboard Armada Belum Asuransi |
| Master Crew | Crew · Jabatan · Proyek/Status & Komponen Tunjangan · Armada |
| Transaksi Crew | Input Harian Kehadiran · Approve Kehadiran · Mutasi · Kasbon · Cicilan · Claim |
| Penggajian | Periode Cut Off · Slip Gaji |
| Master Dokumen | Jenis Dokumen · Standar Dokumen per Jenis Aset · Dokumen per Armada |
| Master Asuransi | Aset Crane · Aset Kapal · Jenis Asuransi · Perusahaan Asuransi · Agen · Polis |
| Pengaturan | Pegawai/User · **Hak Akses Halaman** · Sesi Aktif · Audit Log |

## 12. Rancangan Data (Garis Besar)

- **Akses & Keamanan**: `users`, `roles`, `pages`, `user_page_permissions` (user_id, page_id, can_view/create/edit/delete/approve), `user_sessions` (session_id, user_id, ip_address, user_agent, last_activity, expires_at, revoked_at), `login_attempts` (username/ip, attempted_at, success), `audit_logs`
- **Crew**: `crews`, `jabatan`, `proyek_status`, `proyek_status_komponen`, `armada`, `jenis_aset`, `alokasi_crew` (crew, armada, proyek, tgl mulai/akhir), `absensi_harian` (tanggal, crew, armada, proyek/status, status approval, input_by, approved_by), `mutasi`, `kasbon`, `cicilan`, `claim`
- **Penggajian**: `periode_cutoff`, `slip_gaji`, `slip_gaji_detail` (jenis: pendapatan/pengurang, komponen, nominal)
- **Dokumen**: `jenis_dokumen`, `standar_dokumen` (jenis_aset, jenis_dokumen, untuk_spb), `dokumen_armada` (armada, jenis_dokumen, no_dokumen, berlaku_on, berlaku_off, agen, biaya_terakhir, file)
- **Asuransi**: `aset_crane`, `jenis_asuransi`, `perusahaan_asuransi`, `agen`, `polis` (aset, jenis_asuransi, nilai, berlaku_on, berlaku_off, perusahaan, agen)

## 13. Pertanyaan Terbuka / Perlu Konfirmasi

1. **Peran**: apakah satu pegawai bisa sekaligus Input dan Acc? Apakah hak akses diatur per pegawai, per grup peran, atau keduanya?
2. **Approve absensi**: approve dilakukan per tanggal per armada, atau per crew? Siapa yang boleh membuka kunci data yang sudah di-approve?
3. **PIN crew**: fungsinya apa (login crew, verifikasi absen, hal lain)? Apakah crew juga akan login ke sistem?
4. **Status Alfa / Cuti**: apakah tunjangan proyek, premi laut, uang makan otomatis 0, atau ada potongan (misal alfa memotong upah pokok)?
5. **Perhitungan upah**: apakah upah pokok dibayar penuh per periode, sedangkan tunjangan dihitung per hari kehadiran? Bagaimana prorata untuk crew mutasi di tengah periode?
6. **BPJS dan PPh**: input manual per crew atau dihitung otomatis dengan tarif tertentu?
7. **Tunjangan A/B/C** pada slip: apakah sama dengan komponen Proyek A/B (tunjangan proyek)? Mohon dijelaskan pemetaannya.
8. **Singkatan**: konfirmasi TB = tugboat, TK = tongkang, SPB = Surat Persetujuan Berlayar, CPM = Contractor's Plant & Machinery, WOB, MHL = Marine Hull, PNI = P&I.
9. **No lambung sejenis** pada aset crane (K20–K24): apakah satu polis berlaku untuk beberapa unit sejenis, atau tiap unit punya polis sendiri?
10. **Periode cut off**: tanggal berapa (mis. 25–24) dan apakah bisa berbeda per armada/proyek?
11. **Notifikasi** expired dokumen/asuransi: perlu di fase pertama atau fase lanjut?
12. **Cuti**: kapan fitur cuti (saldo, pengajuan, jatah extra) akan dibahas?
13. **Keamanan & Sesi**: apakah satu akun boleh login di beberapa perangkat bersamaan atau dibatasi 1 sesi aktif? Berapa durasi *idle timeout* yang diinginkan (default 30 menit), dan apakah akses domain akan dibatasi ke IP/VPN kantor atau terbuka di internet publik?

## 14. Rencana Fase

| Fase | Cakupan |
|---|---|
| **Fase 1** | Login, **manajemen sesi & keamanan** (auth guard / anti tembak URL, anti-dorking, security headers, rate limiting), user, **hak akses halaman**, master dasar (armada, jenis aset, crew, proyek/status) |
| **Fase 2** | Modul Dokumen + Asuransi beserta dashboard expired & proteksi unduhan file privat |
| **Fase 3** | Input harian kehadiran + approve + mutasi |
| **Fase 4** | Kasbon, cicilan, claim, cut off, slip gaji |
| **Fase 5** | Notifikasi expired, ekspor lanjutan, cuti |

## 15. Kriteria Keberhasilan

- Admin dapat mengatur halaman yang boleh diakses tiap pegawai, dan pegawai tidak dapat membuka halaman di luar izinnya (termasuk lewat URL langsung).
- Pengguna yang **belum login** tidak dapat mengakses halaman, endpoint API, maupun file privat apa pun lewat URL langsung (otomatis redirect ke `/login` atau ditolak `401`).
- Sesi otomatis kedaluwarsa saat *idle timeout*, logout membersihkan sesi di server, dan tombol *Back* browser tidak menampilkan ulang halaman sensitif.
- Anti-dorking aktif dan terverifikasi: `robots.txt` memblokir semua crawler, header `X-Robots-Tag: noindex, nofollow` aktif, *directory listing* mati, file sensitif (`.env`, `.git`, backup) tidak dapat diakses, dan error produksi tidak membocorkan stack trace/versi server.
- Seluruh dokumen dan polis expired / expired bulan depan tampil benar di dashboard.
- Armada tanpa asuransi aktif langsung terlihat di dashboard.
- Input harian per armada terisi default dari hari kemarin dan bisa di-approve.
- Slip gaji hasil sistem sama dengan hitungan manual Excel untuk periode uji coba.
