# Agenda Kurikulum

Aplikasi Laravel untuk publikasi dan pengelolaan agenda kurikulum sekolah, dengan peran **admin** dan **guru**.

## Instalasi

1. Buat database MySQL bernama `agenda_kurikulum`.
2. Sesuaikan kredensial `DB_*` pada `.env` bila diperlukan.
3. Jalankan perintah berikut:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

4. Buka `http://127.0.0.1:8000`.

## Akun demo

| Peran | Login | Password |
|---|---|---|
| Admin | `admin@sekolah.sch.id` atau `ADM001` | `password123` |
| Guru | `guru@sekolah.sch.id` atau `GURU001` | `password123` |

## Catatan

- Status agenda dihitung otomatis dari tanggal dan jam kegiatan.
- Export Excel menghasilkan file `.xls`; ekspor PDF membuka halaman cetak yang dapat disimpan sebagai PDF dari dialog browser.
- Admin dapat mengelola data siswa melalui menu **Siswa**. Guru dapat melihat statistik dan daftar siswa per rombel atau semua rombel, serta mengunduh Excel setelah menyetujui peringatan kerahasiaan. Sinkronisasi Dapodik menggunakan berkas Excel hasil ekspor peserta didik (`.xlsx`/`.xls`), mencocokkan siswa dengan NISN atau NIPD, dan tidak menghapus data siswa yang tidak disertakan dalam berkas.
- Semua form Laravel memakai CSRF token, validasi server, dan output Blade yang telah di-escape.
- Aplikasi mendukung instalasi PWA melalui tombol install pada browser yang kompatibel. Service worker memerlukan HTTPS atau `localhost`; untuk Laragon, gunakan `http://localhost/.../public/` atau aktifkan SSL untuk domain `.test`. Saat offline, aplikasi menampilkan halaman pemberitahuan offline dan tidak menyimpan halaman/data pengguna.
