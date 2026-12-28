# Akun dan otorisasi — Identity (Modul 01)

**Konteks bisnis:** `Identity` · **Modul:** 01 · **Dependensi:** Fondasi
**Sumber:** [Arsitektur_Laravel_Garuda_Cerdas.md](../Arsitektur_Laravel_Garuda_Cerdas.md) §2 (struktur folder), §3 (pemetaan domain ↔ modul), §8.01 (spesifikasi modul 01); [Modul_Garuda_Cerdas.md](../Modul_Garuda_Cerdas.md) baris 01.
**Kriteria selesai (Modul_Garuda_Cerdas.md):** uji akses langsung ke URL peran lain menghasilkan 403.

Dokumen ini adalah turunan detail dari arsitektur untuk satu modul: **di mana setiap berkas Modul 01 tinggal, apa tanggung jawabnya, dan mana yang tidak dibangun pada modul ini**. Konteks `Identity` di folder arsitektur mencakup modul 01–02, tetapi dokumen ini hanya membahas **Modul 01**. Berkas milik Modul 02 dicatat sebagai cadangan agar tidak salah tempat.

Legenda status berkas: **[Starter]** dipakai apa adanya dari starter kit · **[Modifikasi starter]** bawaan starter yang disesuaikan seperlunya · **[Baru]** dibuat pada Modul 01 · **[Nanti]** lokasi dicatat sekarang, diisi modul 02/16.

---

## 1. Tujuan dan batas modul

Modul 01 adalah fondasi semua modul lain. Ia menjawab satu pertanyaan bisnis: **siapa yang boleh bertindak sebagai apa** — akun siapa, peran apa, izin aksi apa — sebelum modul lain (bank soal, ujian, voucher, dan seterusnya) memeriksa izin itu.

| Di dalam ruang lingkup Modul 01 | Di luar ruang lingkup (modul pemiliknya) |
|---|---|
| Akun `User` + autentikasi sesi web (guard `web`) dari starter kit | Relasi wali–anak, persetujuan (*consent*), roster sekolah → **Modul 02** |
| Role & permission Spatie, *guard* `web`, seeder izin | Aturan bisnis modul lain yang *memakai* izin ini (mis. kurasi, attempt) |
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
│     └─ RolePermissionSeeder.php            BARU — role & permission inti Identity
└─ factories/
   └─ UserFactory.php                        [Starter] dipakai pengujian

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

> **Catatan Sanctum (Modul 16).** Trait `HasApiTokens` dan permission *guard* `api` baru relevan saat kanal mobile dibangun. Pilot web cukup memakai *guard* `web`; menyamakan *guard_name* permission adalah pekerjaan modul mobile, bukan modul ini.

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

### 3.8 Database & seeder

| Berkas / tabel | Keterangan |
|---|---|
| `*_create_users_table.php` **[Starter]** | Tabel `users` (+ `password_reset_tokens`, `sessions` bila sesi database dipakai). |
| `*_create_permission_tables.php` **[Hasil publish Spatie]** | `permissions`, `roles`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`. Dokumen arsitektur §8.01 menulis ringkasannya sebagai `users, roles, permissions, model_has_roles (Spatie)`. |
| `seeders/Identity/RolePermissionSeeder.php` **[Baru]** | Membuat permission inti Identity (`dashboard.view`, dan `users.assign-role` bila layar admin ada) serta role dasar, semuanya *guard* `web`. Harus *idempotent* (`firstOrCreate`/`updateOrCreate`) dan mengosongkan cache permission Spatie setelah berjalan. Dipanggil dari `DatabaseSeeder`. |

Service lain (QuestionBank, Commerce, dst.) mendaftarkan permission mereka sendiri di seeder konteksnya masing-masing — pola yang sama seperti `QuestionBankPermissionSeeder` pada dokumen arsitektur §7. Identity hanya memiliki permission identitas.

*Guard* permission adalah `web` untuk seluruh portal Inertia. Jangan mencampur permission `web` ke route `api`/Sanctum (lihat catatan Modul 16 di §3.3).

### 3.9 Pengujian

| Berkas | Yang dibuktikan |
|---|---|
| `tests/Feature/Identity/DashboardAuthorizationTest.php` | Tamu membuka `/dasbor` → diarahkan ke login. Pengguna tanpa `dashboard.view` membuka `/dasbor` langsung → **403**. Pengguna berizin → respons Inertia komponen `identity/dashboard` berisi `auth.can`; item menu untuk izin yang `false` tidak tampil. Ini pemeriksaan langsung kriteria selesai. |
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

## 5. Konvensi permission & contoh role

Format nama permission: `{resource}.{action}` huruf kecil (kebiasaan Spatie pada proyek ini, mis. `questions.create` di dokumen arsitektur §5). Tabel berikut contoh *inti Identity* — daftar final role ditetapkan pemilik produk bersama seeder konteks lain:

| Permission inti | Diberikan kepada (contoh) | Dipakai untuk |
|---|---|---|
| `dashboard.view` | semua role pengguna portal | membuka `/dasbor` |
| `users.assign-role` | admin/koordinator | menetapkan & mencabut peran (bila layar admin ada) |

Role yang dirujuk modul-modul lain antara lain `siswa`, `wali`, `guru`, `ahli-mapel`, `psikolog`, `koordinator`, dan `admin` — modul pemilik izinnya yang mendaftarkan permission mereka (mis. `questions.create` oleh guru adalah milik QuestionBank). Modul 01 menyediakan kerangkanya; modul lain mengisinya.

## 6. Berkas konteks Identity milik modul lain (jangan dibangun di modul ini)

Agar folder `Identity/` tidak tertukar saat Modul 02–16 dikerjakan:

| Berkas | Milik modul | Alasan lokasi |
|---|---|---|
| `Domain/Identity/GuardianLink.php`, `Consent.php`, `SchoolMembership.php`, `GrantConsent.php`, `RevokeConsent.php`, `Events/ConsentRevoked.php` | 02 | Relasi wali–anak adalah bagian dari pertanyaan *siapa berhak atas akun/anak mana* (arsitektur §3). |
| `Http/Controllers/Identity/GuardianConsentController.php`, `pages/identity/guardian-consent.tsx`, migration `guardian_links`, `consents`, `school_memberships`, `classrooms` | 02 | Titik masuk & layar persetujuan wali. |
| `Http/Api/Identity/*`, `routes/api/identity.php`, `UserResource.php`, token Sanctum | 16 | Kanal mobile berbagi *use case* yang sama dengan kontrak JSON tersendiri. |

## 7. Urutan implementasi Modul 01

1. **Fondasi starter:** siapkan aplikasi Laravel starter kit React/Inertia dengan autentikasi web dan Vite. Bila melanjutkan situs lama, audit `composer.lock`, `package.json`, versi PHP, dan tabel akun terlebih dahulu (langkah 1 pada §7 dokumen arsitektur).
2. **Spatie:** pasang `spatie/laravel-permission` versi kompatibel; publikasikan konfigurasi & migration (`permission_tables`); pasang trait `HasRoles` pada `UserModel`; daftarkan middleware Spatie sesuai versi Laravel terpasang.
3. **Seeder:** tulis `RolePermissionSeeder` (idempotent, *guard* `web`, kosongkan cache permission), lalu panggil dari `DatabaseSeeder`.
4. **Kelas inti, sesuai urutan lapisan:** `Domain` → `Application` → `Infrastructure` → `Policies`/`Providers` (daftarkan di `bootstrap/providers.php`) → `Http` → `routes/web/identity.php` → `pages/identity/dashboard.tsx` + `types/identity.ts` + `lib/permissions.ts`.
5. **Bukti:** jalankan `DashboardAuthorizationTest` — tamu diarahkan ke login, pengguna tanpa izin menerima 403 pada URL langsung, pengguna berizin melihat dasbor dengan menu sesuai `can`.

## 8. Kriteria selesai (pemetaan ke Modul_Garuda_Cerdas.md)

| Kriteria sumber | Bukti pada modul ini |
|---|---|
| "User, role/permission Spatie, Policy per aksi; web session, guard web" | `UserModel` + Spatie *guard* `web`; `UserPolicy` per aksi objek; sesi dari starter kit. |
| "Masuk, dasbor sesuai izin, menu dari prop can" | Halaman `auth/*` starter; `/dasbor` → `identity/dashboard`; menu layout dari `props.auth.can`. |
| "Uji akses langsung ke URL peran lain menghasilkan 403" | `DashboardAuthorizationTest`: pengguna tanpa permission membuka URL terlarang secara langsung → 403 sebelum controller berjalan. |

## Referensi

- [Arsitektur_Laravel_Garuda_Cerdas.md](../Arsitektur_Laravel_Garuda_Cerdas.md) — §2 struktur folder, §3 pemetaan 9 domain ↔ 16 modul, §4 arah dependensi, §7 pemasangan starter, §8.01 spesifikasi modul ini.
- [Modul_Garuda_Cerdas.md](../Modul_Garuda_Cerdas.md) — baris modul 01 pada tabel peta modul dan urutan pembangunan.
- [Spatie Laravel Permission](https://spatie.be/docs/laravel-permission/).
- [Laravel Starter Kits](https://laravel.com/docs/starter-kits).
