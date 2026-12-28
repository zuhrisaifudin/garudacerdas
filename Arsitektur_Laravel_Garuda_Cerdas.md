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

## Referensi

- Harry Es Pant, [Implementing Domain-Driven Architecture in Laravel](https://medium.com/@harryespant/implementing-domain-driven-architecture-in-laravel-setup-advantages-and-practical-use-cases-5eac6dfeffaa).
- Inertia, [How It Works](https://inertiajs.com/how-it-works).

