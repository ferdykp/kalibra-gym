# 02 — Workout Logic

Status: final untuk V1 · 22 Desember 2026
Dokumen ini adalah **satu-satunya sumber kebenaran** untuk logika latihan. Kode tidak boleh menambah atau mengubah aturan tanpa memperbarui dokumen ini.

Setiap aturan punya ID (mis. `PRG-03`) yang dirujuk oleh test di `08-rule-engine-tests.md`. Semua angka yang bisa disetel ada di `config/training.php` (lihat bagian 9).

---

## 1. Prinsip

- **P-01** Sinyal utama adalah repetisi yang tercapai. Jawaban "masih bisa berapa kali lagi" (RIR) hanya pendukung. Riset akurasi RIR pemula bercampur: Steele dkk. (2017) menemukan pemula meleset ~4–5 repetisi; ringkasan Stronger by Science menyebut rata-rata ~1 repetisi, lebih akurat di set ≤12 repetisi.
- **P-02** Pertanyaan setelah set hanya punya 3 jawaban: `4_plus` ("4 atau lebih"), `2_3` ("2–3"), `0_1` ("0–1, hampir habis"). Saat kalibrasi ada jawaban ke-4: `6_plus` ("lebih dari 6, sangat ringan").
- **P-03** Rentang repetisi tidak lebih dari 12 untuk exercise berbeban.
- **P-04** Ada dua tanda per set: `technique_flag` ("teknik terasa tidak benar") dan `discomfort` (`uncomfortable` / `pain`).
- **P-05** Satu exercise dipakai terus selama satu fase.
- **P-06** Penyesuaian besar baru terjadi setelah pola muncul di ≥2 sesi. Perubahan yang mengganti exercise atau jadwal selalu **ditawarkan**, tidak diterapkan diam-diam.
- **P-07** Setiap perubahan target disimpan beserta alasannya (`reason_code`) supaya bisa dijelaskan ke pengguna dalam bahasa sederhana.
- **P-08** Rule engine adalah kode murni: menerima data, mengembalikan keputusan. Tidak menyentuh database, waktu sistem, atau HTTP secara langsung.

## 2. Jenis exercise

| `measure_type` | Contoh | Yang dicatat | Rentang target | Step |
| --- | --- | --- | --- | --- |
| `weight_reps` | Leg press, chest press | beban (kg) + repetisi | menurut fase | per equipment (bagian 4.3) |
| `bodyweight_reps` | Glute bridge, push-up, back extension | repetisi | 10–20 | +1 repetisi; lalu tawarkan variasi lebih sulit |
| `time` | Plank, side plank | detik | 20–45 detik | +5 detik |
| `cardio` | Treadmill, sepeda statis | menit | menurut tujuan | tidak ada progresi otomatis di V1 |

Dead bug dicatat sebagai `bodyweight_reps` dengan repetisi per sisi.

## 3. Struktur program

### 3.1 Frekuensi dan urutan sesi

- **STR-01** Frekuensi yang didukung: 2 atau 3 sesi per minggu. Pengguna yang memilih ≥4 diberi 3 dan pesan penjelasan (`reason_code: frequency_capped`).
- **STR-02** Dua jenis sesi, A dan B, bergantian terus: A, B, A, B, … (untuk 3x/minggu hasilnya A-B-A lalu B-A-B).
- **STR-03** Program berjalan per **urutan sesi**, bukan per tanggal. Sesi berikutnya selalu sesi dengan `sequence_no` berikutnya, berapa pun jeda harinya.

### 3.2 Fase

- **STR-04** Fase dihitung dari jumlah sesi yang **dihitung** (`counted_sessions`):

| Fase | Nama | 3x/minggu | 2x/minggu | Rumus batas atas |
| --- | --- | --- | --- | --- |
| 1 | Kenalan | sesi 1–6 | sesi 1–4 | frekuensi × 2 |
| 2 | Membangun kebiasaan | 7–24 | 5–16 | frekuensi × 8 |
| 3 | Mulai penasaran | 25–36 | 17–24 | frekuensi × 12 |
| 4 | Lulus | 37+ | 25+ | — |

- **STR-05** Sesi dihitung kalau ≥50% set kerja yang direncanakan selesai. Sesi di bawah itu tetap memajukan urutan A/B (STR-03) tapi tidak menambah `counted_sessions`.
- **STR-06** Frekuensi yang dipakai rumus adalah frekuensi saat program dibuat. Kalau frekuensi diubah di tengah program, batas fase berikutnya dihitung ulang dari `counted_sessions` saat itu: sisa sesi fase = (frekuensi baru × batas minggu fase) − `counted_sessions`, minimal 1.
- **STR-07** Fase 4 (Lulus): program tetap berjalan dengan parameter fase 3. Aplikasi menampilkan layar kelulusan sekali. Program lanjutan ada di luar V1.

### 3.3 Slot gerakan

Setiap sesi berisi slot pola gerakan. Kandidat per slot lengkap ada di `04-content-spec.md` bagian 2.

| Slot | Sesi A | Sesi B | Aktif di fase | Urutan pangkas (durasi) |
| --- | --- | --- | --- | --- |
| 1 | `A1` Lutut dominan | `B1` Pinggul / hinge | 1–4 | — |
| 2 | `A2` Dorong horizontal | `B2` Dorong vertikal | 1–4 | — |
| 3 | `A3` Tarik vertikal | `B3` Tarik horizontal | 1–4 | — |
| 4 | `A4` Pinggul ringan | `B4` Kaki kedua | 1–4 | 2 (kurangi 1 set) |
| 5 | `A5` Core | `B5` Core | 1–4 | 3 (hapus) |
| 6 | `A6` Aksesori | `B6` Aksesori | 2–4 | 1 (hapus) |

Urutan exercise di sesi mengikuti nomor slot. Cardio (kalau ada) di akhir.

### 3.4 Pemilihan exercise (generator)

- **GEN-01** Untuk setiap slot aktif, ambil kandidat slot itu.
- **GEN-02** Buang kandidat yang: (a) butuh equipment yang tidak dimiliki pengguna, (b) ditandai `avoid` oleh pengguna, (c) `difficulty` > batas fase (fase 1: 1, fase 2: 2, fase 3–4: 3).
- **GEN-03** Pilih kandidat dengan `priority` terkecil. Seri → `difficulty` lebih rendah → `id` terkecil.
- **GEN-04** Kalau tidak ada kandidat tersisa, slot dikosongkan dan pengguna diberi tahu (`reason_code: slot_no_candidate`). Program tetap dibuat selama ≥3 slot terisi per sesi; kalau tidak, generator menolak dengan error `insufficient_equipment` dan daftar equipment yang disarankan.
- **GEN-05** Exercise yang terpilih dipakai sampai akhir fase (P-05). Pengecualian: pengguna menukar (ADJ-04), atau penawaran upgrade diterima (PHS-03).

### 3.5 Parameter per fase

| Parameter | Fase 1 | Fase 2 | Fase 3–4 |
| --- | --- | --- | --- |
| Set gerakan utama (slot 1–3) | 2 | 3 | 3 |
| Set slot 4–6 | 2 | 2 | 3 (slot 4), 2 (slot 5–6) |
| Rentang repetisi `weight_reps` | 10–12 | 8–12 | 8–12; tujuan `strength` → 6–10 untuk slot 1–3 |
| Target RIR (ditampilkan ke pengguna) | "masih bisa 4 atau lebih" | "masih bisa 2–3" | "masih bisa 2–3" |
| Istirahat slot 1–3 | 90 detik | 90 detik | 120 detik |
| Istirahat slot 4–6 | 60 detik | 60 detik | 90 detik |
| Set pemanasan | — | 1 set ~50% beban kerja, slot 1 saja | sama dengan fase 2 |

- **STR-08** Setiap sesi diawali pemanasan 5 menit cardio ringan (ditampilkan sebagai langkah, tidak dicatat sebagai set).
- **STR-09** Set pemanasan tidak dievaluasi oleh aturan progresi.

### 3.6 Durasi

- **DUR-01** Estimasi durasi (detik) = 480 (pemanasan + persiapan) + Σ per exercise [set kerja × (45 + istirahat) + set pemanasan × 60 + 60 transisi] + menit cardio × 60.
- **DUR-02** Kalau estimasi > durasi pilihan pengguna, pangkas berurutan: hapus slot 6 → kurangi 1 set slot 4 (minimal 1) → hapus slot 5 → kurangi cardio ke 0. Berhenti begitu muat.
- **DUR-03** Gerakan utama (slot 1–3) tidak pernah dipangkas. Kalau tetap tidak muat, tampilkan peringatan "sesi ini kira-kira X menit".

### 3.7 Pengaruh tujuan

| Tujuan | Efek |
| --- | --- |
| `fat_loss`, `general`, `endurance` | Tambah cardio intensitas sedang di akhir sesi: 10 menit (fase 1), 15 menit (fase 2–4), kalau durasi muat |
| `strength` | Rentang 6–10 untuk slot 1–3 di fase 3–4 |
| `muscle`, `recomposition` | Parameter standar; `recomposition` juga dapat cardio 10 menit |

---

## 4. Kalibrasi beban awal

### 4.1 Kapan

- **CAL-01** Kalibrasi berjalan saat sebuah exercise `weight_reps` muncul pertama kali untuk pengguna (belum ada `working_weight`), termasuk exercise hasil tukar atau upgrade. Kalibrasi menggantikan set pertama exercise itu di sesi tersebut.
- **CAL-02** `bodyweight_reps` dan `time` tidak dikalibrasi; target awal = batas bawah rentang (10 repetisi / 20 detik).

### 4.2 Langkah

1. **CAL-03** Beban percobaan pertama = beban awal per equipment (4.3). Pengguna boleh mengubahnya sebelum mulai.
2. **CAL-04** Pengguna melakukan 10 repetisi, lalu menjawab salah satu dari 4 pilihan, atau menekan tanda nyeri/tidak nyaman.
3. **CAL-05** Keputusan:

| Jawaban | Keputusan |
| --- | --- |
| `6_plus` | Naik 2 step, percobaan berikutnya |
| `4_plus` | Naik 1 step, percobaan berikutnya |
| `2_3` | **Selesai.** Beban kerja = beban ini − 1 step |
| `0_1` | **Selesai.** Beban kerja = beban ini − 2 step |
| Tidak bisa menyelesaikan 10 repetisi | **Selesai.** Beban kerja = beban ini − 2 step |
| `uncomfortable` / `pain` | Hentikan kalibrasi; jalankan ADJ-04 / ADJ-05 |

4. **CAL-06** Maksimal 4 percobaan, istirahat 60 detik di antaranya. Kalau percobaan ke-4 masih `4_plus`/`6_plus`, beban kerja = beban percobaan ke-4.
5. **CAL-07** Beban kerja tidak pernah di bawah beban minimum equipment (4.3). Kalau hasil pengurangan di bawah minimum, pakai minimum.
6. **CAL-08** Set percobaan kalibrasi dicatat (`kind = calibration`) tapi tidak dievaluasi progresi. Set kerja sisa di sesi itu langsung memakai beban kerja hasil kalibrasi, dengan target repetisi = batas bawah rentang fase.
7. **CAL-09** Pengguna boleh melewati kalibrasi dan mengisi beban kerja sendiri.

### 4.3 Step, beban awal, dan pembulatan

| Equipment `load_type` | 1 step default | Beban awal kalibrasi | Minimum |
| --- | --- | --- | --- |
| `machine_stack` | 5 kg (leg press: 10 kg) | stack terendah (input pengguna, default 5 kg; leg press 20 kg) | stack terendah |
| `dumbbell` | dumbbell berikutnya (default 2 kg total per tangan) | 2 kg per tangan | 1 kg |
| `barbell` | 2,5 kg total | 20 kg (barbell standar) | 20 kg, kecuali pengguna mengisi barbell lebih ringan |
| `cable` | 2,5 kg (bisa diubah per stasiun) | 5 kg | 2,5 kg |

- **CAL-10** Step bisa diubah per exercise per pengguna (`step_kg` di program exercise). Semua beban hasil hitungan dibulatkan **ke bawah** ke kelipatan step terdekat dari beban minimum, lalu dijaga ≥ minimum.
- **CAL-11** Untuk `dumbbell`, beban yang disimpan dan ditampilkan adalah beban **per tangan**.

---

## 5. Progresi

Metode: **double progression**. Repetisi naik dulu sampai batas atas rentang, baru beban naik.

### 5.1 Data masukan per exercise per sesi

Set kerja yang dicatat (bukan pemanasan, bukan kalibrasi): `reps`, `reserve`, `technique_flag`, `discomfort`. Target per set (`target_reps[i]`), beban kerja, rentang `[rep_min, rep_max]`, fase.

### 5.2 Urutan evaluasi `weight_reps`

Dievaluasi setelah sesi selesai, per exercise. Aturan dicek dari atas; **aturan pertama yang cocok dipakai**.

| ID | Kondisi | Hasil untuk sesi berikutnya | `reason_code` |
| --- | --- | --- | --- |
| PRG-01 | Exercise dilewati, tidak ada set kerja tercatat, atau dihentikan karena `pain` | Tidak ada perubahan; tidak dihitung gagal | `not_evaluated` |
| PRG-02 | Ada set dengan `technique_flag` | Beban & target sama; tampilkan panduan teknik | `technique_hold` |
| PRG-03 | Ada set kerja dengan `reps < rep_min` | Beban & target sama; **dicatat gagal** (`fail_streak += 1`) | `below_range` |
| PRG-04 | Semua set `reps ≥ rep_max` dan set terakhir bukan `0_1`, **dan** (fase ≥2 **atau** semua set `4_plus`) | **Naik 1 step**; semua `target_reps = rep_min` | `weight_up` |
| PRG-05 | Fase 1, semua set `reps ≥ rep_max`, tapi tidak semua `4_plus` | Beban & target sama (fokus teknik) | `phase1_hold` |
| PRG-06 | Set terakhir `0_1` **dan** `hold_streak < progression.max_consecutive_holds` (default 1) | Beban & target sama; `hold_streak += 1` | `effort_hold` |
| PRG-07 | Selain di atas | Beban sama; untuk tiap set: kalau `reps[i] ≥ target_reps[i]` maka `target_reps[i] = min(rep_max, reps[i] + 1)`, kalau tidak target tetap | `reps_up` |

- **PRG-08** Maksimal naik 1 step per sesi per exercise.
- **PRG-09** Selain PRG-03, semua hasil di atas mengatur `fail_streak = 0`. Selain PRG-06, semua hasil mengatur `hold_streak = 0`. Batas `hold_streak` mencegah beban "macet" selamanya ketika set terakhir selalu terasa berat.
- **PRG-15** `stall_streak`: kalau hasilnya PRG-06 atau PRG-07 **dan** tidak ada satu set pun yang mencapai target-nya, `stall_streak += 1`. Hasil PRG-04, atau ada set yang mencapai target, mengatur `stall_streak = 0`. PRG-01/02/03/05 tidak mengubahnya. Lihat ADJ-13.
- **PRG-10** Set yang dicatat dengan `reps > rep_max` dihitung sebagai `rep_max`.
- **PRG-11** Jumlah set berubah (pergantian fase): set baru mendapat target = target set terakhir yang ada.

Contoh rentang 8–12 di 25 kg: sesi 1 → 10, 9, 8. Target sesi 2 → 11, 10, 9. Setelah semua set mencapai 12 dan set terakhir bukan `0_1` → sesi berikutnya 27,5 kg (step 2,5) atau 30 kg (step 5), target 8, 8, 8.

### 5.3 `bodyweight_reps` dan `time`

- **PRG-12** Sama dengan PRG-01..03, PRG-06, PRG-07, dengan rentang 10–20 repetisi atau 20–45 detik dan step +1 repetisi / +5 detik pada PRG-07.
- **PRG-13** Ketika semua set mencapai batas atas di **2 sesi berturut-turut**, tawarkan kandidat slot yang sama dengan `difficulty` berikutnya (kalau tersedia dan diizinkan fase). Kalau ditolak atau tidak ada, target tetap di batas atas.

### 5.4 Cardio

- **PRG-14** Cardio dicatat sebagai menit selesai. Tidak ada progresi otomatis di V1.

---

## 6. Penyesuaian

| ID | Pemicu | Tindakan | Mode |
| --- | --- | --- | --- |
| ADJ-01 | `fail_streak` mencapai 2 | **Reset:** beban turun 10% (dibulatkan ke bawah ke step, minimal turun 1 step), semua target = `rep_min`, `fail_streak = 0`, `reset_count += 1`, mulai jendela pasca-reset 4 sesi | Otomatis |
| ADJ-02 | Dalam jendela pasca-reset, gagal (PRG-03) 2 kali | Tawarkan tukar ke kandidat slot yang sama dengan `difficulty` ≤ exercise sekarang, selain exercise ini | Ditawarkan |
| ADJ-03 | Set kerja pertama dijawab `0_1` di 2 sesi berturut-turut (dan ADJ-01 tidak terpicu di sesi ini) | Turun 1 step | Otomatis |
| ADJ-04 | Tanda `uncomfortable` | Saat itu juga tawarkan kandidat lain di slot yang sama. Kalau diterima: exercise baru dipakai sampai akhir fase dan butuh kalibrasi; exercise lama ditandai `uncomfortable` (tidak dihindari kecuali pengguna memilih "hindari") | Ditawarkan |
| ADJ-05 | Tanda `pain` | Hentikan exercise itu di sesi ini (sisa set dilewati). Tampilkan pesan keamanan: istirahat, dan temui tenaga profesional kalau nyeri berlanjut. Tanyakan "hindari gerakan ini?" — kalau ya, tandai `avoid` dan generator memilih ulang slot itu | Ditawarkan |
| ADJ-06 | Jeda 10–20 hari sejak sesi terakhir | Sesi berikutnya: semua beban kerja turun 1 step; target tidak berubah | Otomatis |
| ADJ-07 | Jeda ≥21 hari | Semua beban kerja turun 20% (bulat ke bawah, ≥ minimum), semua target = `rep_min`, sesi berikutnya memakai parameter set/istirahat fase 1. Pesan "selamat datang kembali" | Otomatis |
| ADJ-13 | `stall_streak` mencapai 3 (tidak ada kemajuan 3 evaluasi berturut-turut, tanpa turun di bawah rentang) | **Reset** seperti ADJ-01 (beban −10%, minimal 1 step; target = `rep_min`); `stall_streak = 0` | Otomatis |
| ADJ-08 | Sesi yang dihitung < 60% dari rencana di 2 minggu kalender berturut-turut (Senin–Minggu, zona waktu pengguna) | Tawarkan turun frekuensi (3 → 2) atau durasi lebih pendek. Maksimal 1 penawaran per 14 hari | Ditawarkan |

Aturan tambahan:

- **ADJ-09** Urutan dalam satu evaluasi pasca-sesi: PRG (per exercise) → ADJ-01 → ADJ-13 → ADJ-02 → ADJ-03. Begitu satu reset (ADJ-01 atau ADJ-13) terpicu, aturan sesudahnya tidak dijalankan untuk exercise itu, dan `heavy_first_set_streak = 0`. Reset dari ADJ-13 juga memulai jendela pasca-reset ADJ-02.
- **ADJ-10** ADJ-06/ADJ-07 diterapkan saat sesi berikutnya **dimulai** (bukan saat dievaluasi), berdasarkan selisih tanggal sesi terakhir yang selesai dengan hari ini. Di sesi pertama setelah jeda ≥10 hari, PRG-03 tidak menambah `fail_streak`.
- **ADJ-11** Minggu pertama program tidak dievaluasi untuk ADJ-08. Minggu yang tidak penuh di awal program juga diabaikan.
- **ADJ-12** Aplikasi tidak membuat program rehabilitasi dan tidak menyesuaikan latihan untuk cedera, selain menghindari gerakan yang ditandai.

---

## 7. Pergantian fase

- **PHS-01** Ketika `counted_sessions` melewati batas fase (STR-04), fase naik di sesi berikutnya.
- **PHS-02** Saat fase naik: parameter fase baru dipakai (set, rentang, istirahat). Beban kerja tetap. Target repetisi per set = `max(rep_min_baru, min(rep_max_baru, target_lama))`. Slot 6 diaktifkan di fase 2 (exercise baru → kalibrasi).
- **PHS-03** Generator mencari **upgrade** untuk setiap slot: kandidat dengan `difficulty` = kesulitan exercise sekarang + 1, diizinkan fase baru, equipment-nya ada, tidak dihindari, dan bukan `bodyweight_reps` kalau exercise sekarang `weight_reps`. Di antara itu, pilih `priority` terkecil. Maksimal 2 upgrade ditawarkan per pergantian fase, urut posisi slot (1 → 3), Sesi A sebelum Sesi B. Slot 4–6 tidak ditawari upgrade. Kalau diterima, exercise baru menggantikan yang lama mulai sesi berikutnya dan butuh kalibrasi. Kalau ditolak, exercise lama tetap.
- **PHS-04** Di fase 4 tidak ada penawaran upgrade otomatis.

## 8. Ringkasan sesi (untuk UI)

Setiap keputusan menghasilkan pesan Bahasa Indonesia dari `reason_code`. Contoh templat (lengkap di `05-ux-flow.md` bagian microcopy):

| `reason_code` | Templat |
| --- | --- |
| `weight_up` | "{exercise} naik ke {weight} kg karena semua set mencapai {rep_max} repetisi." |
| `reps_up` | "{exercise}: beban tetap {weight} kg. Coba tambah 1 repetisi di set berikutnya." |
| `below_range` | "{exercise}: beberapa set di bawah {rep_min} repetisi. Beban tetap dulu." |
| `reset` | "{exercise} terasa berat 2 sesi berturut-turut. Beban diturunkan ke {weight} kg supaya bisa naik lagi dengan rapi." |
| `phase1_hold` | "{exercise}: target tercapai! Di minggu awal kita fokus teknik dulu, beban naik setelah semua set terasa ringan." |
| `gap_small` | "Selamat datang lagi. Beban hari ini sedikit diturunkan supaya badan menyesuaikan." |
| `effort_hold` | "{exercise}: set terakhir terasa sangat berat. Target tetap dulu satu sesi." |
| `stall_reset` | "{exercise} belum bergerak 3 sesi. Beban diturunkan ke {weight} kg supaya bisa naik lagi." |
| `too_heavy` | "{exercise}: set pertama sudah terasa sangat berat 2 kali. Beban diturunkan ke {weight} kg." |
| `technique_hold` | "{exercise}: kita rapikan teknik dulu. Lihat panduan sebelum sesi berikutnya." |
| `not_evaluated` | (tidak ditampilkan) |

## 9. Konfigurasi (`config/training.php`)

| Kunci | Nilai default | Dipakai di |
| --- | --- | --- |
| `frequency.allowed` | `[2, 3]` | STR-01 |
| `phase.week_multipliers` | `[2, 8, 12]` | STR-04 |
| `session.count_threshold` | `0.5` | STR-05 |
| `calibration.max_attempts` | `4` | CAL-06 |
| `calibration.attempt_reps` | `10` | CAL-04 |
| `progression.reset_drop_pct` | `0.10` | ADJ-01 |
| `progression.fail_streak_reset` | `2` | ADJ-01 |
| `progression.max_consecutive_holds` | `1` | PRG-06 |
| `progression.stall_reset` | `3` | ADJ-13 |
| `progression.post_reset_window` | `4` | ADJ-02 |
| `progression.post_reset_fails` | `2` | ADJ-02 |
| `gap.small_days` | `10` | ADJ-06 |
| `gap.large_days` | `21` | ADJ-07 |
| `gap.large_drop_pct` | `0.20` | ADJ-07 |
| `consistency.min_ratio` | `0.6` | ADJ-08 |
| `consistency.cooldown_days` | `14` | ADJ-08 |
| `duration.base_seconds` | `480` | DUR-01 |
| `duration.work_seconds_per_set` | `45` | DUR-01 |
| `duration.transition_seconds` | `60` | DUR-01 |
| `phase_params` | tabel bagian 3.5 | STR, PHS |
| `load_types` | tabel bagian 4.3 | CAL |

Nilai-nilai ini adalah default yang masuk akal, bukan hasil penelitian khusus. Setel ulang setelah ada data pemakaian.

## 10. Di luar V1

Cek kondisi sebelum sesi (capek/kurang tidur → sesi ringan), progresi cardio, penyesuaian berbasis AI. (Deload terjadwal dan program setelah fase 3 kini ada: §3.9, §3.13.)

## Sumber

- Steele dkk., 2017 — https://peerj.com/articles/4105
- Stronger by Science — Reps in Reserve — https://www.strongerbyscience.com/reps-in-reserve
- NASM — Strength Training Routines for Beginners — https://www.nasm.org/resource-center/blog/training/strength-training-routines-beginners
- Lyle McDonald — intensitas latihan pemula — https://bodyrecomposition.com
- Pedoman resistance training, Phillips dkk. (liputan) — https://www.aol.com/articles/resistance-training-guidelines-consistency-key-112426704.html

### 3.8 Tingkat pengalaman (catatan implementasi 2026-12-24, keputusan pemilik)

- **EXP-01** Onboarding menanyakan pengalaman: `none` (belum pernah / < 1 bulan), `novice` (1–6 bulan, belum rutin), `intermediate` (≥ 6 bulan rutin). Disimpan di `user_profiles.experience`.
- **EXP-02** Fase awal: `none` → 1, `novice` → 2, `intermediate` → 3. Batas fase sebelum fase awal = 0 (fase dilewati) dan tetap 0 saat STR-06 menghitung ulang batas.
- **EXP-03** Split: `intermediate` dengan ≥ 4 hari/minggu memakai **Upper/Lower** (sesi A = Upper, slot U1–U6; sesi B = Lower, slot L1–L6), bergantian seperti STR-03. Selain itu tetap full body A/B. Slot 1–3 = gerakan utama (3.5), cardio penutup dipakai bersama.
- **EXP-04** Frekuensi maksimum: 3 hari (`none`, `novice`), 4 hari (`intermediate`). Pindah antara 3 ↔ 4 hari yang mengubah split dilakukan lewat "Ulang program"; pengalaman bisa diganti di sana.
- **EXP-05** Level `advanced` (≥ 2 tahun): mulai fase 3, frekuensi 2–6 hari. Dengan ≥ 3 hari memakai **Push/Pull/Legs**: sesi A = Push (slot P1–P6), B = Pull (Q1–Q6), C = Legs (G1–G6), berputar A → B → C menurut nomor urut sesi (perluasan STR-03). Dengan 2 hari tetap full body. Kolom `session_type` kini string 1 huruf.

### 3.9 Deload dan variasi (catatan implementasi 2026-12-24, keputusan pemilik)

- **DEL-01** Level `intermediate` deload setiap 6 minggu, `advanced` setiap 5 minggu; `none`/`novice` tanpa deload di 12 minggu pertama. Minggu dihitung dari sesi yang dihitung: `minggu = floor(dihitung / hari per minggu)`; deload bila `minggu mod N = N − 1`. Tidak berlaku bersamaan dengan GAP-xx (jeda sudah meringankan).
- **DEL-02** Sesi deload: set kerja −1 (minimal 1), beban × 0,9 dibulatkan ke bawah ke step (≥ beban minimum). Disimpan di `workout_sessions.deload`.
- **DEL-03** Sesi deload tetap dihitung (STR-05) tapi tidak dievaluasi untuk progresi; target program tidak berubah.
- **VAR-01** Exercise di slot aksesori (posisi ≥ 5) yang sudah selesai ≥ 8 kali mendapat satu penawaran `accessory_rotate` berisi ≤ 3 alternatif yang memenuhi GEN-01..03. Diterima → ditukar seperti SWAP; ditolak → tidak ditawarkan lagi untuk exercise itu.
- **GEN (data)** Slot B4 kini memprioritaskan Leg extension (kesulitan 2) supaya paha depan terlatih di kedua sesi full body mulai fase 2; pemula fase 1 tetap mendapat Leg curl.

### 3.10 Panduan nutrisi (catatan implementasi 2026-12-24)

- **NUT-01** Protein harian = berat × g/kg per tujuan (`config/training.php` → `nutrition.protein_g_per_kg`), dibulatkan ke 5 g.
- **NUT-02** Kalori = Mifflin-St Jeor × faktor aktivitas per hari latihan × (1 + penyesuaian tujuan), dibulatkan ke 50 kkal; hanya bila jenis kelamin, tinggi, dan tahun lahir diisi.
- **NUT-03** Air = berat × 35 ml. Ditampilkan sebagai estimasi, bukan saran medis.

### 3.11 Rekor dan estimasi 1RM (catatan implementasi 2026-12-22, keputusan pemilik)

- **PRG-10** Estimasi 1RM per exercise = maksimum Epley `beban × (1 + repetisi/30)` dari set kerja berbeban dengan repetisi ≤ `progress.e1rm_max_reps` (10), dibulatkan 0,5 kg; satu repetisi = beban itu sendiri. Hanya untuk tampilan Progres, **tidak** dipakai progresi.

### 3.12 Latihan custom / sesi bebas (catatan implementasi 2026-12-22, keputusan pemilik)

- **CUS-01** Pengguna boleh membuat rutinitas sendiri: nama + 1–15 exercise aktif dari Library, masing-masing set 1–10, repetisi (atau detik/menit) 1–100, istirahat 0–600 detik; maksimal 20 rutinitas (`routines.*`). Satu jenis sesi program bisa disalin jadi rutinitas (set, `rep_max`, istirahat program saat itu); salinan berdiri sendiri dan tidak ikut berubah bersama program.
- **CUS-02** Jenis ukuran exercise di sesi bebas: dari kandidat slot bila exercise itu ada di katalog program (prioritas terkecil); selain itu `cardio` (kategori cardio), `time` (stretching), `bodyweight_reps` (alat Bodyweight), atau `weight_reps`. Tipe beban/step/minimum mengikuti tabel 4.3.
- **CUS-03** Sesi bebas hanya mencatat performa (`performed_*`) dan PR dibanding semua sesi sebelumnya untuk exercise itu; `best_weight_kg` exercise program yang sama ikut dinaikkan bila terlampaui (hanya rekor, bukan target). Tidak ada progresi, penyesuaian, penawaran, deload, atau pergantian fase.
- **CUS-04** Target beban = beban kerja terakhir exercise itu dari sesi mana pun. Exercise berbeban tanpa riwayat: isi beban manual atau kalibrasi (alur CAL), tanpa menulis ke program.
- **CUS-05** Sesi bebas tidak dihitung (STR-05), tidak memajukan urutan (STR-03), tidak mengubah `last_session_finished_at` (jadi tidak memengaruhi GAP-xx), dan tidak membuat sesi program hari itu dianggap selesai di jadwal. Tetap berlaku satu sesi aktif per pengguna.

### 3.13 Program setelah lulus dan pilihan split (catatan implementasi 2026-12-22, keputusan pemilik)

- **CYC-01** STR-07 diperluas: fase 4 berjalan tanpa batas dengan parameter fase 3. Saat lulus, program tanpa deload (`none`/`novice`) mendapat deload setiap `deload.graduated_every_weeks` (6) minggu menurut DEL-01..03.
- **CYC-02** Layar kelulusan menawarkan "naik level" untuk `none`/`novice`: pengalaman jadi `intermediate`, hari dibatasi EXP-04, lalu program baru dibuat seperti "Ulang program" (riwayat tetap).
- **CYC-03** Setiap program baru (naik level atau ulang program) memakai beban kerja terakhir dari riwayat untuk exercise berbeban yang sama: tanpa kalibrasi, target repetisi = `rep_min` (seperti CAL-08). Ditulis sebagai `adjustments` dengan `rule_id = CYC-03`, `reason_code = carried_over`.
- **SPL-01** Pengguna boleh memilih split di onboarding (langkah jadwal) dan saat "Ulang program": `full_body` selalu; `upper_lower` bila level menengah/mahir dan ≥ 4 hari; `ppl` bila level menengah/mahir dan ≥ 3 hari. Pilihan yang tidak sah untuk level/hari diabaikan dan split default EXP-03/05 dipakai. Disimpan di `user_profiles.split_preference`.

### 3.14 Area fokus (catatan implementasi 2026-12-22, keputusan pemilik)

- **FOC-01** Onboarding (dan Profil) menanyakan area fokus: 0–3 dari `chest`, `back`, `shoulders`, `arms`, `abs`, `glutes`, `legs` (peta ke kode otot di `focus.regions`). Kosong = program seimbang. Disimpan di `user_profiles.focus_areas`.
- **FOC-02** Mulai fase 2, gerakan yang otot utamanya ada di area fokus mendapat +`focus.extra_sets` (1) set kerja, maksimal `focus.max_sets` (5). Diterapkan sebelum pemangkasan durasi (DUR-02), jadi set ekstra bisa terpangkas bila sesi tidak muat. Fase 1 dan cardio tidak berubah.
- **FOC-03** Mengganti area fokus di Profil menyelaraskan program mulai sesi berikutnya dan menulis `adjustments` (`rule_id = FOC-03`, `reason_code = focus_changed`).

### 3.15 Beban yang sudah diketahui (catatan implementasi 2026-12-22, keputusan pemilik)

- **KNW-01** Level menengah/mahir boleh mengisi satu set yang sudah dikuasai (beban × repetisi 1–30) untuk exercise berbeban yang belum punya beban kerja, di layar ringkasan program. Beban kerja = Epley `beban × (1 + rep/30) / (1 + rep_min/30)`, dibulatkan ke bawah ke step (≥ minimum alat, CAL-10); target repetisi = `rep_min` (CAL-08). Tanpa kalibrasi. Ditulis sebagai `adjustments` (`KNW-01`, `known_weight`).
- **KNW-02** Kolom yang dikosongkan tetap memakai kalibrasi (CAL) di sesi pertama. Pemula (`none`/`novice`) tidak ditawari formulir ini.

### Catatan onboarding (2026-12-22)

Onboarding kini satu pertanyaan per layar (11 langkah): pengalaman, nama, jenis kelamin*, umur*, tinggi*, berat* (+BMI), tujuan, area fokus*, hari latihan (+split), durasi, alat. (* opsional.) Jenis kelamin dan umur hanya dipakai estimasi kalori (NUT-02); berat awal juga menjadi catatan pertama berat badan (US-32).
