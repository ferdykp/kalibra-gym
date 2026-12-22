# 09 — Implementation Plan V1

Status: final untuk V1 · 22 Desember 2026
Bergantung pada: semua dokumen 01–08

## 1. Ringkasan

10 milestone, 62 task. Setiap task ≤ setengah hari kerja (±3–4 jam). Dengan ±10 jam per minggu di luar jam kerja, perkiraan total **10–12 minggu**.

Aplikasi **sudah bisa dipakai di gym sejak akhir M5** (program + Sesi Aktif online + kalibrasi). Mulai gym tidak perlu menunggu V1 selesai: sebelum M5 selesai, catat latihan di catatan HP dengan program dari dokumen 02, lalu masukkan ke aplikasi nanti kalau mau.

| Milestone | Hasil yang bisa dipakai | Task |
| --- | --- | --- |
| M0 Fondasi | Repo, login, CI hijau | 6 |
| M1 Library | Library 897 exercise + 10 panduan bisa dijelajah | 8 |
| M2 Rule engine | Semua aturan lulus test vector | 9 |
| M3 Profil & onboarding | Onboarding lengkap | 5 |
| M4 Program | Program otomatis, Beranda, halaman Program | 6 |
| M5 Sesi Aktif (online) | **Bisa dipakai di gym** | 9 |
| M6 Evaluasi otomatis | Progresi, penyesuaian, penawaran, fase | 7 |
| M7 Progres | Riwayat, grafik, konsistensi, PR | 4 |
| M8 PWA & offline | Install ke HP, jalan saat sinyal hilang | 5 |
| M9 Rilis | Keamanan, deploy produksi, backup | 3 |

M2 tidak bergantung pada M1 dan bisa dikerjakan paralel.

## 2. Aturan kerja

- Satu task = satu branch = satu PR/commit utama dengan pesan `T<id>: <judul>`.
- Aturan bisnis: test dulu, baru implementasi.
- Definition of Done (DoD) umum untuk setiap task: kode lulus `pint`, semua test lulus, tidak ada TODO tanpa nomor task, dokumen di `docs/` diperbarui kalau ada keputusan baru.
- Task berlabel **[UI]** dicek manual di viewport 390×844 (iPhone 12–14) dan 360×800.

## 3. Milestone dan task

### M0 — Fondasi

| ID | Task | Bergantung | DoD khusus |
| --- | --- | --- | --- |
| T0.1 | Buat proyek Laravel (stabil terbaru), PHP 8.3+, MySQL; `.env.example` lengkap; `APP_REGISTRATION_OPEN`, `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id` | — | `php artisan serve` jalan |
| T0.2 | Pasang Breeze (Blade), Tailwind, Alpine; layout mobile-first dengan navigasi bawah 5 menu (halaman kosong) **[UI]** | T0.1 | Login/daftar/reset jalan; tema gelap default |
| T0.3 | Pasang Pest, Larastan level 6, Pint; Vitest untuk `resources/js` | T0.1 | `composer test`, `npm test` jalan |
| T0.4 | CI (GitHub Actions): pint, larastan, pest, vitest, build | T0.3 | CI hijau |
| T0.5 | Salin `docs/`, `database/seed-data/`, `tests/fixtures/` ke repo; tambah `CLAUDE.md` | T0.1 | File ada |
| T0.6 | Registrasi bisa ditutup (`APP_REGISTRATION_OPEN`); `lang/id/` dengan file `messages.php`, `reasons.php` kosong | T0.2 | Test feature: daftar ditolak saat ditutup |

### M1 — Library

| ID | Task | Bergantung | DoD khusus |
| --- | --- | --- | --- |
| T1.1 | Migrasi + model: `equipment`, `muscles`, `exercise_sources`, `exercises`, `exercise_images`, `exercise_muscle`, `exercise_equipment_requirements`, `beginner_guides`, `glossary_terms` (07 §2.2) | T0.1 | Migrasi naik/turun bersih |
| T1.2 | `EquipmentSeeder`, `MuscleSeeder` | T1.1 | Jumlah baris sesuai JSON/tabel |
| T1.3 | Command `gym:import-exercises` tanpa gambar (07 §4 langkah 1–4, 6) | T1.1 | `ImportExercisesTest` (fixture 5 exercise) idempoten |
| T1.4 | Unduh gambar (`--images=active|all|none`), job antrean untuk `all` | T1.3 | Gambar 43 kandidat tersimpan di disk `public` |
| T1.5 | `MovementSlotSeeder`, `SlotCandidateSeeder`, `BeginnerGuideSeeder`, `GlossarySeeder` + migrasi `movement_slots`, `slot_candidates` | T1.3 | Seeder gagal jelas kalau `source_ref` tidak ada |
| T1.6 | Halaman Library: pencarian (FULLTEXT; fallback `LIKE` di SQLite), filter, paginasi 30, panduan diurutkan dulu **[UI]** | T1.5 | US-14 |
| T1.7 | Detail exercise: gambar, otot, Panduan Pemula / instruksi Inggris, atribusi, label pendampingan **[UI]** | T1.6 | US-15 |
| T1.8 | Kamus + penanda istilah otomatis di teks panduan **[UI]** | T1.7 | US-16 |

### M2 — Rule engine (paralel dengan M1)

Semua di `app/Domain/Training/Rules/`, murni, dengan test di `tests/Unit/Rules/`.

| ID | Task | Bergantung | DoD khusus |
| --- | --- | --- | --- |
| T2.1 | Enum (`Reserve`, `Discomfort`, `MeasureType`, `LoadType`, `Goal`, `ReasonCode`), DTO, `TrainingConfig` + `config/training.php` (02 §9) | T0.3 | Config lengkap sesuai tabel 02 §9 |
| T2.2 | `WeightRounder` | T2.1 | Lulus vector `rounding` |
| T2.3 | `PhaseCalculator`, `SessionSequencer` | T2.1 | Kasus 08 §5.1–5.2 |
| T2.4 | `ExerciseSelector`, `ProgramShape` | T2.1 | Kasus 08 §5.3 (memakai data `slot_candidates.json`) |
| T2.5 | `PhaseParameters`, `DurationEstimator` | T2.1 | Kasus 08 §5.4–5.5 |
| T2.6 | `CalibrationEngine` | T2.2 | Lulus vector `calibration` |
| T2.7 | `ProgressionEngine` | T2.2 | Lulus vector PRG di `progression_cases.json` + 08 §5.9 |
| T2.8 | `AdjustmentEngine` | T2.7 | Lulus vector `+ADJ` |
| T2.9 | `GapPolicy`, `ConsistencyPolicy`, `PhaseTransition` | T2.2 | Kasus 08 §5.6–5.8 |

### M3 — Profil & onboarding

| ID | Task | Bergantung | DoD khusus |
| --- | --- | --- | --- |
| T3.1 | Migrasi + model `user_profiles`, `user_equipment`, `user_exercise_preferences` | T1.1 | |
| T3.2 | Disclaimer + middleware `onboarded` **[UI]** | T3.1 | US-03 |
| T3.3 | Onboarding 6 layar (Alpine, satu form multi-langkah), pembatasan frekuensi STR-01 **[UI]** | T3.2 | US-02 |
| T3.4 | Pilih equipment bergambar + tombol paket umum **[UI]** | T3.3, T1.4 | |
| T3.5 | Action `CompleteOnboarding` | T3.3 | Feature test |

### M4 — Program

| ID | Task | Bergantung | DoD khusus |
| --- | --- | --- | --- |
| T4.1 | Migrasi + model `programs`, `program_exercises` | T1.5, T3.1 | |
| T4.2 | Action `CreateProgram` (selector + shape + parameter + batas fase) + layar ringkasan program / error equipment **[UI]** | T4.1, T2.4, T2.5, T3.5 | `CreateProgramTest`, US-04 |
| T4.3 | Beranda: kartu sesi berikutnya (durasi dari `DurationEstimator`), posisi perjalanan, titik minggu ini **[UI]** | T4.2 | US-05..07 |
| T4.4 | Halaman Program: tab A/B, peta fase **[UI]** | T4.2 | US-09, US-10 |
| T4.5 | Action `SwapExercise` + bottom sheet alternatif **[UI]** | T4.4 | `SwapExerciseTest`, US-11 |
| T4.6 | Atur step per exercise; riwayat penyesuaian (kosong dulu) **[UI]** | T4.4 | US-12 (tampilan) |

### M5 — Sesi Aktif (online)

| ID | Task | Bergantung | DoD khusus |
| --- | --- | --- | --- |
| T5.1 | Migrasi + model `workout_sessions`, `session_exercises`, `set_logs`, `session_sync_ops` | T4.1 | |
| T5.2 | Action `StartSession` (snapshot, GapPolicy, resume, auto-finish 12 jam) + `POST /api/sessions`, `GET /api/sessions/{uuid}` (Sanctum stateful) | T5.1, T2.9 | `StartSessionTest` |
| T5.3 | Action `ApplySyncOps` + `POST /api/sessions/{uuid}/sync` (semua tipe op 06 §5.2, idempoten) | T5.2 | `SyncOpsTest` |
| T5.4 | JS `resources/js/session/`: store (state di memori dulu), antrean ops, klien API; shell `/sesi/{uuid}` | T5.3 | Vitest untuk antrean |
| T5.5 | Layar pemanasan + layar exercise + catat set dengan −/+ dan input **[UI]** | T5.4 | US-17..19 |
| T5.6 | Bottom sheet "masih bisa berapa lagi", tanda teknik/nyeri/tidak nyaman, alur nyeri ADJ-05 **[UI]** | T5.5 | US-22, `PainFlowTest` |
| T5.7 | Timer istirahat berbasis timestamp, getar, Wake Lock **[UI]** | T5.5 | US-20 |
| T5.8 | `calibration.js` (cermin `CalibrationEngine`) + layar kalibrasi **[UI]** | T5.5, T2.6 | Vitest lulus vector yang sama; US-21 |
| T5.9 | Cardio, ganti exercise dalam sesi, `FinishSession` (tanpa evaluasi dulu) + ringkasan dasar **[UI]** | T5.6 | `FinishSessionTest`, US-23 |

**Titik pakai:** setelah T5.9, aplikasi dipakai di setiap sesi gym. Catat masalah sebagai issue berlabel `dari-gym`.

### M6 — Evaluasi otomatis

| ID | Task | Bergantung | DoD khusus |
| --- | --- | --- | --- |
| T6.1 | Migrasi + model `adjustments`, `offers` | T5.1 | |
| T6.2 | Action `EvaluateSession` (Progression + Adjustment, simpan state, `adjustments`, PR, `performed_*`), sekali saja via `evaluated_at` | T6.1, T2.7, T2.8 | `EvaluateSessionTest` |
| T6.3 | Pesan `reason_code` di `lang/id/reasons.php`; ringkasan sesi menampilkan perubahan + PR + tip DOMS **[UI]** | T6.2 | US-23 lengkap |
| T6.4 | Pergantian fase (`PhaseTransition`), aktivasi slot 6, penawaran upgrade, layar kelulusan **[UI]** | T6.2, T2.9 | `PhaseAdvanceTest`, US-31 |
| T6.5 | Kartu penawaran di Beranda + Action `RespondToOffer` (tukar, upgrade, frekuensi) **[UI]** | T6.4 | US-08 |
| T6.6 | `EvaluateConsistency` terjadwal harian + `UpdateSchedule` (STR-06) | T6.5 | US-13 |
| T6.7 | Riwayat penyesuaian per exercise dari `adjustments` **[UI]** | T6.2 | US-12 |

### M7 — Progres

| ID | Task | Bergantung | DoD khusus |
| --- | --- | --- | --- |
| T7.1 | Query `ExerciseProgress`, `WeeklyConsistency`, `PersonalRecords` | T6.2 | Unit test query dengan factory |
| T7.2 | Halaman Progres: batang konsistensi 12 minggu (Chart.js), daftar exercise **[UI]** | T7.1 | US-28 |
| T7.3 | Detail exercise: grafik garis + kalimat ringkas + PR + set terakhir **[UI]** | T7.1 | US-27, US-29 |
| T7.4 | Riwayat sesi + detail per set **[UI]** | T7.1 | US-26 |

### M8 — PWA & offline

| ID | Task | Bergantung | DoD khusus |
| --- | --- | --- | --- |
| T8.1 | `vite-plugin-pwa` (injectManifest): manifest, ikon, precache shell, halaman offline, strategi cache 06 §5.4 | T5.9 | Lighthouse PWA installable |
| T8.2 | Store Sesi Aktif pindah ke IndexedDB (snapshot + antrean), pulih setelah reload | T8.1 | Vitest dengan `fake-indexeddb` |
| T8.3 | Sinkron otomatis (online event, debounce, retry dengan backoff), indikator offline + jumlah op tertunda **[UI]** | T8.2 | US-24 |
| T8.4 | Pre-cache gambar exercise sesi; ringkasan sementara saat selesai offline **[UI]** | T8.3 | US-24 |
| T8.5 | Uji lapangan: mode pesawat di tengah sesi, reload, tutup aplikasi, kembali online | T8.4 | Checklist di issue, 0 set hilang |

### M9 — Rilis

| ID | Task | Bergantung | DoD khusus |
| --- | --- | --- | --- |
| T9.1 | Profil lengkap (zona waktu, data diri, ubah password, hapus akun) **[UI]** | T3.5 | US-30 |
| T9.2 | Keamanan: rate limit, header (CSP dll.), validasi batas angka, `AuthorizationTest` menyeluruh | semua | 06 §9 |
| T9.3 | Server produksi + staging, `deploy.sh`, Supervisor, cron, backup + uji restore, uptime monitor | T9.2 | Produksi jalan di HTTPS, registrasi ditutup |

### M10 — Semua level (keputusan pemilik 2026-12-22)

| ID | Task | Bergantung | DoD |
| --- | --- | --- | --- |
| T10.1 | Library di navigasi bawah HP (5 tab) **[UI]** | — | Tab Library aktif di HP |
| T10.2 | Progres: kalender bulanan, estimasi 1RM (PRG-10), log + grafik berat badan **[UI]** | T7.2 | `ProgressTest` (US-32, US-34, US-36) |
| T10.3 | Rutinitas custom + sesi bebas (CUS-01..05) **[UI]** | T5.9, T6.2 | `RoutineTest`, `routineForm.test.js` (US-33) |
| T10.4 | Lanjut setelah lulus: deload lulusan, naik level, beban dibawa (CYC-01..03) **[UI]** | T6.4 | `Package1Test`, `ExperienceRulesTest` (US-35) |
| T10.5 | Pilihan split saat ulang program (SPL-01) **[UI]** | T10.4 | `ExperienceRulesTest` |
| T10.6 | Pilihan split di onboarding (langkah jadwal, hanya menengah/mahir) **[UI]** | T10.5 | `ExperienceTest` |
| T10.7 | Salin sesi program jadi custom workout **[UI]** | T10.3 | `RoutineTest` |
| T12.1 | Onboarding satu pertanyaan per layar (11 langkah) + nama, jenis kelamin, umur **[UI]** | T10.6 | `OnboardingFlowTest` |
| T12.2 | Area fokus + peta otot (FOC-01..03), juga di Profil **[UI]** | T12.1 | `OnboardingFlowTest`, `FocusKnownWeightRulesTest` |
| T12.3 | Beban yang sudah diketahui di ringkasan program (KNW-01..02) **[UI]** | T12.1 | `OnboardingFlowTest`, `FocusKnownWeightRulesTest` |
| T10.8 | Beranda: set × rep di pratinjau, kartu custom workouts; ringkasan program menyapa dengan nama **[UI]** | T10.3 | `RoutineTest`, `ProgramPagesTest` |

## 4. Risiko per milestone

| Milestone | Risiko | Mitigasi |
| --- | --- | --- |
| M1 | Gambar sumber putus/berubah | Salinan JSON di repo; gambar disimpan lokal |
| M2 | Salah tafsir aturan | Test vector dari dokumen; jangan ubah vector untuk meloloskan kode |
| M4 | Gym sebenarnya tidak punya mesin tertentu | Cek equipment gym sebelum T4.2; tambah kandidat di JSON |
| M5 | UI Sesi Aktif lambat dipakai | Uji di gym sejak T5.5; target ≤ 3 ketukan per set |
| M6 | Aturan terasa salah di dunia nyata | Semua angka di `config/training.php`; catat kasus dari gym |
| M8 | Perilaku Safari/iOS | Uji di perangkat iOS asli; antrean tanpa Background Sync |
| M9 | Data hilang | Backup harian + uji restore sebelum dianggap selesai |

## 5. Setelah V1

Masuk antrean V2, urut nilai: tulis panduan `todo` (04 §3), berat badan & ukuran, cek kondisi sebelum sesi, notifikasi pengingat, ekspor data, panel admin konten, program lanjutan setelah fase 3, asisten AI dengan batas aturan.
