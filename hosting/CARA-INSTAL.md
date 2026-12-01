# Cara instal Mudah Website di hosting

Untuk hosting PHP biasa (cPanel, DirectAdmin, Plesk), tanpa Docker dan tanpa terminal.

## Yang dibutuhkan

- **PHP 8.4 atau lebih baru.** Atur di cPanel → *Select PHP Version* atau *MultiPHP Manager*.
- **Ekstensi PHP:** ctype, curl, dom, fileinfo, filter, gd, intl, mbstring, openssl, pdo, tokenizer, xml, serta pdo_sqlite (database SQLite) atau pdo_mysql (MySQL).
- **Database:** SQLite (tanpa pengaturan apa pun) atau database MySQL/MariaDB dari cPanel.

## Langkah instal

1. **Upload dan ekstrak** file zip ini ke folder domain, misalnya `public_html`, atau folder addon domain.
   - **Bisa memilih document root** (addon domain/subdomain): arahkan ke folder `public` di dalamnya. Ini cara terbaik.
   - **Tidak bisa memilih** (domain utama di `public_html`): ekstrak saja semua isinya ke `public_html`. File `.htaccess` di folder utama sudah meneruskan semua permintaan ke `public/` dan memblokir akses ke file aplikasi.
2. **Edit file `.env`** dengan File Manager. File ini tersembunyi; aktifkan *Show Hidden Files*.
   - `APP_URL`: alamat website, misalnya `https://namadomain.com`.
   - `ADMIN_EMAIL` dan `ADMIN_PASSWORD`: akun admin pertama.
   - `SETUP_TOKEN`: isi dengan kata acak minimal 16 karakter.
   - Kalau memakai MySQL, ubah ke `DB_CONNECTION=mysql` lalu isi `DB_HOST`, `DB_DATABASE`, `DB_USERNAME` dan `DB_PASSWORD`. Database dan user-nya dibuat di cPanel → *MySQL Databases*.
   - Kalau ingin form kontak mengirim email, isi bagian `MAIL_` dengan akun email dari hosting.
   - Opsional: `SITE_THEME` untuk template awal, dan `MUDAHCLOUD_KEY` untuk asisten AI.
3. **Jalankan setup:** buka `https://namadomain.com/setup.php?token=ISI_SETUP_TOKEN`. Halaman ini otomatis membuat kunci aplikasi, tabel database, akun admin, halaman contoh dan link folder foto. Setiap baris harus `[ok]`; kalau ada yang `[failed]`, pesannya menjelaskan apa yang perlu diperbaiki.
4. **Masuk ke admin** di `https://namadomain.com/admin/login`.
5. **Kosongkan `SETUP_TOKEN`** di `.env` setelah semuanya berjalan, supaya halaman setup tidak bisa dibuka orang lain.

## Cron job (disarankan)

Di cPanel → *Cron Jobs*, tambahkan cron setiap menit (sesuaikan path folder dan PHP 8.4):

```
* * * * * /usr/local/bin/php /home/USERNAME/public_html/artisan schedule:run >/dev/null 2>&1
```

Cron ini membuat versi kecil dari foto yang tidak diupload lewat editor, supaya website tetap ringan.

## Supaya website cepat

Di cPanel → *MultiPHP INI Editor*, pilih domain website, lalu nyalakan **zlib.output_compression**. Halaman jadi terkirim terkompresi (sekitar 5 kali lebih kecil). Kompresi CSS/JS dan cache browser sudah diatur oleh file `.htaccess` di folder `public`.

## Setelah mengubah `.env`

Pengaturan disimpan di cache. Setelah mengubah `.env`, isi lagi `SETUP_TOKEN`, buka `setup.php?token=...` sekali, lalu kosongkan lagi tokennya. Semua langkah setup aman diulang.

## Update ke versi baru

1. Backup folder website dan database. Kalau memakai SQLite, database-nya ada di `database/database.sqlite`.
2. Upload isi zip versi baru dan timpa file lama, **kecuali** `.env`, folder `storage/` dan `database/database.sqlite`.
3. Jalankan `setup.php?token=...` sekali, untuk perubahan database dan cache.

## Kalau ada masalah

- **Error 500 atau halaman putih:** cek `storage/logs/` dan pastikan PHP 8.4 sudah aktif untuk domain ini.
- **Foto tidak tampil:** folder `public/storage` harus berupa link ke `storage/app/public`. Ada hosting yang mematikan symlink; minta support hosting membuatkan link tersebut.
- **Tampilan berantakan atau aset tidak ditemukan:** pastikan `APP_URL` di `.env` sama persis dengan alamat website (termasuk `https`), lalu jalankan setup lagi.
