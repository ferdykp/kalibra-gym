# 08 — Rule Engine Spec & Test Cases

Status: final untuk V1 · 22 Desember 2026
Bergantung pada: `02-workout-logic.md`, `07-database-schema.md`

Semua kelas berada di `app/Domain/Training/Rules/` dan bersifat murni (`06-architecture.md` §4.1). Test vector ada di `tests/fixtures/`. Vector dibuat dari model referensi aturan di `02-workout-logic.md`; kalau aturan berubah, perbarui dokumen 02, vector, dan test bersamaan.

## 1. Tipe bersama

```php
enum Reserve: string { case SixPlus = '6_plus'; case FourPlus = '4_plus'; case TwoThree = '2_3'; case ZeroOne = '0_1'; }
enum Discomfort: string { case None = 'none'; case Uncomfortable = 'uncomfortable'; case Pain = 'pain'; }
enum MeasureType: string { case WeightReps = 'weight_reps'; case BodyweightReps = 'bodyweight_reps'; case Time = 'time'; case Cardio = 'cardio'; }
enum LoadType: string { case MachineStack = 'machine_stack'; case Cable = 'cable'; case Dumbbell = 'dumbbell'; case Barbell = 'barbell'; }
enum Goal: string { case FatLoss = 'fat_loss'; case Muscle = 'muscle'; case Strength = 'strength'; case Recomposition = 'recomposition'; case General = 'general'; case Endurance = 'endurance'; }
enum ReasonCode: string { /* weight_up, reps_up, below_range, technique_hold, phase1_hold, effort_hold,
                            not_evaluated, reset, stall_reset, too_heavy, gap_small, gap_large,
                            frequency_capped, slot_no_candidate, … */ }
```

DTO (`readonly` class) utama:

| DTO | Field |
| --- | --- |
| `TrainingConfig` | semua kunci `config/training.php` |
| `ExerciseState` | `measureType`, `weightKg?`, `stepKg?`, `minKg?`, `repMin`, `repMax`, `targetReps: int[]`, `failStreak`, `holdStreak`, `stallStreak`, `heavyFirstSetStreak`, `topStreak`, `postResetSessionsLeft`, `postResetFails` |
| `LoggedSet` | `reps`, `reserve?`, `techniqueFlag`, `discomfort` |
| `Decision` | `state: ExerciseState`, `ruleIds: string[]`, `reasonCode`, `messageParams: array`, `offer?: OfferProposal` |
| `CandidateView` | `exerciseId`, `slotCode`, `difficulty`, `priority`, `requirements: string[][]` |
| `CalibrationStep` | `done: bool`, `nextWeightKg?`, `workingWeightKg?`, `stopped: bool`, `reason` |

## 2. Kelas dan kontrak

| Kelas | Method | Input | Output | Aturan |
| --- | --- | --- | --- | --- |
| `WeightRounder` | `roundDown(float $kg, float $step, float $min): float` | | beban valid | CAL-10 |
| `PhaseCalculator` | `boundaries(int $freq): int[]`; `phaseFor(int $counted, array $b): int`; `isCounted(int $planned, int $done): bool`; `rebound(array $b, int $counted, int $newFreq): int[]` | | | STR-04..06 |
| `SessionSequencer` | `typeFor(int $sequenceNo): string` | | `A`/`B` | STR-02 |
| `ExerciseSelector` | `select(array $candidates, array $ownedEquipment, array $avoidedIds, int $phase): ?CandidateView` | | kandidat atau null | GEN-01..03 |
| `ProgramShape` | `validate(array $selectionPerSlot): Result` | | ok / `insufficient_equipment` + saran | GEN-04 |
| `PhaseParameters` | `for(int $phase, string $slotCode, MeasureType $m, Goal $g): Params` | | sets, rentang, istirahat, pemanasan, cardio | 3.5, 3.7 |
| `DurationEstimator` | `estimate(array $plan): int`; `fit(array $plan, int $limitSeconds): FitResult` | | detik; rencana terpangkas + peringatan | DUR-01..03 |
| `CalibrationEngine` | `decide(int $attemptNo, float $weight, float $step, float $min, ?Reserve $answer, int $completedReps, Discomfort $d): CalibrationStep` | | | CAL-03..08 |
| `ProgressionEngine` | `evaluate(ExerciseState $s, LoggedSet[] $sets, int $phase, bool $firstAfterGap): Decision` | | | PRG-01..15 |
| `AdjustmentEngine` | `apply(Decision $d, LoggedSet[] $sets, int $phase): Decision` | | keputusan + reset/turun/penawaran | ADJ-01..03, ADJ-09, ADJ-13 |
| `GapPolicy` | `apply(ExerciseState $s, ?CarbonImmutable $lastFinished, CarbonImmutable $today): GapResult` | | state baru + `none/small/large` | ADJ-06, 07, 10 |
| `ConsistencyPolicy` | `shouldOffer(array $weeks, ?CarbonImmutable $lastOfferAt, CarbonImmutable $today): bool` | minggu: `{start, planned, counted, full}` | | ADJ-08, 11 |
| `PhaseTransition` | `retarget(ExerciseState $s, Params $new): ExerciseState`; `upgradeOffers(array $assignments, array $candidates, array $owned, array $avoided, int $newPhase): OfferProposal[]` | | | PHS-02..04 |

`EvaluateSession` (Action, bukan rule) memanggil per exercise: `ProgressionEngine::evaluate` → `AdjustmentEngine::apply`, lalu menyimpan state, `adjustments`, dan `offers` dalam satu transaksi.

## 3. Kalibrasi — `tests/fixtures/calibration_cases.json`

Dipakai oleh `tests/Unit/Rules/CalibrationEngineTest.php` **dan** `resources/js/session/calibration.test.js`.

| Kasus | Percobaan | Beban (kg) | Step / min | Jawaban | Repetisi | Hasil |
| --- | --- | --- | --- | --- | --- | --- |
| 4_plus naik 1 step | 1 | 10 | 5 / 5 | 4_plus | 10 | lanjut ke 15 kg |
| 6_plus naik 2 step | 1 | 10 | 5 / 5 | 6_plus | 10 | lanjut ke 20 kg |
| 2_3 selesai minus 1 step | 2 | 20 | 5 / 5 | 2_3 | 10 | selesai, beban kerja 15 kg (found) |
| 0_1 selesai minus 2 step | 2 | 25 | 5 / 5 | 0_1 | 10 | selesai, beban kerja 15 kg (found_heavy) |
| tidak sampai 10 repetisi | 2 | 25 | 5 / 5 | 2_3 | 7 | selesai, beban kerja 15 kg (incomplete) |
| percobaan ke-4 masih ringan | 4 | 30 | 5 / 5 | 4_plus | 10 | selesai, beban kerja 30 kg (max_attempts) |
| percobaan ke-4 sangat ringan | 4 | 30 | 5 / 5 | 6_plus | 10 | selesai, beban kerja 30 kg (max_attempts) |
| hasil di bawah minimum dipotong ke minimum | 1 | 5 | 5 / 5 | 0_1 | 10 | selesai, beban kerja 5 kg (found_heavy) |
| dumbbell step 2 kg | 1 | 4 | 2 / 2 | 4_plus | 10 | lanjut ke 6 kg |
| leg press step 10 | 1 | 20 | 10 / 20 | 2_3 | 10 | selesai, beban kerja 20 kg (found) |
| barbell step 2.5 pembulatan | 2 | 22.5 | 2.5 / 20 | 0_1 | 10 | selesai, beban kerja 20 kg (found_heavy) |
| nyeri menghentikan | 1 | 10 | 5 / 5 | pain | 10 | berhenti (pain) |
| tidak nyaman menghentikan | 1 | 10 | 5 / 5 | uncomfortable | 10 | berhenti (uncomfortable) |
| cable step 2.5 naik | 3 | 7.5 | 2.5 / 2.5 | 4_plus | 10 | lanjut ke 10 kg |

| Beban masuk | Step | Min | Hasil `WeightRounder` |
| --- | --- | --- | --- |
| 27 | 5 | 5 | 25 |
| 31.5 | 2.5 | 20 | 30 |
| 19 | 2.5 | 20 | 20 |
| 45 | 10 | 20 | 40 |
| 8.9 | 2 | 2 | 8 |
| 5 | 5 | 5 | 5 |
| 22.5 | 5 | 5 | 20 |

## 4. Progresi & penyesuaian — `tests/fixtures/progression_cases.json`

Rentang 8–12 kecuali disebut lain; step 5 kg, minimum 5 kg kecuali disebut lain. Dipakai oleh `tests/Unit/Rules/ProgressionEngineTest.php` (kasus PRG) dan `AdjustmentEngineTest.php` (kasus dengan `+ADJ`).

| Kasus | Fase | State awal | Set (repetisi/jawaban) | Aturan / reason | State berikutnya |
| --- | --- | --- | --- | --- | --- |
| PRG-01 nyeri | 2 | 25 kg, target [10, 10, 10], fail 0, hold 0, stall 0, heavy 0 | 10/2_3, 5/0_1 nyeri | `PRG-01` / `not_evaluated` | 25 kg, target [10, 10, 10], fail 0, hold 0, stall 0, heavy 0 |
| PRG-01 tanpa set | 2 | 25 kg, target [10, 10, 10], fail 0, hold 0, stall 0, heavy 0 | — | `PRG-01` / `not_evaluated` | 25 kg, target [10, 10, 10], fail 0, hold 0, stall 0, heavy 0 |
| PRG-02 teknik | 2 | 25 kg, target [10, 10, 10], fail 0, hold 0, stall 0, heavy 0 | 12/2_3 teknik, 12/2_3, 12/2_3 | `PRG-02` / `technique_hold` | 25 kg, target [10, 10, 10], fail 0, hold 0, stall 0, heavy 0 |
| PRG-03 di bawah rentang | 2 | 25 kg, target [10, 10, 10], fail 0, hold 0, stall 0, heavy 0 | 9/2_3, 8/0_1, 7/0_1 | `PRG-03` / `below_range` | 25 kg, target [10, 10, 10], fail 1, hold 0, stall 0, heavy 0 |
| PRG-03 kedua -> ADJ-01 reset | 2 | 25 kg, target [10, 10, 10], fail 1, hold 0, stall 0, heavy 0 | 9/2_3, 8/0_1, 7/0_1 | `PRG-03+ADJ-01` / `reset` | 20 kg, target [8, 8, 8], fail 0, hold 0, stall 0, heavy 0 |
| PRG-03 setelah jeda tidak menambah fail | 2 (jeda) | 25 kg, target [10, 10, 10], fail 1, hold 0, stall 0, heavy 0 | 9/2_3, 8/0_1, 7/0_1 | `PRG-03` / `below_range` | 25 kg, target [10, 10, 10], fail 1, hold 0, stall 0, heavy 0 |
| PRG-04 naik beban fase 2 | 2 | 25 kg, target [12, 12, 12], fail 0, hold 0, stall 0, heavy 0 | 12/2_3, 12/2_3, 12/2_3 | `PRG-04` / `weight_up` | 30 kg, target [8, 8, 8], fail 0, hold 0, stall 0, heavy 0 |
| PRG-04 repetisi lebih dari rep_max dihitung rep_max | 2 | 25 kg, target [12, 12, 12], fail 0, hold 0, stall 0, heavy 0 | 14/4_plus, 13/2_3, 12/2_3 | `PRG-04` / `weight_up` | 30 kg, target [8, 8, 8], fail 0, hold 0, stall 0, heavy 0 |
| PRG-04 fase 1 semua 4_plus | 1 | 25 kg, target [12, 12], fail 0, hold 0, stall 0, heavy 0 | 12/4_plus, 12/4_plus | `PRG-04` / `weight_up` | 30 kg, target [10, 10], fail 0, hold 0, stall 0, heavy 0 |
| PRG-05 fase 1 tidak semua 4_plus | 1 | 25 kg, target [12, 12], fail 0, hold 0, stall 0, heavy 0 | 12/4_plus, 12/2_3 | `PRG-05` / `phase1_hold` | 25 kg, target [12, 12], fail 0, hold 0, stall 0, heavy 0 |
| PRG-06 set terakhir 0_1 di batas atas | 2 | 25 kg, target [12, 12, 12], fail 0, hold 0, stall 0, heavy 0 | 12/2_3, 12/2_3, 12/0_1 | `PRG-06` / `effort_hold` | 25 kg, target [12, 12, 12], fail 0, hold 1, stall 0, heavy 0 |
| PRG-06 sudah hold 1x -> PRG-07 | 2 | 25 kg, target [11, 11, 11], fail 0, hold 1, stall 0, heavy 0 | 11/2_3, 11/2_3, 11/0_1 | `PRG-07` / `reps_up` | 25 kg, target [12, 12, 12], fail 0, hold 0, stall 0, heavy 0 |
| PRG-07 contoh dokumen | 2 | 25 kg, target [8, 8, 8], fail 0, hold 0, stall 0, heavy 0 | 10/2_3, 9/2_3, 8/2_3 | `PRG-07` / `reps_up` | 25 kg, target [11, 10, 9], fail 0, hold 0, stall 0, heavy 0 |
| PRG-07 target tidak tercapai tetap | 2 | 25 kg, target [10, 10, 10], fail 0, hold 0, stall 0, heavy 0 | 10/2_3, 9/2_3, 9/2_3 | `PRG-07` / `reps_up` | 25 kg, target [11, 10, 10], fail 0, hold 0, stall 0, heavy 0 |
| PRG-15 tidak ada set capai target (stall 1) | 2 | 25 kg, target [10, 10, 10], fail 0, hold 0, stall 0, heavy 0 | 9/2_3, 9/2_3, 8/2_3 | `PRG-07` / `reps_up` | 25 kg, target [10, 10, 10], fail 0, hold 0, stall 1, heavy 0 |
| ADJ-13 stall ketiga -> reset | 2 | 25 kg, target [10, 10, 10], fail 0, hold 0, stall 2, heavy 0 | 9/2_3, 9/2_3, 8/2_3 | `PRG-07+ADJ-13` / `stall_reset` | 20 kg, target [8, 8, 8], fail 0, hold 0, stall 0, heavy 0 |
| ADJ-03 set pertama 0_1 kedua kali | 2 | 25 kg, target [10, 10, 10], fail 0, hold 0, stall 0, heavy 1 | 10/0_1, 10/0_1, 10/0_1 | `PRG-06+ADJ-03` / `too_heavy` | 20 kg, target [10, 10, 10], fail 0, hold 1, stall 0, heavy 0 |
| ADJ-01 didahulukan atas ADJ-03 | 2 | 25 kg, target [10, 10, 10], fail 1, hold 0, stall 0, heavy 1 | 7/0_1, 7/0_1, 6/0_1 | `PRG-03+ADJ-01` / `reset` | 20 kg, target [8, 8, 8], fail 0, hold 0, stall 0, heavy 0 |
| Reset 10% minimal 1 step (beban kecil) | 2 | 10 kg, target [10, 10, 10], fail 1, hold 0, stall 0, heavy 0 | 7/0_1, 7/0_1, 6/0_1 | `PRG-03+ADJ-01` / `reset` | 5 kg, target [8, 8, 8], fail 0, hold 0, stall 0, heavy 0 |
| Reset barbell 10% dibulatkan | 3 | 42.5 kg, target [10, 10, 10], fail 1, hold 0, stall 0, heavy 0 | 7/0_1, 7/0_1, 6/0_1 | `PRG-03+ADJ-01` / `reset` | 37.5 kg, target [8, 8, 8], fail 0, hold 0, stall 0, heavy 0 |

## 5. Kasus lain (ditulis langsung di test)

### 5.1 `PhaseCalculator`

| Frekuensi | `counted_sessions` | Fase |
| --- | --- | --- |
| 3 | 0, 5 | 1 |
| 3 | 6, 23 | 2 |
| 3 | 24, 35 | 3 |
| 3 | 36, 50 | 4 |
| 2 | 3 | 1 |
| 2 | 4, 15 | 2 |
| 2 | 16, 23 | 3 |
| 2 | 24 | 4 |

| `isCounted` | Hasil |
| --- | --- |
| planned 13, done 7 | `true` (0,54) |
| planned 13, done 6 | `false` (0,46) |
| planned 10, done 5 | `true` (tepat 0,5) |
| planned 0 | `false` |

| `rebound` (STR-06) | Hasil |
| --- | --- |
| `[6,24,36]`, counted 10, freq baru 2 | `[4,16,24]` |
| `[6,24,36]`, counted 20, freq baru 2 | `[4,21,24]` (batas fase 2 = max(16, 20+1)) |
| `[4,16,24]`, counted 10, freq baru 3 | `[6,24,36]` |
| `[6,24,36]`, counted 30, freq baru 2 | `[4,16,31]` |

### 5.2 `SessionSequencer`

`sequence_no` 1 → A, 2 → B, 3 → A, 36 → B.

### 5.3 `ExerciseSelector` (data `slot_candidates.json`)

| Kasus | Equipment | Avoid | Fase | Hasil |
| --- | --- | --- | --- | --- |
| A1 gym umum | paket umum | — | 1 | `Leg_Press` |
| A1 tanpa leg press | paket umum − `leg_press_machine` | — | 1 | `Bodyweight_Squat` |
| A1 tanpa leg press, fase 2 | paket umum − `leg_press_machine` | — | 2 | `Goblet_Squat` (dumbbell ada) |
| A1 leg press dihindari | paket umum | `Leg_Press` | 1 | `Bodyweight_Squat` |
| A1 fase 3 gym umum | paket umum | — | 3 | `Leg_Press` (prioritas terkecil; barbell hanya lewat penawaran upgrade) |
| A2 hanya dumbbell + bench | `dumbbells`, `adjustable_bench` | — | 1 | `Incline_Push-Up` |
| A1 goblet dengan kettlebell saja | `kettlebells` | — | 2 | `Goblet_Squat` (grup OR) |
| B2 tanpa mesin, ada kabel + bench | `cable_station`, `adjustable_bench` | — | 1 | `Seated_Cable_Shoulder_Press` |
| B2 kabel tanpa bench | `cable_station` | — | 1 | `null` (grup AND tidak terpenuhi) |
| B1 tanpa bangku back extension | paket umum − `back_extension_bench` | — | 1 | `null` → `slot_no_candidate` |
| Hanya `treadmill` | `treadmill` | — | 1 | `ProgramShape` gagal `insufficient_equipment`. Catatan implementasi (T2.4): Sesi A tetap terisi 4 slot oleh exercise tanpa alat (A1 squat tanpa beban, A2, A4, A5); yang gagal adalah Sesi B (hanya B5 = 1 slot < 3) |

### 5.4 `PhaseParameters`

| Fase | Slot | Tujuan | Set | Rentang | Istirahat | Pemanasan | Cardio |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | A1 | muscle | 2 | 10–12 | 90 | 0 | 0 |
| 1 | A4 | fat_loss | 2 | 10–12 | 60 | 0 | 10 menit |
| 2 | A1 | muscle | 3 | 8–12 | 90 | 1 | 0 |
| 2 | A6 | general | 2 | 8–12 | 60 | 0 | 15 menit |
| 3 | B1 | strength | 3 | 6–10 | 120 | 1 | 0 |
| 3 | B4 | strength | 3 | 8–12 | 90 | 0 | 0 |
| 3 | A5 (time) | muscle | 2 | 20–45 detik | 90 | 0 | 0 |
| 2 | A4 (bodyweight) | recomposition | 2 | 10–20 | 60 | 0 | 10 menit |

### 5.5 `DurationEstimator`

| Kasus | Rencana | Batas | Hasil |
| --- | --- | --- | --- |
| Fase 1 Sesi A, `muscle` | 5 exercise × 2 set (slot 1–3 istirahat 90, slot 4–5 istirahat 60) | 60 menit | 2.010 detik (33,5 menit), tanpa pangkas |
| Fase 1 Sesi A, `general` (cardio 10) | sama + cardio 10 menit | 60 menit | 2.610 detik (43,5 menit), tanpa pangkas |
| Fase 1 Sesi A, `general` | sama | 30 menit | Pangkas: slot 4 jadi 1 set (2.505) → hapus slot 5 (2.235) → cardio 0 (1.635) → **1.635 detik**, muat |
| Fase 2 Sesi A, `muscle` | slot 1–3 × 3 set (istirahat 90) + 1 set pemanasan, slot 4–6 × 2 set (istirahat 60) | 60 menit | 2.745 detik, tanpa pangkas |
| Fase 2 Sesi A, `muscle` | sama | 30 menit | Hapus slot 6 (2.475) → slot 4 jadi 1 set (2.370) → hapus slot 5 (2.100) → masih > 1.800 → **peringatan** "sesi ini kira-kira 35 menit" (DUR-03) |

Rumus per exercise: set kerja × (45 + istirahat) + set pemanasan × 60 + 60 transisi. Menghapus slot juga menghapus 60 detik transisinya.

### 5.6 `GapPolicy` (sesi terakhir selesai 1 Des 2026, zona Asia/Jakarta)

| Mulai sesi | Jeda | Kebijakan | Beban 25 kg (step 5, min 5) | Barbell 42,5 kg (step 2,5, min 20) | Target |
| --- | --- | --- | --- | --- | --- |
| 10 Des | 9 hari | `none` | 25 | 42,5 | tetap |
| 11 Des | 10 hari | `small` | 20 | 40 | tetap |
| 21 Des | 20 hari | `small` | 20 | 40 | tetap |
| 22 Des | 21 hari | `large` | 20 | 32,5 | semua `rep_min`; parameter fase 1 untuk sesi ini |
| — (belum pernah) | — | `none` | — | — | — |

Jeda dihitung dalam hari kalender di zona waktu pengguna, dari tanggal `last_session_finished_at` ke tanggal mulai sesi.

### 5.7 `ConsistencyPolicy` (frekuensi 3, hari ini Senin 22 Des 2026)

| Dua minggu terakhir (planned/counted, penuh?) | Penawaran terakhir | Hasil |
| --- | --- | --- |
| 3/1 penuh, 3/1 penuh | tidak ada | `true` |
| 3/2 penuh, 3/1 penuh | tidak ada | `false` (minggu pertama 0,67 ≥ 0,6) |
| 3/1 penuh, 3/1 penuh | 15 Des (7 hari lalu) | `false` (cooldown 14 hari) |
| 3/1 penuh, 3/0 minggu pertama program | tidak ada | `false` (ADJ-11) |
| 3/1 penuh, 3/1 penuh, frekuensi sudah 2 | tidak ada | tawarkan durasi lebih pendek saja |

### 5.8 `PhaseTransition`

| Kasus | Masukan | Hasil |
| --- | --- | --- |
| Retarget fase 1→2 | target `[12,12]`, rentang 10–12 → 8–12, set 2→3 | `[12,12,12]` |
| Retarget fase 1→2 | target `[11,10]` | `[11,10,10]` |
| Retarget fase 2→3, tujuan `strength`, slot 1 | target `[12,11,10]`, rentang 8–12 → 6–10 | `[10,10,10]` |
| Upgrade 1→2, gym umum | A1 Leg press, B1 Back extension, A2 Chest press, … | Ditawarkan maks 2, urut posisi lalu A sebelum B: **A1 → Goblet squat**, **B1 → Romanian deadlift dumbbell** |
| Upgrade 1→2, gym umum tanpa dumbbell | — | Semua kandidat kesulitan 2 `weight_reps` butuh dumbbell; Push-up (A2) tidak dihitung karena exercise sekarang `weight_reps` → **tidak ada penawaran** |
| Fase 3→4 | — | Tidak ada penawaran (PHS-04) |

### 5.9 Bodyweight (PRG-12, PRG-13)

| State | Set | Hasil |
| --- | --- | --- |
| Glute bridge, target `[15,15]`, rentang 10–20 | 16, 15 (`2_3`) | target `[17,16]` |
| target `[20,20]`, `top_streak` 0 | 20, 20 | `top_streak` 1; target tetap |
| target `[20,20]`, `top_streak` 1 | 20, 20 | Penawaran `bodyweight_upgrade` → Glute bridge satu kaki (fase 2) |
| Plank, target `[30,30]` detik, rentang 20–45 | 35, 30 | target `[40,35]` (+5 detik, hanya set yang mencapai target) |

## 6. Simulasi 12 minggu

Pengguna 3x/minggu, tujuan `muscle`. Exercise: Chest press mesin (Sesi A, step 5 kg). Model performa: 1RM awal 40 kg, naik 1,2% per sesi A; kapasitas repetisi per set = ⌊30 × (1RM / beban − 1)⌋ − nomor set (kelelahan). Jawaban diturunkan dari sisa kapasitas. Tujuannya memeriksa aturan berjalan wajar dari awal sampai akhir, bukan memprediksi hasil nyata.

| Sesi ke- | Fase | Beban (kg) | Target | Hasil repetisi | Jawaban | Aturan | Beban berikutnya | Target berikutnya |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | 1 | 20 (kalibrasi 3 percobaan) | [10, 10] | [10, 10] | 4_plus, 4_plus | PRG-07 | 20 | [11, 11] |
| 3 | 1 | 20 | [11, 11] | [11, 11] | 4_plus, 4_plus | PRG-07 | 20 | [12, 12] |
| 5 | 1 | 20 | [12, 12] | [12, 12] | 4_plus, 4_plus | PRG-04 | 25 | [10, 10] |
| 7 | 2 | 25 | [10, 10, 10] | [10, 10, 10] | 4_plus, 4_plus, 4_plus | PRG-07 | 25 | [11, 11, 11] |
| 9 | 2 | 25 | [11, 11, 11] | [11, 11, 11] | 4_plus, 4_plus, 4_plus | PRG-07 | 25 | [12, 12, 12] |
| 11 | 2 | 25 | [12, 12, 12] | [12, 12, 12] | 4_plus, 4_plus, 4_plus | PRG-04 | 30 | [8, 8, 8] |
| 13 | 2 | 30 | [8, 8, 8] | [8, 8, 8] | 4_plus, 2_3, 2_3 | PRG-07 | 30 | [9, 9, 9] |
| 15 | 2 | 30 | [9, 9, 9] | [9, 9, 9] | 4_plus, 2_3, 2_3 | PRG-07 | 30 | [10, 10, 10] |
| 17 | 2 | 30 | [10, 10, 10] | [10, 10, 10] | 4_plus, 2_3, 2_3 | PRG-07 | 30 | [11, 11, 11] |
| 19 | 2 | 30 | [11, 11, 11] | [11, 11, 11] | 2_3, 2_3, 0_1 | PRG-06 | 30 | [11, 11, 11] |
| 21 | 2 | 30 | [11, 11, 11] | [11, 11, 11] | 4_plus, 2_3, 2_3 | PRG-07 | 30 | [12, 12, 12] |
| 23 | 2 | 30 | [12, 12, 12] | [12, 12, 12] | 2_3, 2_3, 0_1 | PRG-06 | 30 | [12, 12, 12] |
| 25 | 3 | 30 | [12, 12, 12] | [12, 12, 12] | 4_plus, 2_3, 2_3 | PRG-04 | 35 | [8, 8, 8] |
| 27 | 3 | 35 | [8, 8, 8] | [8, 8, 8] | 2_3, 0_1, 0_1 | PRG-06 | 35 | [8, 8, 8] |
| 29 | 3 | 35 | [8, 8, 8] | [8, 8, 8] | 2_3, 0_1, 0_1 | PRG-07 | 35 | [9, 9, 9] |
| 31 | 3 | 35 | [9, 9, 9] | [9, 9, 9] | 2_3, 0_1, 0_1 | PRG-06 | 35 | [9, 9, 9] |
| 33 | 3 | 35 | [9, 9, 9] | [9, 9, 9] | 2_3, 0_1, 0_1 | PRG-07 | 35 | [10, 10, 10] |
| 35 | 3 | 35 | [10, 10, 10] | [10, 10, 9] | 0_1, 0_1, 0_1 | PRG-06 | 35 | [10, 10, 10] |

Catatan: chest press naik dari 20 kg ke 35 kg, tanpa beban macet. Di sesi 27–33 aturan PRG-06 menahan target paling lama satu sesi, lalu PRG-07 menaikkannya lagi. Ini persis tujuan `max_consecutive_holds`.

## 7. Test feature wajib (alur penuh, database)

| Test | Isi |
| --- | --- |
| `CreateProgramTest` | Onboarding → program dengan 5 exercise per sesi di gym umum; `insufficient_equipment` untuk treadmill saja |
| `StartSessionTest` | Snapshot benar; GapPolicy diterapkan; resume sesi terbuka; sesi > 12 jam auto-finish |
| `SyncOpsTest` | Op diterapkan berurutan; op dobel diabaikan; `set_upserted` dengan `at` lebih baru menang; op untuk sesi pengguna lain ditolak 403 |
| `FinishSessionTest` | `counted`, `counted_sessions`, `next_sequence_no`, `last_session_finished_at`; evaluasi sekali saja walau `session_finished` dikirim dua kali |
| `EvaluateSessionTest` | Setiap jalur PRG/ADJ menulis `program_exercises`, `adjustments`, `offers` yang benar |
| `PhaseAdvanceTest` | Sesi ke-6 (3x/minggu) → fase 2: parameter baru, slot 6 aktif, maks 2 penawaran upgrade |
| `SwapExerciseTest` | Tukar → exercise lama `replaced`, baru perlu kalibrasi; kandidat mengikuti GEN-02 |
| `PainFlowTest` | Op `exercise_skipped(pain)` + `preference_set(avoid)` → slot dipilih ulang untuk sesi berikutnya |
| `AuthorizationTest` | Semua rute dan API menolak akses ke data pengguna lain |
| `ImportExercisesTest` | Import fixture kecil (5 exercise) idempoten; exercise hilang jadi `is_active = false` |

## Catatan implementasi M2

- Kontrak `isCounted`, `rebound`, `PhaseParameters`, dan lainnya menerima `TrainingConfig` lewat konstruktor kelas (bukan lewat parameter method) supaya tanda tangan method tetap sesuai tabel §2.
- `ConsistencyPolicy::proposal()`: untuk frekuensi 2 penawaran bertipe `frequency_down` dengan payload `{"shorter_duration": true}` (tipe enum `offers.type` tidak punya jenis khusus durasi).
- PRG-04 mensyaratkan semua set terencana tercatat (jumlah set tercatat ≥ jumlah `target_reps`).
- Bodyweight di batas atas yang kena PRG-13 memakai `reason_code` `bodyweight_upgrade` hanya saat penawaran muncul; selain itu `reps_up`.
- Set pemanasan hanya untuk slot 1 `weight_reps`.
