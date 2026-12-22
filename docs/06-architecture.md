# 06 — Technical Architecture

Status: final untuk V1 · 22 Desember 2026
Bergantung pada: `02-workout-logic.md`, `03-prd.md`, `05-ux-flow.md`

## 1. Ringkasan keputusan

| Area | Keputusan |
| --- | --- |
| Backend | Laravel (rilis stabil terbaru, minimal 11), PHP 8.3+ |
| Database | MySQL 8 (dev boleh SQLite untuk test) |
| Halaman biasa | Blade + Tailwind CSS + Alpine.js, server-rendered |
| Sesi Aktif | Blade shell + komponen Alpine yang menyimpan state di IndexedDB dan sinkron lewat JSON API |
| Auth | Laravel Breeze (Blade), session cookie; API Sesi Aktif lewat Sanctum (SPA stateful) |
| PWA | `vite-plugin-pwa` (Workbox, mode `injectManifest`) |
| Grafik | Chart.js |
| Test | Pest (unit + feature); Vitest untuk logika JS Sesi Aktif |
| Queue | Driver `database`, Supervisor di produksi |
| Deploy | 1 VPS Ubuntu, Nginx + PHP-FPM, Cloudflare di depan |

## 2. Evaluasi stack frontend

| Opsi | Kelebihan | Kekurangan | Keputusan |
| --- | --- | --- | --- |
| Blade + Alpine | Paling sederhana, sudah dikuasai, cepat dibuat; cukup untuk halaman biasa | Komponen Sesi Aktif yang kompleks perlu disiplin struktur JS | **Dipilih** |
| Livewire | Interaktif tanpa banyak JS | Setiap interaksi butuh round-trip server → **tidak jalan offline**, padahal Sesi Aktif harus jalan offline | Ditolak |
| Inertia + Vue/React | Kuat untuk SPA, ekosistem komponen | Dua dunia (Laravel + SPA), build lebih berat, overkill untuk 1 developer | Ditolak untuk V1; API yang sama tetap bisa dipakai frontend lain nanti |

Konsekuensi: hanya Sesi Aktif yang "aplikasi JS". Halaman lain tetap server-rendered dan di-cache service worker untuk dibaca offline.

## 3. Struktur modul

```
app/
  Domain/
    Profile/        # profil, equipment pengguna, preferensi exercise
    Library/        # exercise, otot, equipment, panduan, kamus, import
    Program/        # program, slot, program_exercises, generator (orkestrasi)
    Training/       # sesi, set log, evaluasi pasca-sesi, penawaran
      Rules/        # RULE ENGINE MURNI (tanpa Eloquent, tanpa now(), tanpa facade)
    Progress/       # query progres, grafik, PR, konsistensi
  Http/
    Controllers/Web/   # halaman Blade
    Controllers/Api/   # JSON untuk Sesi Aktif
  Models/              # Eloquent models (semua tabel)
config/training.php    # parameter rule engine (02-workout-logic.md bagian 9)
resources/js/session/  # modul JS Sesi Aktif
database/seed-data/    # JSON konten (04-content-spec.md)
docs/                  # dokumen spesifikasi ini
```

Setiap modul punya `Actions/` (satu kelas = satu use case, dipanggil controller) dan `Data/` (DTO `readonly`). Modul boleh memanggil Action modul lain; tidak boleh menulis tabel milik modul lain secara langsung.

| Modul | Tabel yang dimiliki | Action utama |
| --- | --- | --- |
| Profile | `user_profiles`, `user_equipment`, `user_exercise_preferences` | `CompleteOnboarding`, `UpdateSchedule`, `UpdateEquipment`, `SetExercisePreference` |
| Library | `exercises`, `exercise_images`, `exercise_muscle`, `muscles`, `equipment`, `exercise_equipment_requirements`, `beginner_guides`, `glossary_terms`, `exercise_sources` | `ImportFreeExerciseDb`, `SeedContent`, `SearchExercises` |
| Program | `programs`, `movement_slots`, `slot_candidates`, `program_exercises` | `CreateProgram`, `SwapExercise`, `ApplyPhaseUpgrade`, `ReselectSlot` |
| Training | `workout_sessions`, `session_exercises`, `set_logs`, `adjustments`, `offers` | `StartSession`, `ApplySyncOps`, `FinishSession`, `EvaluateSession`, `RespondToOffer`, `EvaluateConsistency` |
| Progress | (baca saja) | `ExerciseProgress`, `WeeklyConsistency`, `PersonalRecords` |

## 4. Rule engine

### 4.1 Aturan desain

- Semua kelas di `app/Domain/Training/Rules/` adalah **fungsi murni**: input DTO → output DTO. Tidak memakai Eloquent, `now()`, `config()`, `DB`, atau facade apa pun. Waktu dan konfigurasi dimasukkan sebagai parameter.
- Konfigurasi dibungkus `TrainingConfig` (DTO) yang dibuat sekali dari `config/training.php` oleh service provider.
- Setiap keputusan mengembalikan `reason_code` (enum PHP `ReasonCode`).
- Semua angka beban memakai `WeightRounder` (CAL-10).

### 4.2 Kelas

| Kelas | Tanggung jawab | Aturan |
| --- | --- | --- |
| `PhaseCalculator` | Fase dari `counted_sessions` dan frekuensi; batas fase; apakah sesi dihitung | STR-04..07 |
| `SessionSequencer` | Jenis sesi (A/B) untuk `sequence_no` | STR-02, STR-03 |
| `ExerciseSelector` | Pilih exercise per slot dari kandidat | GEN-01..05 |
| `PhaseParameters` | Set, rentang, istirahat, pemanasan per fase/slot/tujuan | 3.5, 3.7 |
| `DurationEstimator` | Estimasi durasi dan pemangkasan | DUR-01..03 |
| `CalibrationEngine` | Keputusan setiap percobaan kalibrasi | CAL-03..10 |
| `ProgressionEngine` | Evaluasi per exercise setelah sesi | PRG-01..14 |
| `AdjustmentEngine` | Reset, terlalu berat, penawaran tukar | ADJ-01..03, ADJ-09 |
| `GapPolicy` | Penyesuaian beban setelah jeda | ADJ-06, ADJ-07, ADJ-10 |
| `ConsistencyPolicy` | Penawaran turun frekuensi | ADJ-08, ADJ-11 |
| `PhaseTransition` | Parameter baru dan penawaran upgrade | PHS-01..04 |
| `WeightRounder` | Pembulatan ke step, batas minimum | CAL-10, CAL-11 |

Detail input/output dan test case: `08-rule-engine-tests.md`.

### 4.3 Kalibrasi di sisi klien

Kalibrasi harus berjalan offline, jadi `CalibrationEngine` **dicerminkan** di JS (`resources/js/session/calibration.js`). Untuk mencegah dua implementasi berbeda, test vector disimpan sekali di `tests/fixtures/calibration_cases.json` dan dipakai oleh Pest **dan** Vitest. Hanya kalibrasi dan `WeightRounder` yang dicerminkan; progresi dan penyesuaian hanya di server.

## 5. Sesi Aktif dan offline

### 5.1 Alur data

1. **Mulai (wajib online):** `POST /api/sessions` dengan `client_uuid`. Server menjalankan `StartSession` (termasuk `GapPolicy`) dan mengembalikan **snapshot**: daftar exercise, target, parameter, alternatif per slot (untuk ganti offline), panduan ringkas, URL gambar.
2. Klien menyimpan snapshot di IndexedDB (`sessions/{uuid}`), lalu pre-cache gambar exercise sesi itu.
3. **Selama sesi:** setiap aksi ditulis ke IndexedDB lebih dulu, lalu dimasukkan ke antrean `ops`. Antrean dikirim ke `POST /api/sessions/{uuid}/sync` setiap ada koneksi (debounce 2 detik, dan saat `online` event).
4. **Selesai:** op `session_finished`. Kalau online, server menjalankan `FinishSession` → `EvaluateSession` dan mengembalikan ringkasan. Kalau offline, klien menampilkan ringkasan sementara.

### 5.2 Format op

```json
{
  "op_id": "uuid-v4",
  "type": "set_upserted",
  "at": "2026-12-22T10:31:05+07:00",
  "payload": {
    "set_uuid": "uuid-v4",
    "session_exercise_id": 123,
    "set_no": 2,
    "kind": "working",
    "weight_kg": 25,
    "reps": 10,
    "reserve": "2_3",
    "technique_flag": false,
    "discomfort": "none"
  }
}
```

| `type` | Payload |
| --- | --- |
| `set_upserted` | seperti contoh; `kind` ∈ `calibration`, `warmup`, `working` |
| `set_deleted` | `set_uuid` |
| `calibration_completed` | `session_exercise_id`, `working_weight_kg`, `skipped` (CAL-09) |
| `exercise_swapped` | `session_exercise_id`, `new_exercise_id`, `reason` (`user`, `uncomfortable`) |
| `exercise_skipped` | `session_exercise_id`, `reason` (`user`, `pain`) |
| `preference_set` | `exercise_id`, `status` (`avoid`, `uncomfortable`) |
| `cardio_logged` | `exercise_id`, `minutes` |
| `session_finished` | `finished_at` |

### 5.3 Aturan sinkron

- **Idempoten:** server menyimpan `op_id` yang sudah diproses (`session_sync_ops`); op yang sama diabaikan.
- **Urutan:** op diproses berurutan sesuai antrean klien.
- **Konflik:** satu sesi hanya diedit satu perangkat. Kalau `set_upserted` untuk `set_uuid` yang sama datang dua kali, nilai dengan `at` terbaru menang.
- **Satu sesi aktif per pengguna.** `StartSession` saat ada sesi terbuka: kalau sesi lama > 12 jam, otomatis diselesaikan (US-25); kalau tidak, kembalikan sesi lama (resume).
- Evaluasi pasca-sesi hanya berjalan sekali, dijaga oleh kolom `evaluated_at`.

### 5.4 Service worker

- Precache: app shell (CSS, JS, ikon, font), halaman offline.
- Runtime cache: halaman Blade utama (`NetworkFirst`, timeout 3 detik), gambar exercise (`CacheFirst`, maks 300 entri, 60 hari), API GET snapshot (`NetworkFirst`).
- API POST tidak di-cache; antrean ops ditangani modul JS sendiri (bukan Background Sync, karena tidak didukung Safari).
- Catatan iOS: Vibration API tidak tersedia; penyimpanan bisa dihapus sistem kalau aplikasi lama tidak dibuka. Karena itu antrean dikirim secepat mungkin dan snapshot tidak dianggap permanen.

## 6. API

Semua di bawah `/api`, middleware `auth:sanctum`, JSON, respons error memakai format Laravel standar.

| Method | Path | Fungsi |
| --- | --- | --- |
| `POST` | `/api/sessions` | Mulai atau lanjutkan sesi → snapshot |
| `GET` | `/api/sessions/{uuid}` | Snapshot terbaru (resume) |
| `POST` | `/api/sessions/{uuid}/sync` | Kirim batch ops → `{applied: [...], skipped: [...], session: {...}}` |
| `GET` | `/api/sessions/{uuid}/summary` | Ringkasan pasca-sesi (setelah evaluasi) |
| `GET` | `/api/exercises/{id}/alternatives` | Alternatif slot (dipakai saat online) |

Endpoint ini sekaligus fondasi aplikasi mobile di masa depan (token Sanctum).

## 7. Rute web

| Path | Halaman |
| --- | --- |
| `/login`, `/register`, `/forgot-password` | Breeze |
| `/mulai` | Disclaimer + onboarding (langkah 1–6) |
| `/` | Beranda |
| `/program` | Program |
| `/library`, `/library/kamus`, `/library/{slug}` | Library |
| `/progres`, `/progres/exercise/{exercise}` | Progres |
| `/profil` | Profil |
| `/sesi/{uuid}` | Shell Sesi Aktif |
| `/tentang` | Atribusi dan disclaimer |

Middleware `onboarded` mengarahkan pengguna yang belum selesai onboarding ke `/mulai`.

## 8. Multi-user

- Setiap tabel data pengguna punya `user_id` + foreign key + indeks.
- Semua akses lewat Policy (`ProgramPolicy`, `WorkoutSessionPolicy`, …) dan query yang selalu di-scope ke pengguna (`$user->programs()`, bukan `Program::find`).
- Tidak ada fitur langganan atau admin di V1; peran admin nanti cukup ditambah kolom `role`.
- Registrasi bisa ditutup dengan `APP_REGISTRATION_OPEN=false`.

## 9. Keamanan, logging, backup

| Area | Keputusan |
| --- | --- |
| Transport | HTTPS saja (Cloudflare + sertifikat origin), HSTS |
| Cookie | `secure`, `httponly`, `same_site=lax` |
| CSRF | Aktif untuk web dan API Sanctum |
| Rate limit | Login 5/menit per email+IP; sync 60/menit per pengguna |
| Header | CSP dasar (self + domain gambar), `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin` |
| Input | Form Request untuk semua input; batas angka (beban 0–500 kg, repetisi 0–100, detik 0–600) |
| Hapus akun | Hapus semua data pengguna (cascade) setelah konfirmasi password |
| Log | Channel `daily` 14 hari; tidak mencatat isi request sync |
| Backup | `mysqldump` harian via cron, simpan 14 hari lokal + salinan offsite (rclone ke storage pilihan); uji restore sebulan sekali |
| Pemantauan | Health check `/up`; uptime monitor eksternal |

## 10. Deployment

| Environment | Domain | Catatan |
| --- | --- | --- |
| `local` | `gympemula.test` | SQLite/MySQL lokal, mail `log` |
| `staging` | `staging.<domain>` | Data uji, dilindungi Cloudflare Access |
| `production` | `<domain>` | Registrasi ditutup di awal |

Server: Ubuntu LTS, Nginx, PHP-FPM 8.3+, MySQL 8, Node LTS (build), Supervisor (queue worker), cron (`schedule:run` tiap menit).

Langkah deploy (`deploy.sh`):

1. `git pull` ke rilis baru
2. `composer install --no-dev --optimize-autoloader`
3. `npm ci && npm run build`
4. `php artisan migrate --force`
5. `php artisan config:cache route:cache view:cache event:cache`
6. `php artisan queue:restart`

Jadwal (`routes/console.php`): `EvaluateConsistency` harian 03:00 WIB; backup harian 02:00 WIB; pembersihan `session_sync_ops` > 30 hari mingguan.

## 11. Keputusan arsitektur (ADR)

| No | Keputusan | Alasan | Alternatif ditolak |
| --- | --- | --- | --- |
| ADR-01 | Monolit Laravel modular | 1 developer, deploy sederhana | Microservices |
| ADR-02 | Blade + Alpine, Sesi Aktif sebagai komponen JS offline | Offline wajib, kompleksitas minimal | Livewire (tidak offline), Inertia (overkill) |
| ADR-03 | Rule engine murni + config | Bisa diuji penuh, bisa dijelaskan, mudah disetel | Logika di model/controller; AI |
| ADR-04 | Kalibrasi dicerminkan di JS dengan test vector bersama | Kalibrasi harus jalan offline | Kalibrasi hanya online |
| ADR-05 | Antrean ops buatan sendiri + IndexedDB | Kontrol penuh, jalan di Safari | Background Sync API (tidak ada di Safari) |
| ADR-06 | Data exercise diimpor dan gambar disimpan sendiri | Tidak bergantung pada pihak ketiga saat runtime | Hotlink GitHub; ExerciseDB API |
| ADR-07 | Konten dari JSON seed, belum ada panel admin | Lebih cepat; konten masih sedikit | Panel admin di V1 |

## 12. Risiko teknis

| Risiko | Dampak | Mitigasi |
| --- | --- | --- |
| Sinkron offline salah atau dobel | Data latihan rusak | Op idempoten, test feature untuk replay dan urutan, `evaluated_at` |
| Perbedaan kalibrasi PHP vs JS | Beban berbeda | Test vector bersama di CI |
| Penyimpanan iOS terhapus | Data sesi offline hilang | Sinkron agresif, peringatan kalau ada op lama belum terkirim |
| Aturan latihan berubah setelah data ada | Riwayat tidak konsisten | `generator_version` di program; `reason_code` + payload di `adjustments` |
| Gambar 1.800 file | Storage dan waktu import | Import gambar hanya untuk exercise aktif; sisanya on-demand via job |
