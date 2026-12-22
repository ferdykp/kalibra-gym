# CLAUDE.md — Kalibra

## Produk

Kalibra adalah web app (PWA) pendamping latihan gym untuk semua level — dari pemula total (12 minggu pertama) sampai menengah/mahir (keputusan pemilik 2026-12-22, lihat catatan di `docs/03-prd.md`). Aplikasi membuat program otomatis (full body, Upper/Lower, Push/Pull/Legs), menyediakan latihan custom, mengkalibrasi beban awal, mencatat latihan (juga saat offline), dan menyesuaikan target dari data latihan dengan aturan yang jelas. Tidak ada AI di V1.

## Dokumen (baca sebelum mengerjakan task)

| File | Kapan dibaca |
| --- | --- |
| `docs/02-workout-logic.md` | **Sumber kebenaran logika latihan.** Wajib untuk semua task yang menyentuh program, sesi, atau aturan |
| `docs/03-prd.md` | Ruang lingkup, user story (US-xx), non-goals |
| `docs/04-content-spec.md` | Konten, import free-exercise-db, seed |
| `docs/05-ux-flow.md` | Layar, alur, microcopy |
| `docs/06-architecture.md` | Stack, modul, API, offline, keamanan, deploy |
| `docs/07-database-schema.md` | Tabel dan kolom |
| `docs/08-rule-engine-tests.md` | Kontrak kelas rule engine dan test case |
| `docs/09-implementation-plan.md` | Daftar task (T<id>) dan DoD |
| `docs/01-product-discovery.md` | Latar belakang keputusan produk |

## Stack

Laravel (stabil terbaru, ≥ 11), PHP 8.3+, MySQL 8 · Blade + Tailwind + Alpine · Breeze · Sanctum (SPA stateful) · vite-plugin-pwa · Chart.js · Pest, Larastan, Pint · Vitest.

## Struktur

```
app/Domain/{Profile,Library,Program,Training,Progress}/{Actions,Data}
app/Domain/Training/Rules/     # rule engine murni
app/Http/Controllers/{Web,Api}
app/Models
config/training.php
database/seed-data/            # JSON konten — sumber kebenaran konten
resources/js/session/          # Sesi Aktif (Alpine + IndexedDB + antrean ops)
tests/{Unit/Rules,Feature}
tests/fixtures/                # test vector bersama PHP + JS
```

## Aturan wajib

1. **Logika latihan hanya mengikuti `docs/02-workout-logic.md`.** Jangan menambah, mengubah, atau "memperbaiki" aturan sendiri. Kalau aturan tidak jelas atau bertentangan, berhenti dan laporkan dengan menyebut ID aturannya.
2. **Rule engine murni.** Kelas di `app/Domain/Training/Rules/` tidak boleh memakai Eloquent, `now()`, `config()`, `DB`, `Cache`, `Log`, atau facade apa pun. Waktu dan `TrainingConfig` masuk lewat parameter.
3. **Test vector tidak boleh diubah untuk meloloskan kode.** `tests/fixtures/*.json` dibuat dari dokumen 02. Kalau vector terasa salah, laporkan.
4. **Kalibrasi ada dua implementasi** (PHP `CalibrationEngine` dan `resources/js/session/calibration.js`). Keduanya wajib lulus `tests/fixtures/calibration_cases.json`.
5. **Jangan menambah fitur di luar PRD.** Cek daftar non-goals di `docs/03-prd.md` §2.
6. **Semua data pengguna di-scope ke pengguna** lewat relasi dan Policy. Jangan pernah `Model::find($id)` untuk data milik pengguna tanpa cek kepemilikan.
7. **Setiap perubahan target menulis baris `adjustments`** dengan `rule_id` dan `reason_code`.
8. **Teks UI berbahasa Inggris** (keputusan pemilik, 2026-12-22) dan disimpan di `lang/en/*.php`, bukan ditulis langsung di Blade/JS (kecuali label sangat pendek di komponen). `lang/id` disimpan sebagai referensi microcopy asli `docs/05-ux-flow.md` §5; konten seed (`database/seed-data/`) juga berbahasa Inggris, kolom `name_id` berisi nama tampilan.
9. **Angka yang bisa disetel ada di `config/training.php`**, bukan konstanta di kode.
10. **Jangan menulis ulang dokumen besar.** Kalau implementasi memaksa keputusan baru, tambahkan catatan singkat di dokumen terkait dan sebutkan di laporan.

## Konvensi kode

- PHP: `declare(strict_types=1);`, kelas `final` kecuali perlu diwarisi, DTO `readonly`, enum untuk nilai tetap. Pint preset Laravel. Larastan level 6.
- Satu Action = satu use case, method `handle(...)`. Controller tipis: validasi (Form Request) → Action → response.
- Migrasi memakai nama kolom persis seperti `docs/07-database-schema.md`.
- JS: ES module, tanpa framework selain Alpine. Logika murni (kalibrasi, antrean, timer) dipisah dari komponen supaya bisa diuji Vitest.
- Nama branch: `t<id>-<ringkas>`; pesan commit: `T<id>: <judul>`.

## Perintah

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed            # termasuk gym:import-exercises --images=active
php artisan gym:import-exercises --images=all   # opsional
composer test        # pint --test, larastan, pest
npm test             # vitest
npm run dev | npm run build
```

## Cara melaporkan setelah task

Akhiri setiap task dengan laporan singkat:

1. Task: `T<id>` dan judulnya
2. Yang dikerjakan (daftar file utama)
3. Hasil `composer test` dan `npm test`
4. Aturan/US yang dipenuhi (ID)
5. Keputusan atau pertanyaan yang perlu dijawab pemilik proyek
6. Hal yang sengaja **tidak** dikerjakan karena di luar task
