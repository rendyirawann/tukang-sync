# Changelog

Semua perubahan penting dicatat di sini. Format mengikuti
[Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/), versi mengikuti
[Semantic Versioning](https://semver.org/lang/id/).

## [Unreleased]

### Ditambahkan
- Setup project **Tukangsync**: identitas (nama, logo helm + panah sinkron,
  favicon), dokumentasi `docs/`, `CLAUDE.md`, guideline & skill project di
  `.ai/` dan `.claude/skills/`.
- Skrip deploy server baru untuk `tukang.hustlesync.my.id`
  (`deploy/`, `docs/DEPLOYMENT.md`): FrankenPHP/Octane di port 8010, nginx +
  Let's Encrypt, systemd, cadangan harian.
- Perintah terjadwal `saas:bersihkan-pendaftaran` (harian 02:00).
- **Laporan harian** lengkap (jam kerja, cuaca pagi/siang/sore, tenaga kerja,
  pekerjaan & volume, material masuk, alat, kendala, K3, rencana besok, foto)
  dengan ekspor PDF berkop, progres fisik saat itu, dan kolom tanda tangan.
- **Kontrak**: draft surat perjanjian tersusun otomatis dari data proyek, bisa
  diedit (para pihak, nilai, termin, pasal) dengan pratinjau langsung, PDF
  berlampiran RAB & daftar gambar. Saat difinalkan, isinya dibekukan.
- **Shop drawing**: unggah gambar kerja, revisi R0, R1, …, dan persetujuan
  pengelola (disetujui, disetujui dengan catatan, atau perlu revisi).
- **Ekspor laporan proyek** sebagai PDF berkop dan Excel: RAB (rekapitulasi &
  rincian), progres pekerjaan (tanpa harga, untuk pemberi tugas), kebutuhan
  material & upah, realisasi belanja (periode bisa dipilih), atau semuanya
  sekaligus. Daftar proyek punya ekspor rekap yang mengikuti saringan. PDF
  dibatasi 800 baris; selebihnya diarahkan ke Excel.
- Notifikasi (ikon lonceng), log aktivitas panel tim, tema
  terang/gelap/ikuti sistem, dan menu profil.
- Setelan per paket **Tampilkan harga ke pelanggan**. Bila mati, harga diganti
  "Hubungi admin" di beranda, pendaftaran, status, dan langganan.
- Alat pembuat **gambar kerja dari sketsa** (`alat/gambar-kerja`, dipakai di komputer
  Windows ber-AutoCAD, bukan di server): server MCP untuk AutoCAD, pustaka gambar
  berskala, dan contoh rumah kos (sketsa, DWG, PDF).

### Diubah
- Tampilan panel tim ditulis ulang: sidebar kaca dengan pembagian bagian,
  header berwarna, dasbor bergrafik, tata letak HP/tablet, tombol
  Detail/Ubah/Hapus berlabel dan berwarna beda.
- Semua dropdown punya kolom pencarian (`public/assets/js/pilihan-cari.js`).
- Setiap proses memunculkan penanda memuat dan mengunci tombol sehingga tidak
  terkirim dua kali (`public/assets/js/gerak.js`).
- Harga paket (Bulanan maupun Lifetime) tidak lagi tampil ke pelanggan. Paket
  baru juga dimulai dengan harga tersembunyi.

### Diperbaiki
- Riwayat belanja proyek menampilkan yang terlama di atas; kini yang terbaru.
- Pesan dari server (misalnya "belum ada data") hilang bila unduhan gagal dibuat;
  kini tampil.
- Tombol Keluar tidak lagi menjadi putih saat disorot.

## [2.0.0] - 2026-11-08

Konversi aplikasi tunggal "Transaksi Pekerjaan" (o-api) menjadi SaaS
multi-tim di atas kerangka startertempalt.

### Ditambahkan
- Tim (tenant) dengan kode 4 karakter, scope `MilikTim` + `TimAktif`.
- Paket langganan Bulanan Rp49.000 & Lifetime Rp99.000, maks 4 akun per tim.
- Peran tim: owner, kontraktor, mandor, anggota, viewer.
- Pendaftaran publik `/daftar` → halaman status → konfirmasi WhatsApp.
- Panel superadmin: tim, pembayaran (bukti tempel/unggah, ACC/tolak), paket,
  rekening, kontak WhatsApp, kelola akun tiap tim, ringkasan SaaS di dashboard.
- Panel web tim `/{KODE}`: dashboard, proyek, RAB, katalog, anggota,
  langganan, akun.
- RAB universal: bangunan › lantai › ruangan, item pekerjaan dengan volume
  otomatis, analisa harga satuan (AHSP), kebutuhan material, rekap vs
  realisasi, progres, log harian. Katalog awal 35 material/upah + 12 analisa.
- API RAB (lihat `docs/API-RAB.md`), login API dengan `kode_tim`, kode error
  `TEAM_PENDING`, `TEAM_SUSPENDED`, `SUBSCRIPTION_EXPIRED`.
- Aplikasi Android SaaS (`o-mobile`, applicationId `com.oproject.o_saas`).

### Diubah
- ID akun menjadi UUID; peran lama `superadmin/petugas` dipetakan ke
  pengelola/pelaksana (field `role` lama tetap dikirim untuk kompatibilitas).
- Kop PDF memakai identitas tim.
- Keunikan kode proyek & data master per tim.

### Keamanan
- Isolasi data antartim diuji (akses lintas tim → 404).
- Bukti transfer disimpan di disk privat, hanya dibuka superadmin.
