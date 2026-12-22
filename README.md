# Kalibra

Pendamping 12 minggu pertama di gym untuk pemula. Web app (PWA) Laravel.

Paket ini berisi semua spesifikasi untuk mulai membangun. Kodenya belum ada; dibangun bertahap mengikuti `docs/09-implementation-plan.md`.

## Isi

| Path | Isi |
| --- | --- |
| `CLAUDE.md` | Instruksi untuk Claude Code (aturan, struktur, konvensi, cara melapor) |
| `docs/01-product-discovery.md` | Keputusan produk dan pembeda |
| `docs/02-workout-logic.md` | Aturan latihan (sumber kebenaran) |
| `docs/03-prd.md` | PRD V1: user stories, acceptance criteria, non-goals |
| `docs/04-content-spec.md` | Konten exercise, panduan pemula, import |
| `docs/05-ux-flow.md` | Alur, layar, microcopy |
| `docs/06-architecture.md` | Arsitektur teknis |
| `docs/07-database-schema.md` | Skema database |
| `docs/08-rule-engine-tests.md` | Kontrak rule engine dan test case |
| `docs/09-implementation-plan.md` | 10 milestone, 62 task |
| `database/seed-data/` | JSON: equipment, slot, 43 kandidat exercise, 10 panduan, kamus, salinan free-exercise-db |
| `tests/fixtures/` | Test vector kalibrasi dan progresi (dipakai PHP + JS) |

## Mulai

1. Buat repository baru, salin seluruh isi paket ini ke root-nya, commit.
2. Buka Claude Code di folder repository.
3. Untuk setiap task, pakai prompt ini (ganti nomor task):

```text
Baca CLAUDE.md dan dokumen di docs/. Kerjakan task T0.1 dari docs/09-implementation-plan.md.

Sebelum menulis kode, jelaskan rencanamu dan daftar file yang akan dibuat atau diubah.
Untuk aturan bisnis, tulis test lebih dulu, lalu implementasinya.
Jangan mengubah apa pun di luar task ini.
Setelah selesai, jalankan semua test dan laporkan sesuai format di CLAUDE.md.
```

4. Review diff, commit, lanjut ke task berikutnya. M1 dan M2 bisa dikerjakan bergantian.

## Akun demo (local/staging)

`php artisan migrate:fresh --seed` membuat akun berikut (password semuanya `password`). Riwayat latihan dibuat lewat Action sungguhan, jadi beban, PR, penyesuaian, dan penawaran mengikuti aturan di `docs/02`.

| Email | Kondisi |
| --- | --- |
| `demo@kalibra.test` | 14 sesi dalam 5 minggu, fase 2, ada PR, riwayat penyesuaian, dan 2 penawaran upgrade |
| `beginner@kalibra.test` | Onboarding selesai, belum pernah latihan |
| `onboarding@kalibra.test` | Baru setuju disclaimer |
| `new@kalibra.test` | Baru mendaftar |
| `returning@kalibra.test` | Terakhir latihan 25 hari lalu (kebijakan jeda besar) |
| `busy@kalibra.test` | 1 sesi per minggu, ada penawaran turun frekuensi |
| `home@kalibra.test` | Latihan di rumah (dumbbell + bangku), 2x/minggu |
| `novice@kalibra.test` | Pengalaman 1–6 bulan: full body mulai fase 2 |
| `lifter@kalibra.test` | Sudah rutin, 4 hari: Upper/Lower mulai fase 3, 6 sesi |
| `advanced@kalibra.test` | Mahir, 5 hari: Push/Pull/Legs mulai fase 3, 7 sesi |

Seeder ini dilewati di `production` dan `testing`.

## Atribusi

Data dan gambar exercise: [free-exercise-db](https://github.com/yuhonas/free-exercise-db) (Unlicense / public domain). Panduan Pemula ditulis untuk Kalibra.
