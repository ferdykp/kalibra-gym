# 05 — UX Flow

Status: final untuk V1 · 22 Desember 2026
Bergantung pada: `03-prd.md`, `04-content-spec.md`

## 1. Prinsip

1. **Satu hal per layar.** Terutama di Sesi Aktif dan onboarding.
2. **Ibu jari dulu.** Aksi utama di sepertiga bawah layar, tinggi ≥ 56 px, lebar penuh.
3. **Bahasa teman, bukan pelatih galak.** Tidak ada kata "gagal", warna merah untuk performa, atau hitungan streak yang bisa "putus".
4. **Selalu ada "kenapa".** Setiap angka yang berubah punya satu kalimat penjelasan.
5. **Lokal dulu.** Aksi di Sesi Aktif langsung terlihat berhasil, lalu disinkronkan.

## 2. Peta navigasi

```mermaid
flowchart TD
  Auth[Masuk / Daftar] --> Disc[Disclaimer]
  Disc --> Onb[Onboarding 6 layar]
  Onb --> Gen[Ringkasan program]
  Gen --> Home
  subgraph Nav[Navigasi bawah]
    Home[Beranda]
    Prog[Program]
    Lib[Library]
    Prg[Progres]
    Prof[Profil]
  end
  Home -->|Mulai latihan| Warm[Pemanasan]
  Warm --> Ex[Layar exercise]
  Ex -->|exercise baru| Cal[Kalibrasi]
  Cal --> Ex
  Ex -->|set dicatat| Ask[Masih bisa berapa lagi?]
  Ask --> Rest[Timer istirahat]
  Rest --> Ex
  Ex -->|semua exercise| Sum[Ringkasan sesi]
  Sum --> Home
  Ex -->|Cara melakukan| Guide[Panduan cepat]
  Ex -->|Ganti| Swap[Pilih alternatif]
```

Mode Sesi Aktif (Pemanasan sampai Ringkasan) menyembunyikan navigasi bawah. Tombol keluar di kiri atas: "Jeda" (kembali ke Beranda, sesi tetap berjalan).

## 3. Alur utama

### 3.1 Pertama kali

1. Daftar → Disclaimer ("Saya mengerti")
2. Onboarding 6 layar (US-02): tujuan → hari per minggu → durasi → equipment → yang dihindari → data diri (opsional)
3. "Buat program" → layar **Ringkasan program**: "Program 12 minggu kamu siap", Sesi A dan B dalam daftar ringkas, penjelasan 3 kalimat tentang fase 1, tombol "Ke Beranda"
4. Beranda → "Mulai latihan" → Pemanasan → exercise 1: **kalibrasi** → set kerja → … → Ringkasan

### 3.2 Sesi rutin

Beranda → Mulai latihan → (pesan jeda, kalau ada) → Pemanasan → exercise 1..N (catat set → jawab → istirahat) → cardio (kalau ada) → "Selesai latihan" → Ringkasan → Beranda.

### 3.3 Bolos lalu kembali

Beranda menampilkan kartu sesi seperti biasa, tanpa teguran. Saat "Mulai latihan", kalau ADJ-06/07 berlaku, tampil layar sela satu kali: "Selamat datang lagi! Sudah {n} hari sejak latihan terakhir. Beban hari ini sedikit diturunkan." → lanjut.

### 3.4 Ganti exercise

Dari layar exercise atau halaman Program → "Ganti" → bottom sheet daftar alternatif (gambar, nama, equipment, label kesulitan) → pilih → konfirmasi "Ganti ke {nama}? Kamu akan kalibrasi beban dulu." → layar exercise memuat exercise baru.

### 3.5 Nyeri

Pada pertanyaan setelah set → "Tidak nyaman / nyeri" → bottom sheet dua pilihan:
- "Tidak nyaman" → "Mau coba gerakan lain untuk otot yang sama?" → daftar alternatif / "Lanjutkan saja"
- "Nyeri" → layar pesan keamanan (penuh): "Hentikan gerakan ini dulu. Istirahatkan bagian yang nyeri. Kalau nyeri tidak hilang atau terasa tajam, temui dokter atau fisioterapis." → pertanyaan "Hindari gerakan ini ke depannya?" (Ya / Tidak) → exercise berikutnya.

## 4. Layar

Untuk setiap layar: tujuan, elemen (urutan prioritas dari atas), aksi utama, dan state. Rute merujuk `06-architecture.md`.

### 4.1 Beranda `/`

- **Tujuan:** tahu persis apa yang dilakukan berikutnya.
- **Elemen:** salam singkat; kartu sesi berikutnya (Sesi A/B, ~durasi, jumlah exercise, tombol "Mulai latihan" / "Lanjutkan latihan"); kartu penawaran (kalau ada); posisi perjalanan (fase, nama, progress bar sesi); titik minggu ini.
- **State kosong:** belum ada program → tombol "Buat program".
- **State offline:** kartu sesi tetap tampil dari cache; "Mulai latihan" aktif kalau data sesi berikutnya sudah ter-cache, kalau tidak: "Sambungkan internet untuk memulai sesi pertama hari ini".

### 4.2 Program `/program`

- **Elemen:** tab Sesi A / Sesi B; daftar exercise (gambar, nama, set × rentang, beban kerja atau "dikalibrasi nanti", tombol ⋯ → Ganti / Atur step / Riwayat); peta fase (4 kartu bertingkat, fase sekarang disorot).
- **Riwayat** (bottom sheet): daftar perubahan, terbaru di atas.

### 4.3 Library `/library`, `/library/{slug}`, `/library/kamus`

- **Daftar:** kotak cari menempel di atas; chip filter (Otot, Equipment, Tingkat, Panduan Pemula); kartu hasil (gambar, nama, otot utama, label "Panduan Pemula"); "Muat lagi" di bawah (30 per halaman).
- **Detail:** dua gambar berdampingan (awal/akhir); nama Indonesia + Inggris; otot; Panduan Pemula (urutan field template) atau instruksi Inggris + catatan; atribusi.
- **State kosong pencarian:** "Tidak ada yang cocok. Coba kata lain atau hapus filter."

### 4.4 Progres `/progres`

- **Elemen:** batang konsistensi 12 minggu (rencana vs dihitung); daftar exercise yang pernah dilakukan (nama, beban sekarang, kenaikan sejak kalibrasi) → detail; riwayat sesi.
- **Detail exercise** `/progres/exercise/{id}`: grafik garis beban kerja per sesi; kalimat ringkas; PR; tabel set per sesi terakhir.
- **State kosong:** "Belum ada data. Setelah sesi pertama, kemajuanmu muncul di sini."

### 4.5 Profil `/profil`

- Bagian: Tujuan · Jadwal (hari/minggu, durasi) · Equipment · Gerakan yang dihindari · Data diri · Zona waktu · Akun (ubah password, keluar, hapus akun).
- Mengubah jadwal/equipment → toast "Berlaku mulai sesi berikutnya".

### 4.6 Sesi Aktif `/sesi/{uuid}`

Satu halaman aplikasi (tanpa reload) dengan sub-layar:

**Header tetap:** tombol Jeda · "Exercise 2 dari 5" · durasi berjalan · indikator offline/sinkron.

**a. Pemanasan:** ilustrasi, "Jalan santai atau sepeda 5 menit", timer opsional, tombol "Lanjut" dan "Lewati".

**b. Layar exercise:**
- Atas: nama + gambar kecil (ketuk → panduan cepat), baris "Target: 3 set × 8–12 · Istirahat 90 detik".
- Tengah: daftar set. Set aktif besar: beban `[-] 25 kg [+]`, repetisi `[-] 10 [+]`, tombol **"Selesai set"**. Set selesai: ringkas dengan centang dan jawaban. Set berikutnya: abu-abu.
- Bawah: "Cara melakukan" · "Ganti" · "Exercise berikutnya →" (muncul setelah semua set, atau lewat menu ⋯ "Lewati exercise").

**c. Pertanyaan setelah set (bottom sheet, wajib):** "Masih bisa berapa kali lagi dengan gerakan yang benar?" → tiga tombol besar vertikal: "4 atau lebih" · "2–3" · "0–1, hampir habis". Di bawah: tautan "Teknik terasa salah" · "Tidak nyaman / nyeri".

**d. Timer istirahat (layar penuh di atas layar exercise):** hitung mundur besar, cincin progres, "+15 detik", "Lewati", teks set berikutnya ("Set 2: 25 kg × 10"). Getar saat habis.

**e. Kalibrasi:** kartu penjelasan ("Kita cari beban yang pas. Mulai ringan dulu."); beban percobaan `[-] 10 kg [+]`; "Lakukan 10 repetisi, lalu tekan Selesai"; empat jawaban (tambah "Lebih dari 6, sangat ringan"); hasil: "Beban kerja kamu: 20 kg" + "Mulai set kerja". Tautan "Saya sudah tahu bebannya".

**f. Cardio:** pilih alat (kalau lebih dari satu), timer menit, "Selesai".

**g. Ringkasan:** judul sesuai fase; durasi, jumlah set; daftar perubahan target (ikon naik/tetap/turun netral + kalimat); PR baru; kalimat penutup; tombol "Kembali ke Beranda". Kalau offline: banner "Hasil lengkap muncul setelah online".

**Aturan Sesi Aktif:**
- Layar tetap menyala selama sesi (Screen Wake Lock API kalau didukung; tanpa error kalau tidak).
- Timer dihitung dari timestamp akhir (`rest_ends_at`), jadi benar setelah layar terkunci.
- Tidak ada konfirmasi untuk aksi yang bisa dibatalkan; set yang dicatat bisa diedit dengan mengetuknya.
- Tombol −/+ beban memakai step exercise; tahan untuk ulang cepat.

## 5. Microcopy

| Kunci | Teks |
| --- | --- |
| `ask.reserve.title` | Masih bisa berapa kali lagi dengan gerakan yang benar? |
| `ask.reserve.4_plus` | 4 atau lebih |
| `ask.reserve.2_3` | 2–3 |
| `ask.reserve.0_1` | 0–1, hampir habis |
| `ask.reserve.6_plus` | Lebih dari 6, sangat ringan |
| `ask.flag.technique` | Teknik terasa salah |
| `ask.flag.discomfort` | Tidak nyaman / nyeri |
| `cal.intro` | Kita cari beban yang pas untukmu. Mulai ringan dulu, lalu naik pelan-pelan. |
| `cal.result` | Beban kerja kamu: {weight} kg |
| `rest.next` | Berikutnya: set {n} — {weight} kg × {reps} |
| `gap.welcome` | Selamat datang lagi! Sudah {days} hari sejak latihan terakhir. Beban hari ini sedikit diturunkan supaya badan menyesuaikan. |
| `gap.welcome_long` | Senang kamu kembali! Kita mulai lebih ringan dulu hari ini, lalu naik lagi bertahap. |
| `pain.title` | Hentikan gerakan ini dulu |
| `pain.body` | Istirahatkan bagian yang nyeri. Kalau nyeri tidak hilang atau terasa tajam, temui dokter atau fisioterapis. |
| `pain.avoid` | Hindari gerakan ini ke depannya? |
| `summary.title.phase1` | Sesi selesai! Kamu sedang membangun dasar yang kuat. |
| `summary.title.phase2` | Sesi selesai! Konsistensimu yang bikin progres. |
| `summary.title.phase3` | Sesi selesai! Lihat sejauh apa kamu sudah melangkah. |
| `summary.offline` | Hasil lengkap muncul setelah online. |
| `offer.phase_upgrade` | Kamu siap mencoba {new}. Mau ganti dari {old}? |
| `offer.frequency` | Dua minggu terakhir jadwalnya terasa padat. Mau coba 2 sesi per minggu dulu? |
| `offer.swap_after_reset` | {exercise} masih terasa berat. Mau coba {alt} untuk otot yang sama? |
| `offer.bodyweight_upgrade` | {exercise} sudah terasa ringan. Mau naik ke {alt}? |
| `graduate.title` | Kamu menyelesaikan 12 minggu pertama! |
| `doms.tip` | Pegal 1–3 hari setelah latihan itu normal, apalagi di minggu awal. Biasanya berkurang setelah beberapa sesi. |
| `disclaimer` | Kalibra membantu kamu berlatih dengan lebih terarah, tapi bukan pengganti pelatih atau tenaga medis. Kalau kamu punya kondisi kesehatan atau cedera, konsultasikan dengan dokter sebelum mulai. |

Pesan per `reason_code` ada di `02-workout-logic.md` bagian 8; semua teks disimpan di `lang/id/*.php`.

Tip DOMS tampil di ringkasan sesi 1 dan 2.

## 6. Prinsip visual

| Aspek | Aturan |
| --- | --- |
| Tema | Gelap sebagai default (gym sering redup), terang tersedia |
| Kontras | Teks ≥ 4.5:1; angka utama ≥ 7:1 |
| Tipografi | Sans-serif sistem; angka beban/repetisi/timer ≥ 32 px, tabular numerals |
| Ukuran sentuh | ≥ 48 px; tombol utama ≥ 56 px tinggi, lebar penuh |
| Warna status | Netral: naik = aksen, tetap = abu, turun = abu dengan ikon; tidak ada merah untuk performa |
| Gerak | Animasi ≤ 200 ms; hormati `prefers-reduced-motion` |

## 7. Bisa disederhanakan

- Peta fase di Program bisa dipindah ke Beranda kalau Program terasa padat.
- Detail exercise di Progres dan di Library bisa berbagi komponen.
- Layar Ringkasan program setelah onboarding bisa digabung ke Beranda pertama.

## Catatan identitas visual (Desember 2026)

- Palet: "Obsidian" (netral hangat gelap) dengan satu aksen "Champagne" (emas lembut). Tidak ada merah untuk performa; peringatan/nyeri memakai terakota lembut.
- Tipografi: Barlow untuk UI dan teks, Barlow Condensed (kapital, miring untuk penekanan) untuk judul dan angka besar — nuansa atletik.
- Responsif: ≥1024px sidebar kiri + konten lebar (Program A/B berdampingan, Library dengan filter samping, Sesi Aktif dengan daftar exercise di samping); di bawah itu navigasi bawah. Auth dan onboarding memakai layout dua kolom di layar lebar.
- Token ada di `tailwind.config.js` (`gray`, `brand`, `warn`) dan komponen di `resources/css/app.css`.
- Urutan onboarding saat ini: (1) data diri opsional, (2) tujuan dengan kartu saran BMI, (3) hari per minggu, (4) durasi, (5) equipment, (6) gerakan dihindari. Layar equipment dan gerakan dihindari memakai tab agar muat satu layar.
- **Akhiri/Batalkan sesi:** tombol "Akhiri" di header sesi (HP) dan panel kiri (desktop) membuka sheet dengan "Akhiri dan simpan" (menutup sesi dengan data yang ada) dan "Batalkan sesi" (hanya jika belum ada set, kalibrasi, atau exercise yang dilewati/diganti; sesi dihapus dan urutan A/B tidak bergeser; butuh koneksi). Op sinkron baru: `session_cancelled`.
- **Paket Kejelasan (Des 2026):** Sesi A/B ditampilkan sebagai "Full Body 1 · Kaki · Dada · Punggung" dan "Full Body 2 · Pinggul · Bahu · Punggung" (kode A/B tetap di data). Posisi perjalanan ditampilkan sebagai "Minggu X dari 12" (dari sesi yang dihitung ÷ frekuensi). Pertanyaan setelah set menjadi "Gimana set tadi?" dengan pilihan **Ringan** (4+) · **Pas** (2–3) · **Berat banget** (0–1) dan saat kalibrasi **Sangat ringan** (6+); nilai yang disimpan tidak berubah (P-02). "Kalibrasi" ditampilkan sebagai "Cari beban awalmu". Onboarding memilih **hari latihan** (2–3 hari, ISO 1–7 di `user_profiles.training_days`); Beranda menampilkan strip Sen–Min, status hari ini (jadwal/istirahat), "Lewati hari ini" (lokal, tidak mengubah program), rekap minggu lalu, dan hanya satu kartu penawaran dengan tombol "Kenapa?". Sesi pertama diawali tur 3 layar.
- **Paket Gym nyata (Des 2026):** di Sesi Aktif ada daftar latihan (ketuk judul "Exercise n dari m") untuk lompat ke exercise yang belum selesai; "Lewati exercise" menanyakan alasan (alat dipakai → "kerjakan nanti" memindah ke akhir urutan; capek → lewati; tidak nyaman → pilih gerakan lain); catatan pribadi per exercise (`exercise_notes`, op `note_set`, juga bisa diubah dari halaman Program); kalkulator piringan untuk barbell; set pemanasan bisa ditandai selesai (`kind = warmup`); tombol −/+ bisa ditahan; bunyi saat istirahat habis (bisa dimatikan) dan sisa waktu di judul tab; edit set mengubah angka tanpa bertanya ulang; ringkasan menampilkan sesi berikutnya dan perbandingan dengan sesi sebelumnya.
- **Library (Des 2026):** pencarian juga mencocokkan otot dalam bahasa Indonesia (dada, paha, perut, pantat, lengan, dll.), filter "Bisa dengan alatku", dan animasi sederhana posisi awal ↔ akhir di detail exercise serta di "Cara melakukan".
- **Lanjutan (Des 2026):** navigasi utama 4 tab (Beranda · Program · Progres · Profil); Library dibuka lewat ikon cari di bar atas (HP) dan bagian "Pelajari" di sidebar (desktop). Onboarding 4 layar: Data diri → Tujuan (saran BMI) → Jadwal (hari + durasi) → Tempat latihan (preset "Gym biasa" atau pilih sendiri); gerakan yang dihindari diatur di Profil. Pertanyaan "Gimana set tadi?" muncul di dalam kartu set (bukan sheet), dengan pil abu-abu untuk set yang akan datang. Pencapaian (tidak bisa hilang) di Progres dan ringkasan sesi; petunjuk pasang aplikasi di Beranda; Profil punya "Unduh data saya" (JSON) dan "Ulang program dari awal" (konfirmasi password, program lama diarsipkan). Progres punya grafik volume mingguan, pilihan rentang 4/12 minggu/semua, dan titik grafik yang bisa dibuka ke sesinya.
- **Tema terang (Des 2026):** Profil → Tampilan: Gelap (default) · Terang · Ikuti sistem. Palet memakai variabel CSS (`resources/css/app.css`), tema terang membalik skala `gray`/`brand`/`warn` dan overlay putih menjadi gelap; pilihan disimpan di perangkat (`public/theme.js`, dimuat sebelum halaman tampil supaya tidak berkedip).


> **Catatan implementasi (2026-12-22):** atas keputusan pemilik, seluruh UI dan konten seed diganti ke bahasa Inggris (`lang/en`, `database/seed-data/*.json`, URL seperti `/home`, `/progress`, `/session/{uuid}`). Microcopy Indonesia di dokumen ini tetap menjadi acuan makna; terjemahannya ada di `lang/en`.
