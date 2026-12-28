# Wali, sekolah dan roster — Identity (Modul 02)

**Konteks bisnis:** `Identity` · **Modul:** 02 · **Dependensi:** Modul 01 (Akun dan otorisasi)
**Sumber:** [Arsitektur_Laravel_Garuda_Cerdas.md](../Arsitektur_Laravel_Garuda_Cerdas.md) §2 (struktur folder), §3 (pemetaan domain ↔ modul), §8.02 (spesifikasi modul 02); [Modul_Garuda_Cerdas.md](../Modul_Garuda_Cerdas.md) baris 02; fondasi dari [Akun dan otorisasi — Identity.md](Akun dan otorisasi — Identity.md).
**Kriteria selesai (Modul_Garuda_Cerdas.md):** wali hanya dapat melihat anak terverifikasi; pencabutan izin memengaruhi aksi berikutnya.

Dokumen ini adalah turunan detail dari arsitektur untuk satu modul: **di mana setiap berkas Modul 02 tinggal di dalam konteks `Identity` yang sama dengan Modul 01, apa tanggung jawabnya, dan bagaimana modul lain membaca hasilnya tanpa menyentuh tabelnya langsung**.

Legenda status berkas: **[Starter]** bawaan starter kit · **[Modul 01]** sudah dibuat pada modul sebelumnya · **[Baru]** dibuat pada Modul 02 · **[Diperluas]** berkas Modul 01 yang ditambah isinya · **[Nanti]** lokasi dicatat sekarang, diisi modul lain.

---

## 1. Tujuan dan batas modul

Modul 01 menjawab *siapa penggunanya*; Modul 02 menjawab tiga pertanyaan berikutnya di dalam konteks `Identity` yang sama:

1. **Wali mana terhubung ke anak mana?** — `GuardianLink` (undangan → terverifikasi).
2. **Izin apa yang sedang berlaku untuk anak itu?** — `Consent` per tujuan, yang dapat diberikan dan dicabut wali.
3. **Siswa itu anggota sekolah/kelas mana?** — `SchoolMembership` + `classrooms` dari impor roster.

| Di dalam ruang lingkup Modul 02 | Di luar ruang lingkup (modul pemiliknya) |
|---|---|
| Undangan wali, penerimaan undangan, verifikasi tautan wali–anak | Akun, role/permission, login sesi → **Modul 01** |
| Persetujuan per tujuan + pencabutan, dengan versi pemberitahuan | *Memeriksa* consent saat mulai tes → **Modul 08** (`StartAttempt` hanya *membaca*) |
| Impor kelas dengan pratinjau, lalu konfirmasi menjadi keanggotaan | Membangun profil/rekomendasi dari consent → **Modul 12** (`BuildProfile` hanya *membaca*) |
| Kontrak baca `ActiveConsentChecker` untuk modul lain | Kelas bimbingan & enrollment → **Modul 13** (lihat catatan di bawah) |
| Policy kepemilikan: wali hanya anaknya yang terverifikasi | Notifikasi email/WA sebagai infrastruktur umum → `Infrastructure/Shared/Notifications` |

> **Jangan tertukar dua "kelas".** `classrooms` pada modul ini adalah **rombel sekolah** hasil impor roster. `ClassSession` pada Modul 13 adalah **kelas bimbingan** (online/offline) milik `PartnerServices`. Keduanya berbeda agregat, berbeda pemilik, dan tidak saling bergantung langsung.

## 2. Struktur file khusus Modul 02

Hanya jalur `Identity` yang berubah/ditambah pada modul ini. Berkas Modul 01 yang tidak berubah tidak diulang satu per satu; yang berubah ditandai **[Diperluas]**.

```text
app/
├─ Domain/Identity/
│  ├─ User.php                              [Modul 01] entity akun
│  ├─ GuardianLink.php                       [Baru] tautan wali–anak (pending → verified)
│  ├─ Consent.php                            [Baru] izin per tujuan (versi, pemberian, pencabutan)
│  ├─ SchoolMembership.php                   [Baru] keanggotaan pengguna pada sekolah/kelas
│  ├─ Classroom.php                          [Baru] rombel sekolah (usulan turunan, §3.1)
│  ├─ GrantConsent.php                       [Baru] Domain Service — invariant pemberian izin
│  ├─ RevokeConsent.php                      [Baru] Domain Service — invariant pencabutan izin
│  ├─ GuardianLinkRepository.php             [Baru] interface penyimpanan
│  ├─ ConsentRepository.php                  [Baru] interface penyimpanan
│  ├─ SchoolMembershipRepository.php         [Baru] interface penyimpanan
│  ├─ ClassroomRepository.php                [Baru] interface penyimpanan
│  └─ Events/
│     ├─ GuardianLinkVerified.php            [Baru]
│     ├─ ConsentGranted.php                  [Baru]
│     └─ ConsentRevoked.php                  [Baru — sudah disebut di arsitektur §2]
│
├─ Application/Identity/
│  ├─ UseCases/
│  │  ├─ InviteGuardian.php                  [Baru] buat tautan pending + kirim undangan
│  │  ├─ VerifyGuardianLink.php              [Baru] terima undangan → verified
│  │  ├─ RecordGuardianConsent.php           [Baru] orkestrasi GrantConsent (aksi "GrantConsent" di Modul_Garuda)
│  │  ├─ RevokeGuardianConsent.php           [Baru] orkestrasi RevokeConsent (aksi "RevokeConsent" di Modul_Garuda)
│  │  ├─ PreviewClassRosterImport.php        [Baru] parse file → pratinjau, tanpa menyimpan
│  │  └─ ConfirmClassRosterImport.php        [Baru] konfirmasi pratinjau → classroom + membership
│  ├─ Queries/
│  │  ├─ ListVerifiedChildrenForGuardian.php [Baru] anak terverifikasi milik wali yang login
│  │  ├─ ListStudentConsents.php             [Baru] status consent per tujuan untuk satu anak
│  │  ├─ GetActiveConsentsForStudent.php     [Baru] bacaan lintas modul (Modul 08 & 12)
│  │  └─ GetClassRoster.php                  [Baru] anggota satu rombel untuk operator sekolah
│  ├─ DTOs/
│  │  ├─ GuardianChildData.php               [Baru] anak + status tautan
│  │  ├─ ConsentData.php                     [Baru] tujuan, versi, status, waktu
│  │  ├─ RosterImportPreviewData.php         [Baru] ringkasan + baris pratinjau
│  │  └─ RosterImportRowData.php             [Baru] satu baris + status valid/peringatan/gagal
│  └─ Contracts/
│     ├─ ActiveConsentChecker.php            [Baru] kontrak baca consent untuk Assessment/Learning
│     ├─ GuardianNotifier.php                [Baru] kontrak kirim undangan
│     └─ RosterParser.php                    [Baru] kontrak parse file impor (CSV/XLSX)
│
├─ Infrastructure/Identity/
│  ├─ Database/
│  │  ├─ UserModel.php                       [Modul 01]
│  │  ├─ GuardianLinkModel.php               [Baru] tabel guardian_links
│  │  ├─ ConsentModel.php                    [Baru] tabel consents
│  │  ├─ SchoolMembershipModel.php           [Baru] tabel school_memberships
│  │  ├─ ClassroomModel.php                  [Baru] tabel classrooms
│  │  ├─ EloquentUserRepository.php          [Modul 01]
│  │  ├─ EloquentGuardianLinkRepository.php  [Baru]
│  │  ├─ EloquentConsentRepository.php       [Baru]
│  │  ├─ EloquentSchoolMembershipRepository.php [Baru]
│  │  └─ EloquentClassroomRepository.php     [Baru]
│  ├─ Auth/                                  [Modul 01] SpatiePermissionProvider — tak berubah
│  │  └─ SpatiePermissionProvider.php
│  ├─ Import/
│  │  └─ SpreadsheetRosterParser.php         [Baru] implementasi RosterParser
│  └─ Notifications/
│     └─ LaravelGuardianNotifier.php         [Baru] implementasi GuardianNotifier via Laravel Notification
│
├─ Http/
│  ├─ Controllers/Identity/
│  │  ├─ SessionController.php               [Modul 01] GET /dasbor — tak berubah
│  │  ├─ GuardianConsentController.php       [Baru] daftar anak, beri & cabut persetujuan
│  │  ├─ GuardianInvitationController.php    [Baru] kirim undangan & terima undangan
│  │  └─ ClassRosterController.php           [Baru] pratinjau impor, konfirmasi, tampilkan roster
│  ├─ Requests/Identity/
│  │  ├─ GrantConsentRequest.php             [Baru] purpose + notice_version
│  │  ├─ RevokeConsentRequest.php            [Baru]
│  │  ├─ InviteGuardianRequest.php           [Baru] siswa + kontak wali
│  │  ├─ RosterImportPreviewRequest.php      [Baru] validasi file unggahan
│  │  └─ ConfirmRosterImportRequest.php      [Baru] referensi file + label kelas + baris terkonfirmasi
│  └─ Resources/Identity/                    [Nanti — Modul 16] hanya bila ada kontrak JSON
│
├─ Policies/Identity/
│  ├─ UserPolicy.php                         [Modul 01]
│  ├─ GuardianLinkPolicy.php                [Baru] wali hanya tautannya sendiri; operator sekolah hanya siswa sekolahnya
│  ├─ ConsentPolicy.php                      [Baru] beri/cabut hanya wali terverifikasi dari anak itu
│  └─ SchoolMembershipPolicy.php             [Baru] operator hanya mengelola sekolahnya
├─ Providers/
│  └─ IdentityServiceProvider.php            [Diperluas] binding repository/kontrak baru Modul 02
└─ Models/User.php                           [Modul 01] pointer tipis — tak berubah

routes/
├─ web.php                                   [Modul 01] auth + require web/identity.php
└─ web/identity.php                          [Diperluas] + route wali/persetujuan & roster (§3.4)

resources/js/
├─ pages/identity/
│  ├─ dashboard.tsx                          [Modul 01]
│  ├─ guardian-consent.tsx                   [Baru] persetujuan per tujuan (layar utama §8.02)
│  ├─ guardian-invitation.tsx                [Baru] form undang wali & halaman terima undangan
│  └─ class-roster-import.tsx                [Baru] unggah → pratinjau → konfirmasi
├─ features/identity/
│  ├─ consent-panel.tsx                      [Baru] kartu per tujuan: status + beri/cabut
│  └─ roster-import-table.tsx                [Baru] tabel pratinjau dengan status per baris
├─ types/identity.ts                         [Diperluas] GuardianChild, ConsentSummary, RosterPreviewRow
└─ lib/permissions.ts                        [Modul 01] helper can — tak berubah

database/
├─ migrations/
│  ├─ *_create_identity_guardian_links_table.php   [Baru]
│  ├─ *_create_identity_consents_table.php         [Baru]
│  ├─ *_create_identity_classrooms_table.php       [Baru]
│  └─ *_create_identity_school_memberships_table.php [Baru]
├─ seeders/Identity/
│  └─ RolePermissionSeeder.php               [Diperluas] + permission Modul 02 (§3.6)
└─ factories/
   ├─ UserFactory.php                        [Modul 01]
   ├─ GuardianLinkFactory.php                [Baru] state verified/pending untuk test
   └─ ConsentFactory.php                     [Baru] state active/revoked untuk test

tests/
├─ Feature/Identity/
│  ├─ DashboardAuthorizationTest.php         [Modul 01] tetap dijalankan
│  ├─ GuardianInvitationTest.php             [Baru] pending tidak memberi akses; terima → verified
│  ├─ GuardianConsentTest.php                [Baru] beri/cabut; siswa tidak bisa setuju sendiri
│  └─ ClassRosterImportTest.php              [Baru] pratinjau tidak menyimpan; konfirmasi idempotent
├─ Unit/Domain/Identity/
│  ├─ GuardianLinkTest.php                   [Baru] transisi status & kedaluwarsa undangan
│  ├─ ConsentTest.php                        [Baru] status aktif & invariant pencabutan
│  └─ GrantRevokeConsentTest.php             [Baru] domain service dengan repository palsu
└─ Arch/IdentityLayerTest.php                [Modul 01, Diperluas] batas lapisan diperiksa untuk kelas baru
```

**Aturan penamaan** sama seperti Modul 01: `PascalCase` di PHP, `kebab-case` di frontend/route, `snake_case` di migration. Nama `GrantConsent`/`RevokeConsent` pada baris Modul 02 di *Modul_Garuda_Cerdas.md* adalah **nama aksi bisnis**; pada kode ia dipecah menjadi *domain service* (aturan, `Domain/Identity/`) + *use case aplikasi* (orkestrasi & transaksi, `Application/Identity/UseCases/`) agar tidak terjadi tabrakan nama dalam satu namespace.

## 3. Penjelasan per lapisan

### 3.1 `app/Domain/Identity/` — tautan, izin, dan keanggotaan

| Berkas | Tanggung jawab & invariant utama |
|---|---|
| `GuardianLink.php` | Tautan satu wali ↔ satu siswa. Status `pending → verified` (dan `rejected` bila ditolak). Metode `verify(at, by)` hanya sah dari `pending`; undangan kedaluwarsa tidak dapat diterima. **Hanya tautan `verified` yang memberi hak melihat anak.** |
| `Consent.php` | Izin per **tujuan** (`purpose`) untuk satu anak: `notice_version`, `granted_at`, `granted_by`, `revoked_at`, `revoked_by`. Status aktif = sudah diberikan dan belum dicabut. Metode `revoke(at, by)` menandai pencabutan; pencabutan kedua tidak mengubah data (idempotent). |
| `GrantConsent.php` *(Domain Service)* | Menegakkan aturan pemberian: pemberi harus wali dengan `GuardianLink` **verified** ke anak tersebut; tujuan harus termasuk daftar tujuan yang sah; versi pemberitahuan wajib dicatat. Menghasilkan `Consent` baru. |
| `RevokeConsent.php` *(Domain Service)* | Menegakkan pencabutan: hanya wali terverifikasi yang sama yang dapat mencabut; mencatat waktu & pemberi cabut. Merekam riwayat — baris lama tidak dihapus. |
| `SchoolMembership.php` | Keanggotaan satu pengguna pada satu sekolah dan (opsional) satu rombel: `school_id`, `classroom_id`, peran/status keanggotaan, `joined_at`. Satu pengguna hanya punya satu keanggotaan aktif per sekolah. |
| `Classroom.php` | Rombel sekolah: `school_id`, label/nama kelas, tahun ajaran. *Usulan turunan:* arsitektur §8.02 mencantumkan tabel `classrooms` tetapi tidak menamai kelas domainnya di pohon §2 (pohon itu contoh, bukan daftar lengkap); kelas ini mengikuti pola entity yang sama. |
| `*Repository.php` (interface) | `GuardianLinkRepository`, `ConsentRepository`, `SchoolMembershipRepository`, `ClassroomRepository` — kebutuhan baca/tulis per agregat, mengikuti pola `UserRepository` Modul 01. |
| `Events/` | `GuardianLinkVerified`, `ConsentGranted`, `ConsentRevoked` (disebut eksplisit di arsitektur §2) — bukti kejadian untuk audit Modul 16. |

**Daftar tujuan consent (contoh usulan, finalisasi produk & hukum):**

| `purpose` | Arti | Pembaca lintas modul |
|---|---|---|
| `exam_attempt` | Anak diizinkan mengikuti try out/tes | Modul 08 `StartAttempt` |
| `profile_recommendation` | Data hasil dipakai menyusun profil & rekomendasi (izin khusus) | Modul 12 `BuildProfile` |

Daftar ini **tidak** dikarang diam-diam di kode: nilainya menjadi konstanta/enum domain yang disepakati pemilik produk dan penanggung jawab hukum (sejalan risiko PP Tunas pada proposal). Modul 02 hanya menyediakan mekanismenya.

**Catatan `schools`.** §8.02 tidak mencantumkan tabel `schools`; pada modul ini `school_id` diperlakukan sebagai rujukan sekolah penyelenggara. Bila pemilik produk memutuskan master data sekolah masuk aplikasi, tabel dan entity `School` ditambahkan mengikuti pola yang sama — keputusan itu dicatat, bukan diasumsikan di sini.

### 3.2 `app/Application/Identity/` — undangan, consent, dan impor roster

| Berkas | Tanggung jawab |
|---|---|
| `UseCases/InviteGuardian.php` | Membuat `GuardianLink` berstatus `pending` untuk siswa + kontak wali, menerbitkan token undangan (plaintext hanya pada tautan yang dikirim; hash-nya yang disimpan), lalu mengirim undangan lewat kontrak `GuardianNotifier`. |
| `UseCases/VerifyGuardianLink.php` | Wali yang login (role wali dari Modul 01) menerima undangan: memeriksa token & masa berlaku, memanggil `GuardianLink::verify()`, menyimpan, menghapus hash token (sekali pakai). |
| `UseCases/RecordGuardianConsent.php` | Orkestrasi aksi beri izin: memuat tautan terverifikasi → `GrantConsent` (domain) → simpan `Consent` baru → event `ConsentGranted`. Seluruhnya dalam satu transaksi. Inilah separuh aksi `GrantConsent` pada tabel modul sumber. |
| `UseCases/RevokeGuardianConsent.php` | Orkestrasi pencabutan: memuat consent aktif → `RevokeConsent` (domain) → simpan → event `ConsentRevoked`. Setelah commit, `GetActiveConsentsForStudent` tidak lagi mengembalikan tujuan tersebut — inilah yang membuat "pencabutan memengaruhi aksi berikutnya". |
| `UseCases/PreviewClassRosterImport.php` | Mem-parse file unggahan lewat kontrak `RosterParser`, mencocokkan baris dengan akun siswa yang sudah ada, lalu mengembalikan `RosterImportPreviewData` (ringkasan + status per baris). **Tidak menyimpan apa pun** selain file sementara di storage privat. |
| `UseCases/ConfirmClassRosterImport.php` | Menerima pratinjau terkonfirmasi: dalam satu transaksi membuat/mengambil `Classroom` lalu `SchoolMembership` per baris valid. Konfirmasi yang sama yang dikirim ulang tidak menggandakan keanggotaan (idempotent lewat keunikan & pemeriksaan domain). |
| `Queries/ListVerifiedChildrenForGuardian.php` | Daftar anak untuk wali yang login — **hanya** yang `GuardianLink`-nya `verified`. Tautan `pending` tidak muncul. Inilah penegak kriteria pertama di lapisan baca. |
| `Queries/ListStudentConsents.php` | Status consent per tujuan untuk satu anak (layar `guardian-consent`). Memerlukan Policy `ConsentPolicy::view`. |
| `Queries/GetActiveConsentsForStudent.php` | Consent yang sedang aktif untuk daftar tujuan tertentu. Dipakai internal dan oleh kontrak lintas modul di bawah. |
| `Queries/GetClassRoster.php` | Anggota satu rombel milik sekolah operator yang login (Policy `SchoolMembershipPolicy`). |
| `Contracts/ActiveConsentChecker.php` | **Kontrak baca lintas konteks:** `hasActiveConsent(studentId, purpose): bool`. Modul 08 dan 12 bergantung pada kontrak ini — bukan pada tabel `consents`. Implementasinya membaca `ConsentRepository`. |
| `Contracts/GuardianNotifier.php` | `sendInvitation(student, tokenUrl)` — Application tidak tahu email/WA. |
| `Contracts/RosterParser.php` | `parse(UploadedFile): RosterImportRowData[]` — format file tidak bocor ke Application. |
| `DTOs/*` | `GuardianChildData`, `ConsentData`, `RosterImportPreviewData`, `RosterImportRowData` — bentuk data yang menyeberangi batas lapisan ke HTTP/React (dicerminkan di `types/identity.ts`). |

Format baris impor yang diusulkan (finalisasi bersama operator sekolah): nama siswa, email akun siswa, label kelas. Pencocokan memakai **email akun yang sudah ada**; baris yang tidak cocok ditandai `error` pada pratinjau dan **tidak** dibuatkan akun diam-diam oleh impor — akun siswa dibuat lewat alur pendaftaran/undangan Modul 01.

### 3.3 `app/Infrastructure/Identity/` — model, parser, dan notifikasi

| Berkas | Tanggung jawab |
|---|---|
| `Database/*Model.php` | Model Eloquent `guardian_links`, `consents`, `classrooms`, `school_memberships` sesuai §8.02. |
| `Database/Eloquent*Repository.php` | Implementasi interface domain: pemetaan model ↔ entity, query aktif/terverifikasi, dan penegakan *satu consent aktif per (wali, anak, tujuan)* pada saat simpan. |
| `Import/SpreadsheetRosterParser.php` | Implementasi `RosterParser` untuk CSV/XLSX (adapter teknologi di dalam konteks, sejajar `AI/` dan `Payments/` pada konteks lain). File besar dapat diproses job kemudian; pilot sinkron cukup. |
| `Notifications/LaravelGuardianNotifier.php` | Implementasi `GuardianNotifier` memakai Laravel Notification (email; WA bila kanal tersedia dari `Infrastructure/Shared/Notifications`). |
| `Auth/SpatiePermissionProvider.php` | **[Modul 01] tidak berubah** — pemeriksaan role/permission tetap di sini. |

### 3.4 `app/Http/` — endpoint dan Policy

| Berkas / route | Metode & izin | Tanggung jawab |
|---|---|---|
| `GuardianConsentController@index` — `GET /wali/anak` | `can:consents.view` | Memanggil `ListVerifiedChildrenForGuardian`; mengirim daftar anak terverifikasi ke layar. |
| `GuardianConsentController@store` — `POST /anak/{student}/persetujuan` *(titik masuk §8.02)* | `can:consents.grant` + `ConsentPolicy::grant` | Memvalidasi `GrantConsentRequest` (`purpose`, `notice_version` diterima), memanggil `RecordGuardianConsent`, redirect kembali dengan status consent terbaru. |
| `GuardianConsentController@revoke` — `POST /anak/{student}/persetujuan/cabut` | `can:consents.revoke` + `ConsentPolicy::revoke` | Memanggil `RevokeGuardianConsent`. Route POST terpisah (bukan `DELETE`) disamakan dengan gaya aksi proyek; hasil akhirnya sama: consent tidak lagi aktif. |
| `GuardianInvitationController@store` — `POST /anak/{student}/wali/undangan` | `can:guardians.invite` | Memanggil `InviteGuardian` (siswa + kontak wali). |
| `GuardianInvitationController@show/@accept` — `GET /undangan-wali/{token}`, `POST /undangan-wali/{token}/terima` | `auth` (wali terdaftar) | Halaman terima undangan lalu `VerifyGuardianLink`. Token kedaluwarsa/sudah terpakai → 403/410 dengan pesan yang jelas. |
| `ClassRosterController@preview` — `POST /sekolah/impor-kelas/pratinjau` | `can:roster.import` + Policy sekolah | Memanggil `PreviewClassRosterImport`; hanya mengembalikan pratinjau. |
| `ClassRosterController@confirm` — `POST /sekolah/impor-kelas` | `can:roster.import` + Policy sekolah | Memanggil `ConfirmClassRosterImport` dari pratinjau yang ditinjau operator. |
| `ClassRosterController@show` — `GET /sekolah/kelas/{classroom}/anggota` | `can:roster.view` | Memanggil `GetClassRoster`. |
| `Policies/Identity/GuardianLinkPolicy.php` | — | Wali hanya boleh membaca/menerima tautan miliknya; operator sekolah hanya untuk siswa sekolahnya. |
| `Policies/Identity/ConsentPolicy.php` | — | Beri/cabut/liht consent: hanya wali dengan tautan **verified** ke anak itu. **Akun siswa tidak memiliki jalur ini** — siswa tidak dapat menyetujui profilnya sendiri, dan Policy menolaknya meski permission-nya salah diberikan. |
| `Policies/Identity/SchoolMembershipPolicy.php` | — | Operator hanya mengelola roster sekolah tempat ia menjadi anggota pengelola. |
| `Providers/IdentityServiceProvider.php` **[Diperluas]** | — | Menambah binding: empat repository baru, `ActiveConsentChecker`, `GuardianNotifier`, `RosterParser`; mendaftarkan tiga Policy baru. Provider yang sama dari Modul 01 — tidak dibuat provider kedua. |

### 3.5 Frontend (`resources/js/`)

| Berkas | Perilaku (dari baris Modul 02 di *Modul_Garuda_Cerdas.md*) |
|---|---|
| `pages/identity/guardian-consent.tsx` **[Baru — layar utama §8.02]** | Daftar anak terverifikasi; untuk anak terpilih, kartu per tujuan consent: keterangan tujuan, versi pemberitahuan, status (*Aktif sejak …*, *Belum diberikan*, *Dicabut pada …*), tombol **Setujui**/**Cabut** (`useForm`, tombol nonaktif saat `processing`, error dari props). |
| `pages/identity/guardian-invitation.tsx` **[Baru]** | Dua peran dalam satu folder layar: form operator mengundang wali (email/No. WA + siswa), dan halaman wali menerima undangan dari tautan. |
| `pages/identity/class-roster-import.tsx` **[Baru]** | Unggah file → **pratinjau** tabel baris (status valid/peringatan/gagal + alasan) → tombol konfirmasi. Pratinjau tidak pernah langsung menyimpan. |
| `features/identity/consent-panel.tsx` **[Baru]** | Komponen panel per anak/tujuan (`features/` = logika lokal fitur; halaman tetap target render Inertia). |
| `features/identity/roster-import-table.tsx` **[Baru]** | Tabel pratinjau & pemilihan baris; state lokal, tanpa request per ketikan. |
| `types/identity.ts` **[Diperluas]** | Tambahan `GuardianChild`, `ConsentSummary`, `RosterPreviewRow` yang mencerminkan DTO server. |

Menu/layout dari Modul 01 tidak berubah cara kerjanya: item menu baru (mis. *Persetujuan anak*, *Impor kelas*) muncul hanya bila `props.auth.can` untuk permission Modul 02 bernilai `true`. Penyembunyian tetap hanya tampilan — pengaman sesungguhnya adalah route middleware `can:` + Policy di server.

### 3.6 Database, seeder, dan permission

| migration / tabel | Kolom kunci & aturan |
|---|---|
| `*_create_identity_guardian_links_table.php` | `guardian_id`, `student_id`, `status` (`pending/verified/rejected`), `invited_at`, `invitation_token_hash` (nullable, dikosongkan setelah diterima), `invitation_expires_at`, `verified_at`, `verified_by`. Unik aktif per pasangan `(guardian_id, student_id)`. |
| `*_create_identity_consents_table.php` | `guardian_id`, `student_id`, `guardian_link_id`, `purpose`, `notice_version`, `granted_at`, `granted_by`, `revoked_at` (nullable), `revoked_by` (nullable). **Satu baris aktif per `(guardian_id, student_id, purpose)`** — pemberian setelah pencabutan adalah baris baru, riwayat lama dipertahankan. |
| `*_create_identity_classrooms_table.php` | `school_id`, `label`, `academic_year` (usulan). |
| `*_create_identity_school_memberships_table.php` | `user_id`, `school_id`, `classroom_id` (nullable), `status`, `joined_at`. Unik aktif per `(user_id, school_id)`. |

`RolePermissionSeeder` **[Diperluas dari Modul 01]** menambah permission berikut (tetap *guard* `web`, idempotent, cache Spatie dikosongkan setelah berjalan):

| Permission | Role contoh penerima | Dipakai untuk |
|---|---|---|
| `consents.view` | wali | daftar anak & status consent-nya |
| `consents.grant` / `consents.revoke` | wali | beri/cabut persetujuan (tetap diperiksa Policy per anak) |
| `guardians.invite` | operator sekolah | mengirim undangan wali |
| `roster.import` / `roster.view` | operator sekolah | pratinjau/konfirmasi impor dan lihat roster |

Role `wali` dan `operator-sekolah` (nama kanonis matriks Modul 01 §5.3) sudah dibuat `RolePermissionSeeder` Modul 01; perluasan di sini mendaftarkan permission Modul 02 secara **aditif** — `firstOrCreate` + `givePermissionTo`, cache Spatie dikosongkan sebelum/sesudah — mengikuti pola wajib Modul 01 §5.2, tanpa `syncPermissions` pada role bersama.

### 3.7 Pengujian

| Berkas | Yang dibuktikan |
|---|---|
| `tests/Feature/Identity/GuardianInvitationTest.php` | Undangan membuat tautan `pending`; wali **tidak** melihat anak itu pada `GET /wali/anak`; penerimaan dengan token valid mengubahnya menjadi `verified` dan anak mulai terlihat; token kedaluwarsa/sudah dipakai ditolak. |
| `tests/Feature/Identity/GuardianConsentTest.php` | Wali terverifikasi memberi consent (`purpose` + `notice_version` tersimpan); consent muncul pada `ListStudentConsents`; **siswa tidak dapat memberi consent untuk dirinya sendiri** (403); wali anak lain tidak dapat memberi/cabut (403). |
| `tests/Unit/Domain/Identity/GrantRevokeConsentTest.php` | Domain service menolak pemberian tanpa tautan verified; pencabutan dua kali idempotent; pemberian setelah pencabutan menghasilkan consent aktif baru. |
| `tests/Unit/Domain/Identity/GuardianLinkTest.php` / `ConsentTest.php` | Transisi status tautan dan status aktif consent tanpa database. |
| `tests/Feature/Identity/ClassRosterImportTest.php` | Pratinjau tidak menulis `school_memberships`/`classrooms`; baris tidak cocok berstatus `error`; konfirmasi menulis classroom + membership; konfirmasi ulang tidak menggandakan; operator sekolah lain ditolak (403). |
| `tests/Integration/ConsentGateTest.php` **[Nanti — bersama Modul 08]** | Bukti lintas modul: setelah consent `exam_attempt` dicabut, `StartAttempt` menolak; setelah diberikan kembali, dapat mulai. File ini dibuat saat Modul 08 dibangun, bukan sekarang. |
| `tests/Arch/IdentityLayerTest.php` **[Diperluas]** | Aturan Modul 01 diperiksa juga untuk kelas baru: `Domain` tanpa `Illuminate\*`, controller tidak menyentuh model Eloquent langsung, modul lain membaca consent hanya melalui `ActiveConsentChecker`. |

## 4. Alur utama

### 4.1 Undangan → terverifikasi → terlihat

```text
Operator sekolah → POST /anak/{student}/wali/undangan     (can:guardians.invite)
        → InviteGuardian: GuardianLink pending + token (hash disimpan, tautan dikirim)
Wali (sudah login, role wali) → GET /undangan-wali/{token} → halaman terima
        → POST /undangan-wali/{token}/terima
        → VerifyGuardianLink: token sah & belum kedaluwarsa → status verified
        → ListVerifiedChildrenForGuardian kini memuat anak itu pada GET /wali/anak
```

Selama statusnya `pending`, tautan tidak memberi hak lihat apa pun — inilah penegakan kriteria pertama.

### 4.2 Beri dan cabut persetujuan per tujuan

```text
Wali terverifikasi → POST /anak/{student}/persetujuan     (purpose, notice_version)
        → ConsentPolicy::grant ✔
        → RecordGuardianConsent → GrantConsent (domain) → baris consents aktif baru
Modul 08/12 kemudian → ActiveConsentChecker::hasActiveConsent(student, purpose) = true

Wali terverifikasi → POST /anak/{student}/persetujuan/cabut
        → ConsentPolicy::revoke ✔
        → RevokeGuardianConsent → RevokeConsent (domain) → revoked_at/by terisi
Modul 08/12 → hasActiveConsent(...) = false pada aksi berikutnya ✔ (kriteria kedua)
```

### 4.3 Impor kelas: pratinjau dulu, simpan kemudian

```text
Operator sekolah → unggah file → POST /sekolah/impor-kelas/pratinjau
        → PreviewClassRosterImport mem-parse & mencocokkan (tanpa menulis DB)
        → layar class-roster-import menampilkan baris valid/peringatan/gagal
Operator meninjau → POST /sekolah/impor-kelas
        → ConfirmClassRosterImport (satu transaksi): classrooms + school_memberships
        → GetClassRoster menampilkan hasilnya pada GET /sekolah/kelas/{classroom}/anggota
```

## 5. Cara modul lain membaca hasil Modul 02

| Pembaca | Memakai | Untuk apa | Dilarang |
|---|---|---|---|
| Modul 08 `StartAttempt` (Assessment) | `Application/Identity/Contracts/ActiveConsentChecker` dengan `purpose = exam_attempt` | Menolak mulai tes bila izin dicabut/belum diberikan | Query langsung ke tabel `consents` |
| Modul 12 `BuildProfile` (Learning) | Kontrak yang sama dengan `purpose = profile_recommendation` | Izin khusus profil — tanpa consent aktif, profil tidak dibangun (status "data kurang/izin tidak ada") | Membaca riwayat consent mentah |
| Modul 10 laporan | `SchoolMembership`/`GetClassRoster` via query Identity | Wali hanya anak terverifikasi; sekolah hanya rosternya | Mengambil daftar siswa dari tabel `users` tanpa pemeriksaan keanggotaan |

Arah dependensi dijaga satu arah: `Assessment`/`Learning` mengenal **kontrak** Identity; implementasinya hidup di `Infrastructure/Identity`. `Identity` sendiri tidak mengenal Assessment maupun Learning.

## 6. Urutan implementasi Modul 02

1. **Pastikan fondasi Modul 01 jalan:** role `wali` dan operator sekolah terdaftar, `SessionController`/dasbor dan prop `can` bekerja, `IdentityServiceProvider` terdaftar.
2. **Domain dulu:** entity + invariant + domain service + interface repository, diuji unit (tanpa database).
3. **Migration & infrastruktur:** empat migration §8.02, model Eloquent, repository, parser roster, notifier.
4. **Application:** keenam use case, empat query, DTO, dan kontrak `ActiveConsentChecker`/`GuardianNotifier`/`RosterParser`; perluas binding di `IdentityServiceProvider`.
5. **HTTP & layar:** tiga controller, Form Request, tiga Policy, route pada `routes/web/identity.php` **[Diperluas]**, lalu tiga layar `pages/identity/` + dua komponen `features/identity/`.
6. **Seeder & bukti:** perluas `RolePermissionSeeder` dengan permission §3.6, lalu jalankan test §3.7 — khususnya dua kriteria selesai: anak tak terverifikasi tidak terlihat wali, dan consent yang dicabut memengaruhi pemeriksaan berikutnya.

## 7. Kriteria selesai (pemetaan ke Modul_Garuda_Cerdas.md)

| Kriteria sumber | Bukti pada modul ini |
|---|---|
| "GuardianLink, Consent, SchoolMembership; GrantConsent, RevokeConsent" | Entity + domain service + use case pada §3.1–§3.2; aksi sumber dipecah menjadi domain service (`GrantConsent`/`RevokeConsent`) dan orkestrasi (`RecordGuardianConsent`/`RevokeGuardianConsent`). |
| "Undangan wali, persetujuan per tujuan, impor kelas dengan pratinjau" | `GuardianInvitationController` + `guardian-invitation.tsx`; `GuardianConsentController` + `guardian-consent.tsx`; `ClassRosterController@preview` + `class-roster-import.tsx`. |
| "Wali hanya dapat melihat anak terverifikasi" | `ListVerifiedChildrenForGuardian` menyaring `status = verified`; dibuktikan `GuardianInvitationTest` (tautan pending tidak terlihat). |
| "Pencabutan izin memengaruhi aksi berikutnya" | `RevokeConsent` mengisi `revoked_at/by`; `ActiveConsentChecker` langsung mengembalikan `false` sesudahnya; bukti lintas modul penuh bersama `StartAttempt` pada test integrasi Modul 08. |

## 8. Keputusan turunan yang perlu disahkan pemilik produk

Item berikut berasal dari dokumen sumber sebagai *ruang keputusan*, bukan angka proposal — dicatat agar tidak dianggap sudah final:

1. **Daftar `purpose` consent** — contoh `exam_attempt` dan `profile_recommendation` pada §3.1 mengikuti dua pembaca yang disebut arsitektur §8.02 (`StartAttempt`, `BuildProfile`); penambahan tujuan lain (mis. berbagi hasil ke sekolah) adalah keputusan produk/hukum.
2. **Arti "terverifikasi" pada pilot** — cukup tautan undangan sekali pakai + wali sudah login sebagai role `wali`. Penguatan identitas lanjutan (mis. OTP/WhatsApp, verifikasi sekolah) adalah pengembangan berikutnya, bukan syarat pilot.
3. **Tabel master `schools`** tidak tercantum di §8.02 — `school_id` diperlakukan sebagai rujukan eksternal sampai keputusan dibuat (§3.1).
4. **Format & pencocokan impor** — kolom file dan kunci pencocokan (diusulkan: email akun siswa) disahkan bersama operator sekolah; akun tidak dibuat diam-diam dari baris impor.
5. **Kanal undangan** — email sebagai bawaan; WhatsApp memakai `Infrastructure/Shared/Notifications` bila kanal tersebut tersedia.

## Referensi

- [Arsitektur_Laravel_Garuda_Cerdas.md](../Arsitektur_Laravel_Garuda_Cerdas.md) — §2 struktur folder, §3 pemetaan domain, §8.02 spesifikasi modul ini, §8.01 untuk fondasi akun & izin.
- [Modul_Garuda_Cerdas.md](../Modul_Garuda_Cerdas.md) — baris modul 02 pada tabel peta modul dan urutan pembangunan.
- [Akun dan otorisasi — Identity.md](Akun dan otorisasi — Identity.md) — Modul 01: sesi web, Spatie, Policy, dan prop `can` yang menjadi prasyarat modul ini.
