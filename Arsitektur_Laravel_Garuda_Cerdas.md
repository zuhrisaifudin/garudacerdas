# Arsitektur folder Laravel Garuda Cerdas

**Keputusan:** satu aplikasi Laravel, satu router web, satu proses build frontend, dengan React TypeScript sebagai tampilan melalui Inertia. Worker AI, penilaian, dan scheduler menjalankan kode dari aplikasi yang sama. Dokumen ini melengkapi *Modul Garuda Cerdas* dan *Rancangan Teknis Garuda Cerdas*, serta berisi struktur fisik yang selaras dengan sembilan domain bisnis dan enam belas modul.

> **Tujuan perbaikan struktur.** Versi sebelumnya hanya menampilkan satu konteks (`QuestionBank`) dan mencampur pengelompokan berdasarkan bisnis (`Infrastructure/Database/QuestionBank/`) dengan pengelompokan berdasarkan teknologi (`Infrastructure/AI/`, `Payments/`, `Queue/`, `Observability/`). Struktur di bawah menjadikan **domain bisnis sebagai poros utama di setiap lapisan** sehingga setiap modul mudah ditemukan, diuji, dan dipisahkan.

## 1. Keputusan arsitektur

- **Monolit modular** Laravel + React (TypeScript) + Inertia.js. Sesi web untuk portal, Sanctum untuk kanal mobile; keduanya memanggil *use case* yang sama.
- **Tiga lapisan domain** (mengikuti artikel Harry Es Pant: Domain, Application, Infrastructure). Penyesuaian proyek: tetap memakai namespace `App\` bawaan Composer, serta mempertahankan lokasi HTTP, service provider, dan starter kit Inertia agar autentikasi, Spatie, dan React mudah dikenali tim.
- **Poros pengelompokan = domain bisnis.** Sembilan konteks (`Identity`, `Curriculum`, `QuestionBank`, `Commerce`, `Assessment`, `Learning`, `PartnerServices`, `Finance`, `Operations`) muncul dengan nama sama di `Domain/`, `Application/`, `Infrastructure/`, `Http/`, `Policies/`, `Providers/`, `routes/`, `resources/js/`, dan `tests/`.
- **Infrastruktur lintas-cutting** yang benar-benar bersifat umum (antrean, observabilitas, storage, notifikasi, klien AI dasar) diletakkan di `Infrastructure/Shared/`, bukan di bawah satu konteks. Adapter spesifik bisnis (mis. gateway pembayaran, generator soal) tetap di konteksnya masing-masing.

## 2. Struktur folder yang selaras dengan bisnis

```text
garuda-cerdas/                         monolit modular Laravel + React/Inertia
├─ app/
│  ├─ Domain/                          aturan & istilah bisnis murni PHP (tanpa framework)
│  │  ├─ Identity/                     modul 01–02: akun, izin, wali, sekolah, consent
│  │  │  ├─ User.php                   Entity akun (logika murni; Model Eloquent di infra)
│  │  │  ├─ GuardianLink.php
│  │  │  ├─ Consent.php                (tujuan, versi pemberitahuan, pencabutan)
│  │  │  ├─ SchoolMembership.php
│  │  │  ├─ GrantConsent.php           Domain Service / invariant persetujuan
│  │  │  ├─ RevokeConsent.php
│  │  │  ├─ UserRepository.php        interface repository
│  │  │  └─ Events/                    (Registered, ConsentRevoked, ...)
│  │  ├─ Curriculum/                   modul 03: jenjang, mapel, indikator, blueprint
│  │  ├─ QuestionBank/                modul 04–06: draf, versi, kurasi, kalibrasi, rilis
│  │  ├─ Commerce/                     modul 07: produk, harga, voucher, order, hak tes
│  │  ├─ Assessment/                   modul 08–10: edisi, attempt, jawaban, skor, laporan
│  │  ├─ Learning/                     modul 11–12: latihan adaptif, tutor, profil, rekomendasi
│  │  ├─ PartnerServices/              modul 13–14: kelas, konseling, testing center
│  │  ├─ Finance/                      modul 15: honor, pencairan, rekonsiliasi
│  │  └─ Operations/                   modul 16: audit, observabilitas, kanal mobile, backup
│  │
│  ├─ Application/                     use case, query baca, DTO, job per konteks
│  │  ├─ Identity/
│  │  │  ├─ UseCases/  Commands/  Queries/  Jobs/  DTOs/  Contracts/
│  │  ├─ Curriculum/      (pola subfolder sama: UseCases, Queries, Jobs, DTOs, Contracts)
│  │  ├─ QuestionBank/
│  │  │  ├─ UseCases/     CreateDraft, SubmitVersion, QueueGeneration, ImportCandidate,
│  │  │  │                DecideReview, ReleaseItem
│  │  │  ├─ Queries/      CountTeacherSubmissions, ListReviewQueue
│  │  │  ├─ Jobs/         GenerateCandidate, ScoreAttempt
│  │  │  ├─ DTOs/         QuestionDraftData, CandidateResult
│  │  │  └─ Contracts/    QuestionGenerator, CalibrationEngine
│  │  ├─ Commerce/        (RedeemVoucher, ConfirmPayment, ...)
│  │  ├─ Assessment/      (StartAttempt, ResumeAttempt, SaveAnswer, SubmitAttempt, ScoreAttempt)
│  │  ├─ Learning/        (SelectPracticeItem, RequestHint, BuildStudyPlan, BuildProfile)
│  │  ├─ PartnerServices/ (ReserveSeat, RecordAttendance, CheckIn)
│  │  ├─ Finance/         (AccrueFee, ReconcileOrder)
│  │  └─ Operations/      (RunBackup, PublishHealthMetrics)
│  │
│  ├─ Infrastructure/                 implementasi memakai framework / layanan luar
│  │  ├─ Identity/
│  │  │  ├─ Database/     (model Eloquent, implementasi UserRepository, migration)
│  │  │  └─ Auth/         (binding Spatie HasRoles, Sanctum)
│  │  ├─ Curriculum/
│  │  │  └─ Database/
│  │  ├─ QuestionBank/
│  │  │  ├─ Database/     (QuestionModel, QuestionVersionRepository impl, seeder)
│  │  │  ├─ AI/           (adapter QuestionGenerator → provider LLM terpilih)
│  │  │  └─ Calibration/  (adapter IRT / statistik butir)
│  │  ├─ Commerce/
│  │  │  ├─ Database/
│  │  │  └─ Payments/     (adapter PaymentGateway: Midtrans / Xendit)
│  │  ├─ Assessment/
│  │  │  ├─ Database/
│  │  │  └─ Scoring/      (aturan skor per jenjang)
│  │  ├─ Learning/
│  │  │  ├─ Database/
│  │  │  └─ AI/           (adapter Tutor / hint)
│  │  ├─ PartnerServices/
│  │  │  └─ Database/
│  │  ├─ Finance/
│  │  │  ├─ Database/
│  │  │  └─ Reconciliation/
│  │  ├─ Operations/
│  │  │  └─ Database/
│  │  └─ Shared/                      cross-cutting, dipakai banyak konteks
│  │     ├─ Queue/         (koneksi & prioritas antrean: penilaian > AI > laporan > notif)
│  │     ├─ Observability/ (metrik, audit sink, structured log)
│  │     ├─ Storage/       (object storage privat, tautan berbatas waktu)
│  │     ├─ Notifications/ (email / WA / push)
│  │     └─ AI/            (klien LLM dasar, retry/backoff, pelacakan biaya & token)
│  │
│  ├─ Http/
│  │  ├─ Controllers/                  controller web (Inertia) per konteks
│  │  │  ├─ Auth/        (login, session — bawaan starter kit)
│  │  │  ├─ Identity/     (Session, GuardianConsent, ...)
│  │  │  ├─ Curriculum/   (Blueprint)
│  │  │  ├─ QuestionBank/ (TeacherSummary, QuestionVersion, GenerationBatch, QuestionReview)
│  │  │  ├─ Commerce/     (VoucherRedemption, Catalog, Order)
│  │  │  ├─ Assessment/   (Attempt, Answer, Result)
│  │  │  ├─ Learning/     (PracticeHint, StudentProfile)
│  │  │  ├─ PartnerServices/ (Booking, CenterCheckIn)
│  │  │  ├─ Finance/      (FeeStatement)
│  │  │  └─ Operations/   (OperationsDashboard)
│  │  ├─ Api/                        controller JSON (Sanctum) untuk mobile
│  │  │  ├─ Identity/  Assessment/  QuestionBank/  Commerce/  Learning/  Operations/
│  │  ├─ Requests/                   Form Request per konteks (validasi & otorisasi awal)
│  │  │  ├─ Identity/  QuestionBank/  Commerce/  Assessment/  Learning/  ...
│  │  ├─ Resources/                  API Resource / transformer respons per konteks
│  │  └─ Middleware/
│  │
│  ├─ Policies/                       Policy per aksi, dikelompokkan per konteks
│  │  ├─ Identity/  Curriculum/  QuestionBank/  Commerce/
│  │  ├─ Assessment/  Learning/  PartnerServices/  Finance/  Operations/
│  ├─ Providers/                     binding interface → implementasi per konteks
│  │  ├─ AppServiceProvider.php
│  │  ├─ IdentityServiceProvider.php
│  │  ├─ CurriculumServiceProvider.php
│  │  ├─ QuestionBankServiceProvider.php
│  │  ├─ CommerceServiceProvider.php
│  │  ├─ AssessmentServiceProvider.php
│  │  ├─ LearningServiceProvider.php
│  │  ├─ PartnerServicesServiceProvider.php
│  │  ├─ FinanceServiceProvider.php
│  │  └─ OperationsServiceProvider.php
│  └─ Models/  Exceptions/  (bawaan Laravel; Model di sini hanya pointer tipis ke infra)
│
├─ routes/
│  ├─ web.php                bootstrap: auth + require web/* (guard web)
│  ├─ web/                   satu file per konteks bisnis
│  │  ├─ identity.php  curriculum.php  question-bank.php  commerce.php
│  │  ├─ assessment.php  learning.php  partner-services.php  finance.php  operations.php
│  ├─ api.php                guard Sanctum + require api/* (kontrak JSON mobile)
│  ├─ api/                   identity.php  assessment.php  question-bank.php  ...
│  └─ console.php            scheduler & queue worker registration
│
├─ resources/
│  ├─ js/
│  │  ├─ app.tsx             bootstrap Inertia pada starter kit
│  │  ├─ types/              DTO TypeScript sesuai respons server (satu file per konteks)
│  │  ├─ lib/                helper inertia/axios, csrf, session, permission prop
│  │  ├─ pages/              target render Inertia (kebab-case per konteks)
│  │  │  ├─ identity/        dashboard.tsx, guardian-consent.tsx
│  │  │  ├─ curriculum/      blueprint-editor.tsx
│  │  │  ├─ question-bank/   teacher-summary.tsx, editor.tsx, generate.tsx, review-queue.tsx
│  │  │  ├─ commerce/        catalog.tsx
│  │  │  ├─ assessment/      start.tsx, player.tsx, results.tsx
│  │  │  ├─ learning/        practice.tsx, profile.tsx
│  │  │  ├─ partner-services/ bookings.tsx, center-session.tsx
│  │  │  ├─ finance/         fee-statements.tsx
│  │  │  └─ operations/      health.tsx
│  │  ├─ features/           logika lokal per fitur (state, timer, IndexedDB)
│  │  │  ├─ assessment/      timer, antrean jawaban IndexedDB, reconnect, penanda ragu
│  │  │  ├─ question-bank/   form generator, review queue
│  │  │  ├─ learning/        practice player, hints bertahap
│  │  │  └─ ...
│  │  ├─ components/         UI lintas fitur (tombol, tabel, modal, badge)
│  │  └─ layouts/            app, guest, dashboard (menu dari prop can)
│  ├─ views/  lang/  (bawaan Laravel)
│
├─ database/
│  ├─ migrations/            YYYY_MM_DD_HHMMSS_create_{context}_{table}.php
│  ├─ seeders/
│  │  ├─ DatabaseSeeder.php
│  │  ├─ Identity/  QuestionBank/  Curriculum/  Commerce/  Assessment/  ...
│  └─ factories/
│
├─ tests/
│  ├─ Unit/Domain/{Context}/        aturan bisnis murni (tanpa DB)
│  ├─ Feature/{Context}/            HTTP/Inertia + use case (dengan DB terisolasi)
│  ├─ Integration/                  alur lintas modul (voucher→attempt→skor, kurasi→fee)
│  └─ Arch/                         uji batas lapisan & namespace (PHPArch / deptrac)
│
├─ config/  public/  storage/  bootstrap/  (bawaan Laravel)
```

**Cara membaca folder.** `Identity … Operations` adalah **batas kepemilikan fitur** (bisnis). `Domain / Application / Infrastructure / Http` adalah **batas lapisan** (dependensi). Keduanya dipakai bersama-sama: suatu kelas selalu berada di `<lapisan>/<konteks>/`. Subfolder `UseCases`, `Queries`, `Jobs`, `DTOs`, `Contracts`, `Database`, `AI`, `Payments`, `Scoring`, `Auth` ditambahkan bila sudah ada kelas yang membutuhkannya — bukan diisi di awal. Entri `web.php` dan `app.tsx` mengacu pada *file* bawaan proyek induk.

**Aturan nama.** Konteks selalu `PascalCase` di sisi PHP (`QuestionBank`), `kebab-case` di sisi frontend (`question-bank`), dan `snake_case` di migration (`create_question_bank_*`); rute web memakai prefiks konteks (`/bank-soal/...`, `/voucher/...`). Penamaan seragam ini mencegah kekacauan saat deploy ke Linux (kapitalisasi).

## 3. Pemetaan 9 domain bisnis ↔ 16 modul

| Konteks (folder) | Modul | Pemilik keputusan | Batas kewenangan |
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

Modul 16 meluas ke semua konteks (audit teknis di `Infrastructure/Shared/Observability`, audit keputusan akademik di `QuestionBank`). Untuk pilot web, semua kunjungan masuk lewat `routes/web.php`. Jika kelak ada klien mobile native, `routes/api/*` (Sanctum) memanggil *use case* yang sama.

## 4. Menentukan lokasi kelas baru

| Jika pekerjaan Anda… | Taruh di | Contoh |
|---|---|---|
| Menegakkan aturan yang berlaku dari web, worker, atau CLI | `Domain/{Konteks}` | `QuestionVersion` memerlukan dua keputusan sah pada versi sama sebelum siap uji coba |
| Menjalankan satu maksud pengguna atau job | `Application/{Konteks}/UseCases` (atau `Jobs`) | `SubmitQuestionVersion` memuat versi, menjalankan aturan domain, lalu menyimpan |
| Mendefinisikan kebutuhan akses data (tulis) | `Domain/{Konteks}` interface `…Repository` | `QuestionVersionRepository` untuk perubahan status/versi |
| Mendefinisikan proyeksi baca | `Application/{Konteks}/Queries` | `CountTeacherSubmissions` untuk ringkasan guru |
| Menulis SQL, Eloquent, kunci transaksi, memanggil provider | `Infrastructure/{Konteks}/Database` atau `…/AI`, `…/Payments` | Implementasi repository mengunci versi saat merekam putusan |
| Memeriksa format request, otorisasi objek, memilih halaman | `Http/Requests`, `Policies`, `Http/Controllers` | Policy memeriksa sekolah & penugasan; controller mengirim props layar |
| Menyusun layar atau interaksi lokal | `resources/js/pages`, `features`, `components` | `pages` = target Inertia; `features/assessment` = timer & antrean IndexedDB |
| Menghubungkan kontrak ke implementasi | `Providers/{Konteks}ServiceProvider` | Container memasangkan `QuestionGenerator` ke adapter AI |

**Arah dependensi.** `Domain` berisi PHP murni (tanpa `use Illuminate\…`). `Application` mengenal aturan domain dan kontrak yang diperlukan *use case*. Adapter HTTP (`Http/Controllers`) dan queue (`Application/…/Jobs`) memanggil `Application`; adapter database/AI (`Infrastructure/{Konteks}/…`) memenuhi kontraknya. `Providers/{Konteks}ServiceProvider` mengetahui kedua sisi untuk menghubungkannya. `Infrastructure/Shared/*` boleh dipakai oleh semua konteks, tetapi tidak sebaliknya. Satu transaksi meliputi perubahan bisnis yang harus berhasil bersama; dispatch pekerjaan lanjutan **setelah** commit. Gunakan DTO jika data melewati batas lapisan, dan gunakan proyeksi SQL langsung untuk halaman ringkasan.

## 5. Contoh lintas lapisan: ringkasan kiriman guru

Buka **/bank-soal/ringkasan**. Route memakai sesi web, middleware `auth` dan permission `questions.create`. Controller mengambil ID guru dari sesi dan memanggil *use case* baca.

```php
// routes/web/question-bank.php
Route::get('/bank-soal/ringkasan', [TeacherSummaryController::class, 'index'])
    ->middleware(['auth', 'can:questions.create']);

// app/Http/Controllers/QuestionBank/TeacherSummaryController.php
public function index(CountTeacherSubmissions $query): Response
{
    $rows = $query->forUser(Auth::id());          // Application/QuestionBank/Queries
    return Inertia::render('question-bank/teacher-summary', ['rows' => $rows]);
}
```

Nama halaman cocok persis dengan `resources/js/pages/question-bank/teacher-summary.tsx`. Kunjungan pertama memperoleh shell HTML dan props awal, lalu React merender di browser; navigasi internal memakai `Link` (protokol Inertia). Controller tetap memilih komponen dan props, sehingga portal terkirim sebagai SPA melalui `routes/web.php`.

`CountTeacherSubmissions` (di `Application/QuestionBank/Queries`) mendefinisikan kebutuhan data; implementasinya `SqlCountTeacherSubmissions` (di `Infrastructure/QuestionBank/Database`) menulis SQL ke tabel `question_submissions`. Query mengembalikan tiga baris kecil berisi status, label, dan jumlah; nol ditampilkan untuk status yang belum punya kiriman.

Untuk form, pakai `useForm` di React. POST masuk lewat middleware web dan Form Request (`Http/Requests/QuestionBank/`), lalu controller memanggil *use case* dan redirect ke route halaman. Validasi kembali lewat props `errors`; status tombol mengikuti `processing`. Pagination di halaman sama cukup meminta prop `rows` saja (`only: ['rows']`) dengan closure di server agar query lain tidak berjalan. Pada resolver Vite gunakan *lazy import* per halaman.

**Khusus ruang ujian.** Mengganti nomor serta memilih opsi segera mengubah state di browser. Setiap revisi jawaban masuk antrean lokal (`features/assessment`), lalu dikirim ke route web sesi dengan proteksi CSRF; respons berupa acknowledgement JSON kecil. Laravel memutuskan kepemilikan item, deadline, dan revisi terakhir. Halaman peserta hanya menerima opsi, stimulus, progres, dan deadline yang boleh dilihatnya — tidak pernah kunci jawaban.

## 6. Contoh penempatan alur AI

1. `Http/Controllers/QuestionBank/GenerationBatchController` menerima form dari `pages/question-bank/generate.tsx`. Batasi permission `ai.generate`, indikator penugasan, dan jumlah slot.
2. `Application/QuestionBank/UseCases/QueueGeneration` membuat batch dan slot unik. Job `Application/QuestionBank/Jobs/GenerateCandidate` berjalan setelah commit.
3. `Application/QuestionBank/Contracts/QuestionGenerator` adalah kontrak; `Infrastructure/QuestionBank/AI/ProviderQuestionGenerator` mengimplementasikannya. Prompt hanya memakai blueprint, indikator, dan materi yang disetujui (klien LLM dasar di `Infrastructure/Shared/AI`).
4. `Domain/QuestionBank` memeriksa opsi, kunci, dan indikator kandidat; `Application` menyimpan draf privat via `Infrastructure/QuestionBank/Database`. Retry satu slot memakai identitas slot semula (tidak menggandakan draf).
5. Guru melihat progres batch lewat halaman Inertia, lalu mengirim versi untuk telaah ahli mapel dan psikolog. Perubahan versi mengharuskan penilaian ulang. Hanya koordinator (via `QuestionBankServiceProvider` & Policy) berwenang memublikasikan butir.

Kelas pada bagian ini adalah peta pengembangan. Contoh source yang dapat digabungkan sekarang berfokus pada ringkasan kiriman guru (bagian 5).

## 7. Menggabungkan dengan starter sebelumnya

Arsip **Starter_Modul_Garuda_Cerdas.zip** adalah *scaffold pembelajaran* dua alur (guru mengirim soal, ahli mapel memberi putusan). Struktur arsip tersebut belum mengikuti sembilan konteks di atas, sehingga perlu dipetakan, bukan disalin mentah:

| Berkas di arsip (starter) | Lokasi produksi yang selaras bisnis |
|---|---|
| `routes/bank-soal.php` | `routes/web/question-bank.php` (diperluas dengan `editor`, `generate`, `review-queue`) |
| `database/migrations/..._create_question_submissions_table.php` | `database/migrations/` dengan nama `create_question_bank_submissions_*` (kelak menjadi `question_versions`) |
| `database/seeders/BankPermissionSeeder.php` | `database/seeders/QuestionBank/QuestionBankPermissionSeeder.php` |
| `app/Http/Controllers/DraftQuestionController.php` | `app/Http/Controllers/QuestionBank/QuestionVersionController.php` |
| `app/Http/Controllers/ReviewQueueController.php` | `app/Http/Controllers/QuestionBank/QuestionReviewController.php` |
| `resources/js/pages/bank/index.tsx` | `resources/js/pages/question-bank/teacher-summary.tsx` |
| `resources/js/pages/bank/review.tsx` | `resources/js/pages/question-bank/review-queue.tsx` |

Langkah pemasangan:

1. Siapkan aplikasi Laravel dengan starter kit React/Inertia, autentikasi web, dan Vite. Jika melanjutkan situs lama (garudacerdas.id), audit `composer.lock`, `package.json`, versi PHP, resolver halaman, dan tabel akun sebelum menyalin.
2. Pasang `spatie/laravel-permission:^8.0`; publikasikan konfigurasi dan migration-nya, pastikan teams nonaktif (`'teams' => false`, desain Modul 01 §5.1), lalu tambahkan trait `HasRoles` pada model `User`. Daftarkan `App\Providers\QuestionBankServiceProvider::class` (dan provider konteks lain) ke `bootstrap/providers.php`.
3. Di `routes/web.php` tambahkan `require __DIR__.'/web/question-bank.php';` agar grup web menangani sesi, CSRF, dan error form. Samakan resolver halaman dengan folder `resources/js/pages` berhuruf kecil (Linux).
4. Jalankan `php artisan migrate`, lalu seeder permission: `php artisan db:seed` menjalankan orkestrasi `DatabaseSeeder` (role/permission inti Modul 01 §3.8 dan seeder tiap konteks), atau satu konteks saja mis. `php artisan db:seed --class=QuestionBankPermissionSeeder`. Lanjutkan `php artisan route:list --path=bank`. Build aset dengan skrip proyek, login sebagai guru, buka `/bank-soal/ringkasan`.
5. Verifikasi dengan dua guru berjumlah kiriman berbeda: masing-masing hanya melihat hitungannya sendiri. Akun tanpa izin → 403; tamu → login. Periksa navigasi via `Link` dan akses langsung setelah refresh.
6. Migrasikan controller lama per alur: pindahkan validasi ke Form Request, ekstrak putusan reviewer ke *use case*, lalu pindahkan aturan publikasi & konflik versi ke objek domain saat kurasi dua pihak dibangun. Pertahankan URL, nama permission, data migration, dan nama halaman lama selama migrasi agar tidak mengganggu pengguna.

**Cakupan arsip.** Struktur folder (bagian 2) dan satu contoh baca lintas lapisan (bagian 5) merupakan tambahan bagi starter. Folder kosong menunjukkan lokasi pengembangan; migration, bootstrap Laravel, dependensi Composer/NPM, dan aset build berasal dari aplikasi induk.

## 8. Spesifikasi implementasi modul 01–16

Acuan nomor, cakupan, dependensi, dan kriteria selesai adalah tabel **Peta modul dan urutan pembangunan** dalam [Modul_Garuda_Cerdas.md](Modul_Garuda_Cerdas.md). Setiap judul mengikuti baris sumber yang sama. Nama controller, URL, tabel, dan skenario uji adalah usulan implementasi untuk tim Laravel, dan telah diselaraskan dengan struktur folder bagian 2.

**Konvensi lokasi.** Operasi aplikasi di `app/Application/{Konteks}/UseCases/`; aturan bisnis di `app/Domain/{Konteks}/`; penyimpanan di `app/Infrastructure/{Konteks}/Database/`. Controller web di `app/Http/Controllers/{Konteks}/`; Policy di `app/Policies/{Konteks}/`; halaman React di `resources/js/pages/{konteks}/`. Modul 16 memakai `Operations` untuk adapter HTTP dan halaman dasbor; pemantauan di `Infrastructure/Shared/Observability`. Setiap rute berikut adalah contoh titik masuk utama dan didaftarkan di `routes/web/{konteks}.php`.

### 01. Akun dan otorisasi — Identity

| Bagian | Rancangan |
|---|---|
| Dependensi | Fondasi |
| Data & operasi Laravel | `User`, role/permission Spatie, Policy per aksi; web session, guard web |
| Penyimpanan | `users`, `roles`, `permissions`, `model_has_roles` (Spatie) |
| Titik masuk web | `GET /dasbor` → `app/Http/Controllers/Identity/SessionController.php` |
| Layar React/Inertia | `resources/js/pages/identity/dashboard.tsx` |

**Alur.** Pasca autentikasi sesi web, Laravel memuat izin Spatie pengguna aktif. Middleware memeriksa izin aksi; Policy memeriksa objek tujuan. Controller mengirim prop `can` hanya untuk aksi yang tampil. **Kriteria selesai:** akses langsung URL peran lain → 403.

### 02. Wali, sekolah dan roster — Identity

| Bagian | Rancangan |
|---|---|
| Dependensi | 01 |
| Data & operasi Laravel | `GuardianLink`, `Consent`, `SchoolMembership`; `GrantConsent`, `RevokeConsent` |
| Penyimpanan | `guardian_links`, `consents`, `school_memberships`, `classrooms` |
| Titik masuk web | `POST /anak/{student}/persetujuan` → `app/Http/Controllers/Identity/GuardianConsentController.php` |
| Layar React/Inertia | `resources/js/pages/identity/guardian-consent.tsx` |

**Alur.** Operator sekolah meninjau hasil impor sebelum menyimpan keanggotaan kelas. Wali terverifikasi memilih tujuan persetujuan; simpan versi pemberitahuan, pemberi, waktu, dan pencabutan. `StartAttempt` & `BuildProfile` membaca izin sesuai tujuan. **Kriteria selesai:** wali hanya melihat anak terverifikasi; pencabutan izin memengaruhi aksi berikutnya.

### 03. Kurikulum dan blueprint — Curriculum

| Bagian | Rancangan |
|---|---|
| Dependensi | 01 |
| Data & operasi Laravel | `Level`, `Subject`, `Indicator`, `BlueprintVersion` & slot; `PublishBlueprint` |
| Penyimpanan | `subjects`, `competencies`, `indicators`, `blueprint_versions`, `blueprint_slots` |
| Titik masuk web | `POST /blueprint/{version}/terbitkan` → `app/Http/Controllers/Curriculum/BlueprintController.php` |
| Layar React/Inertia | `resources/js/pages/curriculum/blueprint-editor.tsx` |

**Alur.** Koordinator menyusun seksi, durasi, kuota indikator, dan bentuk soal. `PublishBlueprint` memeriksa total slot terhadap target per seksi & menandai kekurangan stok. Edisi ujian menyimpan ID versi terbit. **Kriteria selesai:** versi terbit terkunci; perubahan berlaku untuk edisi baru.

### 04. Bank soal guru — QuestionBank

| Bagian | Rancangan |
|---|---|
| Dependensi | 01, 03 |
| Data & operasi Laravel | `Question` & `QuestionVersion`; `CreateDraft`, `SubmitVersion`; asal manual/AI |
| Penyimpanan | `questions`, `question_versions`, `question_options` |
| Titik masuk web | `POST /soal/{question}/versi` → `app/Http/Controllers/QuestionBank/QuestionVersionController.php` |
| Layar React/Inertia | `resources/js/pages/question-bank/editor.tsx` |

**Alur.** Guru membuat draf (indikator, stimulus, opsi, kunci, pembahasan). `SubmitVersion` mengunci isi versi. Revisi menghasilkan versi turunan; daftar kiriman menampilkan keputusan terhadap versi terkait. **Kriteria selesai:** kiriman merujuk satu versi & satu indikator; penulis melihat status tiap butir.

### 05. Generator soal AI — QuestionBank

| Bagian | Rancangan |
|---|---|
| Dependensi | 03, 04 |
| Data & operasi Laravel | `GenerationBatch`, `GenerationItem`; `QueueGeneration`, `ValidateCandidate`, `ImportCandidate` |
| Penyimpanan | `generation_batches`, `generation_items`; unik `(batch_id, slot_no)` |
| Titik masuk web | `POST /batch-soal` → `app/Http/Controllers/QuestionBank/GenerationBatchController.php` |
| Layar React/Inertia | `resources/js/pages/question-bank/generate.tsx` |

**Alur.** Periksa `ai.generate`, penugasan guru, & kuota sebelum menjadwalkan job setelah commit. Worker meminta kandidat terstruktur via kontrak `QuestionGenerator`, memeriksa kunci/opsi, lalu menyimpan per slot. Guru meninjau sebelum `ImportCandidate` menautkannya ke draf. **Kriteria selesai:** retry satu slot gagal tidak menggandakan draf; tidak ada identitas siswa dalam permintaan model.

### 06. Kurasi, kalibrasi dan publikasi — QuestionBank

| Bagian | Rancangan |
|---|---|
| Dependensi | 04; 10 untuk statistik pilot |
| Data & operasi Laravel | `ReviewAssignment`, `QuestionReview`, `CalibrationRun`; `DecideReview`, `ReleaseItem` |
| Penyimpanan | `reviewer_assignments`, `question_reviews`, `calibration_runs`, `item_parameters` |
| Titik masuk web | `POST /versi-soal/{version}/telaah` → `app/Http/Controllers/QuestionBank/QuestionReviewController.php` |
| Layar React/Inertia | `resources/js/pages/question-bank/review-queue.tsx` |

**Alur.** Ahli mapel menilai isi; psikolog menilai bahasa & usia. Simpan peran, keputusan, versi tiap telaah. Koordinator melepas versi siap uji coba. Pasca modul 10, ahli meninjau kecukupan sampel untuk penggunaan reguler. **Kriteria selesai:** dua keputusan pada versi sama untuk pilot; soal reguler memerlukan keputusan kalibrasi.

### 07. Paket, voucher dan pembayaran — Commerce

| Bagian | Rancangan |
|---|---|
| Dependensi | 01–03 |
| Data & operasi Laravel | `ExamEdition`, `Price`, `Order`, `Voucher`, `Entitlement`; `RedeemVoucher`, `ConfirmPayment` |
| Penyimpanan | `products`, `prices`, `orders`, `vouchers`, `redemptions`, `entitlements` |
| Titik masuk web | `POST /voucher/tukar` → `app/Http/Controllers/Commerce/VoucherRedemptionController.php` |
| Layar React/Inertia | `resources/js/pages/commerce/catalog.tsx` |

**Alur.** Katalog menampilkan paket per jenjang. Untuk SMA validasi dua pilihan berbeda. Simpan harga saat pemesanan. Penukaran mengunci kode & kuota; pembayaran terkonfirmasi menerbitkan hak akses lewat transaksi idempoten. Commerce mengacu ke ID edisi milik Assessment. **Kriteria selesai:** kode sekali pakai & callback ganda → satu hak tes; tarif tersimpan di order.

### 08. Pembuatan dan pemulihan sesi — Assessment

| Bagian | Rancangan |
|---|---|
| Dependensi | 02, 03, 06, 07 |
| Data & operasi Laravel | `StartAttempt`, `ResumeAttempt`, `CloseSection`; snapshot versi soal, urutan opsi, batas waktu |
| Penyimpanan | `exam_editions`, `attempts`, `attempt_sections`, `attempt_items` |
| Titik masuk web | `POST /edisi/{edition}/mulai` → `app/Http/Controllers/Assessment/AttemptController.php` |
| Layar React/Inertia | `resources/js/pages/assessment/start.tsx` |

**Alur.** `StartAttempt` memeriksa consent, versi blueprint, hak tes, & ketersediaan soal. Dalam satu transaksi bekukan versi butir, urutan opsi, & deadline, lalu tandai hak terpakai. `ResumeAttempt` mengembalikan posisi & seksi tersimpan. **Kriteria selesai:** dua klik mulai → satu sesi; stok kurang membatalkan transaksi tanpa menghabiskan akses.

### 09. Pemain ujian dan sinkronisasi — Assessment

| Bagian | Rancangan |
|---|---|
| Dependensi | 08 |
| Data & operasi Laravel | `SaveAnswer`, `SubmitAttempt`; revisi & token perangkat, putusan deadline server |
| Penyimpanan | `answers`, `attempt_items`, `attempt_sections`; kunci unik per item sesi |
| Titik masuk web | `PUT /item-ujian/{item}/jawaban` → `app/Http/Controllers/Assessment/AnswerController.php` |
| Layar React/Inertia | `resources/js/pages/assessment/player.tsx` |

**Alur.** React menyimpan pilihan & revisi ke IndexedDB terikat pengguna & attempt. Route web memeriksa kepemilikan item, token perangkat, revisi, & waktu server. Hapus antrean lokal hanya sampai revisi diakui. Submit & penutupan otomatis mengunci seksi yang sama. **Kriteria selesai:** putus/sambung & pengiriman ulang mempertahankan jawaban terbaru yang sah.

### 10. Penilaian dan laporan — Assessment

| Bagian | Rancangan |
|---|---|
| Dependensi | 08–09 |
| Data & operasi Laravel | `ScoreAttempt` dalam queue, `CompetencyScore`, `ReportPolicy` |
| Penyimpanan | `score_runs`, `competency_scores`, `attempt_items` |
| Titik masuk web | `GET /hasil/{attempt}` → `app/Http/Controllers/Assessment/ResultController.php` |
| Layar React/Inertia | `resources/js/pages/assessment/results.tsx` |

**Alur.** Queue memproses attempt selesai memakai snapshot & versi aturan. `ReportPolicy` membatasi siswa sendiri, wali terkait, atau sekolah sesuai roster. Ringkasan wali & sekolah membaca `score_run` yang sama. **Kriteria selesai:** hasil deterministik dari snapshot; kunci hanya saat rilis; sekolah lain ditolak.

### 11. Latihan adaptif dan tutor — Learning

| Bagian | Rancangan |
|---|---|
| Dependensi | 03, 06, 10 |
| Data & operasi Laravel | `SelectPracticeItem`, `RequestHint`, `BuildStudyPlan` |
| Penyimpanan | `practice_sessions`, `practice_items`, `study_plans` |
| Titik masuk web | `POST /latihan/{practiceItem}/petunjuk` → `app/Http/Controllers/Learning/PracticeHintController.php` |
| Layar React/Inertia | `resources/js/pages/learning/practice.tsx` |

**Alur.** Urutkan kompetensi perlu penguatan dari hasil tersedia, pilih butir reguler sesuai kesulitan. Petunjuk bertahap setelah memeriksa kepemilikan sesi & konteks latihan. Saat provider lambat, pakai petunjuk tersimpan. **Kriteria selesai:** tutor tidak melayani attempt aktif; petunjuk tersimpan tetap tersedia saat AI gagal.

### 12. Profil dan rekomendasi — Learning

| Bagian | Rancangan |
|---|---|
| Dependensi | 02, 10 |
| Data & operasi Laravel | `InterestResponse`, `RecommendationVersion`, `BuildProfile` |
| Penyimpanan | `interest_responses`, `recommendation_versions`, `competency_maps` |
| Titik masuk web | `GET /anak/{student}/profil-belajar` → `app/Http/Controllers/Learning/StudentProfileController.php` |
| Layar React/Inertia | `resources/js/pages/learning/profile.tsx` |

**Alur.** `BuildProfile` membaca izin khusus, hasil beberapa tes, & pemetaan tervalidasi. SD: kekuatan literasi/numerasi; SMP: arah studi; SMA: 3–5 prodi & alasan. Rekam versi peta & hasil dipakai agar alasan dapat diperiksa. **Kriteria selesai:** algoritme pakai beberapa tes, izin khusus, & pemetaan tervalidasi; data kurang → status tersendiri.

### 13. Kelas dan konseling — PartnerServices

| Bagian | Rancangan |
|---|---|
| Dependensi | 01, 02, 07 |
| Data & operasi Laravel | `ClassSession`, `Enrollment`, `CounselingBooking`; `ReserveSeat`, `RecordAttendance` |
| Penyimpanan | `class_sessions`, `enrollments`, `counseling_bookings`, `attendance_records` |
| Titik masuk web | `POST /layanan/{session}/reservasi` → `app/Http/Controllers/PartnerServices/BookingController.php` |
| Layar React/Inertia | `resources/js/pages/partner-services/bookings.tsx` |

**Alur.** `ReserveSeat` memeriksa hak layanan, bentrok waktu, & kapasitas dalam transaksi. Tutor mencatat kehadiran; psikolog membuka catatan konseling hanya untuk penugasan sendiri. Sesi terlaksana menjadi sumber kejadian honor. **Kriteria selesai:** reservasi serentak mematuhi kapasitas; catatan konseling hanya dibaca petugas berwenang.

### 14. Testing center — PartnerServices

| Bagian | Rancangan |
|---|---|
| Dependensi | 02, 07, 08 |
| Data & operasi Laravel | `CenterSession`, `SeatBooking`, `ProctorAssignment`; `CheckIn` |
| Penyimpanan | `center_sessions`, `seat_bookings`, `proctor_assignments` |
| Titik masuk web | `POST /testing-center/{session}/check-in` → `app/Http/Controllers/PartnerServices/CenterCheckInController.php` |
| Layar React/Inertia | `resources/js/pages/partner-services/center-session.tsx` |

**Alur.** Sekolah menjadwalkan ruang & kapasitas; proktor memeriksa peserta terdaftar lalu mencatat kehadiran. Klasifikasi kegiatan membedakan simulasi berbayar & dukungan TKA resmi. Simulasi mengacu ke attempt milik Assessment. **Kriteria selesai:** dukungan TKA resmi tercatat terpisah dari pendapatan simulasi berbayar.

### 15. Honor dan rekonsiliasi — Finance

| Bagian | Rancangan |
|---|---|
| Dependensi | 06, 07, 13, 14 |
| Data & operasi Laravel | `FeeEntry`, `Payout`; `AccrueFee`, `ReconcileOrder` |
| Penyimpanan | `fee_entries`, `payouts`, `payout_lines`, `reconciliation_records` |
| Titik masuk web | `GET /keuangan/honor` → `app/Http/Controllers/Finance/FeeStatementController.php` |
| Layar React/Inertia | `resources/js/pages/finance/fee-statements.tsx` |

**Alur.** `AccrueFee` menerima kejadian disahkan dari kurasi/layanan. Rekam penerima, tarif saat kejadian, & ID sumber dalam jurnal unik. `ReconcileOrder` mencocokkan order Commerce terhadap pembayaran; selisih masuk daftar pemeriksaan. **Kriteria selesai:** satu kejadian → satu jurnal; tarif historis dapat dilacak.

### 16. Operasi, audit dan kanal mobile — Operations

| Bagian | Rancangan |
|---|---|
| Dependensi | 01; meluas per modul |
| Data & operasi Laravel | `AuditEvent`, pemantauan queue, backup, API Sanctum berbagi domain action |
| Penyimpanan | `audit_events`, metrik antrean & sinkronisasi, bukti uji pemulihan |
| Titik masuk web | `GET /operasi/kesehatan` → `app/Http/Controllers/Operations/OperationsDashboardController.php` |
| Layar React/Inertia | `resources/js/pages/operations/health.tsx` |

**Alur.** Dasbor staf menampilkan umur job tertua, kegagalan sinkronisasi, & biaya AI. Jadwalkan backup & uji restore dengan data sintetis. Saat kanal mobile dibangun, controller JSON (`Http/Api/`) dengan Sanctum memanggil *use case* sama seperti controller web; halaman Inertia tetap pakai sesi Laravel. **Kriteria selesai:** pemulihan backup teruji; laporan uji beban 10.000 peserta sebelum klaim kapasitas.

## 9. Urutan integrasi dan bukti kesiapan pilot

| Urutan | Modul yang dihubungkan | Bukti yang diperiksa |
|---|---|---|
| Fondasi sekolah | 01 → 02 → 03, dengan audit minimum dari 16 | Akun uji dua sekolah punya cakupan akses berbeda; izin wali tercatat; blueprint SD/SMP punya versi |
| Produksi soal | 04 → 06; 05 setelah format draf stabil | Satu butir manual & satu kandidat AI melewati telaah di versi masing-masing. Paket uji coba tersedia sebelum data kalibrasi terkumpul |
| Ujian pilot gratis | 07 (voucher) → 08 → 09 → 10 | Siswa menukar voucher, melanjutkan ujian setelah koneksi pulih, & wali berhak melihat hasil sama |
| Umpan balik akademik | 10 → 06; lalu 11 & 12 menurut izin | Statistik pilot masuk kalibrasi. Butir disetujui akademik dapat dipakai reguler; rekomendasi menunggu data & izin cukup |
| Komersial & mitra | Pembayaran pada 07, lalu 13–15; perluasan 16 | Order terbayar → satu hak; sesi terlaksana → satu jurnal honor; pemulihan data terbukti |

**Batas bukti.** Struktur arsip bagian 7 mendemonstrasikan halaman ringkasan guru. Spesifikasi 01–16 di atas menjadi acuan backlog, penempatan kode, dan pengujian fitur saat implementasi. Uji arsitektur (`tests/Arch/`) menolak kelas di `Domain` yang menarik dependensi framework, serta kelas di luar `Infrastructure/{Konteks}` yang mengimplementasikan kontrak bisnis.

## Referensi

- [Modul pembangunan Garuda Cerdas](Modul_Garuda_Cerdas.md), khususnya tabel modul 01–16 dan urutan rilis.
- [Rancangan teknis Garuda Cerdas](Rancangan_Teknis_Garuda_Cerdas.md), khususnya Lampiran pelacakan keselarasan dengan Proposal.
- Harry Es Pant, [Implementing Domain-Driven Architecture in Laravel](https://medium.com/@harryespant/implementing-domain-driven-architecture-in-laravel-setup-advantages-and-practical-use-cases-5eac6dfeffaa).
- Inertia, [How It Works](https://inertiajs.com/how-it-works).
- [Laravel Starter Kits](https://laravel.com/docs/starter-kits).
- [Spatie Laravel Permission v8](https://spatie.be/docs/laravel-permission/v8/introduction) — acuan versi `^8.0` (rincian seeding pada dokumen turunan Modul 01 §3.8/§5).
