# 04 — Spesifikasi Konten Exercise

Status: final untuk V1 · 22 Desember 2026
Bergantung pada: `02-workout-logic.md`, `03-prd.md`

Sumber kebenaran data konten adalah file di `database/seed-data/`. Tabel di dokumen ini dibuat dari file yang sama, jadi selalu konsisten. Kalau mengubah konten, ubah file JSON-nya.

| File | Isi |
| --- | --- |
| `equipment.json` | Katalog equipment aplikasi (22 item) |
| `slots.json` | 12 slot gerakan + slot cardio |
| `slot_candidates.json` | 43 kandidat exercise per slot, dengan kesulitan, prioritas, equipment, step |
| `beginner_guides.json` | Panduan Pemula lengkap untuk 10 exercise fase 1 |
| `glossary.json` | 28 istilah kamus gym |

## 1. Library umum: import free-exercise-db

### 1.1 Sumber

- Repo: https://github.com/yuhonas/free-exercise-db · lisensi Unlicense (public domain)
- Data: `dist/exercises.json` (897 exercise saat dicek 22 Des 2026)
- Gambar: `exercises/<id>/0.jpg` dan `1.jpg` (posisi awal dan akhir), URL mentah `https://raw.githubusercontent.com/yuhonas/free-exercise-db/main/exercises/<path>`
- Saat import, catat **commit SHA** yang dipakai di tabel `exercise_sources` supaya import bisa diulang persis.

### 1.2 Field sumber → aplikasi

| Field sumber | Contoh | Field aplikasi | Transformasi |
| --- | --- | --- | --- |
| `id` | `Leg_Press` | `exercises.source_ref` | Disimpan apa adanya, unik per sumber |
| `name` | `Leg Press` | `exercises.name_en` | Apa adanya |
| — | — | `exercises.name_id` | Diisi dari `slot_candidates.json`; selain itu `null` (UI memakai `name_en`) |
| — | — | `exercises.slug` | `Str::slug(name_en)`, tambah sufiks angka kalau bentrok |
| `level` | `beginner` | `exercises.level` | `beginner`→1, `intermediate`→2, `expert`→3 |
| `category` | `strength` | `exercises.category` | Apa adanya (`strength`, `stretching`, `plyometrics`, `powerlifting`, `cardio`, `olympic weightlifting`, `strongman`) |
| `force` | `push` | `exercises.force` | Apa adanya, boleh `null` |
| `mechanic` | `compound` | `exercises.mechanic` | Apa adanya, boleh `null` |
| `equipment` | `machine` | `exercises.equipment_category` | Peta 1.3 (hanya untuk filter library) |
| `primaryMuscles` | `["quadriceps"]` | `exercise_muscle` (`role = primary`) | Peta 1.4 |
| `secondaryMuscles` | `["glutes"]` | `exercise_muscle` (`role = secondary`) | Peta 1.4 |
| `instructions` | `["…", "…"]` | `exercises.instructions_en` (JSON) | Apa adanya |
| `images` | `["Leg_Press/0.jpg", …]` | `exercise_images` | Diunduh ke `storage/app/public/exercises/<id>/`; simpan path lokal + urutan |

Exercise tidak pernah dihapus saat import ulang; yang hilang dari sumber ditandai `is_active = false`.

### 1.3 Kategori equipment untuk filter library

Equipment sumber hanya satu nilai kasar per exercise, jadi dipakai **hanya untuk filter Library**. Generator program memakai `equipment_required` di `slot_candidates.json` yang lebih rinci.

| Sumber | Label filter |
| --- | --- |
| `body only` | Tanpa alat |
| `machine` | Mesin |
| `cable` | Kabel |
| `dumbbell` | Dumbbell |
| `barbell`, `e-z curl bar` | Barbell |
| `kettlebells` | Kettlebell |
| `bands` | Band |
| `medicine ball`, `exercise ball`, `foam roll`, `other`, `null` | Lainnya |

### 1.4 Otot

| Sumber | Nama Indonesia | Kelompok |
| --- | --- | --- |
| `chest` | Dada | Dada |
| `shoulders` | Bahu | Bahu |
| `triceps` | Lengan belakang (trisep) | Lengan |
| `biceps` | Lengan depan (bisep) | Lengan |
| `forearms` | Lengan bawah | Lengan |
| `lats` | Punggung samping (lats) | Punggung |
| `middle back` | Punggung tengah | Punggung |
| `lower back` | Punggung bawah | Punggung |
| `traps` | Trapezius | Punggung |
| `neck` | Leher | Punggung |
| `abdominals` | Perut | Core |
| `quadriceps` | Paha depan | Kaki |
| `hamstrings` | Paha belakang | Kaki |
| `glutes` | Bokong | Kaki |
| `calves` | Betis | Kaki |
| `adductors` | Paha dalam | Kaki |
| `abductors` | Paha luar | Kaki |

## 2. Katalog equipment aplikasi

Dipakai di onboarding, Profil, dan generator. `load_type` menentukan step, beban awal, dan minimum (`02-workout-logic.md` 4.3).

| Kode | Nama | Kelompok | `load_type` | Paket "umum di gym" |
| --- | --- | --- | --- | --- |
| `leg_press_machine` | Mesin leg press | mesin | machine_stack | ya |
| `chest_press_machine` | Mesin chest press | mesin | machine_stack | ya |
| `shoulder_press_machine` | Mesin shoulder press | mesin | machine_stack | ya |
| `lat_pulldown` | Mesin lat pulldown | mesin | machine_stack | ya |
| `seated_row` | Mesin seated cable row | mesin | machine_stack | ya |
| `row_machine` | Mesin row (dada bersandar) | mesin | machine_stack | — |
| `leg_curl_machine` | Mesin leg curl | mesin | machine_stack | ya |
| `leg_extension_machine` | Mesin leg extension | mesin | machine_stack | ya |
| `cable_station` | Stasiun kabel / cable crossover | kabel | cable | ya |
| `back_extension_bench` | Bangku back extension | lainnya | — | ya |
| `dumbbells` | Dumbbell | beban_bebas | dumbbell | ya |
| `kettlebells` | Kettlebell | beban_bebas | dumbbell | — |
| `adjustable_bench` | Bangku (bisa diatur) | beban_bebas | — | ya |
| `barbell` | Barbell dan piringan beban | beban_bebas | barbell | ya |
| `squat_rack` | Squat rack / power rack | beban_bebas | — | ya |
| `bench_press_station` | Bangku bench press dengan rak | beban_bebas | — | ya |
| `pullup_bar` | Palang pull-up | lainnya | — | ya |
| `resistance_band` | Resistance band | lainnya | — | — |
| `treadmill` | Treadmill | cardio | — | ya |
| `stationary_bike` | Sepeda statis | cardio | — | ya |
| `recumbent_bike` | Sepeda statis bersandar | cardio | — | — |
| `elliptical` | Elliptical | cardio | — | — |

## 3. Kandidat exercise per slot

Aturan pemilihan ada di `02-workout-logic.md` GEN-01..04. Ringkasnya: buang yang equipment-nya tidak ada, yang dihindari, dan yang kesulitannya di atas batas fase; pilih prioritas terkecil.

Kolom **Equipment**: `+` berarti semua harus ada; `/` berarti salah satu cukup. Kolom step/awal/min hanya untuk `weight_reps`. Untuk dumbbell, angka adalah beban **per tangan**.

| Slot | Exercise (ID) | Nama Indonesia | Kesulitan | Prioritas | Jenis | Equipment | Step / awal / min (kg) | Pendampingan | Panduan V1 |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| A1 | `Leg_Press` | Leg press | 1 | 1 | weight_reps | Mesin leg press | 10 / 20 / 20 | — | lengkap |
| A1 | `Goblet_Squat` | Goblet squat | 2 | 2 | weight_reps | Dumbbell / Kettlebell | 2 / 4 / 2 | — | todo |
| A1 | `Bodyweight_Squat` | Squat tanpa beban | 1 | 3 | bodyweight_reps | — | — | — | todo |
| A1 | `Barbell_Squat` | Barbell back squat | 3 | 4 | weight_reps | Barbell dan piringan beban + Squat rack / power rack | 2.5 / 20 / 20 | ya | todo |
| A2 | `Leverage_Chest_Press` | Chest press mesin | 1 | 1 | weight_reps | Mesin chest press | 5 / 10 / 5 | — | lengkap |
| A2 | `Dumbbell_Bench_Press` | Dumbbell bench press | 2 | 2 | weight_reps | Dumbbell + Bangku (bisa diatur) | 2 / 4 / 2 | — | todo |
| A2 | `Incline_Push-Up` | Push-up miring (tangan di bangku) | 1 | 3 | bodyweight_reps | — | — | — | todo |
| A2 | `Pushups` | Push-up | 2 | 4 | bodyweight_reps | — | — | — | todo |
| A2 | `Barbell_Bench_Press_-_Medium_Grip` | Barbell bench press | 3 | 5 | weight_reps | Barbell dan piringan beban + Bangku bench press dengan rak | 2.5 / 20 / 20 | ya | todo |
| A3 | `Wide-Grip_Lat_Pulldown` | Lat pulldown | 1 | 1 | weight_reps | Mesin lat pulldown | 5 / 10 / 5 | — | lengkap |
| A3 | `Close-Grip_Front_Lat_Pulldown` | Lat pulldown pegangan sempit | 1 | 2 | weight_reps | Mesin lat pulldown | 5 / 10 / 5 | — | todo |
| A3 | `Band_Assisted_Pull-Up` | Pull-up dibantu band | 3 | 3 | bodyweight_reps | Palang pull-up + Resistance band | — | ya | todo |
| A4 | `Butt_Lift_Bridge` | Glute bridge | 1 | 1 | bodyweight_reps | — | — | — | lengkap |
| A4 | `Single_Leg_Glute_Bridge` | Glute bridge satu kaki | 2 | 2 | bodyweight_reps | — | — | — | todo |
| A4 | `Barbell_Hip_Thrust` | Barbell hip thrust | 3 | 3 | weight_reps | Barbell dan piringan beban + Bangku (bisa diatur) | 2.5 / 20 / 20 | ya | todo |
| A5 | `Plank` | Plank | 1 | 1 | time | — | — | — | lengkap |
| A5 | `Dead_Bug` | Dead bug | 2 | 2 | bodyweight_reps | — | — | — | todo |
| A6 | `Side_Lateral_Raise` | Lateral raise dumbbell | 2 | 1 | weight_reps | Dumbbell | 1 / 2 / 1 | — | todo |
| A6 | `Cable_Seated_Lateral_Raise` | Lateral raise kabel | 2 | 2 | weight_reps | Stasiun kabel / cable crossover | 2.5 / 2.5 / 2.5 | — | todo |
| A6 | `Dumbbell_Bicep_Curl` | Biceps curl dumbbell | 2 | 3 | weight_reps | Dumbbell | 1 / 4 / 1 | — | todo |
| B1 | `Hyperextensions_Back_Extensions` | Back extension | 1 | 1 | bodyweight_reps | Bangku back extension | — | — | lengkap |
| B1 | `Stiff-Legged_Dumbbell_Deadlift` | Romanian deadlift dumbbell | 2 | 2 | weight_reps | Dumbbell | 2 / 4 / 2 | — | todo |
| B1 | `Romanian_Deadlift` | Romanian deadlift barbell | 3 | 3 | weight_reps | Barbell dan piringan beban | 2.5 / 20 / 20 | ya | todo |
| B2 | `Machine_Shoulder_Military_Press` | Shoulder press mesin | 1 | 1 | weight_reps | Mesin shoulder press | 5 / 5 / 5 | — | lengkap |
| B2 | `Seated_Cable_Shoulder_Press` | Shoulder press kabel duduk | 1 | 2 | weight_reps | Stasiun kabel / cable crossover + Bangku (bisa diatur) | 2.5 / 5 / 2.5 | — | todo |
| B2 | `Dumbbell_Shoulder_Press` | Dumbbell shoulder press | 2 | 3 | weight_reps | Dumbbell + Bangku (bisa diatur) | 1 / 4 / 1 | — | todo |
| B3 | `Seated_Cable_Rows` | Seated cable row | 1 | 1 | weight_reps | Mesin seated cable row | 5 / 10 / 5 | — | lengkap |
| B3 | `Leverage_Iso_Row` | Row mesin dada bersandar | 1 | 2 | weight_reps | Mesin row (dada bersandar) | 5 / 10 / 5 | — | todo |
| B3 | `Dumbbell_Incline_Row` | Dumbbell row dada di bangku miring | 2 | 3 | weight_reps | Dumbbell + Bangku (bisa diatur) | 2 / 4 / 2 | — | todo |
| B3 | `One-Arm_Dumbbell_Row` | Dumbbell row satu tangan | 2 | 4 | weight_reps | Dumbbell + Bangku (bisa diatur) | 2 / 6 / 2 | — | todo |
| B4 | `Seated_Leg_Curl` | Leg curl duduk | 1 | 1 | weight_reps | Mesin leg curl | 5 / 10 / 5 | — | lengkap |
| B4 | `Lying_Leg_Curls` | Leg curl telungkup | 1 | 2 | weight_reps | Mesin leg curl | 5 / 10 / 5 | — | todo |
| B4 | `Split_Squat_with_Dumbbells` | Split squat dumbbell | 2 | 3 | weight_reps | Dumbbell | 1 / 2 / 1 | — | todo |
| B4 | `Dumbbell_Lunges` | Lunge dumbbell | 3 | 4 | weight_reps | Dumbbell | 1 / 2 / 1 | — | todo |
| B5 | `Side_Bridge` | Side plank | 1 | 1 | time | — | — | — | lengkap |
| B5 | `Pallof_Press` | Pallof press | 2 | 2 | weight_reps | Stasiun kabel / cable crossover | 2.5 / 2.5 / 2.5 | — | todo |
| B6 | `Triceps_Pushdown_-_Rope_Attachment` | Triceps pushdown tali | 2 | 1 | weight_reps | Stasiun kabel / cable crossover | 2.5 / 5 / 2.5 | — | todo |
| B6 | `Leg_Extensions` | Leg extension | 2 | 2 | weight_reps | Mesin leg extension | 5 / 5 / 5 | — | todo |
| B6 | `Hammer_Curls` | Hammer curl | 2 | 3 | weight_reps | Dumbbell | 1 / 4 / 1 | — | todo |
| CARDIO | `Walking_Treadmill` | Jalan di treadmill | 1 | 1 | cardio | Treadmill | — | — | todo |
| CARDIO | `Bicycling_Stationary` | Sepeda statis | 1 | 2 | cardio | Sepeda statis | — | — | todo |
| CARDIO | `Recumbent_Bike` | Sepeda statis bersandar | 1 | 3 | cardio | Sepeda statis bersandar | — | — | todo |
| CARDIO | `Elliptical_Trainer` | Elliptical | 1 | 4 | cardio | Elliptical | — | — | todo |

Hasil di gym "umum" (semua equipment bertanda paket umum): fase 1 Sesi A = Leg press, Chest press mesin, Lat pulldown, Glute bridge, Plank; Sesi B = Back extension, Shoulder press mesin, Seated cable row, Leg curl duduk, Side plank. Semua 10 punya Panduan Pemula lengkap.

Panduan bertanda `todo` ditulis bertahap dengan template di bagian 4. Urutan prioritas penulisan: (1) kandidat kesulitan 2 yang ditawarkan di pergantian fase 1→2 (Goblet squat, Dumbbell bench press, Romanian deadlift dumbbell, Dumbbell row, Split squat dumbbell, Dumbbell shoulder press), (2) aksesori slot 6, (3) fallback tanpa alat, (4) kesulitan 3.

## 4. Template Panduan Pemula

Semua panduan memakai struktur yang sama (field di `beginner_guides.json`):

| Field | Isi | Panjang |
| --- | --- | --- |
| `purpose` | Untuk apa gerakan ini, dalam satu kalimat | 1–2 kalimat |
| `setup` | Cara mengatur mesin/posisi awal | 2–4 langkah |
| `steps` | Langkah gerakan, termasuk tempo | 3–4 langkah |
| `feel` | Bagian tubuh yang harus terasa bekerja, dan yang tidak boleh | 1–2 kalimat |
| `mistakes` | Kesalahan umum | 3–4 poin |
| `stop` | Tanda harus berhenti | 1–2 poin |
| `breathing` | Pola napas | 1 kalimat |

Aturan menulis:

- Bahasa Indonesia sederhana untuk orang yang belum pernah ke gym. Satu langkah = satu aksi.
- Tulis sendiri; jangan menyalin teks dari situs lain.
- Konservatif dan aman. Tidak ada saran medis atau rehabilitasi.
- Gerakan dengan `needs_supervision = true` menampilkan kalimat: "Gerakan ini sebaiknya dipelajari pertama kali dengan pendampingan pelatih atau teman yang berpengalaman."
- Istilah di kamus (bagian 6) ditandai otomatis oleh UI; tidak perlu markup khusus.

## 5. Panduan Pemula lengkap (V1)

### Leg press (`Leg_Press`)

**Tujuan.** Melatih otot paha depan, bokong, dan paha belakang dengan posisi punggung tersandar, jadi lebih aman dipelajari daripada squat dengan beban bebas.

**Persiapan.**
1. Atur sandaran supaya lutut menekuk sekitar 90 derajat saat kaki di pijakan.
2. Letakkan kaki selebar bahu di tengah pijakan, ujung kaki sedikit menghadap keluar.
3. Punggung dan pinggul menempel penuh di sandaran. Pegang pegangan di samping kursi.
4. Pilih beban di pin atau pasang piringan sesuai angka di aplikasi.

**Gerakan.**
1. Dorong pijakan sedikit untuk melepas pengaman, lalu buka pengamannya.
2. Tekuk lutut pelan-pelan sampai paha mendekati dada, selama sekitar 2 detik.
3. Dorong kembali lewat tumit dan tengah telapak kaki sampai kaki hampir lurus.
4. Jangan mengunci lutut di atas. Ulangi sesuai target, lalu kembalikan pengaman sebelum turun dari mesin.

**Rasanya harus di mana.** Paha depan dan bokong terasa bekerja. Punggung bawah tidak boleh terasa tertekan.

**Kesalahan umum.**
- Pinggul terangkat dari sandaran di posisi bawah.
- Lutut masuk ke dalam saat mendorong.
- Mengunci lutut lurus di posisi atas.
- Tumit terangkat dari pijakan.

**Berhenti kalau.**
- Nyeri tajam di lutut atau punggung bawah.
- Punggung bawah terasa tertekuk atau tertekan di posisi bawah.

**Pernapasan.** Tarik napas saat menurunkan, hembuskan saat mendorong.

### Chest press mesin (`Leverage_Chest_Press`)

**Tujuan.** Melatih otot dada, bahu depan, dan lengan belakang dengan jalur gerak yang sudah dipandu mesin.

**Persiapan.**
1. Atur tinggi kursi supaya pegangan sejajar dengan bagian tengah dada.
2. Duduk dengan punggung menempel sandaran dan kaki menapak di lantai.
3. Turunkan bahu dan dorong dada sedikit ke depan, seperti berdiri tegak.
4. Pilih beban dengan pin sesuai angka di aplikasi.

**Gerakan.**
1. Pegang pegangan dengan telapak menghadap ke bawah atau ke dalam (sesuai mesin).
2. Dorong ke depan sampai lengan hampir lurus, selama sekitar 1 detik.
3. Tahan sebentar, lalu kembalikan pelan-pelan selama sekitar 2 detik sampai pegangan sejajar dada.
4. Jangan biarkan beban menghantam tumpukan pelat di antara repetisi.

**Rasanya harus di mana.** Dada dan lengan belakang terasa bekerja. Bahu tidak boleh terasa terjepit.

**Kesalahan umum.**
- Bahu naik ke arah telinga.
- Punggung terangkat dari sandaran.
- Siku terlalu terbuka lurus ke samping.
- Gerakan terlalu cepat dan memantul.

**Berhenti kalau.**
- Nyeri tajam di bahu atau siku.
- Bahu terasa seperti 'tergelincir' atau tidak stabil.

**Pernapasan.** Hembuskan saat mendorong, tarik napas saat kembali.

### Lat pulldown (`Wide-Grip_Lat_Pulldown`)

**Tujuan.** Melatih otot punggung samping (lats) dan lengan depan. Ini persiapan yang baik sebelum belajar pull-up.

**Persiapan.**
1. Atur bantalan paha supaya paha terkunci rapat saat duduk.
2. Pegang batang sedikit lebih lebar dari bahu, telapak menghadap ke depan.
3. Duduk tegak dengan dada sedikit terangkat dan badan sedikit condong ke belakang.
4. Pilih beban dengan pin sesuai angka di aplikasi.

**Gerakan.**
1. Turunkan bahu dulu, seperti memasukkan bahu ke saku belakang.
2. Tarik batang ke arah dada atas dengan menurunkan siku ke samping badan.
3. Berhenti saat batang sekitar sejajar dagu sampai dada atas.
4. Kembalikan pelan-pelan sampai lengan hampir lurus, selama sekitar 2 detik.

**Rasanya harus di mana.** Punggung samping di bawah ketiak terasa bekerja, bukan hanya lengan.

**Kesalahan umum.**
- Menarik batang ke belakang leher.
- Badan mengayun ke belakang untuk membantu tarikan.
- Bahu naik ke arah telinga.
- Melepas beban terlalu cepat ke atas.

**Berhenti kalau.**
- Nyeri tajam di bahu atau siku.
- Kesemutan menjalar ke lengan.

**Pernapasan.** Hembuskan saat menarik, tarik napas saat mengembalikan.

### Glute bridge (`Butt_Lift_Bridge`)

**Tujuan.** Melatih otot bokong dan paha belakang tanpa alat, sekaligus belajar menggerakkan pinggul dengan benar.

**Persiapan.**
1. Berbaring telentang di matras, lutut ditekuk, telapak kaki menapak selebar pinggul.
2. Tumit sekitar satu jengkal dari bokong.
3. Tangan di samping badan, telapak menghadap ke lantai.

**Gerakan.**
1. Kencangkan perut sedikit, seperti bersiap batuk.
2. Tekan tumit ke lantai dan angkat pinggul sampai badan lurus dari bahu ke lutut.
3. Kencangkan bokong di atas selama 1 detik.
4. Turunkan pinggul pelan-pelan sampai hampir menyentuh lantai, lalu ulangi.

**Rasanya harus di mana.** Bokong terasa bekerja. Kalau yang terasa paha belakang kram, geser tumit sedikit lebih dekat ke bokong.

**Kesalahan umum.**
- Melengkungkan punggung bawah di posisi atas.
- Mendorong lewat jari kaki, bukan tumit.
- Lutut terbuka atau menutup.

**Berhenti kalau.**
- Nyeri di punggung bawah.
- Kram yang tidak hilang setelah istirahat.

**Pernapasan.** Hembuskan saat mengangkat pinggul, tarik napas saat turun.

### Plank (`Plank`)

**Tujuan.** Melatih otot perut dan otot penstabil badan supaya punggung lebih terlindungi saat mengangkat beban.

**Persiapan.**
1. Bertumpu pada lengan bawah dengan siku tepat di bawah bahu.
2. Kaki lurus ke belakang, bertumpu pada jari kaki selebar pinggul.
3. Kalau terlalu berat, mulai dengan lutut menyentuh matras.

**Gerakan.**
1. Angkat badan sampai lurus dari kepala ke tumit.
2. Kencangkan perut dan bokong, tatap lantai sedikit di depan tangan.
3. Tahan sesuai target detik sambil tetap bernapas.
4. Turunkan lutut ke matras saat waktu habis atau posisi mulai rusak.

**Rasanya harus di mana.** Perut terasa tegang dan bekerja. Punggung bawah tidak boleh terasa pegal.

**Kesalahan umum.**
- Pinggul turun dan punggung melengkung.
- Pinggul terlalu tinggi seperti segitiga.
- Menahan napas.

**Berhenti kalau.**
- Punggung bawah terasa nyeri.
- Bahu terasa nyeri tajam.

**Pernapasan.** Bernapas pendek dan teratur. Jangan menahan napas.

### Back extension (`Hyperextensions_Back_Extensions`)

**Tujuan.** Melatih otot punggung bawah, bokong, dan paha belakang. Ini dasar untuk gerakan hinge seperti deadlift nanti.

**Persiapan.**
1. Atur bantalan supaya tepi atasnya tepat di bawah tulang pinggul, sehingga badan bebas menekuk.
2. Kaitkan tumit di bawah bantalan kaki.
3. Silangkan tangan di dada.

**Gerakan.**
1. Mulai dengan badan lurus sejajar kaki.
2. Tekuk di pinggul (bukan di punggung) dan turunkan badan pelan-pelan sampai terasa tarikan di paha belakang.
3. Naikkan badan dengan mengencangkan bokong sampai lurus kembali sejajar kaki.
4. Jangan mengangkat badan melewati garis lurus.

**Rasanya harus di mana.** Bokong dan paha belakang bekerja, punggung bawah ikut bekerja ringan.

**Kesalahan umum.**
- Melengkung terlalu tinggi ke belakang di posisi atas.
- Gerakan cepat dan mengayun.
- Bantalan terlalu tinggi sehingga perut terjepit.

**Berhenti kalau.**
- Nyeri tajam di punggung bawah.
- Kesemutan menjalar ke kaki.

**Pernapasan.** Tarik napas saat turun, hembuskan saat naik.

### Shoulder press mesin (`Machine_Shoulder_Military_Press`)

**Tujuan.** Melatih otot bahu dan lengan belakang dengan posisi duduk bersandar yang stabil.

**Persiapan.**
1. Atur tinggi kursi supaya pegangan sejajar atau sedikit di atas bahu.
2. Duduk dengan punggung menempel sandaran, kaki menapak di lantai.
3. Pilih beban dengan pin sesuai angka di aplikasi.

**Gerakan.**
1. Pegang pegangan, siku sedikit di depan badan (tidak lurus ke samping).
2. Dorong ke atas sampai lengan hampir lurus, selama sekitar 1 detik.
3. Turunkan pelan-pelan selama sekitar 2 detik sampai pegangan kembali sejajar bahu.
4. Jaga punggung tetap menempel sandaran sepanjang gerakan.

**Rasanya harus di mana.** Bahu dan lengan belakang terasa bekerja.

**Kesalahan umum.**
- Punggung melengkung dan terangkat dari sandaran.
- Mengunci siku di atas.
- Bahu naik ke arah telinga di awal dorongan.

**Berhenti kalau.**
- Nyeri tajam atau rasa terjepit di bahu.
- Nyeri di leher.

**Pernapasan.** Hembuskan saat mendorong, tarik napas saat turun.

### Seated cable row (`Seated_Cable_Rows`)

**Tujuan.** Melatih otot punggung tengah, punggung samping, dan lengan depan. Membantu postur badan lebih tegak.

**Persiapan.**
1. Duduk di bangku, kaki di pijakan dengan lutut sedikit ditekuk.
2. Pegang pegangan V dengan kedua tangan, lengan lurus.
3. Duduk tegak, dada terangkat, badan tidak membungkuk.
4. Pilih beban dengan pin sesuai angka di aplikasi.

**Gerakan.**
1. Tarik pegangan ke arah perut dengan menarik siku ke belakang menyusuri badan.
2. Rapatkan tulang belikat di akhir tarikan selama 1 detik.
3. Luruskan lengan pelan-pelan selama sekitar 2 detik tanpa membungkukkan punggung.
4. Badan tetap tegak; boleh sedikit condong, tapi jangan mengayun.

**Rasanya harus di mana.** Punggung tengah, di antara tulang belikat, terasa bekerja.

**Kesalahan umum.**
- Mengayun badan maju-mundur untuk menarik.
- Punggung membungkuk saat mengembalikan beban.
- Bahu naik ke arah telinga.

**Berhenti kalau.**
- Nyeri di punggung bawah.
- Nyeri tajam di bahu atau siku.

**Pernapasan.** Hembuskan saat menarik, tarik napas saat mengembalikan.

### Leg curl duduk (`Seated_Leg_Curl`)

**Tujuan.** Melatih otot paha belakang (hamstring), yang sering tertinggal dibanding paha depan.

**Persiapan.**
1. Atur sandaran supaya lutut sejajar dengan poros putar mesin (biasanya ada tanda titik).
2. Bantalan kaki berada tepat di atas tumit, di belakang pergelangan kaki.
3. Turunkan bantalan paha sampai paha terkunci rapat.
4. Pilih beban dengan pin sesuai angka di aplikasi.

**Gerakan.**
1. Pegang pegangan di samping kursi.
2. Tekuk lutut dan tarik bantalan ke bawah sejauh nyaman, selama sekitar 1 detik.
3. Tahan sebentar, lalu kembalikan pelan-pelan selama sekitar 2 detik.
4. Jangan biarkan beban menghantam tumpukan pelat.

**Rasanya harus di mana.** Paha belakang terasa bekerja. Lutut tidak boleh terasa tertekan.

**Kesalahan umum.**
- Lutut tidak sejajar poros mesin.
- Pinggul terangkat dari kursi.
- Gerakan kembali terlalu cepat.

**Berhenti kalau.**
- Nyeri di belakang lutut.
- Kram paha belakang yang tidak hilang setelah istirahat.

**Pernapasan.** Hembuskan saat menekuk, tarik napas saat kembali.

### Side plank (`Side_Bridge`)

**Tujuan.** Melatih otot perut samping dan penstabil pinggul, membantu badan tetap tegak saat membawa beban.

**Persiapan.**
1. Berbaring miring di matras, siku tepat di bawah bahu.
2. Kaki lurus bertumpuk, atau tekuk lutut untuk versi lebih mudah.
3. Tangan yang lain di pinggang.

**Gerakan.**
1. Angkat pinggul sampai badan lurus dari kepala ke kaki (atau ke lutut).
2. Tahan sesuai target detik sambil tetap bernapas.
3. Turunkan pinggul pelan-pelan.
4. Ulangi di sisi lainnya. Satu set = kedua sisi.

**Rasanya harus di mana.** Perut samping yang menghadap ke bawah terasa bekerja.

**Kesalahan umum.**
- Pinggul turun ke lantai.
- Badan condong ke depan atau ke belakang.
- Bahu terangkat ke arah telinga.

**Berhenti kalau.**
- Nyeri tajam di bahu.
- Nyeri di punggung bawah.

**Pernapasan.** Bernapas pendek dan teratur. Jangan menahan napas.


## 6. Kamus istilah

| Istilah | Arti |
| --- | --- |
| Repetisi (rep) | Satu kali gerakan penuh, misalnya satu kali mendorong lalu kembali. |
| Set | Sekumpulan repetisi yang dilakukan berturut-turut tanpa istirahat. |
| Istirahat | Jeda di antara set supaya otot pulih sebelum set berikutnya. |
| Beban kerja | Beban yang dipakai untuk set utama, hasil kalibrasi atau progresi. |
| Kalibrasi | Mencoba beban ringan yang naik bertahap untuk menemukan beban awal yang aman. |
| Progresi | Menaikkan repetisi atau beban sedikit demi sedikit supaya badan terus beradaptasi. |
| Double progression | Cara progresi: naikkan repetisi dulu sampai batas atas, baru naikkan beban. |
| Rentang repetisi | Batas bawah dan atas jumlah repetisi yang ditargetkan, misalnya 8–12. |
| Sisa repetisi (RIR) | Perkiraan berapa repetisi lagi yang masih bisa dilakukan dengan gerakan yang benar. |
| Step | Kenaikan beban terkecil di sebuah alat, misalnya satu pelat 5 kg di mesin. |
| Pemanasan | Gerakan ringan sebelum latihan supaya badan siap dan lebih aman. |
| Set pemanasan | Set ringan dengan sekitar setengah beban kerja sebelum set utama. |
| Full body | Latihan yang melatih seluruh tubuh dalam satu sesi. |
| Split | Pembagian latihan per bagian tubuh di hari yang berbeda, dipakai setelah fase pemula. |
| Compound | Gerakan yang melibatkan banyak sendi dan otot sekaligus, misalnya leg press. |
| Isolasi | Gerakan yang fokus ke satu sendi dan satu kelompok otot, misalnya biceps curl. |
| Hinge | Pola gerakan menekuk di pinggul dengan punggung tetap lurus, misalnya back extension. |
| Core | Otot perut, punggung bawah, dan pinggul yang menjaga badan tetap stabil. |
| Free weight | Beban bebas seperti dumbbell dan barbell yang jalurnya tidak dipandu mesin. |
| Dumbbell | Beban kecil yang dipegang satu tangan. |
| Barbell | Batang besi panjang yang diberi piringan beban di kedua ujungnya. |
| Cable | Alat dengan kabel dan katrol yang terhubung ke tumpukan beban. |
| Pin | Batang kecil yang ditancapkan ke tumpukan pelat mesin untuk memilih beban. |
| DOMS | Pegal otot yang muncul 1–3 hari setelah latihan baru. Normal, dan berkurang seiring waktu. |
| Deload | Minggu latihan yang sengaja dibuat lebih ringan supaya badan pulih. Belum dipakai di 12 minggu pertama. |
| Personal record (PR) | Rekor beban tertinggi pribadi untuk sebuah gerakan. |
| Teknik | Cara melakukan gerakan dengan posisi dan jalur yang benar dan aman. |
| Spotter | Orang yang berjaga di dekatmu untuk membantu kalau beban terlalu berat. |

## 7. Atribusi

Halaman detail exercise dan halaman "Tentang" menampilkan: "Data dan gambar exercise dari free-exercise-db (public domain). Panduan Pemula ditulis oleh Kalibra." Status lisensi gambar dicek ulang sebelum komersialisasi.

## Catatan konten (Desember 2026)

Panduan Pemula kini lengkap untuk **semua 43 kandidat** di `slot_candidates.json` (kolom "Panduan V1" pada tabel §3 yang bertanda `todo` sudah ditulis, mengikuti template §4 dan aturan menulis: bahasa sederhana, konservatif, tanpa saran medis). Gerakan cardio memakai template yang sama (napas dan tanda berhenti menekankan nyeri dada, pusing, atau sesak). Semua gambar free-exercise-db (1.746 file) sudah diunduh; `gym:import-exercises` menautkan gambar yang sudah ada di disk tanpa mengunduh ulang.
