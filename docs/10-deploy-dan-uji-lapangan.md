# 10 — Deploy dan Uji Lapangan

Catatan operasional untuk T8.5 dan T9.3. Berkas pendukung ada di `deploy/`.

## Produksi (T9.3)

1. Server Ubuntu LTS: Nginx, PHP-FPM 8.3+, MySQL 8, Node LTS, Supervisor. Contoh vhost: `deploy/nginx.conf`.
2. Salin `.env.example` → `.env`, isi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<domain>`, `APP_REGISTRATION_OPEN=false`, kredensial MySQL, `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax`, `SANCTUM_STATEFUL_DOMAINS=<domain>`, `QUEUE_CONNECTION=database`, `LOG_CHANNEL=daily`, `LOG_DAILY_DAYS=14`, mailer sungguhan untuk reset password.
3. `php artisan migrate --force && php artisan db:seed --force` (DemoUserSeeder otomatis dilewati di production), lalu `php artisan gym:import-exercises --images=active`.
4. Deploy berikutnya: `deploy/deploy.sh`.
5. Supervisor: `deploy/supervisor-gympemula-worker.conf`; cron: `deploy/crontab`.
6. Backup: `deploy/backup.sh` (02:00, simpan 14 hari + rclone offsite). Uji restore sebulan sekali: `deploy/restore-test.sh`.
7. Pantau `/up` dengan uptime monitor eksternal. Staging: salinan dengan data uji di balik Cloudflare Access.

**Belum dikerjakan dari kode (butuh server nyata):** provisioning server, sertifikat origin, DNS, uptime monitor, rclone remote.

## Checklist uji lapangan offline (T8.5)

Jalankan di HP nyata (Safari iOS dan Chrome Android), sesi dimulai saat online:

- [ ] Pasang ke layar utama; buka dari ikon (mode standalone).
- [ ] Mulai sesi, kalibrasi satu exercise, catat 2 set.
- [ ] Aktifkan mode pesawat; catat 3 set lagi → indikator "Offline" dan jumlah op tertunda naik.
- [ ] Muat ulang halaman saat offline → posisi exercise dan set tetap ada.
- [ ] Tutup aplikasi sepenuhnya, buka lagi (masih offline) → "Lanjutkan latihan" membuka sesi yang sama.
- [ ] Selesaikan sesi saat offline → ringkasan sementara "Hasil lengkap muncul setelah online".
- [ ] Matikan mode pesawat → antrean terkirim otomatis; ringkasan server menggantikan ringkasan sementara.
- [ ] Cek riwayat: tidak ada set hilang atau dobel.
- [ ] Layar tidak mati selama sesi (Wake Lock; iOS 16.4+).

Keterbatasan diketahui: **Ganti exercise saat sesi butuh koneksi** (server memberi baris sesi baru); getar tidak tersedia di iOS (06 §5.4).
