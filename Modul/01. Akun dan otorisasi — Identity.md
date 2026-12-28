# Akun dan otorisasi — Identity (Modul 01)

**Konteks bisnis:** `Identity` · **Modul:** 01 · **Dependensi:** Fondasi
**Sumber:** [Arsitektur_Laravel_Garuda_Cerdas.md](../Arsitektur_Laravel_Garuda_Cerdas.md) §2 (struktur folder), §3 (pemetaan domain ↔ modul), §8.01 (spesifikasi modul 01); [Modul_Garuda_Cerdas.md](../Modul_Garuda_Cerdas.md) baris 01.
**Kriteria selesai (Modul_Garuda_Cerdas.md):** uji akses langsung ke URL peran lain menghasilkan 403.

Dokumen ini adalah turunan detail dari arsitektur untuk satu modul: **di mana setiap berkas Modul 01 tinggal, apa tanggung jawabnya, dan mana yang tidak dibangun pada modul ini**. Konteks `Identity` di folder arsitektur mencakup modul 01–02, tetapi dokumen ini hanya membahas **Modul 01**. Berkas milik Modul 02 dicatat sebagai cadangan agar tidak salah tempat.

Legenda status berkas: **[Starter]** dipakai apa adanya dari starter kit · **[Modifikasi starter]** bawaan starter yang disesuaikan seperlunya · **[Baru]** dibuat pada Modul 01 · **[Nanti]** lokasi dicatat sekarang, diisi modul 02/16.

Paket acuan otorisasi: `spatie/laravel-permission:^8.0` (dokumentasi v8). Seluruh seeder role/permission pada dokumen ini mengikuti panduan *Database Seeding* v8 (§3.8, §5).

---

## 1. Tujuan dan batas modul

Modul 01 adalah fondasi semua modul lain. Ia menjawab satu pertanyaan bisnis: **siapa yang boleh bertindak sebagai apa** — akun siapa, peran apa, izin aksi apa — sebelum modul lain (bank soal, ujian, voucher, dan seterusnya) memeriksa izin itu.

| Di dalam ruang lingkup Modul 01 | Di luar ruang lingkup (modul pemiliknya) |
|---|---|
| Akun `User` + autentikasi sesi web (guard `web`) dari starter kit | Relasi wali–anak, persetujuan (*consent*), roster sekolah → **Modul 02** |
| Role & permission Spatie **v8** (`^8.0`), *guard* `web`, seeder role/permission + user demo | Aturan bisnis modul lain yang *memakai* izin ini (mis. kurasi, attempt) |
| Pemeriksaan izin pada route (`can:`) dan Policy per aksi pada objek | API mobile + Sanctum → **Modul 16** (folder disiapkan, diaktifkan kemudian) |
| Dasbor `/dasbor` sesuai izin; menu dibangun dari prop `can` | AuditEvent/audit trail penuh → **Modul 16** (event domain disiapkan bila perlu) |
| Uji akses: tamu → login, tanpa izin → 403 | Profil belajar, rekomendasi → **Modul 12** |

**Prinsip yang dijaga:** portal web memakai satu cara masuk yang disediakan starter kit. Jangan membangun sistem login kedua. Modul 01 menambah lapisan otorisasi di atasnya, bukan mengganti autentikasinya.

## 2. Struktur file khusus Modul 01

Hanya jalur yang relevan dengan `Identity` yang ditampilkan. Konteks lain mengikuti pola yang sama di dokumen arsitektur §2.

```text
app/
├─ Domain/Identity/                          BARU — aturan akun murni PHP (tanpa Illuminate)
│  ├─ User.php                               Entity akun: id, nama, email, daftar peran
│  ├─ UserRepository.php                     Interface penyimpanan (diimplementasikan infra)
│  └─ Events/
│     └─ UserRegistered.php                  [Nanti/opsional] untuk audit Modul 16
│     (GuardianLink.php, Consent.php, SchoolMembership.php,
│      GrantConsent.php, RevokeConsent.php)  [Nanti — milik Modul 02, konteks sama]
│
├─ Application/Identity/                     use case & query baca untuk Identity
│  ├─ Queries/
│  │  └─ GetCurrentUserPermissions.php       BARU — membangun DTO pengguna + peta can
│  ├─ UseCases/
│  │  └─ AssignRoleToUser.php                BARU bila ada layar admin penetapan peran
│  │     └─ RemoveRoleFromUser.php            BARU bila ada layar admin penetapan peran
│  ├─ DTOs/
│  │  └─ AuthenticatedUserData.php           BARU — id, nama, email, roles[], can[]
│  └─ Contracts/
│     └─ PermissionProvider.php              BARU — kontrak baca izin (diimplementasikan infra)
│
├─ Infrastructure/Identity/                  implementasi memakai framework
│  ├─ Database/
│  │  ├─ UserModel.php                       BARU — Model Eloquent (tabel users, HasRoles)
│  │  └─ EloquentUserRepository.php          BARU — implementasi UserRepository
│  └─ Auth/
│     └─ SpatiePermissionProvider.php        BARU — implementasi PermissionProvider via Spatie
│
├─ Http/
│  ├─ Controllers/
│  │  ├─ Auth/                               [Starter] login/registrasi/lupa kata sandi
│  │  └─ Identity/
│  │     └─ SessionController.php            BARU — GET /dasbor (Inertia: identity/dashboard)
│  ├─ Api/Identity/                          [Nanti — Modul 16] AuthController, MeController (Sanctum)
│  ├─ Requests/
│  │  ├─ Auth/                               [Starter] LoginRequest (bawaan starter kit)
│  │  └─ Identity/
│  │     └─ AssignRoleRequest.php            BARU bila ada layar admin penetapan peran
│  ├─ Resources/Identity/
│  │  └─ UserResource.php                    [Nanti — Modul 16] respons JSON GET /me
│  └─ Middleware/
│     └─ HandleInertiaRequests.php           [Modifikasi starter] membagikan props.auth (+ can)
│
├─ Policies/Identity/
│  └─ UserPolicy.php                         BARU bila ada aksi objek (tetapkan/cabut peran)
├─ Providers/
│  └─ IdentityServiceProvider.php            BARU — binding kontrak → implementasi
└─ Models/
   └─ User.php                               [Modifikasi starter] pointer tipis ke UserModel

routes/
├─ web.php                                   [Modifikasi starter] auth bawaan + require web/identity.php
├─ web/identity.php                          BARU — GET /dasbor (auth + can:dashboard.view)
├─ api.php                                   [Nanti — Modul 16] guard Sanctum
└─ api/identity.php                          [Nanti — Modul 16] POST /auth/token, GET /me

resources/js/
├─ pages/
│  ├─ auth/                                  [Starter] login.tsx, register.tsx, dsb.
│  └─ identity/
│     └─ dashboard.tsx                       BARU — target render "identity/dashboard"
├─ layouts/                                  [Starter] app/guest; menu membaca props.auth.can
├─ types/
│  └─ identity.ts                            BARU — AuthenticatedUser, PermissionMap
├─ lib/
│  └─ permissions.ts                         BARU — helper baca izin dari props halaman
└─ features/identity/                        [Nanti] hanya bila ada logika lokal khusus

database/
├─ migrations/
│  ├─ *_create_users_table.php               [Starter] users (+ password_reset_tokens, sessions)
│  └─ *_create_permission_tables.php         [Baru — hasil publish Spatie]
├─ seeders/
│  └─ Identity/
│     ├─ RolePermissionSeeder.php            BARU — 12 role inti + permission inti Identity (§3.8, §5)
│     └─ DemoUserSeeder.php                  BARU — satu user contoh per role, khusus non-produksi (§3.8)
└─ factories/
   └─ UserFactory.php                        [Modifikasi starter] + state per role untuk test (§3.9)

tests/
├─ Feature/Identity/
│  ├─ DashboardAuthorizationTest.php         BARU — kriteria selesai modul 01
│  └─ RoleAssignmentTest.php                 BARU bila AssignRoleToUser dibangun
├─ Unit/Domain/Identity/                     BARU bila ada invariant domain yang diuji
└─ Arch/IdentityLayerTest.php                BARU — penjaga batas lapisan
```

**Aturan penamaan (dari dokumen arsitektur §2).** Konteks selalu `PascalCase` di PHP (`Identity`), `kebab-case` di frontend (`identity`), dan `snake_case` di migration. Subfolder `UseCases`, `Queries`, `DTOs`, `Contracts` dibuat bila sudah ada kelas yang membutuhkannya — folder kosong tidak diisi di awal.

## 3. Penjelasan per lapisan

### 3.1 `app/Domain/Identity/` — akun sebagai aturan bisnis murni

| Berkas | Tanggung jawab | Catatan |
|---|---|---|
| `User.php` | Entity akun: `id`, `name`, `email`, daftar nama peran. Metode domain: `assignRole()`, `removeRole()`, `hasRole()` dengan invariant sederhana (nama peran tidak kosong, tidak ganda). | PHP murni — **tanpa** `use Illuminate\...`, tanpa atribut Eloquent. Ini bukan model login Laravel. |
| `UserRepository.php` | Interface: `findById()`, `findByEmail()`, `save()`. Mendefinisikan *kebutuhan* penyimpanan, bukan cara SQL-nya. | Diimplementasikan `EloquentUserRepository` di infrastruktur. |
| `Events/UserRegistered.php` | Penanda domain bila akun baru terdaftar. | Opsional pada pilot; makna penuhnya untuk audit Modul 16. Event `Registered` bawaan Laravel dari starter tetap dipakai apa adanya. |

Alasan entity domain dipisah dari model Eloquent: aturan "peran tidak ganda / tidak kosong" harus berlaku dari web, CLI, maupun seeder — bukan hanya saat lewat form. Model Eloquent di infrastruktur hanya menyimpan dan memetakan data.

### 3.2 `app/Application/Identity/` — maksud pengguna dan bacaan dasbor

| Berkas | Tanggung jawab |
|---|---|
| `Queries/GetCurrentUserPermissions.php` | Query baca untuk dasbor & menu: memuat pengguna aktif lalu mengembalikan `AuthenticatedUserData` (profil + `roles[]` + peta `can`). Dipakai `HandleInertiaRequests` dan/atau `SessionController`. |
| `DTOs/AuthenticatedUserData.php` | DTO read-only yang menyeberangi batas lapisan ke HTTP/React: bentuknya menjadi `types/identity.ts` di frontend. |
| `Contracts/PermissionProvider.php` | Kontrak "siapa punya izin apa": `rolesOf(userId)`, `can(userId, permission)`. Application tidak tahu Spatie; implementasinya di infrastruktur. |
| `UseCases/AssignRoleToUser.php` / `RemoveRoleFromUser.php` | Hanya bila ada layar admin penetapan peran. Memuat `User` domain → mengubah peran lewat metode domain → menyimpan via `UserRepository`. Bila penetapan peran hanya lewat seeder/Tinker pada pilot, kedua kelas ini **belum dibuat**. |

### 3.3 `app/Infrastructure/Identity/` — Spatie & Eloquent

| Berkas | Tanggung jawab |
|---|---|
| `Database/UserModel.php` | Model Eloquent tabel `users`. Memakai trait Spatie `HasRoles`, `HasFactory`, dan pola starter (`$fillable`, `$hidden` untuk password, cast `password => hashed`). Di sinilah `HasRoles` dipasang. |
| `Database/EloquentUserRepository.php` | Implementasi `UserRepository`: memetakan `UserModel` ↔ `User` domain; penyimpanan peran memakai API Spatie (`syncRoles`) di lapisan ini saja. |
| `Auth/SpatiePermissionProvider.php` | Implementasi `PermissionProvider` memakai Spatie (`getRoleNames()`, `getPermissionNames()` / `can()`). Satu-satunya tempat Application bertemu Spatie. |
| `app/Models/User.php` | Pointer tipis: `class User extends UserModel {}` agar model konvensional yang dicari starter kit tetap menemukan implementasi di infrastruktur. Alternatifnya arahkan `config/auth.php` langsung ke `UserModel` — pilih satu, jangan keduanya bergandengan. |

**Super-admin lewat `Gate::before` (anjuran v8).** Role `super-admin` tidak diberi permission satu per satu; satu aturan Gate di `AppServiceProvider` membuat semua pemeriksaannya lolos:

```php
// app/Providers/AppServiceProvider.php — boot()
Gate::before(function ($user, $ability) {
    return $user->hasRole('super-admin') ? true : null; // null, bukan false
});
```

Dua konsekuensi yang wajib dijaga: (1) `Gate::before` hanya berlaku pada pemeriksaan yang melewati Gate — middleware `can:`, `$user->can()`, dan Policy — sehingga kontrak `PermissionProvider::can()` (§3.2) **wajib didelegasikan ke Gate** oleh `SpatiePermissionProvider` (`$user->can($permission)`), bukan diimplementasikan dengan `hasPermissionTo()` Spatie yang tidak melewati Gate; (2) role `super-admin` tetap dibuat oleh `RolePermissionSeeder` (§3.8) tanpa permission langsung, dan akun pertamanya hanya lewat `DemoUserSeeder` lokal atau penetapan manual yang sadar oleh pemilik platform.

> **Catatan Sanctum (Modul 16).** Kanal mobile memakai model `User` yang sama, sehingga set permission *guard* `web` yang sama berlaku tanpa duplikasi himpunan *guard* `api`; yang khusus mobile adalah *abilities* token Sanctum yang dicerminkan dari nama permission pengguna. Trait `HasApiTokens` baru dipasang saat Modul 16 diaktifkan.

### 3.4 `app/Http/` — titik masuk web dan API

| Berkas | Tanggung jawab |
|---|---|
| `Http/Controllers/Auth/*` **[Starter]** | Login, registrasi, lupa kata sandi, verifikasi email — persis bawaan starter kit (Breeze/Fortify). Modul 01 tidak menulis ulang. |
| `Http/Controllers/Identity/SessionController.php` **[Baru]** | `GET /dasbor`. Memanggil query `GetCurrentUserPermissions`, lalu `Inertia::render('identity/dashboard', ...)`. Nama komponen harus cocok persis dengan `pages/identity/dashboard.tsx`. |
| `Http/Middleware/HandleInertiaRequests.php` **[Modifikasi starter]** | Membagikan `auth` (pengguna + `can`) ke semua respons Inertia dari sumber yang sama (`GetCurrentUserPermissions`), sehingga layout dapat membangun menu dari prop `can` di halaman mana pun. |
| `Http/Requests/Auth/LoginRequest.php` **[Starter]** | Validasi kredensial bawaan starter. |
| `Http/Requests/Identity/AssignRoleRequest.php` **[Baru, kondisional]** | Validasi email/id pengguna + nama peran, hanya bila layar admin penetapan peran dibangun. |
| `Http/Api/Identity/*` + `Http/Resources/Identity/UserResource.php` **[Nanti]** | `POST /auth/token` dan `GET /me` untuk mobile (Sanctum) — kontrak JSON Modul 16, memanggil *use case*/query yang sama. |

Controller tidak menyentuh Eloquent/Spatie langsung: ia memanggil Application, dan infrastruktur memenuhi kontraknya (sejalan §4 dokumen arsitektur).

### 3.5 `Policies/Identity/` dan `Providers/IdentityServiceProvider.php`

- **`UserPolicy.php`** — Policy per aksi untuk aksi *objek*: `assignRole()`, `removeRole()`, `view()` terhadap akun target. Policy menjawab "bolehkah pengguna *ini* mengubah akun *itu*?", sedangkan izin route `can:` menjawab "apakah peran ini boleh membuka URL ini sama sekali?" Keduanya berlapis. Bila pilot belum punya layar admin, `UserPolicy` cukup berisi metode yang benar-benar dipakai — jangan diisi semua sekaligus.
- **`IdentityServiceProvider.php`** — Mengikat kontrak ke implementasi (`UserRepository → EloquentUserRepository`, `PermissionProvider → SpatiePermissionProvider`) dan mendaftarkan `UserPolicy` ke model bila penemuan otomatis Policy tidak menemukan sub-namespace `Identity`. Daftarkan provider ini di `bootstrap/providers.php`.

### 3.6 Route

```php
// routes/web/identity.php  — didaftarkan dari routes/web.php (guard web)
Route::middleware('auth')->group(function () {
    Route::get('/dasbor', SessionController::class)
        ->middleware('can:dashboard.view')
        ->name('dashboard');
});
```

- `routes/web.php` tetap memuat route auth bawaan starter, lalu `require __DIR__.'/web/identity.php';`.
- Route login/registrasi memakai nama & URL bawaan starter — tidak diubah oleh modul ini.
- `routes/api/identity.php` **[Nanti — Modul 16]:** `POST /auth/token`, `DELETE /auth/token`, `GET /me` di bawah guard `sanctum`.

### 3.7 Frontend (`resources/js/`)

| Berkas | Tanggung jawab |
|---|---|
| `pages/auth/*` **[Starter]** | Layar masuk/registrasi bawaan starter (form `useForm`, error lewat props). |
| `pages/identity/dashboard.tsx` **[Baru]** | Target render `identity/dashboard`. Kontennya sederhana: sapaan pengguna + pintasan/panel sesuai `can`. |
| `layouts/*` **[Starter]** | Layout aplikasi & tamu. Menu navigasi dibangun dari `props.auth.can` — item yang izinnya `false` tidak dirender. |
| `types/identity.ts` **[Baru]** | Tipe DTO cermin `AuthenticatedUserData`: `AuthenticatedUser { id, name, email, roles }` dan `PermissionMap = Record<string, boolean>`. |
| `lib/permissions.ts` **[Baru]** | Helper kecil pembaca izin dari props halaman, dipakai layout & komponen. |

**Peran prop `can`.** `can` hanya mengendalikan *tampilan* (menu/tombol yang muncul). Ia bukan pengaman: setiap URL tetap diperiksa server lewat middleware `can:` dan Policy. Menyembunyikan menu tanpa memeriksa route akan menggagalkan kriteria selesai.

### 3.8 Database & seeder (Spatie v8)

| Berkas / tabel | Keterangan |
|---|---|
| `*_create_permission_tables.php` **[Hasil publish Spatie]** | Hasil `vendor:publish` pada instalasi v8: `permissions`, `roles`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`. Sebelum `migrate` pertama: pastikan `config/permission.php` memuat `'teams' => false` (keputusan §5.1) dan — bila `CACHE_STORE=database` — migration cache Laravel sudah terpasang. Jalankan `php artisan optimize:clear` agar konfigurasi terbaca. |
| `seeders/Identity/RolePermissionSeeder.php` **[Baru]** | Membuat **12 role inti** Garuda Cerdas (§5.3) dan permission inti Identity (`dashboard.view`, `users.assign-role`), lalu memberikan `dashboard.view` ke setiap role portal. Permission konteks lain **tidak** dibuat di sini — seeder pemiliknya yang menambahkannya secara aditif (§5.2). |
| `seeders/Identity/DemoUserSeeder.php` **[Baru — non-produksi]** | Satu akun contoh per role untuk QA manual dan verifikasi 403 (§3.8.2). Menolak berjalan di `production`. |
| Seeder permission konteks **[Baru — modul pemiliknya]** | `QuestionBank/QuestionBankPermissionSeeder` (04–06), `Curriculum/CurriculumPermissionSeeder` (03), `Commerce/CommercePermissionSeeder` (07), `Assessment/AssessmentPermissionSeeder` (08, diperluas 10), `Learning/LearningPermissionSeeder` (12), `PartnerServices/PartnerServicesPermissionSeeder` (13, diperluas 14), `Finance/FinancePermissionSeeder` (15), `Operations/OperationsPermissionSeeder` (16). Pola wajibnya satu untuk semuanya (§5.2). |

#### 3.8.1 `RolePermissionSeeder` — kerangka

Urutan di dalam seeder mengikuti panduan *seeding* v8: kosongkan cache **sebelum** membuat data (menghindari konflik cache), buat permission dan role, kosongkan cache lagi, baru berikan permission ke role. Semua pembuatan memakai `firstOrCreate` terhadap pasangan `(name, guard_name)` sehingga seeder dapat dijalankan berulang tanpa error maupun duplikat.

```php
<?php

namespace Database\Seeders\Identity;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /** 12 role inti portal — matriks kanonisnya §5.3. */
    private const ROLE_NAMES = [
        'super-admin', 'admin', 'koordinator', 'guru', 'ahli-mapel', 'psikolog',
        'siswa', 'wali', 'operator-sekolah', 'tutor', 'proktor', 'bendahara',
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Permission inti Identity (guard web — satu-satunya guard portal).
        $dashboard = Permission::firstOrCreate(['name' => 'dashboard.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'users.assign-role', 'guard_name' => 'web']);

        $roles = [];
        foreach (self::ROLE_NAMES as $name) {
            $roles[$name] = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Setiap pengguna portal berhak membuka dasbornya sendiri.
        // super-admin tidak memerlukan pemberian apa pun (Gate::before, §3.3).
        foreach ($roles as $role) {
            $role->givePermissionTo($dashboard);
        }

        $roles['admin']->givePermissionTo('users.assign-role');
        $roles['koordinator']->givePermissionTo('users.assign-role');

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
```

Catatan: `givePermissionTo` bersifat **menambah** (aditif) dan kerangka ini sengaja tidak memakai `syncPermissions` — lihat aturan seeder konteks pada §5.2.

#### 3.8.2 `DemoUserSeeder` — satu user contoh per role (non-produksi)

```php
<?php

namespace Database\Seeders\Identity;

use App\Models\User; // pointer tipis ke UserModel (§3.3)
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    /** email => role. Hanya untuk login QA lokal; tidak pernah di production. */
    private const DEMO_USERS = [
        'super-admin@garudacerdas.test' => 'super-admin',
        'admin@garudacerdas.test' => 'admin',
        'koordinator@garudacerdas.test' => 'koordinator',
        'guru@garudacerdas.test' => 'guru',
        'ahli-mapel@garudacerdas.test' => 'ahli-mapel',
        'psikolog@garudacerdas.test' => 'psikolog',
        'siswa@garudacerdas.test' => 'siswa',
        'wali@garudacerdas.test' => 'wali',
        'operator-sekolah@garudacerdas.test' => 'operator-sekolah',
        'tutor@garudacerdas.test' => 'tutor',
        'proktor@garudacerdas.test' => 'proktor',
        'bendahara@garudacerdas.test' => 'bendahara',
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoUserSeeder tidak boleh dijalankan di production.');

            return;
        }

        foreach (self::DEMO_USERS as $email => $role) {
            $user = User::updateOrCreate(
                ['email' => $email],
                ['name' => 'Demo '.ucfirst($role), 'password' => Hash::make('password')],
            );
            // Kepemilikan akun demo sepenuhnya milik seeder ini — sync aman di sini.
            $user->syncRoles([$role]);
        }
    }
}
```

Detail yang wajib dijaga: (1) penolakan production adalah pengaman terakhir — cara normal menjalankannya tetap eksplisit `php artisan db:seed --class=DemoUserSeeder` di mesin lokal/staging, **bukan** panggilan dari `DatabaseSeeder`; (2) kata sandi demo `password` hanya wajar karena lingkungannya non-produksi dan domainnya `.test`; (3) `syncRoles` aman di sini karena akun demo tidak disentuh jalur lain — penetapan role produksi mengikuti §4.3.

#### 3.8.3 `DatabaseSeeder` — orkestrasi

`DatabaseSeeder` memanggil `RolePermissionSeeder` dan seeder permission setiap konteks. Karena semua seeder idempotent dan aditif (§5.2), urutan pemanggilan tidak menentukan benar/salah; urutan berikut dipakai sebagai konvensi keterbacaan (Identity lebih dulu, lalu konteks mengikuti nomor modul):

```php
$this->call([
    Identity\RolePermissionSeeder::class,
    Curriculum\CurriculumPermissionSeeder::class,
    QuestionBank\QuestionBankPermissionSeeder::class,
    Commerce\CommercePermissionSeeder::class,
    Assessment\AssessmentPermissionSeeder::class,
    Learning\LearningPermissionSeeder::class,
    PartnerServices\PartnerServicesPermissionSeeder::class,
    Finance\FinancePermissionSeeder::class,
    // Operations\OperationsPermissionSeeder::class, // diaktifkan Modul 16
]);
```

Perintah biasa: `php artisan migrate` lalu `php artisan db:seed` (seluruh permission), atau satu konteks saja: `php artisan db:seed --class=QuestionBankPermissionSeeder` (FQCN penuh bila kelas berada di sub-namespace). `DemoUserSeeder` tidak termasuk panggilan di atas.

*Guard* permission adalah `web` untuk seluruh portal Inertia. Jangan mencampur permission `web` ke route `api`/Sanctum (lihat catatan Modul 16 di §3.3).

### 3.9 Pengujian

| Berkas | Yang dibuktikan |
|---|---|
| `tests/Feature/Identity/DashboardAuthorizationTest.php` | Tamu membuka `/dasbor` → diarahkan ke login. Pengguna tanpa `dashboard.view` membuka `/dasbor` langsung → **403**. Pengguna berizin → respons Inertia komponen `identity/dashboard` berisi `auth.can`; item menu untuk izin yang `false` tidak tampil. Ini pemeriksaan langsung kriteria selesai. |
| `tests/Feature/Identity/RolePermissionSeederTest.php` | Seeder dijalankan dua kali: jumlah role (12) dan permission tidak berubah; setiap role portal memiliki `dashboard.view`; permission konteks (mis. `questions.create`) tetap ada sesudah `RolePermissionSeeder` dijalankan ulang — bukti pola aditif §5.2; `DemoUserSeeder` pada environment `production` tidak membuat akun apa pun. |
| `UserFactory` state per role (`->guru()`, `->siswa()`, …) | Cara baku test membuat pengguna ber-role tanpa seeder (factory states dengan `assignRole` pada `afterCreating`, panduan v8). Nama role pada state adalah daftar yang sama dengan §5.3 — satu sumber nama untuk seeder dan factory. |
| `tests/Feature/Identity/RoleAssignmentTest.php` | Hanya bila `AssignRoleToUser` dibangun: admin berizin dapat menetapkan peran; pengguna tanpa izin peran → 403; peran ganda tidak tersimpan dua kali. |
| `tests/Unit/Domain/Identity/UserTest.php` | Invariant entity murni (`assignRole` menolak nama kosong/duplikat) tanpa database. Hanya dibuat bila invariant itu ada — jangan menulis test untuk kelas anemik kosong. |
| `tests/Arch/IdentityLayerTest.php` | `Domain/Identity` tidak menarik dependensi `Illuminate\*`; hanya `Infrastructure/Identity` yang mengimplementasikan kontrak bisnis; controller HTTP tidak memanggil repository Eloquent langsung. |
| `tests/Feature/Identity/Api/*` **[Nanti — Modul 16]** | Token Sanctum diterbitkan/ditolak; `GET /me` mengembalikan `UserResource`. |

## 4. Alur utama

### 4.1 Masuk dan membuka dasbor

```text
Pengguna → GET /masuk                     (starter kit, guard web)
Pengguna → POST /masuk                    Auth/LoginRequest → sesi web dibuat ulang
Pengguna → GET /dasbor                    middleware auth
                                       + middleware can:dashboard.view
        → SessionController               memanggil Application query
        → GetCurrentUserPermissions       via kontrak PermissionProvider
        → SpatiePermissionProvider        membaca peran/izin Spatie (infra)
        → Inertia render                  "identity/dashboard" + props.auth.can
        → React layout                    menu dibangun dari props.auth.can
```

### 4.2 Akses langsung ke URL peran lain (kriteria selesai)

```text
Siswa (tanpa questions.create) → GET /bank-soal/ringkasan
        → middleware can:questions.create menolak → HTTP 403
        → controller tidak pernah dijalankan, tidak ada data yang bocor
```

Pengaman berlapis: (1) middleware `can:<permission>` pada route untuk tingkat URL; (2) Policy pada aksi objek untuk tingkat kepemilikan/target; (3) `can` di frontend hanya untuk tampilan. Uji §3.9 membuktikan lapisan (1) dan (2) dari sisi HTTP, bukan dari sisi browser.

### 4.3 Menetapkan peran (hanya bila layar admin dibangun)

```text
Admin → POST (AssignRoleRequest + UserPolicy::assignRole)
      → AssignRoleToUser → User (domain).assignRole() → UserRepository.save()
      → EloquentUserRepository → Spatie syncRoles()
```

## 5. Konvensi permission, role & seeder (Spatie v8)

Bagian ini adalah **satu-satunya daftar kanonis** role dan pemetaan permission Garuda Cerdas. Modul 02–16 hanya boleh *menambah* baris lewat seeder konteksnya; mengganti nama role/permission yang sudah di sini berarti mengubah dokumen ini lebih dulu. Acuan paket: `spatie/laravel-permission:^8.0`, dokumentasi <https://spatie.be/docs/laravel-permission/v8/introduction>.

### 5.1 Konvensi yang mengunci

| Aspek | Keputusan | Alasan / sumber |
|---|---|---|
| Nama permission | `{resource}.{action}` huruf kecil (`questions.create`, `questions.review.subject`) | Konsisten dengan seluruh dokumen modul; Spatie tidak membatasi jumlah segmen. |
| Nama role | Huruf kecil, kata majemuk dengan `-` (`ahli-mapel`, `operator-sekolah`) | Dipakai apa adanya pada `assignRole('guru')` dan nama state factory (§3.9). |
| Guard | **Hanya `web`** untuk semua role & permission portal; setiap `firstOrCreate` menulis `'guard_name' => 'web'` secara eksplisit. | Satu model `User`, satu sesi web. Kanal mobile (Modul 16) memakai himpunan yang sama lewat *abilities* token Sanctum — tidak ada himpunan `api` duplikat. |
| Teams Spatie | **Nonaktif** — `config/permission.php`: `'teams' => false` (bawaan), dipastikan sebelum `migrate` pertama. | Pemisahan per sekolah bukan urusan role: ia ditegakkan `SchoolMembership` + Policy (Modul 02). Mengaktifkan teams menambah pemanggilan `setPermissionsTeamId()` pada setiap request tanpa manfaat untuk peta role global ini. |
| Wildcard permission | **Nonaktif** (bawaan `enable_wildcard_permission = false`). | Nama permission adalah literal; tidak ada pola `questions.*`. |
| Pemeriksaan di route | Gaya rumah: middleware bawaan Laravel `can:{permission}` (satu permission per route) + Policy untuk objek. Alias middleware Spatie (`role`, `permission`, `role_or_permission`) didaftarkan di `bootstrap/app.php` sesuai v8, tetapi tidak dipakai untuk keputusan bisnis. | Anjuran *best practice* Spatie: periksa permission, bukan role — role hanya mengelompokkan permission. Pengecualian tunggal pemeriksaan berbasis role adalah `Gate::before` untuk `super-admin` (§3.3). |
| Super-admin | Role `super-admin` tanpa permission langsung; semua akses lewat `Gate::before` (§3.3). | Anjuran v8 *Defining a Super-Admin*. Jangan menempelkan `Permission::all()` ke role ini. |

### 5.2 Pola wajib seeder permission konteks (berlaku untuk semua modul)

1. **Idempotent.** `Permission::firstOrCreate(['name' => …, 'guard_name' => 'web'])` dan `Role::firstOrCreate(…)` — tidak pernah `create` polos untuk nama yang bisa sudah ada. Menjalankan seeder dua kali tidak boleh error dan tidak boleh menggandakan baris.
2. **Cache dikosongkan di dua titik.** `forgetCachedPermissions()` sebelum membuat data dan sesudah selesai — pola panduan *seeding* v8, dan menutup kasus seeder yang memakai `WithoutModelEvents`.
3. **Aditif.** Berikan permission ke role dengan `givePermissionTo(...)`. **Dilarang** `syncPermissions()` pada role bersama di seeder konteks: men-*sync* role `guru` dari QuestionBank akan menghapus permission Curriculum dan Assessment yang menempel pada role yang sama. `sync*` hanya boleh untuk data yang sepenuhnya milik seeder itu sendiri (akun `DemoUserSeeder`, §3.8.2).
4. **`firstOrCreate` role-nya juga.** Seeder konteks membuat role yang dibutuhkannya bila belum ada (`Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web'])`), sehingga seeder dapat dijalankan sendiri (`--class=…`) tanpa bergantung urutan. Ini pengaman urutan, bukan definisi kedua: daftar role kanonis tetap §5.3 dan pemiliknya `RolePermissionSeeder`.
5. **Tidak mencabut diam-diam.** Seeder tidak menghapus permission yang berhenti didaftarkan kode. Mencabut permission dari role adalah tindakan sadar (layar admin / Tinker) yang dicatat — bukan efek samping menjalankan seeder.

### 5.3 Matriks role × permission (guard `web`)

| Role | Permission | Modul pemilik permission (seeder) |
|---|---|---|
| `super-admin` | — (semua aksi, via `Gate::before` §3.3) | 01 |
| `admin` | `dashboard.view`, `users.assign-role`, `vouchers.issue`, `operations.view`, `operations.backup` | 01; 07; 16 |
| `koordinator` | `dashboard.view`, `users.assign-role`, `curriculum.blueprints.view`, `curriculum.blueprints.create`, `curriculum.blueprints.update`, `curriculum.blueprints.publish`, `questions.assign`, `questions.release`, `questions.calibrate`, `exams.editions.create`, `scores.release` | 01; 03; 06; 08; 10 |
| `guru` | `dashboard.view`, `questions.create`, `questions.submit`, `ai.generate`, `curriculum.blueprints.view`, `reports.school.view` | 01; 03; 04; 05; 10 |
| `ahli-mapel` | `dashboard.view`, `questions.review.subject`, `curriculum.blueprints.view` | 01; 03; 06 |
| `psikolog` | `dashboard.view`, `questions.review.psychology`, `counseling.notes`, `curriculum.blueprints.view` | 01; 03; 06; 13 |
| `siswa` | `dashboard.view`, `attempts.start`, `orders.create`, `vouchers.redeem`, `results.view`, `profile.view`, `profile.build`, `classes.reserve`, `counseling.book`, `testingcenter.book` | 01; 07; 08; 10; 12; 13; 14 |
| `wali` | `dashboard.view`, `consents.view`, `consents.grant`, `consents.revoke`, `orders.create`, `vouchers.redeem`, `results.view`, `profile.view`, `profile.build` | 01; 02; 07; 10; 12 |
| `operator-sekolah` | `dashboard.view`, `guardians.invite`, `roster.import`, `roster.view`, `reports.school.view`, `vouchers.issue`, `testingcenter.schedule` | 01; 02; 07; 10; 14 |
| `tutor` | `dashboard.view`, `classes.attend` | 01; 13 |
| `proktor` | `dashboard.view`, `testingcenter.checkin` | 01; 14 |
| `bendahara` | `dashboard.view`, `payouts.manage`, `reconciliation.run` | 01; 15 |

Catatan matriks:

- Permission adalah gerbang URL dan menu. Kepemilikan objek, roster sekolah, dan *consent* tetap diperiksa Policy dan use case di atasnya (Modul 02, 08, 12, 14) — permission `profile.build` misalnya tidak menggantikan consent khusus.
- Permission `operations.*` pemiliknya Modul 16 (seeder diaktifkan di sana); dicantumkan di sini agar matriksnya tetap satu tempat.
- Modul 09 (pemain ujian) dan Modul 11 (latihan adaptif) **tidak menambah permission**: keduanya dijaga `auth` + Policy pemilik di atas role yang sudah ada. Permission baru hanya dibuat bila ada aksi yang memang lintas-peran.

## 6. Berkas konteks Identity milik modul lain (jangan dibangun di modul ini)

Agar folder `Identity/` tidak tertukar saat Modul 02–16 dikerjakan:

| Berkas | Milik modul | Alasan lokasi |
|---|---|---|
| `Domain/Identity/GuardianLink.php`, `Consent.php`, `SchoolMembership.php`, `GrantConsent.php`, `RevokeConsent.php`, `Events/ConsentRevoked.php` | 02 | Relasi wali–anak adalah bagian dari pertanyaan *siapa berhak atas akun/anak mana* (arsitektur §3). |
| `Http/Controllers/Identity/GuardianConsentController.php`, `pages/identity/guardian-consent.tsx`, migration `guardian_links`, `consents`, `school_memberships`, `classrooms` | 02 | Titik masuk & layar persetujuan wali. |
| `Http/Api/Identity/*`, `routes/api/identity.php`, `UserResource.php`, token Sanctum | 16 | Kanal mobile berbagi *use case* yang sama dengan kontrak JSON tersendiri. |

## 7. Urutan implementasi Modul 01

1. **Fondasi starter:** siapkan aplikasi Laravel starter kit React/Inertia dengan autentikasi web dan Vite. Bila melanjutkan situs lama, audit `composer.lock`, `package.json`, versi PHP, dan tabel akun terlebih dahulu (langkah 1 pada §7 dokumen arsitektur).
2. **Spatie v8:** jalankan `composer require spatie/laravel-permission:^8.0`; publikasikan konfigurasi & migration (`php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"`); pastikan `config/permission.php` memuat `'teams' => false` dan wildcard nonaktif (§5.1) **sebelum** `php artisan migrate`; pasang trait `HasRoles` pada `UserModel`; daftarkan alias middleware Spatie di `bootstrap/app.php` dan aturan `Gate::before` super-admin di `AppServiceProvider` (§3.3).
3. **Seeder:** tulis `RolePermissionSeeder` (§3.8.1) dan panggil dari `DatabaseSeeder` (§3.8.3) bersama seeder permission konteks yang sudah dibangun; tulis `DemoUserSeeder` (§3.8.2) untuk login QA lokal. Jalankan `php artisan db:seed`.
4. **Kelas inti, sesuai urutan lapisan:** `Domain` → `Application` → `Infrastructure` → `Policies`/`Providers` (daftarkan di `bootstrap/providers.php`) → `Http` → `routes/web/identity.php` → `pages/identity/dashboard.tsx` + `types/identity.ts` + `lib/permissions.ts`.
5. **Bukti:** jalankan `DashboardAuthorizationTest` — tamu diarahkan ke login, pengguna tanpa izin menerima 403 pada URL langsung, pengguna berizin melihat dasbor dengan menu sesuai `can`. Jalankan juga `RolePermissionSeederTest` (§3.9) untuk membuktikan seeder idempotent dan aditif.

## 8. Kriteria selesai (pemetaan ke Modul_Garuda_Cerdas.md)

| Kriteria sumber | Bukti pada modul ini |
|---|---|
| "User, role/permission Spatie, Policy per aksi; web session, guard web" | `UserModel` + Spatie *guard* `web`; `UserPolicy` per aksi objek; sesi dari starter kit. |
| "Masuk, dasbor sesuai izin, menu dari prop can" | Halaman `auth/*` starter; `/dasbor` → `identity/dashboard`; menu layout dari `props.auth.can`. |
| Role/permission hasil seeder siap pakai untuk semua modul | `RolePermissionSeeder` terpasang dari `DatabaseSeeder` (idempotent, guard `web`, matriks kanonis §5.3); `DemoUserSeeder` menyediakan satu akun per role khusus non-produksi untuk verifikasi 403. |
| "Uji akses langsung ke URL peran lain menghasilkan 403" | `DashboardAuthorizationTest`: pengguna tanpa permission membuka URL terlarang secara langsung → 403 sebelum controller berjalan. |

## Referensi

- [Arsitektur_Laravel_Garuda_Cerdas.md](../Arsitektur_Laravel_Garuda_Cerdas.md) — §2 struktur folder, §3 pemetaan 9 domain ↔ 16 modul, §4 arah dependensi, §7 pemasangan starter, §8.01 spesifikasi modul ini.
- [Modul_Garuda_Cerdas.md](../Modul_Garuda_Cerdas.md) — baris modul 01 pada tabel peta modul dan urutan pembangunan.
- [Spatie Laravel Permission v8 — Introduction](https://spatie.be/docs/laravel-permission/v8/introduction) — paket acuan `^8.0` pada seluruh dokumen modul.
- [Spatie v8 — Database Seeding](https://spatie.be/docs/laravel-permission/v8/advanced-usage/seeding) — pola flush cache, pembuatan role/permission, dan factory states yang dipakai pada §3.8–§3.9.
- [Laravel Starter Kits](https://laravel.com/docs/starter-kits).
