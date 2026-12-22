# 07 — Database Schema

Status: final untuk V1 · 22 Desember 2026
Bergantung pada: `02-workout-logic.md`, `04-content-spec.md`, `06-architecture.md`
Target: MySQL 8 (InnoDB, `utf8mb4`). Semua tabel memakai `id` BIGINT unsigned auto increment kecuali disebut lain, dan `created_at`/`updated_at` kecuali disebut lain.

## 1. ERD

```mermaid
erDiagram
  users ||--|| user_profiles : has
  users ||--o{ user_equipment : owns
  equipment ||--o{ user_equipment : ""
  users ||--o{ user_exercise_preferences : sets
  exercises ||--o{ user_exercise_preferences : ""

  exercise_sources ||--o{ exercises : provides
  exercises ||--o{ exercise_images : has
  exercises ||--o{ exercise_muscle : targets
  muscles ||--o{ exercise_muscle : ""
  exercises ||--o{ exercise_equipment_requirements : needs
  equipment ||--o{ exercise_equipment_requirements : ""
  exercises ||--o| beginner_guides : explained_by

  movement_slots ||--o{ slot_candidates : offers
  exercises ||--o{ slot_candidates : ""

  users ||--o{ programs : runs
  programs ||--o{ program_exercises : assigns
  movement_slots ||--o{ program_exercises : ""
  exercises ||--o{ program_exercises : ""

  programs ||--o{ workout_sessions : schedules
  workout_sessions ||--o{ session_exercises : contains
  program_exercises ||--o{ session_exercises : ""
  session_exercises ||--o{ set_logs : records
  workout_sessions ||--o{ session_sync_ops : dedupes

  programs ||--o{ adjustments : logs
  program_exercises ||--o{ adjustments : ""
  programs ||--o{ offers : proposes
```

## 2. Tabel

Notasi: `FK→tabel` foreign key; `cascade` = `ON DELETE CASCADE`; `null` = nullable.

### 2.1 Pengguna dan profil (modul Profile)

**`users`** — bawaan Breeze (`name`, `email` unique, `password`, `email_verified_at` null, `remember_token`).

**`user_profiles`**

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `user_id` | FK→users, unique, cascade | |
| `goal` | enum(`fat_loss`,`muscle`,`strength`,`recomposition`,`general`,`endurance`) | |
| `days_per_week` | tinyint | 2 atau 3 (STR-01) |
| `requested_days_per_week` | tinyint | Pilihan asli pengguna (bisa ≥4) |
| `session_minutes` | smallint | 30/45/60/75/90 |
| `birth_year` | smallint null | |
| `sex` | enum(`male`,`female`) null | Tidak dipakai rule engine V1 |
| `height_cm` | smallint null | |
| `weight_kg` | decimal(5,1) null | |
| `timezone` | varchar(64) default `Asia/Jakarta` | |
| `disclaimer_accepted_at` | timestamp null | US-03 |
| `onboarded_at` | timestamp null | Middleware `onboarded` |

**`user_equipment`** — `user_id` FK cascade, `equipment_id` FK cascade; PK (`user_id`, `equipment_id`); tanpa timestamps.

**`user_exercise_preferences`**

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `user_id` | FK→users cascade | |
| `exercise_id` | FK→exercises cascade | |
| `status` | enum(`avoid`,`uncomfortable`) | `avoid` dipakai GEN-02 |
| | unique(`user_id`,`exercise_id`) | |

### 2.2 Library (modul Library)

**`equipment`** — `code` varchar(40) unique, `name_id`, `group` enum(`mesin`,`kabel`,`beban_bebas`,`cardio`,`lainnya`), `load_type` enum(`machine_stack`,`cable`,`dumbbell`,`barbell`) null, `default_common` bool, `sort` smallint. Seed: `equipment.json`.

**`muscles`** — `code` varchar(30) unique (nilai sumber, mis. `middle back`), `name_id`, `group` varchar(20). Seed: tabel 1.4 di `04-content-spec.md`.

**`exercise_sources`** — `name` (`free-exercise-db`), `url`, `license` (`Unlicense`), `commit_sha` varchar(40) null, `imported_at`, `exercise_count`.

**`exercises`**

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `exercise_source_id` | FK→exercise_sources null | null = buatan sendiri |
| `source_ref` | varchar(150) null | ID sumber, mis. `Leg_Press` |
| `slug` | varchar(160) unique | |
| `name_en` | varchar(160) | |
| `name_id` | varchar(160) null | |
| `category` | varchar(30) | |
| `level` | tinyint | 1/2/3 |
| `force` | varchar(10) null | |
| `mechanic` | varchar(15) null | |
| `equipment_category` | varchar(20) | Label filter (04 §1.3) |
| `instructions_en` | json | |
| `needs_supervision` | bool default false | Dari `slot_candidates.json` |
| `is_active` | bool default true | |
| | unique(`exercise_source_id`,`source_ref`); index(`level`); index(`equipment_category`); FULLTEXT(`name_en`,`name_id`) | |

**`exercise_images`** — `exercise_id` FK cascade, `position` tinyint (0 = awal, 1 = akhir), `path` (lokal, relatif ke disk `public`) null, `source_path`; unique(`exercise_id`,`position`).

**`exercise_muscle`** — `exercise_id` FK cascade, `muscle_id` FK cascade, `role` enum(`primary`,`secondary`); PK (`exercise_id`,`muscle_id`,`role`); tanpa timestamps.

**`exercise_equipment_requirements`** — `exercise_id` FK cascade, `group_no` tinyint, `equipment_id` FK cascade; PK (`exercise_id`,`group_no`,`equipment_id`); tanpa timestamps. Arti: semua `group_no` harus terpenuhi; dalam satu `group_no` cukup salah satu equipment. Exercise tanpa baris = tidak butuh alat.

**`beginner_guides`** — `exercise_id` FK unique cascade, `purpose` text, `setup` json, `steps` json, `feel` text, `mistakes` json, `stop` json, `breathing` text, `version` smallint default 1, `published_at` timestamp null. Seed: `beginner_guides.json`.

**`glossary_terms`** — `term` varchar(80) unique, `slug` unique, `definition` text.

### 2.3 Template program (modul Program)

**`movement_slots`** — `code` varchar(10) unique (`A1`…`B6`, `CARDIO`), `session_type` enum(`A`,`B`,`*`), `position` tinyint, `name_id`, `pattern` varchar(30), `min_phase` tinyint, `trim_order` tinyint null. Seed: `slots.json`.

**`slot_candidates`**

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `movement_slot_id` | FK→movement_slots cascade | |
| `exercise_id` | FK→exercises cascade | |
| `difficulty` | tinyint | 1–3 |
| `priority` | tinyint | kecil = diutamakan |
| `measure_type` | enum(`weight_reps`,`bodyweight_reps`,`time`,`cardio`) | |
| `load_type` | enum(`machine_stack`,`cable`,`dumbbell`,`barbell`) null | |
| `default_step_kg` | decimal(5,2) null | |
| `start_kg` | decimal(6,2) null | CAL-03 |
| `min_kg` | decimal(6,2) null | CAL-07 |
| | unique(`movement_slot_id`,`exercise_id`); index(`movement_slot_id`,`priority`) | |

### 2.4 Program pengguna (modul Program)

**`programs`**

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `user_id` | FK→users cascade | |
| `status` | enum(`active`,`archived`) | Maks 1 `active` per pengguna (dijaga Action + lock) |
| `goal` | enum (sama dengan profil) | Salinan saat dibuat |
| `days_per_week` | tinyint | |
| `session_minutes` | smallint | |
| `generator_version` | varchar(20) | mis. `2026.12.1` |
| `phase_boundaries` | json | mis. `[6, 24, 36]` (STR-04, STR-06) |
| `current_phase` | tinyint default 1 | |
| `counted_sessions` | int default 0 | STR-05 |
| `next_sequence_no` | int default 1 | STR-03 |
| `last_session_finished_at` | timestamp null | ADJ-06/07 |
| `graduated_at` | timestamp null | US-31 |
| `started_at` | timestamp | |
| | index(`user_id`,`status`) | |

**`program_exercises`** — status exercise di program, termasuk target berikutnya.

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `program_id` | FK→programs cascade | |
| `movement_slot_id` | FK→movement_slots | |
| `exercise_id` | FK→exercises | |
| `status` | enum(`active`,`replaced`) | 1 `active` per (`program_id`,`movement_slot_id`) |
| `replaced_by_id` | FK→program_exercises null | |
| `assigned_phase` | tinyint | |
| `measure_type` | enum | Salinan dari kandidat |
| `load_type` | enum null | |
| `step_kg` | decimal(5,2) null | Bisa diubah pengguna (CAL-10) |
| `min_kg` | decimal(6,2) null | |
| `working_weight_kg` | decimal(6,2) null | **null = perlu kalibrasi** (CAL-01) |
| `sets` | tinyint | Parameter fase saat ini |
| `rep_min` / `rep_max` | smallint | Repetisi atau detik |
| `rest_seconds` | smallint | |
| `target_reps` | json | Array per set, mis. `[11,10,9]` |
| `fail_streak` | tinyint default 0 | PRG-03, ADJ-01 |
| `reset_count` | tinyint default 0 | |
| `post_reset_sessions_left` | tinyint default 0 | ADJ-02 |
| `post_reset_fails` | tinyint default 0 | ADJ-02 |
| `heavy_first_set_streak` | tinyint default 0 | ADJ-03 |
| `top_streak` | tinyint default 0 | PRG-13 |
| `hold_streak` | tinyint default 0 | PRG-06 |
| `stall_streak` | tinyint default 0 | PRG-15, ADJ-13 |
| `calibrated_at` | timestamp null | |
| `best_weight_kg` | decimal(6,2) null | PR (US-29) |
| | index(`program_id`,`status`) | |

### 2.5 Sesi (modul Training)

**`workout_sessions`**

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `uuid` | char(36) unique | Dibuat klien |
| `user_id` | FK→users cascade | |
| `program_id` | FK→programs cascade | |
| `sequence_no` | int | unique(`program_id`,`sequence_no`) |
| `session_type` | enum(`A`,`B`) | |
| `phase` | tinyint | |
| `status` | enum(`in_progress`,`finished`,`auto_finished`) | |
| `started_at` / `finished_at` | timestamp / null | |
| `gap_days` | smallint null | |
| `gap_policy` | enum(`none`,`small`,`large`) | ADJ-06/07 |
| `estimated_seconds` | int | DUR-01 |
| `planned_working_sets` | smallint | |
| `completed_working_sets` | smallint default 0 | |
| `counted` | bool default false | STR-05 |
| `evaluated_at` | timestamp null | Evaluasi hanya sekali |
| | index(`user_id`,`started_at`); index(`user_id`,`status`) | |

**`session_exercises`** — snapshot target saat sesi dimulai + hasil.

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `workout_session_id` | FK cascade | |
| `user_id` | FK→users cascade | Denormalisasi untuk query progres |
| `program_exercise_id` | FK→program_exercises null | null untuk cardio tanpa program exercise |
| `exercise_id` | FK→exercises | |
| `movement_slot_id` | FK null | |
| `position` | tinyint | |
| `measure_type` | enum | |
| `sets_planned` | tinyint | |
| `rep_min` / `rep_max` | smallint | |
| `target_weight_kg` | decimal(6,2) null | Setelah GapPolicy |
| `target_reps` | json | |
| `rest_seconds` | smallint | |
| `warmup_sets` | tinyint | |
| `needs_calibration` | bool | |
| `calibrated_weight_kg` | decimal(6,2) null | |
| `status` | enum(`pending`,`done`,`skipped`,`swapped`) | |
| `skip_reason` | enum(`user`,`pain`) null | |
| `swapped_to_id` | FK→session_exercises null | |
| `cardio_minutes` | smallint null | |
| `performed_weight_kg` | decimal(6,2) null | Diisi saat evaluasi: beban set kerja yang paling sering |
| `performed_reps` | json null | |
| `is_pr` | bool default false | |
| | index(`user_id`,`exercise_id`,`workout_session_id`) | Grafik per exercise |

**`set_logs`**

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `uuid` | char(36) unique | Dibuat klien |
| `session_exercise_id` | FK cascade | |
| `user_id` | FK→users cascade | |
| `set_no` | tinyint | |
| `kind` | enum(`calibration`,`warmup`,`working`) | |
| `weight_kg` | decimal(6,2) null | per tangan untuk dumbbell |
| `reps` | smallint null | detik untuk `time` |
| `reserve` | enum(`6_plus`,`4_plus`,`2_3`,`0_1`) null | `6_plus` hanya kalibrasi |
| `technique_flag` | bool default false | |
| `discomfort` | enum(`none`,`uncomfortable`,`pain`) default `none` | |
| `client_at` | timestamp | Waktu aksi di klien (resolusi konflik) |
| | index(`session_exercise_id`,`kind`,`set_no`) | |

**`session_sync_ops`** — `op_id` char(36) PK, `workout_session_id` FK cascade, `type` varchar(30), `result` enum(`applied`,`skipped`), `processed_at`; tanpa `id` dan `updated_at`.

### 2.6 Penyesuaian dan penawaran (modul Training)

**`adjustments`** — log semua keputusan yang mengubah target (P-07).

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `user_id` | FK cascade | |
| `program_id` | FK cascade | |
| `program_exercise_id` | FK null | |
| `workout_session_id` | FK null | |
| `rule_id` | varchar(10) | mis. `PRG-04` |
| `reason_code` | varchar(40) | |
| `before` | json | mis. `{"weight":25,"target_reps":[12,12,12]}` |
| `after` | json | |
| `message_params` | json | Untuk templat pesan |
| `created_at` | timestamp | tanpa `updated_at` |
| | index(`program_exercise_id`,`created_at`); index(`user_id`,`created_at`) | |

**`offers`**

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `user_id` | FK cascade | |
| `program_id` | FK cascade | |
| `type` | enum(`swap_after_reset`,`phase_upgrade`,`bodyweight_upgrade`,`frequency_down`) | |
| `program_exercise_id` | FK null | |
| `payload` | json | mis. `{"alternatives":[12,44]}` atau `{"from":3,"to":2}` |
| `status` | enum(`open`,`accepted`,`declined`,`expired`) | |
| `responded_at` | timestamp null | |
| `expires_at` | timestamp null | |
| | index(`user_id`,`status`) | |

## 3. Contoh alur data: satu set sampai target berikutnya

Pengguna 3x/minggu, fase 2, Chest press mesin, rentang 8–12, step 5 kg, beban kerja 25 kg, target `[12,12,11]`.

1. `StartSession` membuat `workout_sessions` (uuid dari klien) dan `session_exercises` (snapshot `target_weight_kg = 25`, `target_reps = [12,12,11]`).
2. Klien mengirim tiga op `set_upserted` → 3 baris `set_logs` (`kind = working`): 12/`2_3`, 12/`2_3`, 12/`2_3`.
3. Op `session_finished` → `FinishSession`: hitung `completed_working_sets`, `counted`, `programs.counted_sessions += 1`, `next_sequence_no += 1`, `last_session_finished_at`.
4. `EvaluateSession` memanggil `ProgressionEngine` dengan data set → aturan **PRG-04** cocok (semua ≥ 12, set terakhir bukan `0_1`, fase 2).
5. Hasil: `program_exercises.working_weight_kg = 30`, `target_reps = [8,8,8]`, `fail_streak = 0`; `session_exercises.performed_weight_kg = 25`, `is_pr` dicek terhadap `best_weight_kg`.
6. Baris `adjustments`: `rule_id = PRG-04`, `reason_code = weight_up`, `before = {"weight":25,"target_reps":[12,12,11]}`, `after = {"weight":30,"target_reps":[8,8,8]}`.
7. Ringkasan sesi menampilkan pesan `weight_up` dari `message_params`.

## 4. Import free-exercise-db

Command: `php artisan gym:import-exercises {--path=database/seed-data/free-exercise-db/exercises.json} {--sha=} {--images=active|all|none}`

1. Baca JSON lokal (salinan sumber disimpan di repo supaya import bisa diulang tanpa internet).
2. Upsert `exercise_sources` (nama, URL, lisensi, `--sha`).
3. Per exercise: upsert `exercises` berdasarkan (`exercise_source_id`, `source_ref`); petakan field (04 §1.2); sinkronkan `exercise_muscle`; upsert `exercise_images` dengan `source_path`.
4. Exercise yang tidak ada lagi di sumber → `is_active = false`.
5. Gambar: `--images=active` mengunduh gambar untuk exercise yang ada di `slot_candidates` (default); `all` mengirim job unduh untuk semua; unduhan menyimpan ke `storage/app/public/exercises/<source_ref>/<n>.jpg` dan mengisi `path`.
6. Laporan: jumlah dibuat, diperbarui, dinonaktifkan, gambar diunduh.

Semua langkah idempoten; command aman dijalankan berulang.

## 5. Seeder (urutan)

| Urutan | Seeder / command | Sumber |
| --- | --- | --- |
| 1 | `EquipmentSeeder` | `equipment.json` |
| 2 | `MuscleSeeder` | tabel 04 §1.4 (di dalam seeder) |
| 3 | `gym:import-exercises` | `free-exercise-db/exercises.json` |
| 4 | `MovementSlotSeeder` | `slots.json` |
| 5 | `SlotCandidateSeeder` | `slot_candidates.json` → `slot_candidates`, `exercise_equipment_requirements`, `exercises.name_id`, `exercises.needs_supervision` |
| 6 | `BeginnerGuideSeeder` | `beginner_guides.json` |
| 7 | `GlossarySeeder` | `glossary.json` |
| 8 | `DemoUserSeeder` (local/staging saja) | Pengguna demo + profil + equipment paket umum |

Seeder 5–7 mencari exercise lewat `source_ref` dan gagal dengan pesan jelas kalau tidak ditemukan.

## 6. Performa query progres

| Query | Cara |
| --- | --- |
| Grafik beban per exercise | `session_exercises` where `user_id`, `exercise_id`, `performed_weight_kg is not null` join `workout_sessions` (`finished_at`) — indeks `(user_id, exercise_id, workout_session_id)` |
| Konsistensi mingguan | `workout_sessions` where `user_id`, `counted = 1`, `started_at` 12 minggu terakhir; dikelompokkan per minggu di PHP sesuai zona waktu pengguna |
| PR | `program_exercises.best_weight_kg` (diperbarui saat evaluasi), tanpa agregasi saat dibaca |

Volume per pengguna kecil (< 50 sesi × < 30 set dalam 12 minggu), jadi tidak perlu tabel agregat di V1.

## 7. Di luar V1 (tempat nanti masuk)

| Fitur | Tabel |
| --- | --- |
| Berat badan & ukuran | `body_measurements` (user_id, measured_at, weight_kg, …) |
| Cek kondisi sebelum sesi | kolom `readiness` di `workout_sessions` |
| Langganan | `subscriptions` (atau Laravel Cashier) |
| Peran admin | kolom `role` di `users` |
| Konten multi-bahasa | `beginner_guide_translations` |

## Catatan implementasi

- `user_profiles`: baris dibuat saat disclaimer disetujui, jadi `goal`, `days_per_week`, `requested_days_per_week`, `session_minutes` nullable sampai onboarding selesai (`onboarded_at`).
- `program_exercises.status = replaced` juga dipakai untuk exercise yang dipangkas karena durasi (DUR-02) tanpa pengganti (`replaced_by_id` null).
- `programs.phase_announced` (tinyint, default 1): fase terakhir yang sudah diumumkan ke pengguna (kartu "naik fase" di Beranda). `programs.graduation_seen_at` (timestamp null): layar kelulusan sudah dilihat (STR-07).
- `user_profiles.training_days` (json null): hari latihan pilihan pengguna, ISO 1=Senin … 7=Minggu. Hanya untuk tampilan jadwal.
- `exercise_notes` (Des 2026): `user_id` FK cascade, `exercise_id` FK cascade, `note` varchar(280), unique(`user_id`, `exercise_id`). Catatan pribadi per exercise, tetap ada walau program berganti.
- `achievements` (Des 2026): `user_id` FK cascade, `code` varchar(40), `workout_session_id` FK null (nullOnDelete), `created_at`; unique(`user_id`, `code`). Kode: first_session, perfect_week, sessions_10, first_pr, phase_2, prs_5, sessions_25, phase_3, graduated.

> **Catatan (2026-12-24):** kolom baru `user_profiles.experience` (string, default `none`), `programs.split` (`full_body` | `upper_lower`), `movement_slots.split` (`full_body` | `upper_lower` | `any` untuk CARDIO). Lihat EXP-01..04 di docs/02 §3.8.

> **Catatan (2026-12-22, "semua level"):** tabel/kolom baru untuk docs/02 §3.11–3.13:
> - `body_weights`: `user_id` FK cascade, `measured_on` date, `weight_kg` decimal(5,1), timestamps; unique(`user_id`, `measured_on`). US-32.
> - `routines`: `user_id` FK cascade, `name` varchar(60), timestamps. `routine_exercises`: `routine_id` FK cascade, `exercise_id` FK, `position` tinyint, `sets` tinyint, `reps` smallint, `rest_seconds` smallint. CUS-01.
> - `workout_sessions.kind` varchar(10) default `program` (`program` | `free`), `workout_sessions.routine_id` FK null (nullOnDelete), `workout_sessions.sequence_no` kini nullable (NULL untuk sesi bebas; unique(`program_id`, `sequence_no`) tetap berlaku untuk sesi program). Sesi bebas memakai `session_type = F`. CUS-01..05.
> - `user_profiles.split_preference` varchar(12) null. SPL-01.
> - `user_profiles.focus_areas` json null (list area fokus). FOC-01.
