# Arsitektur folder Laravel Garuda Cerdas — Monolit Modern (tanpa DDD)

**Keputusan:** satu aplikasi Laravel, satu router web, satu proses build frontend, dengan React TypeScript sebagai tampilan melalui Inertia. Worker AI, penilaian, dan scheduler menjalankan kode dari aplikasi yang sama. Dokumen ini melengkapi *Modul Garuda Cerdas* dan *Rancangan Teknis Garuda Cerdas*, serta berisi struktur fisik yang selaras dengan sembilan area fitur dan enam belas modul.

> **Prinsip utama: tidak ada Domain-Driven Design (DDD).** Versi sebelumnya mempraktikkan lapisan `Domain` / `Application` / `Infrastructure` (entity murni, repository interface + implementasi, use case, domain event). Setelah dievaluasi terhadap codebase, pola itu **ditolak** karena terlalu berat untuk proyek yang memakai starter kit: tiap fitur harus dipetakan ke tiga lapisan plus folder kosong, membuat kode lebih ribet, lambat dikembangkan, dan tidak sesuai dengan tooling bawaan starter kit. Versi ini tetap mempertahankan **pengelompokan per area fitur** sebagai poros utama, tetapi menempatkannya di folder bawaan Laravel agar ringkas, familiar, dan langsung terpakai.

## 1. Keputusan arsitektur

- **Monolit modern** Laravel + React (TypeScript) + Inertia.js, dibangun dari **starter kit resmi** (`laravel/react-starter-kit`). Satu aplikasi, satu proses, deployed sebagai satu unit. Tidak ada service terpisah.
- **Autentikasi:** Fortify (sesi web, guard `web`) — bawaan starter kit, sudah aktif di `bootstrap/providers.php` melalui `FortifyServiceProvider`. Kanal mobile nanti dapat memakai Sanctum dan memanggil service yang sama (Sanctum belum dipasang saat ini).
- **Otorisasi:** `spatie/laravel-permission:^8.6` untuk role & permission; Policy Laravel untuk pemeriksaan objek.
- **Tanpa lapisan domain.** Tidak ada `Domain/`, `Application/`, atau `Infrastructure/`. Pengelompokan dilakukan **per area fitur** (feature-first) di dalam folder bawaan Laravel: `Models/{Konteks}`, `Http/Controllers/{Konteks}`, `Services/{Konteks}`, `Jobs/{Konteks}`, `Policies/{Konteks}`.
- **Layanan (service class), bukan use case.** Logika bisnis yang kompleks (alur multi-model, transaksi, aturan publikasi) ditaruh di `app/Services/{Konteks}/`. Aksi besar yang dipisah dari controller (seperti starter kit memisah `CreateNewUser`) ditaruh di `app/Actions/{Konteks}/`.
- **Contract interface hanya untuk adapter eksternal.** Interface dipakai bila ada implementasi lain yang perlu ditukar (generator AI, gateway pembayaran, storage); untuk logika internal, langsung service class tanpa interface tambahan.
- **Infrastruktur lintas-fitur** yang benar-benar umum (klien LLM dasar, sink audit, storage, notifikasi, helper) diletakkan di `app/Support/`, bukan di bawah satu konteks. Adapter spesifik bisnis tetap di `Services/{Konteks}` miliknya.
- **Frontend:** React 19 + Inertia.js v3, Vite (vite-plus), Tailwind CSS v4, komponen Radix UI di `resources/js/components/ui/`. Halaman = komponen React di `resources/js/pages/`; data awal lewat props dari controller; navigasi internal memakai `Link`.

**Stack yang berlaku (dari `composer.json` / `package.json`):** Laravel `^13.17`, PHP `^8.3`, Fortify `^1.45`, Inertia.js `^3.0`, React `^19.2`, Tailwind `^4`, Spatie Permission `^8.6`, Wayfinder (helper rute frontend), Pest + Larastan + Pint untuk uji dan pemeriksaan kode.

## 2. Struktur folder

Struktur di bawah terdiri dari dua bagian: **(A) baseline** — apa yang ada di codebase saat ini (starter kit), dan **(B) struktur target** saat sembilan area fitur dan enam belas modul diisi. Folder kosong pada bagian B menunjukkan lokasi pengembangan, bukan sesuatu yang harus dibuat di awal.

### A. Baseline — struktur saat ini dari starter kit

```text
garuda-cerdas/                         monolit Laravel + React/Inertia
├─ app/
│  ├─ Actions/
│  │  └─ Fortify/                     aksi autentikasi (CreateNewUser, ResetUserPassword)
│  ├─ Concerns/                      trait lintas fitur (PasswordValidationRules, ProfileValidationRules)
│  ├─ Http/
│  │  ├─ Controllers/
│  │  │  ├─ Controller.php            kelas abstrak dasar
│  │  │  └─ Settings/                 ProfileController, SecurityController
│  │  ├─ Middleware/
│  │  │  ├─ HandleAppearance.php      tema terang/gelap
│  │  │  └─ HandleInertiaRequests.php membagikan props shared (auth.user, name, sidebarOpen)
│  │  └─ Requests/
│  │     └─ Settings/                 Form Request profil & keamanan
│  ├─ Models/
│  │  └─ User.php                     model akun (Fortify, verifikasi email, 2FA)
│  └─ Providers/
│     ├─ AppServiceProvider.php       default global (password rules, CarbonImmutable)
│     └─ FortifyServiceProvider.php   aksi, view, rate limiting Fortify
├─ routes/
│  ├─ web.php                         welcome, dashboard (auth + verified), require settings
│  ├─ settings.php                    profil, keamanan, appearance (guard auth)
│  └─ console.php                     scheduler & command artisan
├─ resources/
│  ├─ js/
│  │  ├─ app.tsx                      createInertiaApp + pemilihan layout per halaman
│  │  ├─ components/                  komponen UI (app/*) + components/ui/* (Radix)
│  │  ├─ hooks/                       use-appearance, use-flash-toast, use-mobile, ...
│  │  ├─ layouts/                     app-layout, auth-layout, settings/layout
│  │  ├─ lib/                         utils.ts (cn), helper umum
│  │  ├─ pages/                       welcome, dashboard, auth/*, settings/*
│  │  └─ types/                       auth, navigation, ui, index
│  ├─ css/app.css                     Tailwind v4
│  └─ views/                          app.blade.php — root template Inertia
├─ database/
│  ├─ migrations/                     users, cache, jobs, 2FA columns, permission tables (Spatie)
│  ├─ seeders/                        DatabaseSeeder
│  └─ factories/                      UserFactory
├─ tests/
│  ├─ Feature/                        Auth, Dashboard, Settings (Pest + RefreshDatabase)
│  └─ Unit/
├─ config/  public/  storage/  bootstrap/   (bawaan Laravel)
```

### B. Struktur target — pengelompokan per area fitur

```text
garuda-cerdas/
├─ app/
│  ├─ Actions/
│  │  ├─ Fortify/                     bawaan starter (CreateNewUser, ResetUserPassword)
│  │  └─ {Konteks}/                   aksi besar yang dipisah dari controller
│  │      (Commerce/ConfirmPayment, Finance/PayoutTeacher, ...)
│  ├─ Concerns/                      trait lintas fitur (bawaan + tambahan sesuai kebutuhan)
│  ├─ Http/
│  │  ├─ Controllers/
│  │  │  ├─ Controller.php            kelas abstrak dasar
│  │  │  ├─ Settings/                 bawaan starter
│  │  │  └─ {Konteks}/                controller web (Inertia) per fitur
│  │  │     ├─ Identity/    (Session, GuardianConsent)
│  │  │     ├─ Curriculum/  (Blueprint)
│  │  │     ├─ QuestionBank/ (TeacherSummary, QuestionVersion, GenerationBatch, QuestionReview)
│  │  │     ├─ Commerce/    (VoucherRedemption, Catalog, Order)
│  │  │     ├─ Assessment/  (Attempt, Answer, Result)
│  │  │     ├─ Learning/    (PracticeHint, StudentProfile)
│  │  │     ├─ PartnerServices/ (Booking, CenterCheckIn)
│  │  │     ├─ Finance/     (FeeStatement)
│  │  │     └─ Operations/  (OperationsDashboard)
│  │  ├─ Middleware/                  HandleAppearance, HandleInertiaRequests + middleware konteks bila perlu
│  │  ├─ Requests/{Konteks}/          Form Request (validasi & otorisasi awal)
│  │  └─ Resources/{Konteks}/         transformer respons (diisi bila ada API/JSON)
│  ├─ Jobs/{Konteks}/                 queue job (GenerateCandidate, ScoreAttempt, ...)
│  ├─ Models/
│  │  ├─ User.php                     bawaan starter
│  │  └─ {Konteks}/                   model Eloquent per fitur
│  │      (Identity: GuardianLink, Consent; Curriculum: Level, Subject, BlueprintVersion;
│  │       QuestionBank: Question, QuestionVersion; Commerce: Order, Voucher;
│  │       Assessment: Attempt; Learning: PracticeSession; Finance: FeeEntry; ...)
│  ├─ Policies/{Konteks}/             Policy per aksi, dikelompokkan per fitur
│  ├─ Providers/
│  │  ├─ AppServiceProvider.php       binding kontrak adapter (AI, payment) → implementasi
│  │  └─ FortifyServiceProvider.php   bawaan starter
│  ├─ Services/
│  │  ├─ {Konteks}/                   logika bisnis per fitur
│  │  │     ├─ QuestionBank/  (QuestionBankService, GenerationService, ReviewService, ...)
│  │  │     ├─ Assessment/    (AttemptService, ScoringService, ...)
│  │  │     ├─ Commerce/      (VoucherService, OrderService, Payments/ adapter gateway)
│  │  │     ├─ Learning/      (PracticeService, ProfileService, ...)
│  │  │     └─ ...               (Identity, Curriculum, PartnerServices, Finance, Operations)
│  │  └─ Shared/                      service yang dipakai lintas fitur (bila ada)
│  └─ Support/                        infra umum: klien LLM dasar (retry/backoff, pelacakan biaya),
│                                     sink audit, storage, notifikasi, helper
├─ routes/
│  ├─ web.php                         welcome, dashboard, require web/* + settings.php
│  ├─ web/                            satu file per area fitur
│  │  ├─ identity.php  curriculum.php  question-bank.php  commerce.php
│  │  ├─ assessment.php  learning.php  partner-services.php  finance.php  operations.php
│  ├─ settings.php                    bawaan starter
│  ├─ console.php                     scheduler & command artisan
│  └─ api.php                         kanal mobile Sanctum — dipasang bila Modul 16 aktif
├─ resources/
│  ├─ js/
│  │  ├─ app.tsx                      bootstrap Inertia + pemilihan layout per halaman
│  │  ├─ types/                       DTO TypeScript sesuai respons server (satu file per fitur)
│  │  ├─ lib/                         helper inertia/csrf/session, utils
│  │  ├─ routes/                      helper rute dari Wayfinder (disembunyikan saat build)
│  │  ├─ pages/                       target render Inertia (kebab-case per fitur)
│  │  │  ├─ identity/       dashboard.tsx, guardian-consent.tsx
│  │  │  ├─ curriculum/     blueprint-editor.tsx
│  │  │  ├─ question-bank/  teacher-summary.tsx, editor.tsx, generate.tsx, review-queue.tsx
│  │  │  ├─ commerce/       catalog.tsx
│  │  │  ├─ assessment/     start.tsx, player.tsx, results.tsx
│  │  │  ├─ learning/       practice.tsx, profile.tsx
│  │  │  ├─ partner-services/ bookings.tsx, center-session.tsx
│  │  │  ├─ finance/        fee-statements.tsx
│  │  │  └─ operations/     health.tsx
│  │  ├─ features/                    logika lokal per fitur (timer, antrean IndexedDB, reconnect)
│  │  │  ├─ assessment/   timer, sinkronisasi jawaban, penanda ragu
│  │  │  ├─ question-bank/ form generator, review queue
│  │  │  └─ ...
│  │  ├─ components/                  UI lintas fitur + components/ui (Radix)
│  │  └─ layouts/                     app, auth, settings
│  ├─ css/  views/  lang/            (bawaan Laravel)
├─ database/
│  ├─ migrations/                     YYYY_MM_DD_HHMMSS_create_{fitur}_{table}.php
│  ├─ seeders/
│  │  ├─ DatabaseSeeder.php
│  │  └─ {Konteks}/                    QuestionBank/QuestionBankPermissionSeeder, Assessment/..., ...
│  └─ factories/{Konteks}/
├─ tests/
│  ├─ Feature/{Konteks}/              HTTP/Inertia + service (dengan DB terisolasi, RefreshDatabase)
│  └─ Unit/{Konteks}/                 logika service murni (tanpa DB)
├─ config/  public/  storage/  bootstrap/   (bawaan Laravel)
```

**Cara membaca folder.** `Identity … Operations` adalah **batas kepemilikan fitur** (bisnis). Folder `Http`, `Models`, `Services`, `Jobs`, `Policies` adalah **folder bawaan Laravel** yang diisi per fitur. Suatu kelas selalu berada di `<folder Laravel>/<fitur>/`; tidak ada lapisan terpisah. Subfolder `Payments`, `Contracts`, `Shared`, `features`, `types` ditambahkan **bila sudah ada kelas yang membutuhkannya** — bukan diisi di awal. `web.php`, `settings.php`, `app.tsx` mengacu pada *file* bawaan starter kit.

**Aturan nama.** Fitur selalu `PascalCase` di sisi PHP (`QuestionBank`), `kebab-case` di sisi frontend (`question-bank`), dan `snake_case` di migration (`create_question_bank_*`); rute web memakai prefiks fitur (`/bank-soal/...`, `/voucher/...`). Penamaan seragam ini mencegah kekacauan saat deploy ke Linux (kapitalisasi).

## 3. Pemetaan 9 area fitur ↔ 16 modul

| Area fitur (folder) | Modul | Pemilik keputusan | Batas kewenangan |
|---|---|---|---|
| **Identity** | 01–02 · akun, izin Spatie, wali, sekolah, consent | Siapa berhak bertindak atas akun, sekolah, atau anak | Role/permission, Policy kepemilikan & relasi wali |
| **Curriculum** | 03 · jenjang, mapel, indikator, versi blueprint | Format tes & indikator efektif pada versi tertentu | Blueprint terbit dibekukan |
| **QuestionBank** | 04–06 · draf guru/AI, versi soal, kurasi, kalibrasi, publikasi | Kelayakan versi soal hingga publikasi | Dua persetujuan pada versi sama; konflik penulis/penelaah |
| **Commerce** | 07 · produk, harga, voucher, order, hak tes | Kapan pembayaran/voucher menghasilkan hak tes | Tarif tersimpan di order; idempotensi redemption |
| **Assessment** | 08–10 · edisi tes, attempt, sinkronisasi jawaban, skor, laporan | Kapan jawaban diterima, seksi ditutup, hasil dihitung | Satu attempt aktif; snapshot butir; kunci hanya saat rilis |
| **Learning** | 11–12 · latihan adaptif, tutor, profil, rekomendasi | Pemilihan latihan & kelayakan rekomendasi | Tutor menolak attempt aktif; izin khusus & data cukup |
| **PartnerServices** | 13–14 · kelas, konseling, testing center | Kapasitas kelas, izin sesi, kehadiran | Reservasi atomik; catatan konseling terbatas |
| **Finance** | 15 · honor, pencairan, rekonsiliasi | Kapan honor terutang & dibayar | Satu jurnal per kejadian; tarif historis |
| **Operations** | 16 · audit, observabilitas, backup, kanal mobile | Kesehatan sistem & bukti kapasitas | Pemulihan backup teruji; laporan uji beban 10.000 |

Modul 16 meluas ke semua fitur (audit teknis di `app/Support`, audit keputusan akademik di `Services/QuestionBank`). Untuk pilot web, semua kunjungan masuk lewat `routes/web.php` dan `routes/web/*.php`. Jika kelak ada klien mobile native, `routes/api.php` (Sanctum) memanggil service yang sama.

## 4. Menentukan lokasi kelas baru

| Jika pekerjaan Anda… | Taruh di | Contoh |
|---|---|---|
| Membuat/mengubah data via model | `Models/{Fitur}` | `QuestionVersion` menyimpan status & versi butir soal |
| Menegakkan aturan bisnis (data sederhana) | method pada model | `QuestionVersion::isReadyForTrial()` |
| Menegakkan aturan bisnis (melibatkan banyak model/transaksi) | `Services/{Fitur}` | `ReviewService` memeriksa dua keputusan sebelum rilis |
| Menjalankan satu maksud pengguna atau aksi besar | `Services/{Fitur}` atau `Actions/{Fitur}` | `SubmitQuestionVersionService` memuat versi, menjalankan aturan, lalu menyimpan |
| Menjalankan pekerjaan di antrean | `Jobs/{Fitur}` | `GenerateCandidateJob` (AI), `ScoreAttemptJob` (penilaian) |
| Memeriksa format request | `Http/Requests/{Fitur}` | `QuestionVersionRequest` |
| Memeriksa otorisasi objek | `Policies/{Fitur}` | `QuestionPolicy` memeriksa sekolah & penugasan |
| Memilih halaman/mengirim props | `Http/Controllers/{Fitur}` | `TeacherSummaryController` mengirim props layar |
| Menyusun antarmuka adapter eksternal (AI, payment) | `Services/{Fitur}/Contracts` + impl di `Services/{Fitur}` | `QuestionGenerator` interface → `LlmQuestionGenerator` |
| Infra lintas fitur (klien LLM, sink audit, storage) | `app/Support/` | `AiClient` dasar dengan retry/backoff |
| Menyusun layar atau interaksi lokal | `resources/js/pages`, `features`, `components` | `pages` = target Inertia; `features/assessment` = timer & IndexedDB |
| Menghubungkan kontrak ke implementasi | `Providers/AppServiceProvider` | Container memasangkan `QuestionGenerator` ke `LlmQuestionGenerator` |

**Arah dependensi.** `Http/Controllers` hanya memanggil `Services`; `Services` memakai `Models`, `Jobs`, dan `Support`; `Jobs` memakai `Services`. Controller tidak menyentuh model secara langsung untuk alur yang kompleks — lewati service agar aturan bisnis terpusat. Hindari siklus call antar service; jika terjadi, tandai bahwa pemisahan fitur perlu diperiksa. Satu transaksi meliputi perubahan bisnis yang harus berhasil bersama (`DB::transaction` di service); dispatch pekerjaan lanjutan **setelah** commit. Gunakan DTO hanya jika data melewati batas yang memang membutuhkan bentuk eksplisit; untuk halaman ringkasan, proyeksi SQL langsung cukup.

## 5. Contoh alur: ringkasan kiriman guru

Buka **/bank-soal/ringkasan**. Route memakai sesi web, middleware `auth` dan permission `questions.create`. Controller mengambil ID guru dari sesi dan memanggil service.

```php
// routes/web/question-bank.php
Route::get('/bank-soal/ringkasan', [TeacherSummaryController::class, 'index'])
    ->middleware(['auth', 'can:questions.create']);

// app/Http/Controllers/QuestionBank/TeacherSummaryController.php
public function index(TeacherSubmissionService $service): Response
{
    $rows = $service->countTeacherSubmissions(Auth::id()); // Services/QuestionBank
    return Inertia::render('question-bank/teacher-summary', ['rows' => $rows]);
}
```

Nama halaman cocok persis dengan `resources/js/pages/question-bank/teacher-summary.tsx`. Kunjungan pertama memperoleh shell HTML dan props awal, lalu React merender di browser; navigasi internal memakai `Link` (protokol Inertia). Controller tetap memilih komponen dan props, sehingga portal terkirim sebagai SPA melalui `routes/web.php`.

`TeacherSubmissionService` (di `app/Services/QuestionBank/`) memuat data melalui model `QuestionSubmission` (di `app/Models/QuestionBank/`) dengan query agregat langsung ke tabel `question_submissions`. Query mengembalikan tiga baris kecil berisi status, label, dan jumlah; nol ditampilkan untuk status yang belum punya kiriman.

Untuk form, pakai `useForm` di React. POST masuk lewat middleware web dan Form Request (`Http/Requests/QuestionBank/`), lalu controller memanggil service dan redirect ke route halaman. Validasi kembali lewat props `errors`; status tombol mengikuti `processing`. Pagination di halaman sama cukup meminta prop `rows` saja (`only: ['rows']`) dengan closure di server agar query lain tidak berjalan. Pada resolver Vite gunakan *lazy import* per halaman.

**Khusus ruang ujian.** Mengganti nomor serta memilih opsi segera mengubah state di browser. Setiap revisi jawaban masuk antrean lokal (`features/assessment`), lalu dikirim ke route web sesi dengan proteksi CSRF; respons berupa acknowledgement JSON kecil. Laravel memutuskan kepemilikan item, deadline, dan revisi terakhir melalui service `Assessment`. Halaman peserta hanya menerima opsi, stimulus, progres, dan deadline yang boleh dilihatnya — tidak pernah kunci jawaban.

## 6. Contoh penempatan alur AI

1. `Http/Controllers/QuestionBank/GenerationBatchController` menerima form dari `pages/question-bank/generate.tsx`. Batasi permission `ai.generate`, indikator penugasan, dan jumlah slot.
2. `Services/QuestionBank/GenerationService` membuat batch dan slot unik. Job `Jobs/QuestionBank/GenerateCandidateJob` di-dispatch setelah commit.
3. Interface `Services/QuestionBank/Contracts/QuestionGenerator` adalah kontrak; `Services/QuestionBank/LlmQuestionGenerator` mengimplementasikannya. Prompt hanya memakai blueprint, indikator, dan materi yang disetujui (klien LLM dasar di `app/Support/`).
4. Service `Services/QuestionBank/GenerationService` memeriksa opsi, kunci, dan indikator kandidat; model `QuestionVersion` (`Models/QuestionBank`) menyimpan draf privat. Retry satu slot memakai identitas slot semula (tidak menggandakan draf).
5. Guru melihat progres batch lewat halaman Inertia, lalu mengirim versi untuk telaah ahli mapel dan psikolog. Perubahan versi mengharuskan penilaian ulang. Hanya koordinator (via Policy) berwenang memublikasikan butir.

Kelas pada bagian ini adalah peta pengembangan. Contoh source yang dapat digabungkan sekarang berfokus pada ringkasan kiriman guru (bagian 5).

## 7. Menggabungkan dengan starter

Baseline codebase **sudah** berupa starter kit (`laravel/react-starter-kit`) dengan Fortify aktif, Inertia terkonfigurasi, dan Spatie Permission terpasang (migration permission tables sudah ada). Arsip **Starter_Modul_Garuda_Cerdas.zip** adalah *scaffold pembelajaran* dua alur (guru mengirim soal, ahli mapel memberi putusan). Struktur arsip tersebut perlu dipetakan ke skema feature-first di atas, bukan disalin mentah:

| Berkas di arsip (starter) | Lokasi produksi yang selaras fitur |
|---|---|
| `routes/bank-soal.php` | `routes/web/question-bank.php` (diperluas dengan `editor`, `generate`, `review-queue`) |
| `database/migrations/..._create_question_submissions_table.php` | `database/migrations/` dengan nama `create_question_bank_submissions_*` (kelak menjadi `question_versions`) |
| `database/seeders/BankPermissionSeeder.php` | `database/seeders/QuestionBank/QuestionBankPermissionSeeder.php` |
| `app/Http/Controllers/DraftQuestionController.php` | `app/Http/Controllers/QuestionBank/QuestionVersionController.php` |
| `app/Http/Controllers/ReviewQueueController.php` | `app/Http/Controllers/QuestionBank/QuestionReviewController.php` |
| `resources/js/pages/bank/index.tsx` | `resources/js/pages/question-bank/teacher-summary.tsx` |
| `resources/js/pages/bank/review.tsx` | `resources/js/pages/question-bank/review-queue.tsx` |

Langkah pemasangan:

1. Baseline adalah starter kit yang sudah berjalan (`composer setup` → migrate + `npm install` + build). Autentikasi web + verifikasi email sudah diurus Fortify via `FortifyServiceProvider`.
2. Spatie Permission sudah dipasang (`spatie/laravel-permission:^8.6`); tambahkan trait `HasRoles` pada model `User` dan pastikan konfigurasi `'teams' => false` (desain Modul 01 §5.1). Seeder role/permission inti mengikuti panduan *Database Seeding* v8 (Modul 01 §3.8).
3. Di `routes/web.php` tambahkan `require __DIR__.'/web/question-bank.php';` — pola sama seperti `settings.php`. Grup web menangani sesi, CSRF, dan error form. Samakan resolver halaman dengan folder `resources/js/pages` berhuruf kecil (Linux).
4. Jalankan `php artisan migrate`, lalu seeder permission: `php artisan db:seed` menjalankan orkestrasi `DatabaseSeeder` (role/permission inti + seeder tiap fitur), atau satu fitur saja mis. `php artisan db:seed --class=QuestionBankPermissionSeeder`. Lanjutkan `php artisan route:list --path=bank`. Build aset, login sebagai guru, buka `/bank-soal/ringkasan`.
5. Verifikasi dengan dua guru berjumlah kiriman berbeda: masing-masing hanya melihat hitungannya sendiri. Akun tanpa izin → 403; tamu → login. Periksa navigasi via `Link` dan akses langsung setelah refresh.
6. Migrasi controller lama per alur: pindahkan validasi ke Form Request, ekstrak putusan reviewer ke service, lalu pindahkan aturan publikasi & konflik versi ke `Services/QuestionBank` (model `QuestionVersion` untuk status versi). Pertahankan URL, nama permission, data migration, dan nama halaman lama selama migrasi agar tidak mengganggu pengguna.

**Cakupan arsip.** Struktur folder (bagian 2) dan satu contoh alur baca (bagian 5) merupakan tambahan bagi starter. Folder kosong menunjukkan lokasi pengembangan; migration, bootstrap Laravel, dependensi Composer/NPM, dan aset build berasal dari aplikasi induk.

## 8. Spesifikasi implementasi modul 01–16

Acuan nomor, cakupan, dependensi, dan kriteria selesai adalah tabel **Peta modul dan urutan pembangunan** dalam [Modul_Garuda_Cerdas.md](Modul_Garuda_Cerdas.md). Setiap judul mengikuti baris sumber yang sama. Nama controller, URL, tabel, dan skenario uji adalah usulan implementasi untuk tim Laravel, dan telah diselaraskan dengan struktur folder bagian 2.

**Konvensi lokasi.** Logika aplikasi di `app/Services/{Fitur}/`; data di `app/Models/{Fitur}/`; controller web di `app/Http/Controllers/{Fitur}/`; Policy di `app/Policies/{Fitur}/`; halaman React di `resources/js/pages/{fitur}/`. Modul 16 memakai `Operations` untuk controller dan halaman dasbor; pemantauan di `app/Support`. Setiap rute berikut adalah contoh titik masuk utama dan didaftarkan di `routes/web/{fitur}.php`.

### 01. Akun dan otorisasi — Identity

| Bagian | Rancangan |
|---|---|
| Dependensi | Fondasi |
| Model & operasi Laravel | `User` (`app/Models/User.php`, trait `HasRoles`), Policy `UserPolicy`; autentikasi Fortify, guard web |
| Penyimpanan | `users`, `roles`, `permissions`, `model_has_roles` (Spatie) |
| Titik masuk web | `GET /dasbor` → `app/Http/Controllers/Identity/SessionController.php` |
| Layar React/Inertia | `resources/js/pages/identity/dashboard.tsx` |

**Alur.** Pasca autentikasi sesi web, Laravel memuat izin Spatie pengguna aktif. Middleware memeriksa izin aksi; Policy memeriksa objek tujuan. Controller mengirim prop `can` hanya untuk aksi yang tampil. **Kriteria selesai:** akses langsung URL peran lain → 403.

### 02. Wali, sekolah dan roster — Identity

| Bagian | Rancangan |
|---|---|
| Dependensi | 01 |
| Model & operasi Laravel | `GuardianLink`, `Consent`, `SchoolMembership` (`app/Models/Identity/`); `GuardianConsentService` (`app/Services/Identity/`) |
| Penyimpanan | `guardian_links`, `consents`, `school_memberships`, `classrooms` |
| Titik masuk web | `POST /anak/{student}/persetujuan` → `app/Http/Controllers/Identity/GuardianConsentController.php` |
| Layar React/Inertia | `resources/js/pages/identity/guardian-consent.tsx` |

**Alur.** Operator sekolah meninjau hasil impor sebelum menyimpan keanggotaan kelas. Wali terverifikasi memilih tujuan persetujuan; service menyimpan versi pemberitahuan, pemberi, waktu, dan pencabutan. `StartAttemptService` & `ProfileService` membaca izin sesuai tujuan. **Kriteria selesai:** wali hanya melihat anak terverifikasi; pencabutan izin memengaruhi aksi berikutnya.

### 03. Kurikulum dan blueprint — Curriculum

| Bagian | Rancangan |
|---|---|
| Dependensi | 01 |
| Model & operasi Laravel | `Level`, `Subject`, `Indicator`, `BlueprintVersion` & slot (`app/Models/Curriculum/`); `PublishBlueprintService` |
| Penyimpanan | `subjects`, `competencies`, `indicators`, `blueprint_versions`, `blueprint_slots` |
| Titik masuk web | `POST /blueprint/{version}/terbitkan` → `app/Http/Controllers/Curriculum/BlueprintController.php` |
| Layar React/Inertia | `resources/js/pages/curriculum/blueprint-editor.tsx` |

**Alur.** Koordinator menyusun seksi, durasi, kuota indikator, dan bentuk soal. `PublishBlueprintService` memeriksa total slot terhadap target per seksi & menandai kekurangan stok. Edisi ujian menyimpan ID versi terbit. **Kriteria selesai:** versi terbit terkunci; perubahan berlaku untuk edisi baru.

### 04. Bank soal guru — QuestionBank

| Bagian | Rancangan |
|---|---|
| Dependensi | 01, 03 |
| Model & operasi Laravel | `Question` & `QuestionVersion` (`app/Models/QuestionBank/`); `CreateDraftService`, `SubmitVersionService` |
| Penyimpanan | `questions`, `question_versions`, `question_options` |
| Titik masuk web | `POST /soal/{question}/versi` → `app/Http/Controllers/QuestionBank/QuestionVersionController.php` |
| Layar React/Inertia | `resources/js/pages/question-bank/editor.tsx` |

**Alur.** Guru membuat draf (indikator, stimulus, opsi, kunci, pembahasan). `SubmitVersionService` mengunci isi versi. Revisi menghasilkan versi turunan; daftar kiriman menampilkan keputusan terhadap versi terkait. **Kriteria selesai:** kiriman merujuk satu versi & satu indikator; penulis melihat status tiap butir.

### 05. Generator soal AI — QuestionBank

| Bagian | Rancangan |
|---|---|
| Dependensi | 03, 04 |
| Model & operasi Laravel | `GenerationBatch`, `GenerationItem` (`app/Models/QuestionBank/`); `QueueGenerationService`, `ValidateCandidateService`, `ImportCandidateService`; job `GenerateCandidateJob` (`app/Jobs/QuestionBank/`) |
| Penyimpanan | `generation_batches`, `generation_items`; unik `(batch_id, slot_no)` |
| Titik masuk web | `POST /batch-soal` → `app/Http/Controllers/QuestionBank/GenerationBatchController.php` |
| Layar React/Inertia | `resources/js/pages/question-bank/generate.tsx` |

**Alur.** Periksa `ai.generate`, penugasan guru, & kuota sebelum menjadwalkan job setelah commit. Worker meminta kandidat terstruktur via kontrak `QuestionGenerator`, service memeriksa kunci/opsi, lalu menyimpan per slot. Guru meninjau sebelum `ImportCandidateService` menautkannya ke draf. **Kriteria selesai:** retry satu slot gagal tidak menggandakan draf; tidak ada identitas siswa dalam permintaan model.

### 06. Kurasi, kalibrasi dan publikasi — QuestionBank

| Bagian | Rancangan |
|---|---|
| Dependensi | 04; 10 untuk statistik pilot |
| Model & operasi Laravel | `ReviewAssignment`, `QuestionReview`, `CalibrationRun` (`app/Models/QuestionBank/`); `DecideReviewService`, `ReleaseItemService` |
| Penyimpanan | `reviewer_assignments`, `question_reviews`, `calibration_runs`, `item_parameters` |
| Titik masuk web | `POST /versi-soal/{version}/telaah` → `app/Http/Controllers/QuestionBank/QuestionReviewController.php` |
| Layar React/Inertia | `resources/js/pages/question-bank/review-queue.tsx` |

**Alur.** Ahli mapel menilai isi; psikolog menilai bahasa & usia. Service menyimpan peran, keputusan, versi tiap telaah. Koordinator melepas versi siap uji coba via `ReleaseItemService`. Pasca modul 10, ahli meninjau kecukupan sampel untuk penggunaan reguler. **Kriteria selesai:** dua keputusan pada versi sama untuk pilot; soal reguler memerlukan keputusan kalibrasi.

### 07. Paket, voucher dan pembayaran — Commerce

| Bagian | Rancangan |
|---|---|
| Dependensi | 01–03 |
| Model & operasi Laravel | `ExamEdition`, `Price`, `Order`, `Voucher`, `Entitlement` (`app/Models/Commerce/`); `RedeemVoucherService`, `ConfirmPaymentService`; adapter gateway di `app/Services/Commerce/Payments/` |
| Penyimpanan | `products`, `prices`, `orders`, `vouchers`, `redemptions`, `entitlements` |
| Titik masuk web | `POST /voucher/tukar` → `app/Http/Controllers/Commerce/VoucherRedemptionController.php` |
| Layar React/Inertia | `resources/js/pages/commerce/catalog.tsx` |

**Alur.** Katalog menampilkan paket per jenjang. Untuk SMA validasi dua pilihan berbeda. Simpan harga saat pemesanan. `RedeemVoucherService` mengunci kode & kuota; `ConfirmPaymentService` menerbitkan hak akses lewat transaksi idempoten. Commerce mengacu ke ID edisi milik Assessment. **Kriteria selesai:** kode sekali pakai & callback ganda → satu hak tes; tarif tersimpan di order.

### 08. Pembuatan dan pemulihan sesi — Assessment

| Bagian | Rancangan |
|---|---|
| Dependensi | 02, 03, 06, 07 |
| Model & operasi Laravel | `Attempt`, `AttemptSection` (`app/Models/Assessment/`); `StartAttemptService`, `ResumeAttemptService`, `CloseSectionService`; snapshot versi soal, urutan opsi, batas waktu |
| Penyimpanan | `exam_editions`, `attempts`, `attempt_sections`, `attempt_items` |
| Titik masuk web | `POST /edisi/{edition}/mulai` → `app/Http/Controllers/Assessment/AttemptController.php` |
| Layar React/Inertia | `resources/js/pages/assessment/start.tsx` |

**Alur.** `StartAttemptService` memeriksa consent, versi blueprint, hak tes, & ketersediaan soal. Dalam satu transaksi bekukan versi butir, urutan opsi, & deadline, lalu tandai hak terpakai. `ResumeAttemptService` mengembalikan posisi & seksi tersimpan. **Kriteria selesai:** dua klik mulai → satu sesi; stok kurang membatalkan transaksi tanpa menghabiskan akses.

### 09. Pemain ujian dan sinkronisasi — Assessment

| Bagian | Rancangan |
|---|---|
| Dependensi | 08 |
| Model & operasi Laravel | `Answer` (`app/Models/Assessment/`); `SaveAnswerService`, `SubmitAttemptService`; revisi & token perangkat, putusan deadline server |
| Penyimpanan | `answers`, `attempt_items`, `attempt_sections`; kunci unik per item sesi |
| Titik masuk web | `PUT /item-ujian/{item}/jawaban` → `app/Http/Controllers/Assessment/AnswerController.php` |
| Layar React/Inertia | `resources/js/pages/assessment/player.tsx` |

**Alur.** React menyimpan pilihan & revisi ke IndexedDB terikat pengguna & attempt. Route web memeriksa kepemilikan item, token perangkat, revisi, & waktu server via `SaveAnswerService`. Hapus antrean lokal hanya sampai revisi diakui. Submit & penutupan otomatis mengunci seksi yang sama. **Kriteria selesai:** putus/sambung & pengiriman ulang mempertahankan jawaban terbaru yang sah.

### 10. Penilaian dan laporan — Assessment

| Bagian | Rancangan |
|---|---|
| Dependensi | 08–09 |
| Model & operasi Laravel | `ScoreRun`, `CompetencyScore` (`app/Models/Assessment/`); job `ScoreAttemptJob` (`app/Jobs/Assessment/`); `ScoringService`, `ReportPolicy` |
| Penyimpanan | `score_runs`, `competency_scores`, `attempt_items` |
| Titik masuk web | `GET /hasil/{attempt}` → `app/Http/Controllers/Assessment/ResultController.php` |
| Layar React/Inertia | `resources/js/pages/assessment/results.tsx` |

**Alur.** Queue memproses attempt selesai memakai snapshot & versi aturan. `ReportPolicy` membatasi siswa sendiri, wali terkait, atau sekolah sesuai roster. Ringkasan wali & sekolah membaca `score_run` yang sama. **Kriteria selesai:** hasil deterministik dari snapshot; kunci hanya saat rilis; sekolah lain ditolak.

### 11. Latihan adaptif dan tutor — Learning

| Bagian | Rancangan |
|---|---|
| Dependensi | 03, 06, 10 |
| Model & operasi Laravel | `PracticeSession`, `PracticeItem`, `StudyPlan` (`app/Models/Learning/`); `SelectPracticeItemService`, `RequestHintService`, `BuildStudyPlanService` |
| Penyimpanan | `practice_sessions`, `practice_items`, `study_plans` |
| Titik masuk web | `POST /latihan/{practiceItem}/petunjuk` → `app/Http/Controllers/Learning/PracticeHintController.php` |
| Layar React/Inertia | `resources/js/pages/learning/practice.tsx` |

**Alur.** Urutkan kompetensi perlu penguatan dari hasil tersedia, pilih butir reguler sesuai kesulitan. `RequestHintService` memberi petunjuk bertahap setelah memeriksa kepemilikan sesi & konteks latihan. Saat provider lambat, pakai petunjuk tersimpan. **Kriteria selesai:** tutor tidak melayani attempt aktif; petunjuk tersimpan tetap tersedia saat AI gagal.

### 12. Profil dan rekomendasi — Learning

| Bagian | Rancangan |
|---|---|
| Dependensi | 02, 10 |
| Model & operasi Laravel | `InterestResponse`, `RecommendationVersion`, `CompetencyMap` (`app/Models/Learning/`); `BuildProfileService` |
| Penyimpanan | `interest_responses`, `recommendation_versions`, `competency_maps` |
| Titik masuk web | `GET /anak/{student}/profil-belajar` → `app/Http/Controllers/Learning/StudentProfileController.php` |
| Layar React/Inertia | `resources/js/pages/learning/profile.tsx` |

**Alur.** `BuildProfileService` membaca izin khusus, hasil beberapa tes, & pemetaan tervalidasi. SD: kekuatan literasi/numerasi; SMP: arah studi; SMA: 3–5 prodi & alasan. Rekam versi peta & hasil dipakai agar alasan dapat diperiksa. **Kriteria selesai:** algoritme pakai beberapa tes, izin khusus, & pemetaan tervalidasi; data kurang → status tersendiri.

### 13. Kelas dan konseling — PartnerServices

| Bagian | Rancangan |
|---|---|
| Dependensi | 01, 02, 07 |
| Model & operasi Laravel | `ClassSession`, `Enrollment`, `CounselingBooking`, `AttendanceRecord` (`app/Models/PartnerServices/`); `ReserveSeatService`, `RecordAttendanceService` |
| Penyimpanan | `class_sessions`, `enrollments`, `counseling_bookings`, `attendance_records` |
| Titik masuk web | `POST /layanan/{session}/reservasi` → `app/Http/Controllers/PartnerServices/BookingController.php` |
| Layar React/Inertia | `resources/js/pages/partner-services/bookings.tsx` |

**Alur.** `ReserveSeatService` memeriksa hak layanan, bentrok waktu, & kapasitas dalam transaksi. Tutor mencatat kehadiran; psikolog membuka catatan konseling hanya untuk penugasan sendiri. Sesi terlaksana menjadi sumber kejadian honor. **Kriteria selesai:** reservasi serentak mematuhi kapasitas; catatan konseling hanya dibaca petugas berwenang.

### 14. Testing center — PartnerServices

| Bagian | Rancangan |
|---|---|
| Dependensi | 02, 07, 08 |
| Model & operasi Laravel | `CenterSession`, `SeatBooking`, `ProctorAssignment` (`app/Models/PartnerServices/`); `CheckInService` |
| Penyimpanan | `center_sessions`, `seat_bookings`, `proctor_assignments` |
| Titik masuk web | `POST /testing-center/{session}/check-in` → `app/Http/Controllers/PartnerServices/CenterCheckInController.php` |
| Layar React/Inertia | `resources/js/pages/partner-services/center-session.tsx` |

**Alur.** Sekolah menjadwalkan ruang & kapasitas; proktor memeriksa peserta terdaftar lalu mencatat kehadiran. `CheckInService` membedakan simulasi berbayar & dukungan TKA resmi. Simulasi mengacu ke attempt milik Assessment. **Kriteria selesai:** dukungan TKA resmi tercatat terpisah dari pendapatan simulasi berbayar.

### 15. Honor dan rekonsiliasi — Finance

| Bagian | Rancangan |
|---|---|
| Dependensi | 06, 07, 13, 14 |
| Model & operasi Laravel | `FeeEntry`, `Payout` (`app/Models/Finance/`); `AccrueFeeService`, `ReconcileOrderService` |
| Penyimpanan | `fee_entries`, `payouts`, `payout_lines`, `reconciliation_records` |
| Titik masuk web | `GET /keuangan/honor` → `app/Http/Controllers/Finance/FeeStatementController.php` |
| Layar React/Inertia | `resources/js/pages/finance/fee-statements.tsx` |

**Alur.** `AccrueFeeService` menerima kejadian disahkan dari kurasi/layanan. Rekam penerima, tarif saat kejadian, & ID sumber dalam jurnal unik. `ReconcileOrderService` mencocokkan order Commerce terhadap pembayaran; selisih masuk daftar pemeriksaan. **Kriteria selesai:** satu kejadian → satu jurnal; tarif historis dapat dilacak.

### 16. Operasi, audit dan kanal mobile — Operations

| Bagian | Rancangan |
|---|---|
| Dependensi | 01; meluas per modul |
| Model & operasi Laravel | `AuditEvent` (`app/Models/Operations/`); pemantauan queue, backup; API Sanctum berbagi service sama |
| Penyimpanan | `audit_events`, metrik antrean & sinkronisasi, bukti uji pemulihan |
| Titik masuk web | `GET /operasi/kesehatan` → `app/Http/Controllers/Operations/OperationsDashboardController.php` |
| Layar React/Inertia | `resources/js/pages/operations/health.tsx` |

**Alur.** Dasbor staf menampilkan umur job tertua, kegagalan sinkronisasi, & biaya AI. Jadwalkan backup & uji restore dengan data sintetis di `routes/console.php`. Saat kanal mobile dibangun, controller JSON (`routes/api.php` + `Http/Resources/Operations`) dengan Sanctum memanggil service sama seperti controller web; halaman Inertia tetap pakai sesi Laravel. **Kriteria selesai:** pemulihan backup teruji; laporan uji beban 10.000 peserta sebelum klaim kapasitas.

## 9. Urutan integrasi dan bukti kesiapan pilot

| Urutan | Modul yang dihubungkan | Bukti yang diperiksa |
|---|---|---|
| Fondasi sekolah | 01 → 02 → 03, dengan audit minimum dari 16 | Akun uji dua sekolah punya cakupan akses berbeda; izin wali tercatat; blueprint SD/SMP punya versi |
| Produksi soal | 04 → 06; 05 setelah format draf stabil | Satu butir manual & satu kandidat AI melewati telaah di versi masing-masing. Paket uji coba tersedia sebelum data kalibrasi terkumpul |
| Ujian pilot gratis | 07 (voucher) → 08 → 09 → 10 | Siswa menukar voucher, melanjutkan ujian setelah koneksi pulih, & wali berhak melihat hasil sama |
| Umpan balik akademik | 10 → 06; lalu 11 & 12 menurut izin | Statistik pilot masuk kalibrasi. Butir disetujui akademik dapat dipakai reguler; rekomendasi menunggu data & izin cukup |
| Komersial & mitra | Pembayaran pada 07, lalu 13–15; perluasan 16 | Order terbayar → satu hak; sesi terlaksana → satu jurnal honor; pemulihan data terbukti |

**Batas bukti.** Struktur arsip bagian 7 mendemonstrasikan halaman ringkasan guru. Spesifikasi 01–16 di atas menjadi acuan backlog, penempatan kode, dan pengujian fitur saat implementasi. Kode dijaga dengan Pest (`tests/Feature/{Fitur}`), Larastan (`phpstan`), dan Pint (format) — tanpa aturan lapisan DDD yang dipaksakan.

## Catatan untuk dokumen turunan

Dokumen turunan `Modul/*.md` ditulis mengikuti versi lama (skema DDD). Saat dipakai sebagai acuan implementasi, **ikuti skema folder pada dokumen ini**: kelas ditempatkan per fitur di folder bawaan Laravel (`Models`, `Services`, `Http/Controllers`, `Http/Requests`, `Policies`, `Jobs`), bukan di `Domain/`, `Application/`, atau `Infrastructure/`. Pembaruan modul dilakukan bertahap seiring implementasi.

## Referensi

- [Modul pembangunan Garuda Cerdas](Modul_Garuda_Cerdas.md), khususnya tabel modul 01–16 dan urutan rilis.
- [Rancangan teknis Garuda Cerdas](Rancangan_Teknis_Garuda_Cerdas.md), khususnya Lampiran pelacakan keselarasan dengan Proposal.
- Laravel, [Starter Kits](https://laravel.com/docs/starter-kits) — skema React + Inertia yang menjadi baseline.
- Laravel, [Fortify](https://laravel.com/docs/fortify) — autentikasi bawaan starter kit (login, verifikasi email, 2FA).
- Inertia, [How It Works](https://inertiajs.com/how-it-works) — root template, shared props, asset versioning.
- Laravel, [Queues](https://laravel.com/docs/13.x/queues) — worker & job untuk penilaian, AI, dan notifikasi.
- Laravel, [Authorization / Policies](https://laravel.com/docs/13.x/authorization) — pemeriksaan izin objek.
- Spatie, [Laravel Permission v8](https://spatie.be/docs/laravel-permission/v8/introduction) — acuan `^8.6` (rincian seeding pada dokumen turunan Modul 01 §3.8/§5).
