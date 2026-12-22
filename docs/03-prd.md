# 03 — PRD V1

Status: final untuk V1 · 22 Desember 2026
Bergantung pada: `01-product-discovery.md`, `02-workout-logic.md`

## 1. Tujuan V1

Pemilik proyek, sebagai pemula total, bisa menjalani 12 minggu pertama di gym hanya dengan Kalibra: tahu apa yang dilakukan di setiap sesi, memakai beban yang aman, dan melihat kemajuannya.

### Ukuran keberhasilan (pemakaian pribadi, 12 minggu)

| Ukuran | Target |
| --- | --- |
| Sesi yang dihitung (STR-05) | ≥ 75% dari rencana |
| Sesi tanpa perlu membuka aplikasi/sumber lain untuk tahu cara melakukan gerakan | ≥ 90% |
| Mencatat satu set di Sesi Aktif | ≤ 3 ketukan setelah target terisi otomatis |
| Gerakan utama (slot 1–3) dengan beban naik dari kalibrasi ke minggu 12 | 3 dari 3 per sesi |
| Data hilang karena sinyal jelek | 0 set |

## 2. Ruang lingkup

### Masuk V1

Semua fitur bertanda V1 di bagian 4. Ringkasnya: akun, onboarding, generator program, kalibrasi, Sesi Aktif (dengan offline), progresi dan penyesuaian otomatis, library ~900 exercise dengan ~40 Panduan Pemula, progres dasar, profil, PWA yang bisa di-install.

### Non-goals V1 (eksplisit tidak dibuat)

- AI / chatbot dalam bentuk apa pun
- Fitur sosial, berbagi, leaderboard
- Langganan, pembayaran, panel admin pengguna
- Panel admin konten (konten diisi lewat seeder/command)
- Nutrisi, kalori, rencana makan
- Pelacakan berat badan dan ukuran tubuh (V2)
- Integrasi wearable / Apple Health / Google Fit
- Program lanjutan setelah fase 3, program custom buatan pengguna
- Notifikasi push (V2)
- Multi-bahasa (V1 hanya Bahasa Indonesia; data sumber exercise tetap Inggris)
- Aplikasi native iOS/Android

## 3. Pengguna

| Peran | Keterangan V1 |
| --- | --- |
| Pemula | Satu-satunya peran pengguna. Bisa mendaftar sendiri. |
| Pengelola | Developer; mengelola konten lewat seeder dan artisan command, tanpa UI admin. |

Registrasi terbuka bisa dimatikan lewat konfigurasi (`APP_REGISTRATION_OPEN`) supaya V1 bisa dipakai pribadi di server publik.

## 4. User stories dan acceptance criteria

Format: "Sebagai pemula, saya ingin … supaya …". Kriteria memakai Given/When/Then. Aturan latihan dirujuk dengan ID dari `02-workout-logic.md`.

### 4.1 Akun

**US-01 — Daftar dan masuk.** Sebagai pemula, saya ingin membuat akun dengan email dan password supaya data latihan saya tersimpan.
- Given registrasi terbuka, When saya mengisi nama, email, password (≥8 karakter) yang valid, Then akun dibuat dan saya diarahkan ke onboarding.
- Given akun ada, When saya masuk dengan benar, Then saya diarahkan ke Beranda (atau onboarding kalau belum selesai).
- Given saya lupa password, When saya meminta reset, Then email reset terkirim.
- Given registrasi ditutup, When halaman daftar dibuka, Then muncul pesan bahwa pendaftaran belum dibuka.

### 4.2 Onboarding

**US-02 — Isi profil singkat.** Sebagai pemula, saya ingin menjawab sedikit pertanyaan sederhana supaya program sesuai kondisi saya.
- Given saya baru daftar, When onboarding dimulai, Then pertanyaan tampil satu per layar, maksimal 6 layar: (1) tujuan, (2) hari per minggu, (3) durasi per sesi, (4) equipment yang tersedia, (5) gerakan/bagian tubuh yang ingin dihindari (opsional), (6) data diri opsional (tahun lahir, tinggi, berat).
- Given layar tujuan, Then pilihan tampil dengan bahasa sederhana: "Turun berat badan" (`fat_loss`), "Membentuk otot" (`muscle`), "Lebih kuat" (`strength`), "Kencang & bentuk badan" (`recomposition`), "Sehat & bugar" (`general`), "Stamina" (`endurance`).
- Given layar hari per minggu, When saya memilih 4 atau lebih, Then tampil penjelasan STR-01 dan nilai disimpan sebagai 3.
- Given layar durasi, Then pilihan: 30, 45, 60, 75, 90 menit.
- Given layar equipment, Then tampil daftar equipment bergambar, dikelompokkan (mesin, beban bebas, kabel, lainnya), dengan tombol "Pilih yang umum ada di gym" yang mencentang paket default.
- Given layar data diri, Then ada tombol "Lewati".
- Given layar terakhir dijawab, When saya menekan "Buat program", Then generator berjalan (GEN-01..04) dan saya melihat ringkasan program.

**US-03 — Disclaimer kesehatan.** Sebagai pemula, saya ingin tahu batasan aplikasi supaya saya latihan dengan aman.
- Given onboarding, When sebelum layar pertama, Then tampil layar disclaimer singkat: aplikasi bukan pengganti pelatih atau tenaga medis; temui dokter dulu kalau punya kondisi kesehatan atau cedera. Tombol "Saya mengerti" wajib ditekan; waktu persetujuan disimpan.

**US-04 — Program gagal dibuat.** Sebagai pemula, saya ingin tahu kalau equipment saya kurang supaya bisa memperbaikinya.
- Given equipment terlalu sedikit (GEN-04), When "Buat program" ditekan, Then tampil pesan yang menyebut slot yang kosong dan equipment yang disarankan, dengan tombol kembali ke layar equipment.

### 4.3 Beranda

**US-05 — Tahu latihan hari ini.** Sebagai pemula, saya ingin langsung melihat sesi berikutnya supaya tidak bingung saat sampai di gym.
- Given program aktif, When Beranda dibuka, Then tampil kartu sesi berikutnya: "Sesi A" / "Sesi B", perkiraan durasi (DUR-01), jumlah exercise, dan tombol besar "Mulai latihan".
- Given ada sesi yang sedang berjalan (belum selesai), Then kartu berubah menjadi "Lanjutkan latihan".

**US-06 — Tahu posisi di perjalanan.** Sebagai pemula, saya ingin melihat posisi saya di 12 minggu supaya termotivasi.
- Given program aktif, Then Beranda menampilkan fase, nama fase, dan progres "sesi ke-X dari Y" untuk fase itu dan untuk seluruh perjalanan.

**US-07 — Lihat minggu ini.** Sebagai pemula, saya ingin melihat berapa sesi yang sudah saya jalani minggu ini.
- Then Beranda menampilkan titik per rencana sesi minggu ini (Senin–Minggu): terisi untuk sesi yang dihitung, kosong untuk sisanya. Tidak ada tampilan "gagal" atau warna merah.

**US-08 — Pesan penyesuaian.** Sebagai pemula, saya ingin tahu kalau ada tawaran perubahan supaya bisa memutuskan.
- Given ada penawaran aktif (ADJ-02, ADJ-08, PHS-03, PRG-13), Then Beranda menampilkan kartu penawaran dengan tombol "Terima" dan "Nanti saja". Pilihan disimpan.

### 4.4 Program

**US-09 — Lihat isi program.** Sebagai pemula, saya ingin melihat isi Sesi A dan B supaya tahu apa yang akan saya lakukan.
- Then halaman Program menampilkan tab Sesi A dan Sesi B; tiap exercise menampilkan nama Indonesia, gambar kecil, set × rentang repetisi, beban kerja sekarang (atau "dikalibrasi di sesi pertama"), dan istirahat.

**US-10 — Peta fase.** Sebagai pemula, saya ingin memahami tujuan tiap fase.
- Then halaman Program menampilkan 4 fase dengan nama, rentang sesi, satu kalimat tujuan, dan penanda fase saat ini.

**US-11 — Tukar exercise.** Sebagai pemula, saya ingin mengganti exercise kalau mesinnya tidak ada atau terasa tidak cocok.
- Given halaman Program atau Sesi Aktif, When saya menekan "Ganti" pada exercise, Then tampil kandidat slot yang sama yang lolos GEN-02, dengan alasan singkat. When saya memilih satu, Then exercise baru dipakai sampai akhir fase dan ditandai perlu kalibrasi (CAL-01).
- Given tidak ada kandidat lain, Then tampil "Belum ada alternatif dengan equipment kamu" dan tautan ke pengaturan equipment.

**US-12 — Riwayat penyesuaian.** Sebagai pemula, saya ingin tahu kenapa beban saya berubah.
- Then setiap exercise di halaman Program punya tautan "Riwayat" yang menampilkan daftar perubahan (tanggal, dari → ke, pesan dari `reason_code`), terbaru di atas.

**US-13 — Ubah jadwal.** Sebagai pemula, saya ingin mengubah hari per minggu atau durasi.
- When saya mengubah frekuensi atau durasi di Profil, Then program memakai nilai baru mulai sesi berikutnya (STR-06, DUR-02), dan perubahan dicatat di riwayat penyesuaian.

### 4.5 Library

**US-14 — Cari exercise.** Sebagai pemula, saya ingin mencari exercise supaya bisa belajar sebelum ke gym.
- Then halaman Library punya pencarian nama (Indonesia dan Inggris) dan filter: otot utama, equipment, tingkat (pemula/menengah/mahir), "Panduan Pemula saja".
- Then hasil memakai paginasi 30 per halaman; exercise berpanduan tampil dengan label "Panduan Pemula" dan diurutkan lebih dulu.

**US-15 — Detail exercise.** Sebagai pemula, saya ingin melihat cara melakukan gerakan.
- Given exercise berpanduan, Then tampil: gambar posisi awal dan akhir, otot utama dan pendukung, lalu Panduan Pemula (tujuan, cara mengatur mesin, langkah, "rasanya harus di mana", kesalahan umum, tanda harus berhenti, pernapasan).
- Given exercise tanpa panduan, Then tampil gambar, otot, equipment, dan instruksi asli berbahasa Inggris dengan catatan "Panduan berbahasa Indonesia belum tersedia".
- Then setiap halaman detail menampilkan atribusi sumber data.

**US-16 — Kamus istilah.** Sebagai pemula, saya ingin memahami istilah gym.
- Then Library punya halaman Kamus (20–30 istilah). Istilah yang muncul di Panduan Pemula bisa diketuk untuk melihat artinya.

### 4.6 Sesi Aktif

**US-17 — Mulai sesi.** Sebagai pemula, saya ingin memulai sesi dan langsung dipandu.
- When "Mulai latihan" ditekan, Then sesi dibuat dengan `sequence_no` berikutnya; ADJ-06/ADJ-07 diterapkan kalau perlu (dengan pesan); layar pertama adalah langkah pemanasan 5 menit (STR-08) dengan tombol "Lewati pemanasan".

**US-18 — Satu exercise per layar.** Sebagai pemula, saya ingin fokus pada satu gerakan.
- Then setiap exercise tampil di satu layar: nama, gambar, posisi "exercise 2 dari 5", daftar set dengan target beban dan repetisi terisi otomatis, tombol "Cara melakukan", tombol "Ganti".
- Then tombol utama berukuran minimal 56 px tinggi dan bisa dijangkau ibu jari (bagian bawah layar).

**US-19 — Catat set.** Sebagai pemula, saya ingin mencatat set dengan cepat.
- Given set dengan target, When saya menekan "Selesai" pada set itu tanpa mengubah angka, Then set dicatat dengan nilai target.
- When saya mengubah beban atau repetisi, Then tersedia tombol −/+ (step beban sesuai CAL-10, repetisi ±1) dan input angka.
- After set dicatat, Then muncul pertanyaan "Masih bisa berapa kali lagi dengan gerakan yang benar?" dengan 3 tombol (P-02), plus tautan kecil "Teknik terasa salah" dan "Tidak nyaman / nyeri".
- Then jawaban wajib dipilih sebelum set berikutnya, kecuali untuk `cardio`.

**US-20 — Timer istirahat.** Sebagai pemula, saya ingin tahu kapan mulai set berikutnya.
- After jawaban set dipilih, Then timer istirahat mulai otomatis sesuai parameter fase, dengan tombol +15 detik dan "Lewati". When timer habis, Then perangkat bergetar (kalau didukung) dan layar menandai set berikutnya.
- Given layar terkunci atau tab di latar belakang, When kembali, Then sisa waktu tetap benar (dihitung dari timestamp, bukan hitungan mundur di memori).

**US-21 — Kalibrasi di sesi.** Sebagai pemula, saya ingin beban awal ditentukan dengan aman.
- Given exercise belum punya beban kerja (CAL-01), Then layar exercise memulai alur kalibrasi: penjelasan singkat, beban percobaan (bisa diubah), "Lakukan 10 repetisi", lalu 4 pilihan jawaban (CAL-05).
- Then sistem mengikuti CAL-05..08 dan menampilkan "Beban kerja kamu: X kg" sebelum set kerja.
- Then tersedia "Saya sudah tahu bebannya" untuk mengisi sendiri (CAL-09).

**US-22 — Tidak nyaman atau nyeri.** Sebagai pemula, saya ingin aplikasi bereaksi kalau gerakan terasa salah.
- When saya memilih "Tidak nyaman", Then ADJ-04 dijalankan.
- When saya memilih "Nyeri", Then ADJ-05 dijalankan; pesan keamanan tampil sebelum pilihan lain; sisa set exercise itu dilewati.

**US-23 — Selesai dan ringkasan.** Sebagai pemula, saya ingin tahu hasil sesi saya.
- When saya menekan "Selesai latihan", Then evaluasi pasca-sesi berjalan (PRG, ADJ-09) dan tampil ringkasan: durasi, jumlah set, daftar perubahan target dengan pesan dari `reason_code`, dan kalimat penutup sesuai fase.
- Given ada set yang belum dicatat, When "Selesai latihan" ditekan, Then tampil konfirmasi "Ada X set belum dicatat. Selesaikan sekarang?".

**US-24 — Tetap jalan saat offline.** Sebagai pemula, saya ingin tetap bisa mencatat walau sinyal hilang.
- Given sesi sudah dimulai saat online, When koneksi hilang, Then semua aksi Sesi Aktif (catat set, jawab, timer, pindah exercise, ganti exercise dari kandidat yang sudah dimuat, selesai sesi) tetap berfungsi.
- Then ada indikator kecil "Offline — data tersimpan di HP" dan jumlah perubahan yang belum terkirim.
- When koneksi kembali, Then data terkirim otomatis tanpa duplikasi (idempoten), dan ringkasan pasca-sesi ditampilkan dari hasil server.
- Given sesi diselesaikan saat offline, Then tampil ringkasan sementara (tanpa perubahan target) dengan pesan "Hasil lengkap muncul setelah online".

**US-25 — Lanjutkan sesi.** Sebagai pemula, saya ingin melanjutkan sesi kalau aplikasi tertutup.
- Given sesi belum selesai, When aplikasi dibuka lagi, Then Beranda menawarkan "Lanjutkan latihan" ke exercise dan set terakhir.
- Given sesi belum selesai lebih dari 12 jam, Then sesi otomatis diselesaikan dengan data yang ada saat sesi berikutnya dimulai.

### 4.7 Progres

**US-26 — Riwayat sesi.** Sebagai pemula, saya ingin melihat semua sesi saya.
- Then halaman Progres menampilkan daftar sesi (tanggal, A/B, durasi, jumlah set), terbaru di atas; ketuk untuk detail per exercise per set.

**US-27 — Grafik beban per exercise.** Sebagai pemula, saya ingin melihat beban saya naik.
- Then setiap exercise yang pernah dilakukan punya grafik garis beban kerja per sesi, dengan satu kalimat penjelasan, misalnya "Naik 15 kg sejak kalibrasi (6 minggu)".

**US-28 — Konsistensi.** Sebagai pemula, saya ingin melihat seberapa rutin saya.
- Then halaman Progres menampilkan sesi yang dihitung per minggu dibanding rencana, 12 minggu terakhir, dalam bentuk batang.

**US-29 — Personal record.** Sebagai pemula, saya ingin tahu rekor saya.
- Then setiap exercise `weight_reps` menampilkan beban tertinggi untuk ≥ `rep_min` repetisi. Ringkasan sesi menandai PR baru dengan kalimat singkat.

### 4.8 Profil

**US-30 — Ubah data.** Sebagai pemula, saya ingin mengubah tujuan, jadwal, equipment, dan gerakan yang dihindari.
- Then perubahan tujuan dan equipment berlaku untuk pemilihan exercise berikutnya (pergantian fase atau tukar), bukan mengganti exercise yang sedang dipakai, kecuali exercise itu sekarang membutuhkan equipment yang dihapus — maka generator memilih ulang slot itu dan menandai perlu kalibrasi.
- Then setiap exercise bisa diatur ukuran step-nya (CAL-10) dari halaman Program.

**US-31 — Kelulusan.** Sebagai pemula, saya ingin merasa selesai setelah 12 minggu.
- Given `counted_sessions` melewati batas fase 3, Then layar kelulusan tampil sekali: total sesi, kenaikan beban gerakan utama, dan penjelasan bahwa program tetap berjalan (STR-07).

## 5. Kebutuhan non-fungsional

| Area | Kebutuhan |
| --- | --- |
| Perangkat | Mobile-first, layar 360–430 px; tetap layak di desktop |
| Ergonomi | Sesi Aktif bisa dipakai satu tangan; target sentuh ≥ 48 px, tombol utama ≥ 56 px |
| Performa | Layar Sesi Aktif interaktif < 2 detik di 4G; aksi catat set < 100 ms (lokal dulu) |
| Offline | US-24; aset aplikasi di-cache; gambar exercise sesi berjalan di-cache saat sesi dimulai |
| Bahasa | Bahasa Indonesia sederhana; istilah teknis disertai penjelasan atau tautan kamus |
| Aksesibilitas | Kontras teks ≥ 4.5:1; mode gelap; tidak bergantung pada warna saja |
| Privasi | Data hanya milik pengguna; tidak ada pelacak pihak ketiga; bisa ekspor (V2) dan hapus akun (V1) |
| Keamanan | Lihat `06-architecture.md` bagian keamanan |
| Zona waktu | Default Asia/Jakarta; bisa diubah di Profil |

## 6. Batasan keamanan latihan

- Disclaimer wajib di onboarding (US-03) dan di footer halaman Panduan.
- Tidak ada saran medis, diagnosis, atau rehabilitasi (ADJ-12).
- Tanda nyeri selalu menghentikan exercise (ADJ-05).
- Gerakan yang ditandai `needs_supervision` di konten menampilkan saran belajar dengan pendampingan.

## 7. Asumsi dan pertanyaan terbuka

| No | Asumsi / pertanyaan | Dampak kalau salah |
| --- | --- | --- |
| 1 | Gym yang dipakai punya leg press, chest press, lat pulldown, cable row, shoulder press, leg curl, dumbbell | Generator memakai fallback; perlu cek equipment gym sebenarnya |
| 2 | 3 jawaban RIR cukup dimengerti pemula | Ubah label setelah 2 minggu pemakaian |
| 3 | Gambar free-exercise-db cukup jelas tanpa video | Tambah video/ilustrasi sendiri di V2 |
| 4 | Pemakaian pribadi tidak butuh email terkirim sungguhan selain reset password | Konfigurasi mailer bisa `log` di awal |

## Catatan implementasi (Desember 2026)

- **Saran dari BMI di onboarding:** data diri (tinggi, berat, tahun lahir) kini langkah 1 (opsional, bisa dilewati). BMI dihitung di klien dari tinggi dan berat hanya untuk menampilkan kartu saran dan menyorot tujuan ("Disarankan") di layar Tujuan. BMI **tidak disimpan sebagai riwayat**, tidak ada saran nutrisi/kalori, dan **tidak mengubah program atau aturan latihan** (tetap sejalan dengan non-goals §2 dan ADJ-12). Ambang memakai kategori WHO Asia-Pasifik (<18,5; 18,5–22,9; ≥23; ≥35 menyarankan konsultasi dokter). Kode: `resources/js/bodyAdvice.js`.
- Layar "Gerakan dihindari" punya opsi eksplisit "Tidak ada yang dihindari" (terpilih bila daftar kosong).
- **Hari latihan:** pengguna memilih 2–3 hari (memilih hari ke-4 memunculkan pesan STR-01 dan frekuensi tetap 3). Hari hanya dipakai untuk tampilan jadwal dan "sesi pertamamu: hari X"; urutan sesi tetap berbasis giliran (STR-03), jadi melewatkan hari tidak membuat sesi "hilang".

> **Catatan (2026-12-24):** atas keputusan pemilik, beberapa non-goal V1 kini dikerjakan: level menengah/mahir (Upper/Lower, Push/Pull/Legs), deload terjadwal, dan panduan nutrisi sederhana (estimasi protein/kalori/air). Lihat docs/02 §3.8–3.10.

> **Catatan (2026-12-22, keputusan pemilik — "Kalibra untuk semua level"):** Kalibra tidak lagi hanya untuk 12 minggu pertama; target pengguna kini pemula sampai mahir. Non-goal berikut dicabut dan dikerjakan (aturan di docs/02 §3.11–3.13, tabel di docs/07 catatan 2026-12-22, task M10 di docs/09):
> - **Program lanjutan setelah fase 3** → program tidak berakhir: deload berkala untuk lulusan (CYC-01), tombol "naik level" di layar kelulusan (CYC-02), beban dibawa ke program baru (CYC-03).
> - **Program custom buatan pengguna** → "Custom workouts": rutinitas sendiri dari Library + sesi bebas yang tercatat tapi tidak mengubah program (CUS-01..05).
> - **Pelacakan berat badan** → log berat badan harian + grafik di Progres (ukuran tubuh lain tetap di luar).
> - **Pilihan split** untuk menengah/mahir (SPL-01).
>
> User story baru:
> - **US-32 — Catat berat badan.** Given halaman Progres, When saya mengisi berat (25–300 kg), Then tersimpan satu angka per hari (isi ulang menimpa), berat profil ikut diperbarui, dan grafik muncul setelah ≥ 2 catatan.
> - **US-33 — Latihan custom.** Given halaman Custom workouts, When saya menyusun rutinitas (1–15 exercise, set/rep/istirahat) lalu menekan Mulai, Then Sesi Aktif berjalan seperti biasa, set dan PR tercatat di riwayat, dan target/fase/urutan program tidak berubah.
> - **US-34 — Kalender latihan.** Given halaman Progres, Then kalender bulanan menandai hari sesi program, deload, custom, dan sesi sebagian; bulan bisa digeser.
> - **US-35 — Lanjut setelah lulus.** Given program lulus (fase 4), Then program terus berjalan dengan deload berkala; pemula/novice bisa memilih "naik level" ke menengah tanpa kalibrasi ulang.
> - **US-36 — Rekor dan estimasi 1RM.** Given halaman Progres, Then kartu rekor menampilkan beban terbaik dan estimasi 1RM (PRG-10).
>
> Tetap non-goal: AI, sosial, langganan/pembayaran, integrasi wearable, notifikasi push, aplikasi native, ukuran tubuh selain berat.

> **Catatan (2026-12-22, onboarding):** US-02 diperluas: satu pertanyaan per layar (11 langkah, beberapa opsional), ditambah nama, jenis kelamin, umur, area fokus (FOC-01), dan — untuk menengah/mahir — isi beban yang sudah diketahui di ringkasan program (KNW-01). Batas "maksimal 6 layar" di US-02 tidak berlaku lagi.
