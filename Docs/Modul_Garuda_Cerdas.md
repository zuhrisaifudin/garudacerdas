# Modul pembangunan Garuda Cerdas
**Laravel · React TypeScript · Inertia.js · client-side rendering**

Turunan dari Rancangan_Teknis_Garuda_Cerdas.md. Sasaran pertama adalah satu perjalanan lengkap: wali memberi izin, siswa SD/SMP menukar voucher, mengikuti tes, lalu menerima hasil dari soal yang sudah dikurasi. Prioritas pilot adalah memastikan perjalanan itu tetap selesai saat koneksi siswa tidak stabil.

## Peta modul dan urutan pembangunan

Nomor dipakai sebagai referensi dependensi. Kolom terakhir adalah syarat menerima modul. Nama action dan halaman merupakan usulan kontrak implementasi.

| Modul | Bergantung pada | Laravel — data dan aksi utama | React/Inertia — layar dan perilaku | Kriteria selesai |
|---|---|---|---|---|
| 01. Akun dan otorisasi | Fondasi | User, role/permission Spatie, Policy per aksi; web session, guard web | Masuk, dasbor sesuai izin, menu dari prop can | Uji akses langsung ke URL peran lain menghasilkan 403 |
| 02. Wali, sekolah dan roster | 01 | GuardianLink, Consent, SchoolMembership; GrantConsent, RevokeConsent | Undangan wali, persetujuan per tujuan, impor kelas dengan pratinjau | Wali hanya dapat melihat anak terverifikasi; pencabutan izin memengaruhi aksi berikutnya |
| 03. Kurikulum dan blueprint | 01 | Level, Subject, Indicator, BlueprintVersion dan slot; PublishBlueprint | Editor kuota per kompetensi/mapel, indikator kekurangan stok | Versi terbit terkunci; perubahan berlaku untuk edisi baru |
| 04. Bank soal guru | 01, 03 | Question dan QuestionVersion; CreateDraft, SubmitVersion; asal manual/AI | Editor stimulus, opsi, kunci dan pembahasan; daftar kiriman berpaginasi | Kiriman merujuk satu versi dan satu indikator; penulis melihat status tiap butir |
| 05. Generator soal AI | 03, 04 | GenerationBatch, GenerationItem; QueueGeneration, ValidateCandidate, ImportCandidate | Form jumlah/indikator, progres valid/gagal, pratinjau sebelum impor | Retry satu slot gagal tidak menggandakan draf; tidak ada identitas siswa dalam permintaan model |
| 06. Kurasi, kalibrasi dan publikasi | 04; 10 untuk statistik pilot | ReviewAssignment, QuestionReview, CalibrationRun; DecideReview, ReleaseItem | Antrean ahli mapel dan psikolog, catatan revisi, panel koordinator | Dua keputusan pada versi sama diperlukan untuk pilot; soal reguler memerlukan keputusan kalibrasi |
| 07. Paket, voucher dan pembayaran | 01–03 | ExamEdition, Price, Order, Voucher, Entitlement; RedeemVoucher, ConfirmPayment | Katalog, pilih dua mapel pilihan SMA, status akses | Kode sekali pakai dan callback ganda menghasilkan satu hak tes; tarif tersimpan pada order |
| 08. Pembuatan dan pemulihan sesi | 02, 03, 06, 07 | StartAttempt, ResumeAttempt, CloseSection; snapshot versi soal, urutan opsi dan batas waktu | Halaman persiapan, lanjutkan tes, indikator seksi | Dua klik mulai memberi satu sesi; stok kurang membatalkan transaksi tanpa menghabiskan akses |
| 09. Pemain ujian dan sinkronisasi | 08 | SaveAnswer, SubmitAttempt; revisi dan token perangkat, putusan deadline server | Navigasi nomor lokal, tandai ragu, IndexedDB per sesi, antrean kirim ulang | Putus/sambung dan pengiriman ulang mempertahankan jawaban terbaru yang sah |
| 10. Penilaian dan laporan | 08–09 | ScoreAttempt dalam queue, CompetencyScore, ReportPolicy | Hasil siswa, tren wali, laporan kelas; filter periode secara parsial | Hasil deterministik dari snapshot; kunci hanya tersedia pada waktu rilis; sekolah lain ditolak |
| 11. Latihan adaptif dan tutor | 03, 06, 10 | SelectPracticeItem, RequestHint, BuildStudyPlan | Latihan kompetensi lemah, satu petunjuk per klik, target mingguan | Tutor tidak melayani attempt aktif; petunjuk tersimpan tetap tersedia ketika AI gagal |
| 12. Profil dan rekomendasi | 02, 10 | InterestResponse, RecommendationVersion, BuildProfile | Peta literasi/numerasi SD, arah SMA/SMK untuk SMP, 3–5 prodi untuk SMA | Algoritme memakai beberapa tes, izin khusus dan pemetaan tervalidasi; data kurang mendapat status tersendiri |
| 13. Kelas dan konseling | 01, 02, 07 | ClassSession, Enrollment, CounselingBooking; ReserveSeat, RecordAttendance | Kalender kelas, slot psikolog, daftar hadir | Reservasi serentak mematuhi kapasitas; catatan konseling hanya dibaca petugas berwenang |
| 14. Testing center | 02, 07, 08 | CenterSession, SeatBooking, ProctorAssignment; CheckIn | Kalender lab, daftar ruang dan kehadiran | Dukungan TKA resmi tercatat terpisah dari pendapatan simulasi berbayar |
| 15. Honor dan rekonsiliasi | 06, 07, 13, 14 | FeeEntry, Payout; AccrueFee, ReconcileOrder | Rincian fee dan status pencairan | Satu kejadian menghasilkan satu jurnal; tarif historis dapat dilacak |
| 16. Operasi, audit dan kanal mobile | 01; meluas per modul | AuditEvent, pemantauan queue, backup, API Sanctum berbagi domain action | Dasbor kesehatan sinkronisasi dan biaya; mobile menggunakan kontrak JSON tersendiri | Pemulihan backup teruji; laporan uji beban 10.000 peserta sebelum klaim kapasitas |

**Urutan rilis.** Bangun 01–04 dan observabilitas minimum terlebih dahulu. Kerjakan 05 dan 06 beriringan karena soal manual juga harus bisa dikurasi. Untuk pilot, ambil alur voucher gratis dari 07 lalu 08–10. Gunakan butir yang disetujui tim akademik untuk penilaian; butir kalibrasi baru dikecualikan dari skor reguler. Setelah pilot stabil, aktifkan pembayaran komersial, SMA, serta 11–15 bertahap. Mobile dapat dimulai ketika kontrak ujian dan otorisasi stabil.

## Pola client-side rendering

Laravel mengirim HTML awal beserta props halaman. React merender tampilan di browser. Tautan internal memakai komponen Link dari Inertia sehingga navigasi berikutnya mengambil komponen/props yang diperlukan tanpa memuat ulang seluruh dokumen. Laravel tetap menjalankan controller, memeriksa akses, dan menjadi sumber data definitif. Jalankan bundel client untuk portal ini dan nonaktifkan SSR pada konfigurasi adapter yang dipasang.

| Interaksi | Mekanisme | Dampak pada jaringan dan UX |
|---|---|---|
| Buka bank soal | Inertia::render, Vite memecah bundel per halaman dengan resolver lazy | Unduh daftar 15 kiriman guru dan data form; verifikasi resolver tidak memakai eager import untuk semua halaman |
| Pindah halaman daftar | Link dengan only={['rows']} ke URL pagination pada komponen yang sama; props Laravel berupa closure | Opsi penelaah yang sudah ada dipertahankan dan query opsi tidak dieksekusi ulang |
| Ketik soal, pilih kunci | useForm menyimpan state lokal; post saat kirim | Mengetik tidak mengirim request. Tombol dinonaktifkan selama proses dan kesalahan server muncul di form |
| Klik pilihan dalam ujian | Update state React segera, simpan antrean lokal, kirim PUT JSON dengan revisi per item | Tombol merespons langsung. Tampilkan “tersimpan di perangkat” sampai acknowledgement server diterima |
| Pantau batch AI | Job per slot dan polling progres batch aktif; hentikan saat terminal atau halaman ditutup | Model berjalan di worker terpisah. Browser cukup mengambil jumlah selesai/gagal dan draf yang dipilih |
| Tampilkan laporan | Kirim ringkasan lebih dahulu, ambil rincian saat panel dibuka; paginate di DB | Unduhan PDF/CSV besar diproses di antrean dengan akses file yang diperiksa saat unduh |

**Kontrak usulan autosave.** PUT /attempt-items/{id}/answer membawa option_id, revision, request_id dan token sesi. Server memeriksa siswa, perangkat, batas waktu serta kepemilikan opsi di bawah transaksi. Respons sukses berisi accepted_revision dan saved_at. Jika revisi 3 diakui saat revisi 4 masih mengantre, UI tetap menunjukkan “menunggu sinkronisasi”. Reconnect mengirim ulang antrean menurut revisi. Bersihkan data lokal yang telah diakui sesudah submit atau saat logout aman. Data kunci jawaban tidak boleh masuk props, IndexedDB, maupun respons peserta.

**Ukuran keberhasilan yang diusulkan.** Uji build produksi di perangkat kelas menengah dengan jaringan seluler terbatas. Pisahkan waktu pembukaan pertama, navigasi ulang, dan durasi respons klik lokal. Target awal klik pilihan hingga UI berubah ≤100 ms dan p95 simpan jawaban <1 detik pada profil uji yang disepakati. Periksa panel Network: ketikan tidak mengirim request, pagination hanya meminta rows, aset JS halaman kurasi baru dimuat ketika dibuka, dan memilih jawaban tidak mengambil ulang halaman ujian. Target ini memerlukan pengukuran di aplikasi terintegrasi.

## Kode starter yang disertakan

Arsip **Starter_Modul_Garuda_Cerdas.zip** berisi implementasi awal dua alur: guru mengirim soal pilihan tunggal dan ahli mapel memberi putusan atas kiriman yang ditugaskan. Halaman menggunakan React TypeScript, useForm, Link, dan partial reload untuk pagination. Controller membatasi query berdasarkan pengguna, memvalidasi empat opsi dan kunci, serta menggunakan update bersyarat agar dua putusan tidak saling menimpa.

| Berkas di arsip | Tanggung jawab |
|---|---|
| routes/bank-soal.php | Empat route web berautentikasi, dilindungi permission |
| database/migrations/2026_12_28_000001_create_question_submissions_table.php | Penyimpanan kiriman pilihan tunggal dan putusan pertama |
| database/seeders/BankPermissionSeeder.php | Permission guru dan ahli mapel dengan guard web |
| app/Http/Controllers/DraftQuestionController.php | Daftar kiriman sendiri dan validasi pengajuan ke penelaah |
| app/Http/Controllers/ReviewQueueController.php | Daftar penugasan aktif dan transisi status |
| resources/js/pages/bank/index.tsx | Form guru, status, catatan reviewer dan pagination |
| resources/js/pages/bank/review.tsx | Form putusan, alasan revisi, dan antrean reviewer |

### Memasang ke aplikasi Laravel

1. Siapkan aplikasi Laravel dengan **starter kit React/Inertia**, autentikasi web dan Vite. Jika melanjutkan situs lama, periksa composer.lock, package.json, versi PHP dan resolver halaman sebelum menyalin. Arsip adalah tambahan source, sehingga file login dan konfigurasi aplikasi induk tetap digunakan.
2. Pasang Spatie Laravel Permission v8 (`composer require spatie/laravel-permission:^8.0`); pada instalasi baru pastikan fitur teams tetap nonaktif (`'teams' => false` di `config/permission.php`). Rancangan role, permission, dan seeder kanonisnya ada pada dokumen turunan Modul 01 §3.8/§5. Untuk instalasi baru, publikasikan konfigurasi dan migration dengan `php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"`. Tambahkan trait `Spatie\Permission\Traits\HasRoles` pada model User. Jika sudah memakai Spatie, gunakan konfigurasi yang ada.
3. Salin isi arsip mengikuti jalur folder. Tambahkan baris berikut di akhir `routes/web.php` dalam blok PHP agar group web menangani sesi, CSRF, dan error form.

```php
require __DIR__.'/bank-soal.php';
```

4. Jalankan `php artisan migrate`, `php artisan db:seed --class=BankPermissionSeeder`, lalu `php artisan route:list --path=bank-soal` dan `php artisan route:list --path=kurasi`. Pastikan resolver Inertia memetakan `bank/index` dan `bank/review` ke folder huruf kecil `resources/js/pages`. Samakan kapitalisasi bila starter proyek memakai Pages.
5. Siapkan dua akun uji lewat registrasi. Di Tinker, tetapkan peran ke akun yang benar-benar dipakai (contoh alamat di bawah), setelah memeriksa identitasnya.

```php
App\Models\User::where('email', 'guru@example.test')->firstOrFail()->assignRole('guru');
App\Models\User::where('email', 'ahli@example.test')->firstOrFail()->assignRole('ahli-mapel');
```

6. Jalankan Vite dan Laravel sesuai skrip proyek. Guru membuka `/bank-soal`, mengisi empat opsi, memilih kunci dan mengirim ke penelaah. Akun ahli membuka `/kurasi/mapel`, membaca soal, lalu memilih **Lolos isi** atau **Perlu revisi**. Guru membuka kembali daftar untuk melihat hasil.

### Verifikasi integrasi

- Akun tanpa permission membuka kedua URL → 403. Penulis tidak muncul sebagai pilihan penelaah untuk karyanya sendiri.
- Soal dengan opsi duplikat atau kunci di luar rentang → error validasi, data form tetap terlihat.
- Reviewer lain mencoba memutuskan kiriman → data tidak berubah. Dua pengiriman keputusan untuk satu tugas → hanya keputusan pertama diterima.
- Buat lebih dari 15 kiriman; navigasi pagination memakai request Inertia dengan prop rows saja. Cek di browser dan ukur respons pada build produksi.
- Status **Lolos isi** mengakhiri contoh alur satu reviewer. Sebelum dipakai sebagai bank ujian, tambahkan penugasan sesuai mapel/jenjang oleh koordinator, versi immutable, revisi yang membuka ulang dua telaah, psikolog, kalibrasi dan izin publikasi. Starter mengasumsikan satu tim kurasi internal.

## Kontrak pembangunan generator AI berikutnya

**POST /question-batches** memerlukan ai.generate dan indikator yang termasuk tugas guru. Validasi jumlah terhadap kuota; simpan batch beserta slot unik dalam transaksi, lalu dispatch setelah commit. Respons berisi batch_id dan status queued. **GET /question-batches/{id}** mengembalikan progres hanya bagi pemilik atau koordinator berwenang. **POST /generation-items/{id}/import** menautkan satu kandidat valid ke versi draf baru secara idempoten.

Payload kandidat memuat indicator_code, type, stem, options, answer_key, hints, explanation dan difficulty_estimate. Server menetapkan identitas penulis, sumber AI, biaya dan status. Validasi tipe, jumlah opsi, konsistensi kunci, kesesuaian indikator dan duplikasi; tandai kandidat meragukan untuk telaah. Simpan provider, versi prompt/model, jumlah token dan biaya per percobaan. Pengujian pertama menggunakan adapter palsu dengan tiga respons tetap: kandidat valid, kunci rusak dan timeout. Hubungkan provider riil setelah tim menyepakati biaya serta mutu pada sampel acuan.

## Referensi implementasi

- [Laravel Starter Kits](https://laravel.com/docs/starter-kits)
- [Inertia Partial Reloads](https://inertiajs.com/partial-reloads)
- [Spatie Laravel Permission v8](https://spatie.be/docs/laravel-permission/v8/introduction)

