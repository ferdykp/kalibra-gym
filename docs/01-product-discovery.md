# 01 — Product Discovery

Status: disepakati · 22 Desember 2026
Nama kerja produk: **GymPemula** (nama sementara)

## 1. Ringkasan keputusan

GymPemula adalah web app (PWA) pendamping 12 minggu pertama di gym untuk pemula total. Aplikasi memberi panduan langkah demi langkah, dan programnya menyesuaikan otomatis dari data latihan.

| Aspek | Keputusan |
| --- | --- |
| Tujuan proyek | Dipakai sendiri dulu → portfolio full-stack → berpotensi jadi produk komersial |
| Pengguna awal | Pemilik proyek sendiri, pemula total yang baru akan mulai gym |
| Target produk | 0–3 bulan pertama di gym; bulan 4–6 hanya fase "lulus" |
| Masalah inti | Pemula tidak yakin cara menjalankan latihan dan sulit konsisten di 1–3 bulan pertama |
| Positioning | Pendamping perjalanan 12 minggu, bukan sekadar pencatat latihan atau generator program |
| Otomatisasi | Pembuatan program, kalibrasi, progresi beban, dan penyesuaian berbasis aturan dari data latihan |
| Library | Library umum ~900 exercise (free-exercise-db) + panduan pemula lengkap untuk ~40 exercise |
| AI | Fitur pendukung, tidak masuk V1 |
| Fondasi teknis | Desain data siap multi-user sejak awal; fitur komersial (langganan, admin user) belum dibuat |

## 2. Rumusan masalah

Pemula gym berhenti atau jalan di tempat dalam 1–3 bulan pertama karena:

1. tidak yakin cara menjalankan latihan (mesin, gerakan, beban awal),
2. tidak tahu apakah sudah melakukannya dengan benar dan apakah ada kemajuan,
3. menjalankan jadwal yang tidak realistis untuk hidupnya.

Dasar data:

- Bulan kedua adalah titik pembatalan membership tertinggi (HFA 2026 Global Retention Report).
- Jumlah hari latihan berbeda di 28 hari pertama adalah prediktor terkuat pemula bertahan, lebih kuat dari durasi, equipment, atau pilihan exercise (studi peer-reviewed Fitbod).
- Konsistensi dan usaha lebih penting daripada frekuensi, pilihan exercise, atau jenis equipment (pedoman resistance training, Phillips dkk.).
- Di fase pemula, kenaikan kekuatan sebagian besar neurologis; beban 60% maupun 90% 1RM memberi hasil serupa.

Konsekuensi: personalisasi program yang rumit bernilai rendah di 8–12 minggu pertama. Nilai terbesar ada di panduan pelaksanaan, kalibrasi beban yang aman, dan menjaga konsistensi.

## 3. Pembeda dibanding kompetitor

Hevy, Strong, Fitbod, JEFIT, dan Alpha Progression sudah punya pencatatan set, timer, riwayat, library, program otomatis (Hevy Trainer, Fitbod, Alpha Progression), dan saran kenaikan beban. Fitur ini wajib ada tapi **bukan pembeda**.

| Aspek | Kompetitor | GymPemula |
| --- | --- | --- |
| Cara berpikir | Alat: pengguna memutuskan | Pendamping: aplikasi memandu langkah demi langkah |
| Hari pertama | Langsung diberi program / diminta membuat routine | Orientasi: kenal mesin, belajar teknik, beban ringan |
| Beban awal | Ditebak pengguna atau dari data umum | Kalibrasi: coba, rasakan, sistem menentukan |
| Bahasa | Inggris, banyak istilah teknis | Bahasa Indonesia sederhana, istilah dijelaskan |
| Progres | Angka dan grafik | Angka + penjelasan artinya |
| Struktur | Program berjalan tanpa akhir | 12 minggu dengan fase dan tujuan, lalu "lulus" |
| Fokus | Semua level | Khusus 0–3 bulan pertama |
| Variasi exercise | Fitbod mengganti exercise tiap sesi | Exercise tetap selama satu fase supaya gerakan dikuasai |

Pembeda ada di pengalaman, bukan di fitur. Yang sulit ditiru: kualitas panduan dan alur yang benar-benar terasa mendampingi.

## 4. Fase pemula

| Fase | Yang dirasakan | Kebutuhan utama | Risiko terbesar |
| --- | --- | --- | --- |
| 1. Kenalan (minggu 0–2) | Kewalahan, canggung, takut salah | Tahu apa yang dilakukan, cara pakai mesin, beban awal aman, tahu pegal (DOMS) normal | Sesi pertama terlalu berat → tidak kembali |
| 2. Membangun kebiasaan (minggu 3–8) | Mulai nyaman | Kapan naik beban, merasa ada kemajuan, jadwal fleksibel, cara kembali setelah bolos | Bolos 1–2 minggu → kehilangan momentum |
| 3. Mulai penasaran (minggu 9–12) | Monoton, fisik belum banyak berubah | Paham alasan program, sedikit variasi, ekspektasi realistis | Kecewa / loncat ke program terlalu berat |
| 4. Lulus (bulan 4–6) | Percaya diri | Tracker cepat, program lanjutan | Bersaing langsung dengan kompetitor matang |

Segmen "mulai lagi setelah berhenti" dicatat sebagai kandidat target kedua.

## 5. Library exercise

| Sumber | Lisensi | Keputusan |
| --- | --- | --- |
| free-exercise-db (github.com/yuhonas/free-exercise-db), 897 exercise, JSON + 2 gambar per exercise | Public domain (Unlicense) | **Basis utama**, diimpor ke database sendiri |
| wger | Creative Commons per entri | Pelengkap di masa depan |
| ExerciseDB API | Data tidak boleh disimpan, hak hilang saat langganan berhenti | Tidak dipakai |
| Dataset dengan media Gym visual | Data MIT, media milik Gym visual | Medianya tidak dipakai |

Dua lapis konten:

- **Lapis 1 — library umum:** nama, otot, equipment, gambar, instruksi Inggris dari sumber. Untuk pencarian, alternatif, dan bahan generator.
- **Lapis 2 — Panduan Pemula (~40 exercise):** gerakan di program, ditulis ulang dalam Bahasa Indonesia sederhana. Lihat `04-content-spec.md`.

Status lisensi gambar free-exercise-db dicek ulang sebelum produk dikomersialkan.

## 6. Asumsi yang perlu divalidasi

- Pemula mau menjalani orientasi dan kalibrasi, bukan langsung latihan.
- Penjelasan bahasa sederhana membuat pemula lebih yakin dan konsisten.
- Penyesuaian otomatis dari jawaban "masih bisa berapa kali lagi" cukup akurat untuk pemula.

Cara validasi: dipakai sendiri sejak sesi gym pertama; setiap sesi dicatat apa yang membingungkan, cara mengatasinya, momen ragu, dan alasan bolos. Lalu tanyakan hal yang sama ke 3–5 pemula lain.
