Logbook PHP + MySQL (Simple)

Cara instal:
1. Upload semua file ke webserver (misal /var/www/html/logbook).
2. Buat database dan import init.sql:
   mysql -u root -p < init.sql
3. Sesuaikan config.php (DB_HOST, DB_USER, DB_PASS).
4. Pastikan folder uploads writable: mkdir uploads; chown www-data:www-data uploads; chmod 755 uploads
5. Register user pertama via register.php, lalu ubah role ke 'admin' di database atau via admin UI.
6. Akses http://your-server/path/login.php

Fitur:
- Register / Login
- CRUD Projects & Tasks
- Input log harian dengan upload bukti
- Progress per anggota (Chart.js)
- Rekap sederhana via SQL GROUP BY (silakan modifikasi)
