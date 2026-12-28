# Rancangan teknis Garuda Cerdas
**Platform try out TKA untuk SD, SMP, dan SMA · Desain untuk implementasi · 28 Desember 2026**

Dokumen ini menerjemahkan *Proposal Garuda Cerdas Try Out TKA* (Desember 2026, 18 halaman) menjadi rancangan produk, aplikasi, dan kriteria penerimaan. Angka harga, volume, kapasitas, jadwal, dan honor di bawah mengikuti usulan proposal. Nama tabel, endpoint, pilihan infrastruktur, dan aturan operasional yang lebih rinci adalah usulan implementasi.

## 1. Produk dan batas rilis

Siklus utama siswa adalah mendaftar dengan persetujuan wali, memperoleh akses melalui pembayaran atau voucher, mengikuti tes berwaktu, melihat hasil per kompetensi, berlatih pada materi yang lemah, lalu mengikuti tes berikutnya. Guru memasok soal, ahli mapel menelaah isi, dan psikolog menelaah bahasa serta kesesuaian usia. AI membantu menulis draf dan mendampingi belajar. Keputusan menerbitkan soal berada pada tim akademik.

| Tahap | Pengguna dan hasil yang harus tersedia | Acuan proposal |
|---|---|---|
| Pilot gratis, mulai Maret 2027 | Siswa SD/SMP dan wali dapat menuntaskan dua mapel di web melalui voucher. Tim dapat menelusuri setiap soal, jawaban tersimpan, dan skor. Sekolah melihat ringkasan siswa yang terhubung. | hlm. 4–6, 12–13, 18 |
| Rilis komersial | Tiga jenjang, pembayaran dan voucher sekolah, portal kontributor, laporan fee, hasil lintas tes. Android dan iOS menggunakan akun serta data yang sama. | hlm. 7–10, 12–13 |
| Layanan pendamping | Latihan adaptif, tutor AI, profil sesuai jenjang, kelas online mulai Juli dan offline mulai September, konseling dan testing center sekolah mitra. Peluncuran profil menunggu telaah serta validasi tersendiri. | hlm. 6–7, 10–14 |

### Konfigurasi akademik awal

| Paket | Mapel per peserta | Jumlah dan waktu per mapel | Target bank awal |
|---|---|---|---:|
| SD | Matematika, Bahasa Indonesia | 30 soal, 75 menit | 1.000 |
| SMP | Matematika, Bahasa Indonesia | 30 soal, 75 menit | 1.000 |
| SMA wajib | Bahasa Indonesia, Bahasa Inggris, Matematika | Bahasa 30 soal, Matematika 25 soal, masing-masing 75 menit | 1.500 |
| SMA pilihan | Pilih 2 dari 8 mapel awal | 60 menit, jumlah soal ditetapkan tim akademik | 2.000 |
| **Total** | | | **5.500** |

Admin akademik mengatur format lewat versi blueprint. Setiap baris blueprint memuat jenjang, mapel, kompetensi, indikator, bentuk butir, jumlah, rentang kesulitan dan durasi seksi. Delapan nama mapel pilihan dan alokasi per kompetensi perlu disahkan sebelum paket SMA terbit. Dasbor bank menghitung **butir unik siap pakai** terpisah dari draf, jumlah versi, dan butir uji coba. Acuan: hlm. 5, 14.

## 2. Arsitektur aplikasi

Gunakan **Laravel + React (TypeScript) + Inertia.js** sebagai monolit modular. Laravel menangani rute, autentikasi, transaksi, validasi, Policy, dan pekerjaan antrean. React merender layar dari props Inertia. Portal web menggunakan sesi Laravel, sementara penyimpanan jawaban menggunakan permintaan JSON kecil agar perpindahan nomor tidak memuat ulang halaman. API mobile memakai Laravel Sanctum; kedua kanal memanggil action bisnis yang sama.

| Komponen usulan | Tanggung jawab |
|---|---|
| PostgreSQL | Sumber data transaksi, versi soal, jawaban, hasil dan jurnal keuangan. Gunakan foreign key, unique constraint dan transaksi untuk menjaga konsistensi. |
| Redis dan Laravel Queue | Antrean terpisah untuk penilaian, pembuatan soal AI, laporan, dan notifikasi. Prioritaskan penilaian agar batch AI tidak menunda hasil ujian. |
| Penyimpanan objek privat | Media soal, bukti kurasi dan laporan ekspor. Akses file mengikuti izin pengguna dan masa berlaku tautan. |
| Scheduler dan worker | Menutup sesi kedaluwarsa, memeriksa pembayaran tertunda, memproses statistik butir dan membersihkan data sesuai masa simpan. |
| Adapter layanan eksternal | Payment gateway, penyedia AI, dan notifikasi dapat diganti melalui kontrak aplikasi. Kunci layanan hanya tersedia di server. |

Struktur awal: `app/Domain/{Identity,QuestionBank,Assessment,Billing,Learning,PartnerServices}` untuk action bisnis, aturan dan job per modul. Tempatkan Form Request di `app/Http/Requests`, controller web dan API di namespace terpisah, Policy di `app/Policies`, serta halaman di `resources/js/Pages`. Contoh: `ExamPlayer.tsx` mengirim jawaban ke controller JSON, controller memvalidasi payload dan memanggil `SaveAnswer`; controller mobile memakai action yang sama.

**Integrasi situs yang sudah ada.** Proposal hanya mencatat tampilan masuk dan registrasi SMA per 22 Desember (hlm. 12). Pekan pertama, verifikasi hak kode, inventarisasi dependensi dan tabel akun, petakan identitas lama ke jenjang/sekolah yang benar, lalu uji migrasi serta pemulihan di staging. Putuskan versi Laravel, PHP, Inertia, dan Spatie yang kompatibel setelah audit repositori. Akun lama dengan status wali belum diketahui masuk ke alur pelengkapan persetujuan.

## 3. Peran dan otorisasi dengan Spatie Laravel Permission

Pasang `spatie/laravel-permission`, gunakan `HasRoles` pada User, dan seed permission per aksi. Usulan awal memakai satu namespace permission dengan guard `web` untuk model User yang sama. Sanctum mengautentikasi permintaan mobile. Setiap aksi tetap melewati Policy yang sama dengan web. Seorang guru dapat sekaligus menjadi penelaah mapel sesuai penugasannya.

| Peran | Contoh permission | Batas data atau kondisi |
|---|---|---|
| Admin platform | users.manage, roles.assign, settings.manage | Penugasan peran sensitif tercatat di audit. Akses catatan konseling diberikan terpisah. |
| Koordinator akademik | blueprints.manage, questions.assign, questions.publish | Memeriksa dua persetujuan pada versi yang sama dan keputusan kalibrasi. |
| Guru/penulis | questions.create, ai.generate, questions.submit | Draf sendiri atau batch yang ditugaskan, sesuai jenjang/mapel. |
| Ahli mapel | questions.review.content | Hanya penugasan mapel yang sesuai. Penulis tidak dapat menyetujui karyanya sendiri. |
| Psikolog | questions.review.age, counseling.manage | Akses soal yang ditugaskan dan sesi konseling sendiri. |
| Siswa | attempts.start, answers.save, results.view.own | Akses milik sendiri dengan hak tes dan persetujuan yang berlaku. |
| Orang tua/wali | consents.manage, results.view.child | Relasi wali-anak terverifikasi. Untuk SD, sediakan mode belajar didampingi wali. |
| Admin sekolah | roster.manage, vouchers.distribute, reports.view.school | Sekolah sendiri, kelas dan siswa aktif sesuai kewenangan. |
| Keuangan | payments.reconcile, payouts.approve | Data tagihan dan jurnal honor. Keputusan akademik dipegang koordinator. |
| Tutor / proktor | classes.attend / center.checkin | Kelas atau sesi testing center tempat petugas ditugaskan. |

Contoh penerapan: route daftar laporan memerlukan `reports.view.school`; query membatasi `school_id` dari keanggotaan pengguna. Detail dan ekspor mengulangi pemeriksaan cakupan yang sama. Prop `can` di React hanya mengatur tombol. Policy server juga memeriksa kepemilikan, konflik penulis/penelaah, relasi wali, dan status objek ketika URL dipanggil langsung.

## 4. Model data dan aturan integritas

| Kelompok | Tabel inti dan kolom penting | Relasi dan aturan |
|---|---|---|
| Identitas | users, schools, classrooms, school_memberships, student_profiles, guardian_links, consents | Siswa mempunyai histori keanggotaan. Consent mencatat tujuan, versi pemberitahuan, waktu pemberian/pencabutan, dan wali pemberi. |
| Kurikulum | levels, subjects, competencies, indicators, blueprint_versions, blueprint_sections, blueprint_slots | Indikator milik kompetensi. Seksi merujuk mapel; slot menyimpan kuota indikator dan kesulitan. Blueprint terbit dibekukan. |
| Bank soal | questions, question_versions, question_options, question_reviews, reviewer_assignments | questions menyimpan identitas dan penulis; versi memuat stimulus, pokok soal, pembahasan, kunci privat, asal dan indikator. Unik (question_id, version_no). |
| AI dan kalibrasi | generation_batches, generation_items, item_trials, calibration_runs, item_parameters | Setiap item AI memiliki slot unik per batch serta referensi ke draf. Parameter menyimpan versi soal, sampel, model, waktu dan keputusan ahli. |
| Produk dan akses | products, prices, orders, payment_events, voucher_batches, vouchers, redemptions, entitlements | Simpan snapshot nominal rupiah pada order. Unik (provider, event_id), kode voucher ter-hash unik, dan satu entitlement per unit pembelian/penukaran. |
| Ujian | exam_editions, attempts, attempt_sections, attempt_items, answers, score_runs, competency_scores | Attempt menautkan edisi, entitlement dan siswa. Item membekukan versi soal dan urutan opsi. Unik (attempt_item_id) pada jawaban terakhir dan (attempt_id, scoring_version) pada proses skor. |
| Pendampingan | practice_sessions, study_plans, interest_responses, recommendation_versions, reports | Catat versi aturan rekomendasi, sumber hasil dan tanggal. Ringkasan wali/sekolah mengambil hasil dari score_run yang sama. |
| Operasi mitra | classes, class_sessions, enrollments, counseling_bookings, center_sessions, seat_bookings, fee_entries, payouts, audit_events | Batasi kapasitas per sesi secara transaksional. Fee menyimpan tarif saat kejadian, penerima, jenis pekerjaan, sumber dan status pencairan. |

Indeks awal: (level_id, subject_id, status) untuk kandidat bank soal, (student_id, started_at) untuk riwayat, (school_id, classroom_id) untuk roster, dan (status, expires_at) untuk penutupan sesi. ID item yang dikirim ke browser adalah ID item sesi. Serializer peserta tidak membawa kunci, catatan reviewer, atau metadata internal model.

## 5. Pabrik soal AI dan portal kurasi

**Contoh permintaan guru.** “Buat 10 draf Matematika SD untuk indikator membandingkan dua pecahan berpenyebut berbeda, bentuk pilihan tunggal, kesulitan sedang, bahasa Indonesia.” Guru memilih indikator dari blueprint dan boleh memberi materi rujukan yang hak penggunaannya jelas. Form menunjukkan sisa kuota, estimasi biaya dan jumlah draf yang sudah tersedia untuk indikator itu.

1. Laravel memeriksa `ai.generate`, penugasan guru, kuota dan parameter. Simpan batch beserta slot bernomor dalam transaksi, lalu antrekan job setelah commit. Permintaan ganda dengan kunci idempotensi sama mengembalikan batch awal.
2. Worker membangun instruksi dari templat berversi. Input model hanya berisi konteks akademik dan materi terpilih. Minta respons terstruktur berisi satu indikator, stimulus opsional, soal, opsi, kunci, pembahasan, petunjuk bertahap, dan estimasi kesulitan.
3. Validator memeriksa format sesuai jenis soal. Untuk pilihan tunggal: ID opsi unik, tepat satu kunci yang merujuk opsi, pilihan berbeda, pembahasan terisi, indikator cocok, dan konten aman dirender. Bandingkan sidik teks dengan bank soal; tandai kemiripan untuk pemeriksaan manusia. Untuk hitungan yang dapat diuji, jalankan pemeriksa deterministik.
4. Simpan kandidat valid sebagai draf privat. Catat provider/model, versi prompt, token, waktu, biaya estimasi serta kesalahan per slot. Terapkan timeout, retry terbatas dengan backoff, batas anggaran, dan jeda jika penyedia gagal. Retry hanya pada slot gagal. Rekonsiliasi biaya percobaan sebelum mengulangi respons yang statusnya belum pasti.
5. Guru memeriksa kebenaran jawaban dan pembahasan, mengedit, lalu mengajukan versi terkunci. Ahli mapel memeriksa indikator, logika kunci dan pengecoh; psikolog memeriksa bahasa, bias dan kesesuaian usia. Masing-masing mengisi ceklis dan catatan revisi.
6. Satu permintaan revisi mengembalikan butir ke penulis. Perubahan isi menciptakan versi baru dan membuka ulang kedua telaah. Dua persetujuan pada versi identik membuat butir layak masuk paket uji coba. Koordinator menetapkan kelayakan pemakaian reguler setelah meninjau data kalibrasi.
7. Pisahkan status **siap uji coba**, **aktif reguler**, dan **ditarik**. Butir uji coba diberi label internal dan dikecualikan dari skor reguler. Penarikan mencegah pemilihan baru. Attempt terdahulu tetap merujuk versi asal sehingga skor dapat diaudit.

**Contoh kontrak keluaran** (ilustrasi satu butir). Atribut penulis, status persetujuan, dan biaya diisi server.
    
```json
{
  "indicator_code": "SD-MAT-PEC-01",
  "type": "single_choice",
  "difficulty_estimate": "sedang",
  "stem": "Pita Rani panjangnya 3/4 meter. Pita Dita panjangnya 5/6 meter. Berapa meter selisih panjang kedua pita?",
  "options": [
    {"id": "A", "text": "1/12"},
    {"id": "B", "text": "1/6"},
    {"id": "C", "text": "2/3"},
    {"id": "D", "text": "1/2"}
  ],
  "answer_key": ["A"],
  "hints": ["Carilah penyebut yang sama untuk 4 dan 6.", "Nyatakan kedua panjang pita dalam per dua belas."],
  "explanation": "Pita Dita 10/12 meter dan pita Rani 9/12 meter. Selisihnya 1/12 meter."
}
```

**Kalibrasi.** Label kesulitan awal adalah perkiraan penulis atau model. Setelah pilot, hitung jumlah respons valid, proporsi benar, daya beda dan distribusi pengecoh per versi. Ahli psikometri memilih model IRT dan ambang kecukupan sampel, meninjau kecocokan model serta memberi keputusan pakai/revisi/tarik. Ketika sampel kurang, tampilkan status “menunggu data”. Dasbor produksi menampilkan sisa kebutuhan blueprint, umur antrean review, rasio draf lolos, biaya per butir layak dan alasan penolakan.

## 6. Mesin ujian, sinkronisasi dan hasil

1. Siswa memilih paket dan, untuk SMA, dua mapel pilihan berbeda. Saat mulai, server memeriksa consent, akses dan sesi aktif. Dalam transaksi yang sama, kunci akses, catat pemakaian, susun soal sesuai kuota, dan simpan pengacakan opsi. Bila stok indikator kurang, batalkan transaksi dan laporkan kekurangan kepada koordinator.
2. Terapkan satu attempt aktif per siswa dengan batas unik bersyarat. Login ulang melanjutkan attempt yang sama. Pengambilalihan oleh perangkat kedua menerbitkan token sesi baru dan membatalkan hak tulis perangkat lama. Setiap seksi menyimpan waktu mulai dan batas selesai dari server.
3. React menyimpan perubahan jawaban di IndexedDB, menampilkan “tersimpan di perangkat” lalu “tersinkron” setelah balasan server. Kirim answer, item, revision, dan request ID saat memilih jawaban atau saat koneksi pulih. Server memeriksa kepemilikan, opsi sah, batas waktu, token sesi dan revisi dalam transaksi. Pengiriman ulang identik aman; revisi lama tidak menimpa jawaban baru.
4. Sebelum submit, kirim antrean lokal dan tampilkan jumlah jawaban yang sudah diterima. Submit dan job kedaluwarsa mengunci baris seksi yang sama. Setelah batas waktu server, skor memakai jawaban yang sudah diterima. Jika ada jawaban tertahan di perangkat, tampilkan jumlahnya dan buka jalur laporan insiden. Kebijakan dispensasi diputuskan operator melalui audit.
5. Job penilaian membaca snapshot butir dan aturan skor. Usulan pilot pilihan tunggal: benar = 1, salah/kosong = 0; skor kompetensi = 100 × poin diperoleh / poin maksimum butir reguler pada kompetensi itu. Jika penyebut nol, tampilkan “belum diukur”. Contoh: 6 benar dari 8 butir menghasilkan 75. Laporkan jumlah butir agar pembaca memahami dasar skor.
6. Tampilkan skor per mapel/kompetensi, pembahasan sesuai jadwal rilis yang ditentukan admin, dan perubahan antarhasil yang menggunakan skala sebanding. Skor latihan merupakan ukuran internal Garuda Cerdas. Koreksi kunci pascates menghasilkan scoring_version baru, alasan koreksi, dan pemberitahuan hasil terbaru.

**Latihan dan tutor.** Pilih kompetensi lemah dengan bukti jawaban memadai. Mulai dari butir bank yang sudah lolos, hindari pengulangan dekat, lalu sesuaikan kesulitan berdasarkan jawaban terakhir. Tutor memberi satu petunjuk per langkah dan pembahasan lengkap setelah upaya siswa. Endpoint tutor memeriksa mode latihan dan menolak permintaan untuk item ujian aktif. Materi di luar TKA diarahkan kembali ke latihan. Bila kuota AI habis, petunjuk tersimpan tetap tersedia. Rencana mingguan memakai kompetensi sasaran, waktu tersedia dan tanggal target siswa.

**Profil sesuai jenjang.** SD mendapat peta literasi dan numerasi. SMP menerima arah SMA/SMK serta saran mapel. SMA memperoleh 3–5 usulan prodi, alasan, mapel pendukung dan kebutuhan penguatan. Gabungkan beberapa hasil yang layak dibandingkan, kuesioner minat, dan peta kompetensi prodi berversi milik tim psikometri/BK. Jika data kurang, tampilkan kebutuhan asesmen berikutnya. Fitur bersifat opsional, memerlukan izin khusus dan telaah hukum sebelum aktivasi; hasil tidak digunakan untuk iklan.

## 7. Pembayaran, voucher dan operasional mitra

| Produk awal | Tarif proposal | Aturan sistem |
|---|---:|---|
| Try out SD/SMP atau SMA | Rp20.000 / Rp25.000 per paket | Pembayaran terkonfirmasi memberi akses ke seluruh mapel paket untuk satu attempt. |
| Voucher sekolah / gratis | Rp12.000 / Rp0 per tes | Batch terkait sekolah, sponsor atau program. Kode unik sekali pakai, memiliki kuota dan masa berlaku. |
| Bimbingan online / offline | Rp200.000 / Rp450.000 per siswa per bulan | 8 sesi × 90 menit; kapasitas 20/15 siswa; honor tutor Rp150.000/Rp175.000 per sesi terlaksana. |
| Konseling online | Rp200.000 per 60 menit | Booking psikolog, pilihan wali ikut, honor Rp130.000 per sesi terlaksana. Ringkasan akademik dipisahkan dari catatan konseling. |
| Try out testing center | Rp50.000 per peserta | Lab mitra, 30 kursi, 2 proktor; honor Rp300.000 per sesi untuk berdua. Target proposal 60 sesi pada tahun pertama. |
| Dukungan TKA resmi | Rp0 kepada siswa | Catat gladi, cek perangkat dan petugas sekolah terakreditasi sebagai aktivitas dukungan yang dikecualikan dari pendapatan. |

**Transaksi.** Backend membuat order pending dan nominal final di server. Webhook diverifikasi melalui mekanisme resmi gateway, disandingkan dengan order dan nominal, kemudian event, perubahan status dan entitlement dicatat atomik. Halaman kembali dari gateway membaca status order. Rekonsiliasi menangani callback terlambat, ganda dan urutan status yang berubah. Untuk voucher, kunci baris kode dan kuota batch sebelum mencatat redemption serta akses; dua penukaran serentak hanya bisa memberi satu akses. Pembiayaan voucher sekolah dicatat atas sekolah/sponsor sesuai proposal.

**Honor bank soal.** Tarif usulan per butir: guru Rp60.000 per soal lolos, psikolog Rp15.000 untuk kurasi dan ahli mapel Rp25.000 untuk telaah. Usulan pemicu: fee guru saat butir diterima menurut definisi kontrak, honor penelaah saat penugasan disahkan. Jurnal unik per pekerjaan dan penerima mencegah honor ganda saat job diulang. Kebijakan honor draf berbantuan AI, batas revisi berbayar, dan arti “lolos” harus disepakati sebelum pencairan otomatis. Simpan hak penggunaan materi dan bukti kontribusi.

**Kapasitas dan pembukuan.** Reservasi kursi dan slot psikolog harus atomik, dengan pelepasan saat booking kedaluwarsa. Catat kehadiran, pembatalan dan realisasi sesi sebelum menghitung honor. Laporan operasional memisahkan volume gratis, berbayar, sponsor, biaya gateway, AI, fee dan pembatalan. Rasio 0,8 tes gratis per tes berbayar adalah asumsi anggaran proposal; admin menetapkan kuota kampanye.

## 8. Layar dan kontrak HTTP prioritas

| Layar React / pengguna | Operasi server | Hasil utama dan kegagalan yang ditangani |
|---|---|---|
| Registrasi dan Persetujuan Wali | POST /guardian-invitations, POST /consents | Tautan wali berjangka; undangan kedaluwarsa dapat diterbitkan ulang. |
| Portal Guru / Generator | POST /question-batches, GET /question-batches/{id} | ID batch, progres valid/gagal per slot dan tautan edit. Kuota habis menampilkan alasan. |
| Meja Kurasi | POST /question-versions/{id}/reviews, POST /question-versions/{id}/publish | Keputusan dan catatan berversi. Tolak konflik peran, versi lama dan syarat terbit yang belum lengkap. |
| Katalog dan Dompet Voucher | POST /orders, POST /voucher-redemptions | Status pembayaran atau akses siap pakai. Tangani kode terpakai dan masa berlaku. |
| Ruang Ujian | POST /attempts, GET /attempts/{id}, PUT /attempt-items/{id}/answer, POST /attempts/{id}/submit | Lanjutkan posisi terakhir, tampilkan timer, status sinkron dan bukti selesai. |
| Hasil dan Belajar | GET /results/{id}, POST /practice-sessions, POST /practice-items/{id}/hint | Ringkasan kompetensi, latihan lanjutan, petunjuk bertahap. |
| Dasbor Sekolah/Wali | GET /schools/{id}/reports, GET /children/{id}/progress | Filter kelas, jenjang, periode dan status tes. Ekspor memeriksa ulang izin ketika diunduh. |
| Portal Mitra | POST /bookings, POST /center-sessions/{id}/check-ins, GET /fee-statements | Kursi tersedia, daftar hadir, rincian fee dan status bayar. |

Gunakan 403 untuk hak akses ditolak, 409 untuk konflik status/revisi, 422 untuk input tidak valid, dan 429 untuk batas frekuensi. Pesan siswa menggunakan bahasa Indonesia dan menunjukkan tindakan berikutnya. Komponen ujian mendukung navigasi keyboard, penanda ragu-ragu, kontras teks, label pembaca layar dan status koneksi yang tidak bergantung pada warna.

## 9. Perlindungan data, operasi dan target 10.000 peserta

- **Data anak.** Pisahkan izin ikut tes, tutor, dan profil. Catat penarikan izin dan hentikan pemrosesan berikutnya untuk tujuan tersebut. Tetapkan matriks retensi, akses ekspor/penghapusan dan penanggung jawab bersama penasihat hukum sebelum pilot. Ringkasan sekolah dibatasi ke tujuan akademik yang disetujui.
- **Batas AI.** Gunakan daftar atribut yang diizinkan. Hindari nama, sekolah, kontak, ID akun, atau catatan konseling dalam prompt dan log. Pada pilot, tutor memakai pilihan pertanyaan terstruktur untuk mengurangi risiko siswa memasukkan identitas. Catat penggunaan per fitur, limit harian, batas per batch dan peringatan biaya.
- **Lingkungan operasi.** Pisahkan pengembangan, staging dan produksi. Terapkan TLS, penyimpanan terenkripsi, pemisahan rahasia, MFA untuk staf berwenang, jejak audit edit/ekspor, backup dan latihan pemulihan. Bersihkan cache ujian perangkat bersama setelah sinkronisasi dan logout; permintaan logout dengan jawaban tertunda menampilkan status terlebih dahulu.
- **Uji kapasitas.** Model awal 10.000 peserta × 1 penyimpanan per 20 detik ≈ 500 request tulis/detik rata-rata. Uji lonjakan mulai serentak, navigasi, submit massal dan reconnect bersamaan menggunakan data sintetis. Jalankan worker AI selama satu skenario untuk membuktikan isolasi antrean. Target internal usulan: p95 simpan jawaban < 1 detik, galat server < 0,1%, nol jawaban yang sudah diakui server hilang. Laporkan profil infrastruktur, durasi, p95/p99, koneksi DB, lock dan lag antrean sebelum menyatakan target tercapai.
- **Saat gangguan.** Putus AI mengalihkan latihan ke petunjuk tersimpan. Gangguan gateway membiarkan order pending dan dapat direkonsiliasi. Worker penilaian yang pulih melanjutkan attempt selesai tanpa skor ganda. Pantau jumlah jawaban belum tersinkron, kegagalan webhook, antrean review, biaya AI per soal lolos dan waktu tunggu hasil.

## 10. Urutan pengerjaan dan bukti penerimaan

| Waktu sasaran | Penanggung jawab | Hasil yang diuji |
|---|---|---|
| Pekan 1–2 | Pemilik produk, lead teknis | Hak kode dan akses terverifikasi, inventaris akun/fitur, pilihan migrasi, satu alur login lama berhasil di staging. |
| Pekan 1–4 | Koordinator akademik, psikolog, legal | Blueprint SD/SMP, rubrik kurasi, contoh soal acuan, alur izin wali, tarif serta kontrak kontributor. |
| Pekan 2–8 | Tim bank soal dan backend | Guru mengirim butir manual/AI; dua penelaah mengembalikan atau menyetujui versi; ada stok per indikator untuk paket pilot. |
| Pekan 3–8 | Tim Laravel/React, QA | Mulai tes dengan voucher, simpan saat putus koneksi, sinkron ulang, submit dan lihat hasil. Uji pembayaran di sandbox. |
| Pekan 9 / Maret | Sekolah pilot, dukungan | Pilot gratis SD/SMP dengan wali dan petugas terlatih; analisis butir, insiden, tingkat selesai dan keberhasilan sinkron. |
| Setelah pilot, menuju rilis penuh | Produk, akademik, engineering | Bank SMA, pilihan mapel, pembayaran produksi, mobile, validasi rekomendasi dan uji beban. Tiga jenjang dirilis setelah paket dan operasi siap. |
| Mulai Juli / September | Operasi mitra | Bimbingan online dan konseling, disusul kelas offline; uji booking, kehadiran, kapasitas, honor dan pemisahan dukungan resmi. |

**Skenario penerimaan yang menentukan rilis**

| Kasus | Bukti lulus |
|---|---|
| Reviewer mengubah keputusan pada draf v1 setelah guru membuat v2 | Aksi terhadap versi usang ditolak; v2 memerlukan dua persetujuan yang sah. |
| AI mengirim kunci di luar opsi atau mengulang butir yang sama | Kandidat gagal validasi atau ditandai untuk kurasi; tidak masuk paket aktif dan slot gagal dapat diproses ulang. |
| Dua perangkat menukar satu kode pada saat bersamaan | Tepat satu redemption dan satu entitlement. Kegagalan membangun paket mempertahankan hak akses siswa. |
| Koneksi putus setelah memilih jawaban, lalu pulih sebelum waktu habis | Status lokal terlihat, versi terakhir yang sah tersimpan satu kali, dan skor sesuai snapshot. |
| Submit manual bersamaan dengan penutupan otomatis | Satu penyelesaian dan satu hasil per versi skor. Perubahan sesudah batas waktu ditolak dan ditampilkan kepada siswa. |
| Admin sekolah A membuka URL ekspor sekolah B; wali membuka hasil anak lain | Akses ditolak pada layar, endpoint dan unduhan. |
| Tutor sedang gagal saat ujian/latihan berlangsung | Ujian dan penyimpanan jawaban berjalan; latihan menggunakan petunjuk tersimpan. |
| Dua callback sukses untuk order yang sama | Satu hak tes terbit dan pendapatan tercatat satu kali. |
| Soal yang pernah dipakai ditarik atau kuncinya dikoreksi | Paket berikutnya mengecualikannya; hasil lama dapat ditelusuri dan hasil koreksi memiliki versi terpisah. |

### Keputusan sebelum mulai sprint

1. **Pemilik produk** mengesahkan cakupan pilot, harga awal, definisi hak satu tes, aturan tes ulang, kuota voucher, dan kebijakan insiden jawaban terlambat.
2. **Penanggung jawab akademik dan psikolog koordinator** menetapkan bentuk soal pilot, alokasi blueprint, pemisahan paket uji coba, standar kalibrasi, definisi soal lolos dan besaran fee untuk soal berbantuan AI.
3. **Lead teknis** mengaudit situs, menguji kualitas dan biaya model menggunakan set soal acuan, memilih gateway dan menetapkan anggaran antrean AI. Bandingkan kandidat berdasarkan kebenaran kunci, kecocokan indikator, keterbacaan, proporsi lolos dan biaya per butir disetujui.
4. **Pemilik produk dan penasihat hukum** menandatangani keputusan penggunaan data anak, profil opsional, skema pembiayaan voucher sekolah dan hak atas materi. Tanggal rilis rekomendasi mengikuti hasil telaah ini.

**Acuan anggaran.** Proposal hlm. 15–18 mengusulkan CAPEX Rp2.081,5 juta, termasuk Rp610 juta untuk bank soal awal, serta OPEX tetap Rp2.670,2 juta per tahun. Kebutuhan awal Rp3,42 miliar mencakup cadangan modal kerja. Gunakan angka ini sebagai dasar persetujuan; ukur dampak generator AI melalui biaya model, waktu guru, waktu kurasi, jumlah revisi dan biaya total per butir aktif sebelum mengubah RAB.

## 11. Lampiran: pelacakan keselarasan dengan Proposal (pedoman)

Dokumen ini diturunkan dari *Proposal Garuda Cerdas Try Out TKA* (Desember 2026, 18 halaman). Tabel berikut memverifikasi bahwa setiap angka dan cakupan produk di atas bersumber dari proposal, sehingga rancangan teknis **selaras** dengan pedoman. Item yang bukan dari proposal ditandai sebagai *usulan implementasi* (wewenang lead teknis/pemilik produk) agar batas keputusan tidak kabur.

| Topik | Nilai di rancangan teknis | Acuan proposal | Status |
|---|---|---|---|
| Dana awal | Rp3,42 miliar = CAPEX Rp2,08 miliar + cadangan modal kerja Rp1,34 miliar | hlm. 2, 18 | Sesuai |
| CAPEX | Rp2.081,5 juta (bank soal Rp610 juta) | hlm. 2, 15 | Sesuai |
| OPEX tetap | Rp2.670,2 juta/tahun (Rp222,5 juta/bulan) | hlm. 2, 16 | Sesuai |
| Bank soal awal | 5.500 butir (SD 1.000 + SMP 1.000 + SMA wajib 1.500 + SMA pilihan 2.000) | hlm. 2, 5 | Sesuai |
| Format SD/SMP | Matematika & Bahasa Indonesia; 30 soal, 75 menit | hlm. 5 | Sesuai |
| Format SMA wajib | Bahasa Indonesia, Bahasa Inggris, Matematika; 30 bahasa / 25 Matematika; 75 menit | hlm. 5 | Sesuai |
| Format SMA pilihan | Pilih 2 dari 8 mapel awal; 60 menit | hlm. 5 | Sesuai |
| Harga tes | Rp20.000 (SD/SMP) / Rp25.000 (SMA) per paket | hlm. 8 | Sesuai |
| Voucher | Rp12.000 (sekolah) / Rp0 (gratis) per tes; sekali pakai, masa berlaku | hlm. 8, 14 | Sesuai |
| Fee bank soal | Guru Rp60.000, psikolog Rp15.000, ahli mapel Rp25.000 per soal lolos | hlm. 9 | Sesuai |
| Bimbingan online/offline | Rp200.000 / Rp450.000 per siswa per bulan; 8×90 menit; 20/15 siswa; honor Rp150.000 / Rp175.000 per sesi | hlm. 10 | Sesuai |
| Konseling | Rp200.000 per sesi 60 menit; wali dapat ikut; honor Rp130.000 per sesi | hlm. 10 | Sesuai |
| Testing center | Rp50.000 per peserta; lab 30 kursi; 2 proktor; honor Rp300.000 per sesi; target 60 sesi/tahun | hlm. 11 | Sesuai |
| Jadwal | Pilot gratis Maret 2027; bimbingan online Juli & offline September; mobile; kelas online/offline | hlm. 13 | Sesuai |
| Profil per jenjang | SD literasi/numerasi; SMP arah SMA/SMK + saran mapel; SMA 3–5 prodi | hlm. 7 | Sesuai |
| Data anak & PP Tunas | Fitur opsional, izin khusus, telaah hukum, bukan untuk iklan | hlm. 14 | Sesuai |
| Voucher sekolah | Dibayar dari anggaran sekolah/sponsor, tidak ditagih ke siswa | hlm. 14 | Sesuai |
| Situs warisan | Baru halaman masuk & registrasi SMA per 22 Desember | hlm. 12 | Sesuai |
| Urutan 60 hari | Pekan 1–2 audit kode → Pekan 9 pilot gratis | hlm. 18 | Sesuai |
| Target kapasitas | 10.000 peserta serentak, dibuktikan uji beban | hlm. 12 | Sesuai |

**Batas keputusan (usulan implementasi, bukan dari proposal).** Item berikut adalah keputusan rancangan aplikasi, bukan angka proposal, dan tetap mengikuti proposal sebagai pedoman: pilihan tumpukan (Laravel + React/Inertia, PostgreSQL, Redis/Queue, storage objek privat); aturan penilaian pilot (benar=1, salah/kosong=0; skor kompetensi = 100 × poin diperoleh / poin maksimum); struktur folder Laravel sembilan domain bisnis (lihat *Arsitektur_Laravel_Garuda_Cerdas.md*); nama tabel, endpoint, dan kontrak HTTP; serta kebijakan dispensasi insiden jawaban terlambat. Lead teknis menetapkan versi Laravel/PHP/Inertia/Spatie setelah audit situs warisan.

