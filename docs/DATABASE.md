# Database Tukangsync

PostgreSQL. ID akun (`users.id`) berupa **UUID**; tabel lain memakai bigint.
Semua tabel data proyek memiliki `team_id` (FK `teams`, cascade on delete).

## Tabel

### Platform & SaaS

| Tabel | Isi |
|---|---|
| `users` | akun. `team_id` null = superadmin platform; terisi = anggota tim dengan `peran`. `notifikasi_dibaca_pada` = batas notifikasi yang sudah dibaca |
| `teams` | tim/pelanggan: `slug` (kode 4 karakter, unik), `status` (menunggu/aktif/ditangguhkan), `plan_id`, `lifetime`, `aktif_sampai`, `max_users` |
| `plans` | paket: `harga`, `is_harga_tampil` (false = pelanggan melihat "Hubungi admin"), `durasi_bulan` (null = lifetime), `max_users`, `fitur` (json) |
| `team_payments` | tagihan/pembayaran: `kode` INV-…, `jenis` (pendaftaran/perpanjangan), `nominal`, `status`, `bukti_path` (disk privat), `periode_mulai/selesai`, `dikonfirmasi_oleh` |
| `bank_accounts` | rekening tujuan transfer yang tampil di pendaftaran |
| `admin_contacts` | nomor WhatsApp admin; `utama` = tujuan tombol konfirmasi |
| `settings` | key/value identitas situs |
| `roles`, `permissions`, `model_has_*`, `role_has_permissions` | spatie/permission (panel superadmin) |
| `activity_log` | spatie activitylog (panel superadmin; `subject_id` UUID) |
| `sessions`, `password_reset_tokens`, `cache*`, `jobs`, `job_batches`, `failed_jobs`, `personal_access_tokens` | infrastruktur Laravel/Sanctum |

### Proyek (per tim)

| Tabel | Isi |
|---|---|
| `kegiatan` | proyek: kode (unik per tim), pagu, tarif & hasil taksasi, status, pemberi tugas (`klien_*`) & `konsultan_pengawas` |
| `cash_flows` | arus kas masuk/keluar per proyek |
| `bahan_baku_items` | belanja nyata; opsional `material_id`, `pekerjaan_id` |
| `lampiran` | foto struk dan foto laporan harian (`log_harian_id`), disk privat |
| `kontrak` | surat perjanjian: nomor, jenis, status, nilai, `data` (para pihak, termin, …), `pasal`, `snapshot` (dibekukan saat final) |
| `shop_drawings` → `shop_drawing_revisi` | gambar kerja per disiplin; revisi 0 = R0, berkas di disk privat, hasil tinjauan |
| `master_data` | daftar acuan (satuan, toko, sumber dana) |
| `activity_logs` | jejak aktivitas API per tim |

### RAB (per tim)

| Tabel | Isi |
|---|---|
| `materials` | katalog harga material/upah/alat |
| `analisa`, `analisa_items` | AHSP: resep per 1 satuan pekerjaan (material + koefisien) |
| `bangunan` → `lantai` → `ruangan` | struktur fisik proyek |
| `pekerjaan` | item RAB: komponen, dimensi, satuan, volume, harga, total, progres |
| `pekerjaan_material` | kebutuhan per pekerjaan (salinan harga saat diterapkan) |
| `log_harian` | laporan harian: jam kerja, `cuaca_rinci`, `tenaga_kerja`, `rincian_pekerjaan`, `material`, `alat` (json), K3, rencana besok, `progres_fisik` (potret saat dibuat) |

## ERD

```mermaid
erDiagram
    plans ||--o{ teams : "paket"
    teams ||--o{ users : "anggota"
    teams ||--o{ team_payments : "pembayaran"
    plans ||--o{ team_payments : ""
    bank_accounts ||--o{ team_payments : "rekening tujuan"
    users ||--o{ team_payments : "dikonfirmasi_oleh"

    teams ||--o{ kegiatan : ""
    kegiatan ||--o{ cash_flows : ""
    kegiatan ||--o{ bahan_baku_items : ""
    kegiatan ||--o{ lampiran : ""
    teams ||--o{ master_data : ""
    teams ||--o{ activity_logs : ""

    teams ||--o{ materials : "katalog"
    teams ||--o{ analisa : ""
    analisa ||--o{ analisa_items : "resep"
    materials ||--o{ analisa_items : ""

    kegiatan ||--o{ bangunan : ""
    bangunan ||--o{ lantai : ""
    lantai ||--o{ ruangan : ""
    kegiatan ||--o{ pekerjaan : "item RAB"
    bangunan |o--o{ pekerjaan : "lokasi"
    lantai |o--o{ pekerjaan : "lokasi"
    ruangan |o--o{ pekerjaan : "lokasi"
    analisa |o--o{ pekerjaan : "diterapkan"
    pekerjaan ||--o{ pekerjaan_material : "kebutuhan"
    materials |o--o{ pekerjaan_material : ""
    materials |o--o{ bahan_baku_items : "realisasi"
    pekerjaan |o--o{ bahan_baku_items : ""
    kegiatan ||--o{ log_harian : ""
    log_harian ||--o{ lampiran : "foto"
    kegiatan ||--o{ kontrak : ""
    kegiatan ||--o{ shop_drawings : ""
    shop_drawings ||--o{ shop_drawing_revisi : "R0, R1, …"

    users ||--o{ kegiatan : "created_by"
```

## Migrasi

| Berkas | Isi |
|---|---|
| `0001_01_01_*`, `2026_02_*`–`2026_09_*` | kerangka starter (users UUID, cache, jobs, permission, activity_log, settings) |
| `2026_11_08_000100_create_saas_tables.php` | plans, teams, kolom tim di users, bank_accounts, admin_contacts, team_payments |
| `2026_11_08_000200_create_proyek_tables.php` | kegiatan, cash_flows, master_data, lampiran, activity_logs, personal_access_tokens |
| `2026_11_08_000300_create_rab_tables.php` | materials, analisa, bangunan, lantai, ruangan, pekerjaan, pekerjaan_material, bahan_baku_items, log_harian |
| `2026_11_08_920000_kosongkan_default_rate_kegiatan.php` | default tarif kegiatan = 0 (sama seperti o-api) |
| `2026_12_25_000100_add_is_harga_tampil_to_plans.php` | saklar harga per paket; paket lifetime langsung disembunyikan |
| `2026_12_25_000200_lengkapi_log_harian_dan_klien_proyek.php` | isi laporan harian, pemberi tugas proyek, foto laporan |
| `2026_12_25_000300_create_kontrak_table.php` | kontrak |
| `2026_12_25_000400_create_shop_drawings_tables.php` | shop_drawings, shop_drawing_revisi |
| `2026_12_25_000500_add_notifikasi_dibaca_pada_to_users.php` | penanda notifikasi terbaca |
| `2026_12_25_000600_sembunyikan_harga_semua_paket.php` | harga semua paket disembunyikan, nilai awal saklarnya mati |

Hapus tim: `forceDelete()` menghapus seluruh data tim lewat cascade;
`delete()` (soft delete) hanya menyembunyikannya.
