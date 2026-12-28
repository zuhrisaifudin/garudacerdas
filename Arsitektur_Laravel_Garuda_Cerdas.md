# Arsitektur folder Laravel Garuda Cerdas

**Keputusan:** satu aplikasi Laravel, satu router web, satu proses build frontend, dengan React TypeScript sebagai tampilan melalui Inertia. Worker AI, penilaian, dan scheduler menjalankan kode dari aplikasi yang sama. Dokumen ini melengkapi *Modul Garuda Cerdas* dan arsip berisi struktur fisik beserta contoh halaman ringkasan guru.

## 1. Struktur yang dibuka pengembang

Struktur mengikuti tiga lapisan pada artikel Harry Es Pant: Domain, Application, dan Infrastructure. Dua penyesuaian untuk proyek ini ialah memakai namespace bawaan `App\\` dan mempertahankan lokasi HTTP serta service provider standar Laravel. Dengan demikian autentikasi, Spatie dan starter kit Inertia tetap mudah dikenali tim.

```text
app/
  Domain/                         aturan dan istilah bisnis per konteks
    QuestionBank/
      ReviewStatus.php
  Application/                    use case, kontrak query, DTO per konteks
    QuestionBank/
      Queries/CountTeacherSubmissions.php
  Infrastructure/                 implementasi yang memakai framework/layanan luar
    Database/QuestionBank/SqlCountTeacherSubmissions.php
    AI/
    Payments/
    Queue/
    Observability/
  Http/
    Controllers/QuestionBank/TeacherSummaryController.php
    Requests/QuestionBank/
    Middleware/
  Policies/
  Providers/QuestionBankServiceProvider.php
routes/
  web.php                         titik masuk pada aplikasi induk
  web/question-bank-summary.php
resources/js/
  app.tsx                         bootstrap Inertia pada starter kit
  pages/question-bank/teacher-summary.tsx
  features/question-bank/
  features/assessment/
  components/
  layouts/
database/
  migrations/
  seeders/
tests/
  Unit/Domain/QuestionBank/
  Feature/QuestionBank/
```

**Cara membaca folder.** Domain, Application, dan Infrastructure adalah batas dependensi. QuestionBank dan Assessment adalah batas kepemilikan fitur. Gunakan nama konteks yang sama di tiap lapisan. Tambahkan subfolder Entities, ValueObjects, Repositories, UseCases atau DTOs ketika sudah ada kelas yang membutuhkannya. Entri web.php dan app.tsx pada diagram mengacu pada *file* bawaan proyek induk.

## 2. Pemetaan 16 modul

| Folder konteks di Domain dan Application | Modul | Pemilik keputusan |
|---|---|---|
| Identity | 01–02 · akun, izin Spatie, wali, sekolah dan consent | Siapa berhak bertindak atas akun, sekolah, atau anak |
| Curriculum | 03 · jenjang, mapel, indikator dan versi blueprint | Format tes dan indikator efektif pada versi tertentu |
| QuestionBank | 04–06 · draf guru/AI, versi soal, kurasi, kalibrasi dan publikasi | Kelayakan versi soal pada tahap telaah hingga publikasi |
| Commerce | 07 · produk, harga, voucher, order dan hak tes | Kapan pembayaran atau voucher menghasilkan hak tes |
| Assessment | 08–10 · edisi tes, attempt, sinkronisasi jawaban, skor dan laporan | Kapan jawaban diterima, seksi ditutup, dan hasil dihitung |
| Learning | 11–12 · latihan adaptif, tutor dan rekomendasi sesuai jenjang | Pemilihan latihan dan kelayakan rekomendasi |
| PartnerServices | 13–14 · kelas, konseling dan sesi testing center | Kapasitas kelas, izin sesi dan kehadiran |
| Finance | 15 · honor, pencairan dan rekonsiliasi | Kapan honor terutang dan kapan pembayaran direkonsiliasi |

Modul 16 mencakup audit, operasi, dan kanal mobile. Audit teknis berada di Infrastructure/Observability; audit keputusan akademik menyimpan aktor dan versi di QuestionBank. Untuk web pilot, semua kunjungan pengguna masuk melalui routes/web.php. Jika kelak ada klien mobile native, adapter HTTP mobile dapat memanggil use case yang sama.

## 3. Menentukan lokasi kelas baru

| Jika pekerjaan Anda… | Taruh di | Contoh |
|---|---|---|
| Menegakkan aturan yang tetap berlaku dari web, worker, atau CLI | Domain/{Konteks} | QuestionVersion memerlukan dua keputusan yang sah pada versi sama sebelum siap uji coba |
| Menjalankan satu maksud pengguna atau job | Application/{Konteks}/UseCases | SubmitQuestionVersion memuat versi, menjalankan aturan domain, lalu menyimpan hasil |
| Mendefinisikan kebutuhan akses data | Domain/{Konteks}/Repositories untuk aggregate; Application/{Konteks}/Queries untuk proyeksi baca | QuestionVersionRepository untuk perubahan; CountTeacherSubmissions untuk ringkasan |
| Menulis SQL, Eloquent, kunci transaksi, atau memanggil provider AI | Infrastructure/Database/{Konteks}, Infrastructure/AI | Implementasi repository mengunci versi saat merekam putusan; adapter model menerjemahkan respons penyedia |
| Memeriksa format request, otorisasi objek, atau memilih halaman | Http/Requests, Policies, Http/Controllers | Policy memeriksa sekolah dan penugasan; controller mengirim props yang dibutuhkan layar |
| Menyusun layar atau interaksi lokal | resources/js/pages, features, components | pages sebagai target Inertia; features/assessment untuk timer dan antrean jawaban IndexedDB; components untuk komponen lintas fitur |
| Menghubungkan kontrak ke implementasi | Providers | Container Laravel memasangkan query dengan adapter SQL |

**Arah dependensi.** Domain berisi PHP murni. Application mengenal aturan domain dan kontrak yang diperlukan use case. Adapter HTTP dan queue memanggil Application; adapter database/AI memenuhi kontraknya. Service provider mengetahui kedua sisi untuk menghubungkannya. Satu transaksi meliputi perubahan bisnis yang harus berhasil bersama; dispatch pekerjaan lanjutan setelah commit. Gunakan DTO jika data melewati batas lapisan, dan gunakan proyeksi SQL langsung untuk halaman ringkasan.

## 4. Contoh yang ada di arsip: ringkasan kiriman guru

Buka **/bank-soal/ringkasan**. Route memakai sesi web, middleware auth dan permission questions.create. Controller mengambil ID guru dari sesi. Query menghitung jumlah per status di tabel question_submissions milik starter sebelumnya. Browser menerima tiga baris kecil berisi status, label dan jumlah; nol ditampilkan untuk status yang belum memiliki kiriman.

```php
return Inertia::render('question-bank/teacher-summary', ['rows' => $rows]);
```

Nama halaman tersebut cocok persis dengan resources/js/pages/question-bank/teacher-summary.tsx. Kunjungan pertama memperoleh shell HTML dan props awal, lalu React merender halaman di browser. Pada navigasi internal, komponen Link meminta halaman melalui protokol Inertia. Controller tetap memilih komponen dan props, sehingga portal dapat dikirim sebagai SPA melalui route web Laravel.

Untuk form, pakai useForm pada React. POST masuk melalui middleware web dan Form Request, lalu controller memanggil use case dan redirect ke route halaman. Validasi kembali melalui error props; status tombol mengikuti processing. Untuk pagination di halaman yang sama, minta hanya prop daftar dan sediakan closure di server agar query lain tidak berjalan. Pada resolver Vite gunakan lazy import per halaman. Verifikasi hasil di browser melalui ukuran JS awal dan request saat pindah halaman.

**Khusus ruang ujian.** Mengganti nomor serta memilih opsi segera mengubah state di browser. Setiap revisi jawaban masuk antrean lokal, lalu dikirim ke route web sesi dengan proteksi CSRF; respons boleh berupa acknowledgement JSON kecil. Ini merupakan perintah internal di aplikasi yang sama. Laravel memutuskan kepemilikan item, deadline, dan revisi terakhir. Halaman peserta hanya menerima opsi, stimulus, progres dan deadline yang boleh dilihatnya.

## 5. Contoh penempatan alur AI

1. Http/Controllers/QuestionBank/GenerationBatchController menerima form dari pages/question-bank/generate.tsx. Batasi permission ai.generate, indikator penugasan dan jumlah slot.
2. Application/QuestionBank/UseCases/QueueGeneration membuat batch dan slot unik. Job pada Infrastructure/Queue memulai GenerateCandidate setelah commit.
3. Application mendefinisikan kontrak QuestionGenerator; Infrastructure/AI mengimplementasikannya untuk provider terpilih. Prompt hanya memakai blueprint, indikator dan materi yang disetujui.
4. Domain/QuestionBank memeriksa opsi, kunci dan indikator kandidat; Application menyimpan draf privat. Retry satu slot memakai identitas slot semula.
5. Guru melihat progres batch melalui halaman Inertia, lalu mengirim versi untuk telaah ahli mapel dan psikolog. Perubahan versi mengharuskan penilaian ulang. Hanya koordinator berwenang memublikasikan butir sesuai tahap.

Kelas pada bagian ini adalah peta pengembangan. Contoh source yang dapat digabungkan sekarang berfokus pada ringkasan kiriman guru.

## 6. Menggabungkan dengan starter sebelumnya

1. Gunakan aplikasi Laravel React/Inertia yang memiliki login, Spatie HasRoles pada User, route /bank-soal, permission questions.create dan migration question_submissions dari Starter_Modul_Garuda_Cerdas.zip. Contoh mengasumsikan ID user integer seperti migration tersebut.
2. Salin folder dari arsip ke root aplikasi. Nama kelas menggunakan prefix App bawaan Composer. Tambahkan `App\Providers\QuestionBankServiceProvider::class,` ke array provider aplikasi (bootstrap/providers.php pada struktur Laravel modern).
3. Di routes/web.php tambahkan `require __DIR__.'/web/question-bank-summary.php';`. Cocokkan resolver halaman dengan folder resources/js/pages berhuruf kecil, terutama saat deploy ke Linux.
4. Jalankan `php artisan route:list --name=bank.summary`, build aset dengan skrip proyek, lalu login sebagai guru dan buka /bank-soal/ringkasan. Link “Buka bank soal” mengarah ke form dari starter sebelumnya.
5. Verifikasi menggunakan dua guru dengan jumlah kiriman berbeda. Masing-masing hanya melihat hitungannya sendiri. Akun tanpa izin menerima 403; pengguna tamu diarahkan ke login. Periksa navigasi via Link dan akses langsung setelah refresh.
6. Migrasikan controller lama per alur. Mulai dengan memindahkan validasi ke Form Request, kemudian ekstrak putusan reviewer ke use case. Pertahankan URL, nama permission, data migration, dan nama halaman lama selama migrasi. Pindahkan aturan publikasi dan konflik versi ke objek domain ketika kurasi dua pihak dibangun.

**Cakupan arsip.** Struktur folder dan satu contoh baca lintas lapisan merupakan tambahan bagi starter sebelumnya. Folder kosong menunjukkan lokasi pengembangan. Database migration, bootstrap Laravel, dependensi Composer/NPM dan aset hasil build berasal dari aplikasi induk.

## 7. Spesifikasi implementasi modul 01–16

Acuan nomor, cakupan, dependensi, dan kriteria selesai adalah tabel **Peta modul dan urutan pembangunan** dalam [Modul_Garuda_Cerdas.md](Modul_Garuda_Cerdas.md). Setiap judul di bawah mengikuti baris sumber yang sama. Nama controller, URL, tabel tambahan, dan skenario uji merupakan usulan implementasi untuk tim Laravel.

**Konvensi lokasi.** Operasi aplikasi ditempatkan di `app/Application/{Konteks}/UseCases/`, aturan bisnis di `app/Domain/{Konteks}/`, dan implementasi penyimpanan di `app/Infrastructure/Database/{Konteks}/`. Controller web berada di `app/Http/Controllers/{Konteks}/`; halaman React di `resources/js/pages/`. Modul 16 memakai nama Operations untuk adapter HTTP dan halaman dasbor; pemantauan berada di Infrastructure/Observability. Setiap rute berikut adalah contoh titik masuk utama. Registrasikan rute portal di kelompok web Laravel.

### 01. Akun dan otorisasi

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | Identity. Dependensi sesuai sumber: Fondasi. |
| Data dan operasi Laravel | User, role/permission Spatie, Policy per aksi; web session, guard web. |
| Penyimpanan | User, roles, permissions, model_has_roles. |
| Titik masuk web | `GET /dasbor` → `app/Http/Controllers/Identity/SessionController.php`. |
| Layar React/Inertia | `resources/js/pages/identity/dashboard.tsx`. Masuk, dasbor sesuai izin, menu dari prop can. |

**Alur.** Sesudah autentikasi sesi web, Laravel memuat izin Spatie untuk pengguna aktif. Middleware memeriksa izin aksi dan Policy memeriksa objek tujuan. Controller mengirim prop can hanya untuk aksi yang tampil pada halaman.

**Kriteria selesai dari sumber.** Uji akses langsung ke URL peran lain menghasilkan 403.

**Skenario uji.** Cabut izin dari guru yang sedang login, kemudian kirim permintaan langsung ke route terlindung. Harapkan 403 dan data tetap utuh.

### 02. Wali, sekolah dan roster

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | Identity. Dependensi sesuai sumber: 01. |
| Data dan operasi Laravel | GuardianLink, Consent, SchoolMembership; GrantConsent, RevokeConsent. |
| Penyimpanan | guardian_links, consents, school_memberships, classrooms. |
| Titik masuk web | `POST /anak/{student}/persetujuan` → `app/Http/Controllers/Identity/GuardianConsentController.php`. |
| Layar React/Inertia | `resources/js/pages/identity/guardian-consent.tsx`. Undangan wali, persetujuan per tujuan, impor kelas dengan pratinjau. |

**Alur.** Operator sekolah meninjau hasil impor sebelum menyimpan keanggotaan kelas. Wali terverifikasi memilih tujuan persetujuan. Simpan versi pemberitahuan, pemberi, waktu dan pencabutan; StartAttempt dan BuildProfile membaca izin sesuai tujuan masing-masing.

**Kriteria selesai dari sumber.** Wali hanya dapat melihat anak terverifikasi; pencabutan izin memengaruhi aksi berikutnya.

**Skenario uji.** Wali A mencoba memberi izin bagi anak wali B. Tolak perubahan. Setelah izin profil dicabut, permintaan profil baru berhenti sementara hasil ujian yang berhak diakses tetap mengikuti kebijakan akademik.

### 03. Kurikulum dan blueprint

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | Curriculum. Dependensi sesuai sumber: 01. |
| Data dan operasi Laravel | Level, Subject, Indicator, BlueprintVersion dan slot; PublishBlueprint. |
| Penyimpanan | subjects, competencies, indicators, blueprint_versions, blueprint_slots. |
| Titik masuk web | `POST /blueprint/{version}/terbitkan` → `app/Http/Controllers/Curriculum/BlueprintController.php`. |
| Layar React/Inertia | `resources/js/pages/curriculum/blueprint-editor.tsx`. Editor kuota per kompetensi/mapel, indikator kekurangan stok. |

**Alur.** Koordinator menyusun seksi, durasi, kuota indikator dan bentuk soal. PublishBlueprint memeriksa total slot terhadap target per seksi dan menandai kekurangan stok. Edisi ujian menyimpan ID versi yang diterbitkan.

**Kriteria selesai dari sumber.** Versi terbit terkunci; perubahan berlaku untuk edisi baru.

**Skenario uji.** Ubah kuota setelah sebuah edisi dipakai. Sistem membuat versi baru; komposisi dan durasi edisi lama tetap dapat direproduksi.

### 04. Bank soal guru

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | QuestionBank. Dependensi sesuai sumber: 01, 03. |
| Data dan operasi Laravel | Question dan QuestionVersion; CreateDraft, SubmitVersion; asal manual/AI. |
| Penyimpanan | questions, question_versions, question_options. |
| Titik masuk web | `POST /soal/{question}/versi` → `app/Http/Controllers/QuestionBank/QuestionVersionController.php`. |
| Layar React/Inertia | `resources/js/pages/question-bank/editor.tsx`. Editor stimulus, opsi, kunci dan pembahasan; daftar kiriman berpaginasi. |

**Alur.** Guru membuat draf berisi indikator, stimulus, opsi, kunci dan pembahasan. SubmitVersion mengunci isi versi yang dikirim. Revisi menghasilkan versi turunan dan daftar kiriman menampilkan keputusan terhadap versi terkait.

**Kriteria selesai dari sumber.** Kiriman merujuk satu versi dan satu indikator; penulis melihat status tiap butir.

**Skenario uji.** Kirim ulang setelah revisi. Pastikan reviewer membuka versi terbaru, versi terdahulu dapat diaudit, dan serializer peserta tidak mengirim kunci.

### 05. Generator soal AI

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | QuestionBank. Dependensi sesuai sumber: 03, 04. |
| Data dan operasi Laravel | GenerationBatch, GenerationItem; QueueGeneration, ValidateCandidate, ImportCandidate. |
| Penyimpanan | generation_batches, generation_items; unik (batch_id, slot_no). |
| Titik masuk web | `POST /batch-soal` → `app/Http/Controllers/QuestionBank/GenerationBatchController.php`. |
| Layar React/Inertia | `resources/js/pages/question-bank/generate.tsx`. Form jumlah/indikator, progres valid/gagal, pratinjau sebelum impor. |

**Alur.** Periksa ai.generate, penugasan guru dan kuota sebelum menjadwalkan job setelah commit. Worker meminta kandidat terstruktur melalui kontrak QuestionGenerator, memeriksa kunci dan opsi, lalu menyimpan hasil per slot. Guru meninjau kandidat sebelum ImportCandidate menautkannya ke draf.

**Kriteria selesai dari sumber.** Retry satu slot gagal tidak menggandakan draf; tidak ada identitas siswa dalam permintaan model.

**Skenario uji.** Simulasikan keluaran valid, kunci di luar opsi, dan timeout dalam satu batch. Ulangi slot gagal; tautan draf valid tetap tunggal. Periksa prompt dan log bebas identitas siswa.

### 06. Kurasi, kalibrasi dan publikasi

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | QuestionBank. Dependensi sesuai sumber: 04; 10 untuk statistik pilot. |
| Data dan operasi Laravel | ReviewAssignment, QuestionReview, CalibrationRun; DecideReview, ReleaseItem. |
| Penyimpanan | reviewer_assignments, question_reviews, calibration_runs, item_parameters. |
| Titik masuk web | `POST /versi-soal/{version}/telaah` → `app/Http/Controllers/QuestionBank/QuestionReviewController.php`. |
| Layar React/Inertia | `resources/js/pages/question-bank/review-queue.tsx`. Antrean ahli mapel dan psikolog, catatan revisi, panel koordinator. |

**Alur.** Ahli mapel menilai isi; psikolog menilai bahasa dan usia. Simpan peran, keputusan dan versi pada tiap telaah. Koordinator melepas versi siap uji coba. Setelah modul 10 menghasilkan data, ahli meninjau kecukupan sampel untuk penggunaan reguler.

**Kriteria selesai dari sumber.** Dua keputusan pada versi sama diperlukan untuk pilot; soal reguler memerlukan keputusan kalibrasi.

**Skenario uji.** Setujui isi v1 lalu ubah kuncinya pada v2. Persetujuan lama tidak memenuhi syarat v2. Butir uji coba tidak menyumbang skor reguler.

### 07. Paket, voucher dan pembayaran

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | Commerce. Dependensi sesuai sumber: 01–03. |
| Data dan operasi Laravel | ExamEdition, Price, Order, Voucher, Entitlement; RedeemVoucher, ConfirmPayment. |
| Penyimpanan | products, prices, orders, vouchers, redemptions, entitlements. |
| Titik masuk web | `POST /voucher/tukar` → `app/Http/Controllers/Commerce/VoucherRedemptionController.php`. |
| Layar React/Inertia | `resources/js/pages/commerce/catalog.tsx`. Katalog, pilih dua mapel pilihan SMA, status akses. |

**Alur.** Katalog menampilkan paket sesuai jenjang. Untuk SMA validasi dua pilihan berbeda. Simpan harga saat pemesanan. Penukaran mengunci kode dan kuota; pembayaran terkonfirmasi menerbitkan hak akses lewat transaksi idempoten. Commerce mengacu ke ID edisi milik Assessment.

**Kriteria selesai dari sumber.** Kode sekali pakai dan callback ganda menghasilkan satu hak tes; tarif tersimpan pada order.

**Skenario uji.** Jalankan dua penukaran bersamaan pada voucher terakhir lalu ulangi callback pembayaran untuk order lain. Verifikasi masing-masing operasi sah menghasilkan tepat satu hak.

### 08. Pembuatan dan pemulihan sesi

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | Assessment. Dependensi sesuai sumber: 02, 03, 06, 07. |
| Data dan operasi Laravel | StartAttempt, ResumeAttempt, CloseSection; snapshot versi soal, urutan opsi dan batas waktu. |
| Penyimpanan | exam_editions, attempts, attempt_sections, attempt_items. |
| Titik masuk web | `POST /edisi/{edition}/mulai` → `app/Http/Controllers/Assessment/AttemptController.php`. |
| Layar React/Inertia | `resources/js/pages/assessment/start.tsx`. Halaman persiapan, lanjutkan tes, indikator seksi. |

**Alur.** StartAttempt memeriksa consent, versi blueprint, hak tes dan ketersediaan soal. Dalam satu transaksi bekukan versi butir, urutan opsi serta deadline, lalu tandai hak terpakai. ResumeAttempt mengembalikan posisi dan seksi yang tersimpan.

**Kriteria selesai dari sumber.** Dua klik mulai memberi satu sesi; stok kurang membatalkan transaksi tanpa menghabiskan akses.

**Skenario uji.** Klik Mulai dua kali. Dapatkan satu attempt. Ulangi dengan stok indikator kurang; saldo hak tes tetap dapat dipakai.

### 09. Pemain ujian dan sinkronisasi

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | Assessment. Dependensi sesuai sumber: 08. |
| Data dan operasi Laravel | SaveAnswer, SubmitAttempt; revisi dan token perangkat, putusan deadline server. |
| Penyimpanan | answers, attempt_items, attempt_sections; kunci unik per item sesi. |
| Titik masuk web | `PUT /item-ujian/{item}/jawaban` → `app/Http/Controllers/Assessment/AnswerController.php`. |
| Layar React/Inertia | `resources/js/pages/assessment/player.tsx`. Navigasi nomor lokal, tandai ragu, IndexedDB per sesi, antrean kirim ulang. |

**Alur.** React menyimpan pilihan dan revision ke IndexedDB yang terikat pengguna dan attempt. Route web memeriksa kepemilikan item, token perangkat, revisi dan waktu server. Hapus antrean lokal hanya sampai revisi yang diakui. Submit dan penutupan otomatis mengunci seksi yang sama.

**Kriteria selesai dari sumber.** Putus/sambung dan pengiriman ulang mempertahankan jawaban terbaru yang sah.

**Skenario uji.** Putus koneksi, ganti jawaban dua kali, lalu sambung sebelum deadline. Kirim kembali revisi lama setelah revisi baru. Skor memakai revisi baru dan UI menandai tersinkron hanya setelah konfirmasi.

### 10. Penilaian dan laporan

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | Assessment. Dependensi sesuai sumber: 08–09. |
| Data dan operasi Laravel | ScoreAttempt dalam queue, CompetencyScore, ReportPolicy. |
| Penyimpanan | score_runs, competency_scores, attempt_items. |
| Titik masuk web | `GET /hasil/{attempt}` → `app/Http/Controllers/Assessment/ResultController.php`. |
| Layar React/Inertia | `resources/js/pages/assessment/results.tsx`. Hasil siswa, tren wali, laporan kelas; filter periode secara parsial. |

**Alur.** Queue memproses attempt selesai memakai snapshot dan versi aturan. ReportPolicy membatasi siswa sendiri, wali terkait, atau sekolah sesuai roster. Ringkasan wali dan sekolah membaca score_run yang sama; filter periode hanya mengambil props laporan yang berubah.

**Kriteria selesai dari sumber.** Hasil deterministik dari snapshot; kunci hanya tersedia pada waktu rilis; sekolah lain ditolak.

**Skenario uji.** Jalankan ulang job penilaian. Jumlah hasil per versi tetap satu. Sebelum waktu rilis pembahasan, periksa props mentah; kunci tidak boleh terkirim.

### 11. Latihan adaptif dan tutor

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | Learning. Dependensi sesuai sumber: 03, 06, 10. |
| Data dan operasi Laravel | SelectPracticeItem, RequestHint, BuildStudyPlan. |
| Penyimpanan | practice_sessions, practice_items, study_plans. |
| Titik masuk web | `POST /latihan/{practiceItem}/petunjuk` → `app/Http/Controllers/Learning/PracticeHintController.php`. |
| Layar React/Inertia | `resources/js/pages/learning/practice.tsx`. Latihan kompetensi lemah, satu petunjuk per klik, target mingguan. |

**Alur.** Urutkan kompetensi yang perlu penguatan dari hasil yang tersedia dan pilih butir reguler sesuai tingkat kesulitan. Petunjuk diberikan bertahap setelah memeriksa kepemilikan sesi serta konteks latihan. Saat provider lambat, gunakan petunjuk tersimpan.

**Kriteria selesai dari sumber.** Tutor tidak melayani attempt aktif; petunjuk tersimpan tetap tersedia ketika AI gagal.

**Skenario uji.** Panggil route petunjuk dengan ID butir ujian aktif. Permintaan ditolak. Matikan adapter AI saat latihan; siswa tetap dapat membuka petunjuk tersimpan.

### 12. Profil dan rekomendasi

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | Learning. Dependensi sesuai sumber: 02, 10. |
| Data dan operasi Laravel | InterestResponse, RecommendationVersion, BuildProfile. |
| Penyimpanan | interest_responses, recommendation_versions, competency_maps. |
| Titik masuk web | `GET /anak/{student}/profil-belajar` → `app/Http/Controllers/Learning/StudentProfileController.php`. |
| Layar React/Inertia | `resources/js/pages/learning/profile.tsx`. Peta literasi/numerasi SD, arah SMA/SMK untuk SMP, 3–5 prodi untuk SMA. |

**Alur.** BuildProfile membaca izin khusus, hasil beberapa tes dan pemetaan yang disahkan akademik. Untuk SD tampilkan kekuatan literasi/numerasi; SMP arah studi; SMA 3–5 prodi dan alasan. Rekam versi peta dan hasil yang dipakai agar alasan dapat diperiksa.

**Kriteria selesai dari sumber.** Algoritme memakai beberapa tes, izin khusus dan pemetaan tervalidasi; data kurang mendapat status tersendiri.

**Skenario uji.** Dengan satu tes atau izin yang telah dicabut, jangan terbitkan rekomendasi baru. Dengan data cukup, periksa keluaran sesuai jenjang dan asal data setiap rekomendasi.

### 13. Kelas dan konseling

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | PartnerServices. Dependensi sesuai sumber: 01, 02, 07. |
| Data dan operasi Laravel | ClassSession, Enrollment, CounselingBooking; ReserveSeat, RecordAttendance. |
| Penyimpanan | class_sessions, enrollments, counseling_bookings, attendance_records. |
| Titik masuk web | `POST /layanan/{session}/reservasi` → `app/Http/Controllers/PartnerServices/BookingController.php`. |
| Layar React/Inertia | `resources/js/pages/partner-services/bookings.tsx`. Kalender kelas, slot psikolog, daftar hadir. |

**Alur.** ReserveSeat memeriksa hak layanan, bentrok waktu, dan kapasitas di dalam transaksi. Tutor mencatat kehadiran kelas; psikolog membuka catatan konseling hanya untuk penugasan sendiri. Sesi terlaksana menjadi sumber kejadian honor.

**Kriteria selesai dari sumber.** Reservasi serentak mematuhi kapasitas; catatan konseling hanya dibaca petugas berwenang.

**Skenario uji.** Dua siswa berebut kursi terakhir, tepat satu reservasi diterima. Tutor kelas yang sama tidak dapat mengakses catatan konseling siswa.

### 14. Testing center

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | PartnerServices. Dependensi sesuai sumber: 02, 07, 08. |
| Data dan operasi Laravel | CenterSession, SeatBooking, ProctorAssignment; CheckIn. |
| Penyimpanan | center_sessions, seat_bookings, proctor_assignments. |
| Titik masuk web | `POST /testing-center/{session}/check-in` → `app/Http/Controllers/PartnerServices/CenterCheckInController.php`. |
| Layar React/Inertia | `resources/js/pages/partner-services/center-session.tsx`. Kalender lab, daftar ruang dan kehadiran. |

**Alur.** Sekolah menjadwalkan ruang dan kapasitas; proktor memeriksa peserta terdaftar lalu mencatat kehadiran. Klasifikasi kegiatan membedakan simulasi berbayar dan dukungan TKA resmi. Simulasi mengacu pada attempt milik Assessment.

**Kriteria selesai dari sumber.** Dukungan TKA resmi tercatat terpisah dari pendapatan simulasi berbayar.

**Skenario uji.** Check-in ulang untuk peserta sama tidak menggandakan kehadiran. Kegiatan dukungan resmi menghasilkan rekap operasional dengan pendapatan nol.

### 15. Honor dan rekonsiliasi

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | Finance. Dependensi sesuai sumber: 06, 07, 13, 14. |
| Data dan operasi Laravel | FeeEntry, Payout; AccrueFee, ReconcileOrder. |
| Penyimpanan | fee_entries, payouts, payout_lines, reconciliation_records. |
| Titik masuk web | `GET /keuangan/honor` → `app/Http/Controllers/Finance/FeeStatementController.php`. |
| Layar React/Inertia | `resources/js/pages/finance/fee-statements.tsx`. Rincian fee dan status pencairan. |

**Alur.** AccrueFee menerima kejadian yang telah disahkan dari kurasi atau layanan. Rekam penerima, tarif saat kejadian dan ID sumber dalam jurnal unik. ReconcileOrder mencocokkan order Commerce terhadap pembayaran; selisih masuk daftar pemeriksaan keuangan.

**Kriteria selesai dari sumber.** Satu kejadian menghasilkan satu jurnal; tarif historis dapat dilacak.

**Skenario uji.** Kirim kejadian kehadiran dua kali dan ubah tarif bulan berikutnya. Jurnal lama tetap satu dengan tarif historis; pembayaran dapat ditelusuri sampai sumber.

### 16. Operasi, audit dan kanal mobile

| Bagian | Rancangan |
|---|---|
| Pemilik dan dependensi | Operations. Dependensi sesuai sumber: 01; meluas per modul. |
| Data dan operasi Laravel | AuditEvent, pemantauan queue, backup, API Sanctum berbagi domain action. |
| Penyimpanan | audit_events, metrik antrean dan sinkronisasi, bukti uji pemulihan. |
| Titik masuk web | `GET /operasi/kesehatan` → `app/Http/Controllers/Operations/OperationsDashboardController.php`. |
| Layar React/Inertia | `resources/js/pages/operations/health.tsx`. Dasbor kesehatan sinkronisasi dan biaya; mobile menggunakan kontrak JSON tersendiri. |

**Alur.** Dasbor staf menampilkan umur job tertua, kegagalan sinkronisasi dan biaya AI. Jadwalkan backup dan uji restore dengan data sintetis. Saat kanal mobile dibangun, controller JSON dengan Sanctum memanggil use case yang sama seperti controller web; halaman Inertia tetap memakai sesi Laravel.

**Kriteria selesai dari sumber.** Pemulihan backup teruji; laporan uji beban 10.000 peserta sebelum klaim kapasitas.

**Skenario uji.** Pulihkan backup ke staging dan cocokkan sampel jawaban beserta score_run. Pada uji 10.000 peserta ukur p95 penyimpanan, kegagalan dan kehilangan jawaban yang telah diakui; simpan profil beban sebelum menyatakan kapasitas tercapai.

## 8. Urutan integrasi dan bukti kesiapan pilot

| Urutan | Modul yang dihubungkan | Bukti yang diperiksa |
|---|---|---|
| Fondasi sekolah | 01 → 02 → 03, dengan audit minimum dari 16 | Akun uji dari dua sekolah memiliki cakupan akses berbeda; izin wali tercatat; blueprint SD/SMP mempunyai versi. |
| Produksi soal | 04 → 06; 05 berjalan setelah format draf stabil | Satu butir manual dan satu kandidat AI melewati telaah pada versi masing-masing. Paket uji coba tersedia sebelum data kalibrasi terkumpul. |
| Ujian pilot gratis | 07 (voucher) → 08 → 09 → 10 | Siswa menukar voucher, melanjutkan ujian setelah koneksi pulih, dan wali yang berhak melihat hasil yang sama. |
| Umpan balik akademik | 10 → 06; lalu 11 dan 12 menurut izin | Statistik pilot masuk ke kalibrasi. Butir yang disetujui akademik dapat dipakai reguler; rekomendasi menunggu data dan izin yang cukup. |
| Komersial dan mitra | Pembayaran pada 07, lalu 13–15; perluasan 16 | Order terbayar memberi satu hak, sesi terlaksana menghasilkan satu jurnal honor, dan pemulihan data terbukti. |

**Batas bukti.** Struktur arsip pada bagian 6 mendemonstrasikan halaman ringkasan guru. Spesifikasi 01–16 di atas menjadi acuan backlog, penempatan kode, dan pengujian fitur saat implementasi.

## Referensi

- Dokumen proyek, [Modul pembangunan Garuda Cerdas](Modul_Garuda_Cerdas.md), khususnya tabel modul 01–16 dan urutan rilis.

- Harry Es Pant, [Implementing Domain-Driven Architecture in Laravel](https://medium.com/@harryespant/implementing-domain-driven-architecture-in-laravel-setup-advantages-and-practical-use-cases-5eac6dfeffaa).
- Inertia, [How It Works](https://inertiajs.com/how-it-works).

