# Fondasi aplikasi + Modul 01 (Identity) — cara menjalankan

Berkas-berkas aplikasi Modul 01 berada di repo ini pada jalur kanonis Laravel (`app/`, `database/`, `routes/`, `resources/`, `tests/`, `config/`, `bootstrap/`). Repo ini sebelumnya hanya berisi dokumen desain (`Modul/`, `Prompt/`, `*_Garuda_Cerdas*.md`) — kini fondasi kodenya ditambahkan di root yang sama. Folder `Modul/` dan `Prompt/` tetap di tempatnya dan tidak ikut berubah.

## Fase 0 — Scaffold (sekali, di mesin Anda)

Sandbox pembangunan tidak memiliki PHP/Composer dan tidak dapat menjangkau Packagist, jadi scaffold **dijalankan di mesin lokal Anda** (atau di prompt agent berikutnya), lalu berkas Modul 01 di repo ini ditempelkan ke dalamnya:

```bash
# 1. Buat proyek Laravel dengan React starter kit resmi (pilih salah satu cara):
laravel new garudacerdas --react -n          # via Laravel Installer (butuh `composer global require laravel/installer`)
# atau:
composer create-project laravel/laravel garudacerdas
cd garudacerdas
php artisan breeze:install react             # pilih TypeScript saat ditanya

# 2. Atur .env ke SQLite untuk pengembangan lokal, lalu:
php artisan migrate
npm install && npm run build
```

Versi yang dikunci: PHP ≥ 8.3; Laravel 12–13; `spatie/laravel-permission:^8.0` (cek resolusi: `composer require spatie/laravel-permission:^8.0` harus sukses — bila gagal, gunakan Laravel 12, jangan menurunkan Spatie).

## Menempelkan berkas Modul 01 ke scaffold

Salin dari repo ini ke root proyek hasil scaffold (timpa bila sudah ada):

| Berkas dari repo ini | Perlakuan |
|---|---|
| `app/Domain/Identity/**`, `app/Application/Identity/**`, `app/Infrastructure/Identity/**`, `app/Http/Controllers/Identity/**`, `app/Policies/Identity/**`, `app/Providers/IdentityServiceProvider.php` | Salin apa adanya (baru). |
| `app/Models/User.php` | Salin apa adanya (pointer tipis; starter kit tidak punya kelas lain di jalur ini yang konflik). |
| `app/Providers/AppServiceProvider.php` | **Gabungkan**: ambil `Gate::before` di `boot()`-nya; jangan membuang isi boot() bawaan starter bila ada. |
| `app/Http/Middleware/HandleInertiaRequests.php` | **Gabungkan**: pertahankan prop bawaan starter (prod `name` sudah ikut di versi repo ini), ganti prop `auth` dengan bentuk kontrak Modul 01. |
| `bootstrap/providers.php` | Salin (isi starter kit lazimnya hanya `AppServiceProvider`); daftarkan juga provider lain bawaan starter bila ada. |
| `bootstrap/app.php` (scaffold) | **Sisipkan** alias middleware Spatie di closure `withMiddleware`: `'role' => RoleMiddleware::class, 'permission' => PermissionMiddleware::class, 'role_or_permission' => RoleOrPermissionMiddleware::class`. Berkas ini sengaja tidak disediakan agar tidak menimpa konfigurasi starter. |
| `routes/web.php` (scaffold) | **Tambahkan** di akhir: `require __DIR__.'/web/identity.php';` |
| `routes/web/identity.php` | Salin apa adanya. |
| `config/permission.php` | Salin apa adanya — ini konfigurasi hasil publish Spatie v8 (`'teams' => false`). Jangan menjalankan `vendor:publish` menimpanya. |
| `database/migrations/2026_12_28_000001_create_permission_tables.php` | Salin apa adanya (migration hasil publish Spatie v8). |
| `database/seeders/Identity/**`, `database/seeders/DatabaseSeeder.php` | Salin (DatabaseSeeder menimpa versi starter — isinya hanya memanggil `RolePermissionSeeder` untuk putaran ini). |
| `database/factories/UserFactory.php` | Salin; definisi dasarnya sama dengan bawaan starter + state per role. |
| `resources/js/pages/identity/dashboard.tsx`, `resources/js/types/identity.ts`, `resources/js/lib/permissions.ts` | Salin apa adanya. |
| `tests/Feature/Identity/**`, `tests/Arch/IdentityLayerTest.php` | Salin apa adanya. |

## Kenapa bukan `composer create-project` langsung di repo ini?

Repo ini sudah berisi dokumen (`Modul/`, `Prompt/`, PDF proposal, berkas rancangan) yang **tidak boleh hilang**, sementara `create-project` menolak direktori tidak kosong dan akan menanam `README.md`/`.gitignore` scaffold yang bertabrakan. Karena itu urutannya: scaffold bersih di folder lain → tempel berkas di atas → verifikasi. Setelah Modul 01 terverifikasi di sana, folder hasil scaffold itulah yang menjadi root aplikasi; folder dokumen tetap menyertainya.

## Verifikasi (sesuai prompt Modul 01 §7)

```bash
composer require spatie/laravel-permission:^8.0
php artisan optimize:clear
php artisan migrate:fresh
php artisan db:seed                 # RolePermissionSeeder dari DatabaseSeeder
php artisan db:seed                 # kedua kalinya: tetap sukses, tanpa duplikat (idempotent)
php artisan db:seed --class=DemoUserSeeder
php artisan route:list --path=dasbor
php artisan test --filter=Identity
npm run build
```

Verifikasi manual: login `guru@garudacerdas.test` / `password` → `/dasbor` terbuka dan hanya menampilkan permission guru; buat akun tanpa role/permission (register biasa) → akses langsung `/dasbor` harus **403**; tamu membuka `/dasbor` → diarahkan ke login.

Akun demo lain: `super-admin@`, `admin@`, `koordinator@`, `ahli-mapel@`, `psikolog@`, `siswa@`, `wali@`, `operator-sekolah@`, `tutor@`, `proktor@`, `bendahara@` — semuanya `@garudacerdas.test` dengan kata sandi `password`, khusus lingkungan non-produksi.
