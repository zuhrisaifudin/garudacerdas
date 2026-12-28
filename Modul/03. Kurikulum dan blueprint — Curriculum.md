# Kurikulum dan blueprint — Curriculum (Modul 03)

**Konteks bisnis:** `Curriculum` · **Modul:** 03 · **Dependensi:** Modul 01 (Akun dan otorisasi)
**Sumber:** [Arsitektur_Laravel_Garuda_Cerdas.md](../Arsitektur_Laravel_Garuda_Cerdas.md) §2 (struktur folder), §3 (pemetaan domain ↔ modul), §8.03 (spesifikasi modul 03); [Modul_Garuda_Cerdas.md](../Modul_Garuda_Cerdas.md) baris 03; fondasi izin dari [Akun dan otorisasi — Identity.md](Akun dan otorisasi — Identity.md).
**Kriteria selesai (Modul_Garuda_Cerdas.md):** versi terbit terkunci; perubahan berlaku untuk edisi baru.

Dokumen ini adalah turunan detail dari arsitektur untuk satu konteks baru: **di mana setiap berkas Modul 03 tinggal di bawah `Curriculum/`, apa tanggung jawabnya, dan bagaimana modul lain mengonsumsi blueprint tanpa menyentuh tabelnya langsung**.

Legenda status berkas: **[Starter]** bawaan starter kit · **[Modul 01]** sudah dibuat pada modul fondasi · **[Baru]** dibuat pada Modul 03 · **[Nanti]** lokasi dicatat sekarang, diisi modul lain · **[Usulan turunan]** tidak disebut eksplisit di §8.03, ditambahkan mengikuti pola yang sama (ditandai agar terlihat sebagai keputusan, bukan fakta sumber).

---

## 1. Tujuan dan batas modul

Modul 01 menjawab *siapa penggunanya* dan Modul 02 menjawab *wali/sekolah mana*. Modul 03 adalah konteks bisnis pertama yang berdiri sendiri dan menjawab: **tes ini bentuknya seperti apa, dan indikator apa yang harus dipenuhi soalnya?**

Struktur jawabannya berjenjang: `Level` (jenjang) → `Subject` (mata pelajaran) → `Competency` (kompetensi) → `Indicator` (indikator). Di atas struktur itu, koordinator menyusun **`BlueprintVersion`** — satu paket format tes (seksi, durasi, kuota per indikator, bentuk soal) yang begitu **diterbitkan akan dibekukan**: edisi ujian menyimpan ID versi terbitnya, dan perubahan apa pun hanya berlaku untuk versi/edisi baru.

| Di dalam ruang lingkup Modul 03 | Di luar ruang lingkup (modul pemiliknya) |
|---|---|
| Data referensi: jenjang, mapel, kompetensi, indikator | Akun, role/permission, prop `can` → **Modul 01** |
| Penyusunan draf blueprint & slot kuota per indikator | Isi dan kualitas soal per indikator → **Modul 04–06** (QuestionBank) |
| Penerbitan (`PublishBlueprint`) dengan pemeriksaan total slot vs target per seksi dan penandaan kekurangan stok | Memilih butir aktual ke dalam sesi → **Modul 08** (`StartAttempt` membaca slot terbit) |
| Editor kuota React/Inertia + indikator kekurangan stok | Edisi ujian yang menunjuk versi blueprint → **Modul 07/08** (hanya menyimpan ID) |
| Kontrak baca stok soal per indikator (`QuestionStockChecker`) | Stok itu sendiri (butir lolos kurasi/kalibrasi) → **Modul 06** |

**Prinsip kunci:** format tes (jumlah soal, durasi, seksi, bentuk) adalah **data blueprint**, bukan konstanta di kode. Koordinator mengubah format dengan membuat versi draf baru — bukan dengan rilis perangkat lunak.

## 2. Struktur file khusus Modul 03

Hanya jalur `Curriculum/` yang ditampilkan, plus titik singgung seperlunya. Berkas konteks lain mengikuti dokumen Modul 01–02 dan pohon arsitektur §2.

```text
app/
├─ Domain/Curriculum/                        aturan murni PHP (tanpa Illuminate)
│  ├─ Level.php                              [Baru] jenjang (SD/SMP/SMA) — kode & label
│  ├─ Subject.php                            [Baru] mata pelajaran pada satu jenjang
│  ├─ Competency.php                         [Baru] kompetensi pada satu mata pelajaran
│  ├─ Indicator.php                          [Baru] indikator target soal pada satu kompetensi
│  ├─ BlueprintVersion.php                   [Baru] agregat: draf → terbit (terkunci) → arsip
│  ├─ BlueprintSlot.php                      [Baru] kuota satu indikator dalam satu seksi
│  ├─ PublishBlueprint.php                    [Baru] Domain Service — invariant penerbitan
│  ├─ SubjectRepository.php                  [Baru] interface data referensi
│  ├─ IndicatorRepository.php                [Baru] interface data referensi
│  └─ BlueprintVersionRepository.php         [Baru] interface penyimpanan agregat (+ slot)
│
├─ Application/Curriculum/
│  ├─ UseCases/
│  │  ├─ CreateBlueprintVersion.php          [Baru] buat draf kosong pada satu jenjang
│  │  ├─ UpdateBlueprintSlots.php            [Baru] ganti slot draf dalam satu transaksi
│  │  └─ PublishBlueprintVersion.php         [Baru] orkestrasi PublishBlueprint (domain)
│  ├─ Queries/
│  │  ├─ ListBlueprintVersions.php           [Baru] daftar versi per jenjang & status
│  │  ├─ GetBlueprintEditorData.php          [Baru] satu draf + pohon mapel/kompetensi/indikator + stok
│  │  └─ GetPublishedBlueprint.php           [Baru] bacaan versi terbit untuk Modul 07/08
│  ├─ DTOs/
│  │  ├─ BlueprintEditorData.php             [Baru] cermin layar editor
│  │  ├─ BlueprintSlotData.php               [Baru] satu slot + nama indikator & status stok
│  │  └─ CurriculumStructureData.php         [Baru] pohon Subject → Competency → Indicator
│  └─ Contracts/
│     └─ QuestionStockChecker.php            [Baru] stok butir lolos per indikator (impl. di QuestionBank)
│
├─ Infrastructure/Curriculum/
│  └─ Database/
│     ├─ LevelModel.php                      [Baru] tabel levels [Usulan turunan, §3.6]
│     ├─ SubjectModel.php                    [Baru] tabel subjects
│     ├─ CompetencyModel.php                 [Baru] tabel competencies
│     ├─ IndicatorModel.php                  [Baru] tabel indicators
│     ├─ BlueprintVersionModel.php           [Baru] tabel blueprint_versions
│     ├─ BlueprintSlotModel.php              [Baru] tabel blueprint_slots
│     ├─ EloquentSubjectRepository.php       [Baru]
│     ├─ EloquentIndicatorRepository.php     [Baru]
│     └─ EloquentBlueprintVersionRepository.php [Baru] simpan agregat + slot, kunci baris versi
│
├─ Http/
│  ├─ Controllers/Curriculum/
│  │  └─ BlueprintController.php             [Baru] index/store/show/update slot/publish (§8.03)
│  └─ Requests/Curriculum/
│     ├─ StoreBlueprintRequest.php           [Baru] level + label draf
│     ├─ UpdateBlueprintSlotsRequest.php     [Baru] array slot: seksi, durasi, indikator, kuota, bentuk
│     └─ PublishBlueprintRequest.php         [Baru] konfirmasi penerbitan (payload kecil)
├─ Policies/Curriculum/
│  └─ BlueprintPolicy.php                    [Baru] lihat vs ubah vs terbitkan; versi terbit tak bisa diubah
└─ Providers/
   └─ CurriculumServiceProvider.php          [Baru] binding repository Curriculum

routes/
└─ web/curriculum.php                         [Baru] seluruh route Modul 03 (§3.4), didaftarkan dari web.php

resources/js/
├─ pages/curriculum/
│  └─ blueprint-editor.tsx                   [Baru] layar utama §8.03: editor kuota + panel kekurangan stok
├─ features/curriculum/
│  ├─ blueprint-slot-editor.tsx              [Baru] tabel slot per seksi (kuota, durasi, bentuk soal)
│  └─ stock-shortage-panel.tsx               [Baru] daftar indikator dengan stok kurang dari kuota
└─ types/curriculum.ts                       [Baru] Level, Subject, Competency, Indicator, BlueprintSlot, …

database/
├─ migrations/
│  ├─ *_create_levels_table.php              [Usulan turunan, lihat §3.6]
│  ├─ *_create_subjects_table.php            [Baru — disebut di §8.03]
│  ├─ *_create_competencies_table.php        [Baru — disebut di §8.03]
│  ├─ *_create_indicators_table.php          [Baru — disebut di §8.03]
│  ├─ *_create_blueprint_versions_table.php  [Baru — disebut di §8.03]
│  └─ *_create_blueprint_slots_table.php     [Baru — disebut di §8.03]
├─ seeders/Curriculum/
│  ├─ CurriculumReferenceSeeder.php          [Baru] levels + subjects awal per jenjang
│  ├─ IndicatorSeeder.php                    [Baru] indikator awal dari tim akademik (data, bukan kode)
│  └─ CurriculumPermissionSeeder.php         [Baru] permission blueprint (guard web, §3.6)
└─ factories/
   └─ …Factory.php                            [Baru seperlunya] untuk test blueprint

tests/
├─ Feature/Curriculum/
│  ├─ BlueprintEditorTest.php                [Baru] koordinator membuka editor; peran lain 403
│  └─ BlueprintPublishTest.php               [Baru] terbit membekukan versi; kekurangan stok ditandai
├─ Unit/Domain/Curriculum/
│  ├─ BlueprintVersionTest.php               [Baru] agregat: total per seksi, kunci setelah terbit
│  └─ PublishBlueprintTest.php               [Baru] domain service dengan QuestionStockChecker palsu
└─ Arch/CurriculumLayerTest.php              [Baru] batas lapisan & larangan query langsung ke QuestionBank
```

**Aturan penamaan** sama seperti modul sebelumnya: `PascalCase` di PHP, `kebab-case` di frontend/route, `snake_case` di migration. Nama `PublishBlueprint` pada tabel sumber adalah **aksi bisnis**; pada kode ia dipecah menjadi *domain service* `PublishBlueprint` (invariant) + *use case* `PublishBlueprintVersion` (orkestrasi) — pola yang sama dengan `GrantConsent` pada Modul 02.

## 3. Penjelasan per lapisan

### 3.1 `app/Domain/Curriculum/` — struktur kurikulum & agregat blueprint

| Berkas | Tanggung jawab & invariant utama |
|---|---|
| `Level.php` | Jenjang tes: `code` stabil (`SD`, `SMP`, `SMA` — nilai data, bukan enum kode), `label`, urutan tampil. |
| `Subject.php` | Mata pelajaran milik satu jenjang. Atribut `category` usulan turunan (`wajib`/`pilihan`/`umum`) dipakai koordinator untuk mengelompokkan mapel SMA; nilai pastinya data awal, bukan aturan kode. |
| `Competency.php` | Kompetensi milik satu mapel — kelompok pengarah indikator. |
| `Indicator.php` | Indikator milik satu kompetensi: `code`, `statement` (rumusan kemampuan yang diukur), `defaultQuestionForm` (bentuk soal bawaan). Inilah target yang dirujuk penulis soal pada Modul 04. |
| `BlueprintVersion.php` | **Aggregate root.** Status perifasan `draft → published → archived`. Metode: `addSlot()`, `replaceSlots()`, `totalTargetForSection()`, `publish(at, by)`. Invariant: slot hanya dapat diubah saat `draft`; versi `published`/`archived` menolak perubahan **di domain** (bukan hanya di Policy). |
| `BlueprintSlot.php` | Kuota satu indikator: `sectionCode`+`sectionOrder`, `sectionDurationMinutes`, `indicatorId`, `targetCount`, `questionForm`. Satu indikator boleh muncul pada seksi berbeda; dalam seksi yang sama hanya sekali (unik per versi+seksi+indikator). |
| `PublishBlueprint.php` *(Domain Service)* | Menegakkan syarat terbit: versi masih `draft`; ada slot; setiap slot berkuota > 0 dan durasinya > 0; indikator terpilih masih aktif; **total slot per seksi ada** (bukan nol). Kekurangan stok tidak menggagalkan pemeriksaan domain — ia dikembalikan sebagai *peringatan terdata* untuk dicatat pada hasil terbit (§4.2). |
| `*Repository.php` | `SubjectRepository` & `IndicatorRepository` untuk data referensi; `BlueprintVersionRepository` menyimpan agregat beserta slotnya secara atomik. |

> **Pemodelan seksi.** §8.03 menyebut "seksi, durasi, kuota indikator" sebagai hal yang disusun koordinator, tetapi daftar penyimpanan hanya mengenal `blueprint_slots`. Pada pilot, seksi adalah **atribut slot** (`sectionCode`, urutan, durasi seksi yang diulang per baris seksi itu). Bila kelak seksi membutuhkan atribut milik sendiri (mis. instruksi per seksi), ia dapat diangkat menjadi entity `BlueprintSection` tanpa mengubah kontrak eksternal.

### 3.2 `app/Application/Curriculum/` — menyusun dan menerbitkan

| Berkas | Tanggung jawab |
|---|---|
| `UseCases/CreateBlueprintVersion.php` | Membuat draf kosong (`levelId`, `label`) oleh koordinator berwenang. |
| `UseCases/UpdateBlueprintSlots.php` | Menerima seluruh daftar slot draf dari editor lalu mengganti slot lama dalam satu transaksi, setelah Policy + domain memastikan versi masih `draft`. Mengganti sekaligus (bukan per baris) mencerminkan cara editor bekerja dan mencegah slot yatim. |
| `UseCases/PublishBlueprintVersion.php` | Memuat agregat → domain service `PublishBlueprint` → memeriksa stok per indikator lewat kontrak `QuestionStockChecker` → menandai versi `published` (`published_at`, `published_by`) dan menyimpan **ringkasan kekurangan stok saat terbit** pada hasil DTO. Sesudah commit, versi terkunci. |
| `Queries/ListBlueprintVersions.php` | Daftar versi per jenjang dengan status & label, untuk halaman awal editor koordinator. |
| `Queries/GetBlueprintEditorData.php` | Satu paket layar editor: draf terpilih + pohon `CurriculumStructureData` + per slot status stok (tersedia vs kuota). |
| `Queries/GetPublishedBlueprint.php` | Bacaan versi **terbit** beserta slotnya — kontrak baca yang dipakai Modul 07/08 saat edisi menunjuk versi ini. Berkas ini tidak menulis apa pun. |
| `Contracts/QuestionStockChecker.php` | `availableCount(indicatorId): int` — "berapa butir *lolos* (terbit dari kurasi Modul 06) yang tersedia untuk indikator ini". **Implementasinya bukan di Curriculum**: ia diimplementasikan di `Infrastructure/QuestionBank/Database/` oleh Provider QuestionBank (Modul 06), karena stok adalah milik QuestionBank. Selama Modul 06 belum ada, test memakai implementasi palsu dan editor menampilkan stok sebagai "belum terhubung" — bukan nol yang menyesatkan. |

### 3.3 `app/Infrastructure/Curriculum/Database/`

| Berkas | Tanggung jawab |
|---|---|
| `*Model.php` | Model Eloquent untuk `levels`, `subjects`, `competencies`, `indicators`, `blueprint_versions`, `blueprint_slots` sesuai §8.03 (relasi: Level→Subject→Competency→Indicator; BlueprintVersion→slot). |
| `EloquentBlueprintVersionRepository.php` | Menyimpan agregat: menulis versi dan seluruh slotnya dalam transaksi, mengunci baris versi saat perubahan slot/penerbitan agar dua koordinator tidak menerbitkan draf yang sama dua kali. |
| `EloquentSubjectRepository.php` / `EloquentIndicatorRepository.php` | Bacaan pohon struktur kurikulum untuk editor (eager load terbatas pada kolom yang ditampilkan DTO). |

Tidak ada adapter teknologi lain pada modul ini (tanpa AI, tanpa payment) — `Infrastructure/Curriculum/` hanya berisi `Database/`, sesuai pohon arsitektur §2.

### 3.4 `app/Http/` — endpoint dan Policy

Route `POST /blueprint/{version}/terbitkan` mengikuti §8.03 persis; route lain adalah usulan yang konsisten dengan gaya proyek (`/bank-soal`, `/dasbor`):

| Berkas / route | Metode & izin | Tanggung jawab |
|---|---|---|
| `BlueprintController@index` — `GET /kurikulum/blueprint` | `can:curriculum.blueprints.view` | Daftar versi (`ListBlueprintVersions`) → `Inertia::render('curriculum/blueprint-editor', …)`. |
| `BlueprintController@store` — `POST /kurikulum/blueprint` | `can:curriculum.blueprints.create` | `CreateBlueprintVersion` dari `StoreBlueprintRequest` (`level_id`, `label`). |
| `BlueprintController@update` — `PUT /kurikulum/blueprint/{version}/slot` | `can:curriculum.blueprints.update` + `BlueprintPolicy::update` | `UpdateBlueprintSlots` dari `UpdateBlueprintSlotsRequest`. Versi non-draf ditolak Policy **dan** domain (pertahanan berlapis). |
| `BlueprintController@publish` — `POST /blueprint/{version}/terbitkan` *(titik masuk §8.03)* | `can:curriculum.blueprints.publish` + `BlueprintPolicy::publish` | `PublishBlueprintVersion`; respons memuat ringkasan hasil termasuk daftar indikator kekurangan stok. |
| `Policies/Curriculum/BlueprintPolicy.php` | — | `view`: peran akademik berhak membaca struktur & versi terbit. `create/update/publish`: koordinator. `update` pada versi `published`/`archived` selalu `false`. |
| `Providers/CurriculumServiceProvider.php` | — | Binding tiga repository Curriculum. Kontrak `QuestionStockChecker` **sengaja tidak** diikat di sini — pengikatnya adalah Provider QuestionBank agar tidak ada DTO silang konteks yang salah tempat. |

### 3.5 Frontend (`resources/js/`)

| Berkas | Perilaku (dari baris Modul 03 di *Modul_Garuda_Cerdas.md*) |
|---|---|
| `pages/curriculum/blueprint-editor.tsx` **[Baru — layar utama §8.03]** | Dua wilayah: daftar/pilih versi blueprint (per jenjang, badge status) dan editor slot untuk versi terpilih. Mengirim perubahan dengan `useForm`; tombol simpan nonaktif saat `processing`. |
| `features/curriculum/blueprint-slot-editor.tsx` **[Baru]** | Tabel slot dikelompokkan per seksi: pilih mapel→kompetensi→indikator (`CurriculumStructureData`), atur kuota, durasi seksi, dan bentuk soal. State lokal React; tidak ada request per ketikan. |
| `features/curriculum/stock-shortage-panel.tsx` **[Baru]** | Panel "indikator kekurangan stok": setiap slot menampilkan kuota vs stok lolos; selisih ditandai jelas sebelum koordinator menekan terbitkan. Data berasal dari `GetBlueprintEditorData`, bukan hitungan browser. |
| `types/curriculum.ts` **[Baru]** | Cermin DTO server: `Level`, `Subject`, `Competency`, `Indicator`, `BlueprintSlot`, `BlueprintEditorData`. |

Menu dari Modul 01 membaca `props.auth.can` seperti biasa: koordinator melihat menu *Kurikulum*; peran lain yang hanya boleh membaca tidak melihat tombol buat/terbit — dan server tetap menolaknya lewat `can:` + Policy.

### 3.6 Database, seeder, dan permission

| migration / tabel | Kolom kunci & aturan |
|---|---|
| `*_create_subjects_table.php` | `level_id`, `code`, `name`, `category`, `active`. Unik `(level_id, code)`. |
| `*_create_competencies_table.php` | `subject_id`, `code`, `name`, `sort_order`. Unik `(subject_id, code)`. |
| `*_create_indicators_table.php` | `competency_id`, `code`, `statement`, `default_question_form`, `active`. Unik `(competency_id, code)` — kode indikator stabil karena dirujuk soal (Modul 04) dan generator (Modul 05). |
| `*_create_blueprint_versions_table.php` | `level_id`, `label`, `status` (`draft/published/archived`), `created_by`, `published_at`, `published_by`. Boleh ada banyak versi `published` per jenjang (mis. varian edisi) — yang mengikat adalah ID yang disimpan edisi ujian. |
| `*_create_blueprint_slots_table.php` | `blueprint_version_id`, `section_code`, `section_order`, `section_duration_minutes`, `indicator_id`, `target_count`, `question_form`. Unik `(blueprint_version_id, section_code, indicator_id)`. `subject_id`/`competency_id` tidak disimpan duplikat — diturunkan lewat indikator demi satu sumber kebenaran. |
| `*_create_levels_table.php` **[Usulan turunan]** | §8.03 mencantumkan entity `Level` pada daftar data tetapi **tidak** mencantumkan tabel `levels` pada daftar penyimpanan. Tabel ini ditambahkan mengikuti pola yang sama ( `code` unik, `label`, `sort_order`, `active` ) dan dicatat sebagai celah sumber pada §8 dokumen ini — bukan diam-diam dianggap sudah ada di sumber. |

Seeder (data awal adalah milik tim akademik, bukan kode):

| Seeder | Isi |
|---|---|
| `seeders/Curriculum/CurriculumReferenceSeeder.php` | Levels dan subjects awal per jenjang (daftar mapel awal ditetapkan koordinator — termasuk pengelompokan wajib/pilihan SMA — lalu dituangkan sebagai *data seeder*). Idempotent (`updateOrCreate` per kode unik). |
| `seeders/Curriculum/IndicatorSeeder.php` | Indikator awal per kompetensi dari tim akademik. Berkas terpisah agar pemutakhiran indikator oleh tim akademik tidak mengedit seeder referensi. Perubahan indikator sesudah blueprint terbit **tidak** mengubah blueprint lama — berlaku untuk versi berikutnya (kriteria modul). |

Permission Modul 03 (didaftarkan seeder konteks Curriculum sendiri, pola yang sama dengan Modul 01–02):

| Permission | Role contoh penerima | Dipakai untuk |
|---|---|---|
| `curriculum.blueprints.view` | koordinator; peran akademik pembaca | membuka editor & membaca versi terbit |
| `curriculum.blueprints.create` | koordinator | membuat draf |
| `curriculum.blueprints.update` | koordinator | mengubah slot draf |
| `curriculum.blueprints.publish` | koordinator | menerbitkan (mengunci) versi |

Permission di atas didaftarkan `CurriculumPermissionSeeder` — terpisah dari seeder data referensi di atas — mengikuti pola Modul 01 §5.2: `curriculum.blueprints.view` diberikan aditif ke `koordinator`, `guru`, `ahli-mapel`, dan `psikolog` ("peran akademik pembaca"); tiga permission sisanya khusus `koordinator`. Role-role itu sendiri pemiliknya `RolePermissionSeeder` Modul 01 (matriks §5.3).

### 3.7 Pengujian

| Berkas | Yang dibuktikan |
|---|---|
| `tests/Unit/Domain/Curriculum/BlueprintVersionTest.php` | Slot hanya berubah saat `draft`; total per seksi benar; menerbitkan dua kali ditolak; menambah slot setelah terbit ditolak **di domain**. |
| `tests/Unit/Domain/Curriculum/PublishBlueprintTest.php` | Domain service menolak draf tanpa slot/kuota nol/indikator nonaktif; kekurangan stok **dilaporkan**, bukan disembunyikan (dengan `QuestionStockChecker` palsu). |
| `tests/Feature/Curriculum/BlueprintEditorTest.php` | Koordinator dapat membuka editor dan menyimpan slot; guru tanpa permission kurikulum menerima 403 pada URL langsung; tamu diarahkan ke login (pola Modul 01). |
| `tests/Feature/Curriculum/BlueprintPublishTest.php` | Alur penuh: draf → simpan slot → `POST /blueprint/{v}/terbitkan` → status `published` dengan `published_at/by`; percobaan mengubah slot versi terbit → 403 dan data tidak berubah; panel kekurangan stok tampil pada respons editor. |
| `tests/Integration/BlueprintUsedByEditionTest.php` **[Nanti — bersama Modul 07/08]** | Edisi ujian menyimpan ID versi terbit; membuat versi baru sesudahnya tidak mengubah slot edisi lama. |
| `tests/Arch/CurriculumLayerTest.php` | `Domain/Curriculum` tanpa `Illuminate\*`; tidak ada query ke model QuestionBank dari Curriculum (stok hanya lewat kontrak); controller tidak menyentuh model Eloquent langsung. |

## 4. Alur utama

### 4.1 Menyusun draf di editor

```text
Koordinator → GET /kurikulum/blueprint
        → GetBlueprintEditorData (versi terpilih + pohon kurikulum + stok per slot)
        → layar blueprint-editor: atur seksi, durasi, kuota⇄indikator, bentuk soal
Koordinator → PUT /kurikulum/blueprint/{version}/slot    (can:…update + Policy)
        → UpdateBlueprintSlots: ganti seluruh slot draf dalam satu transaksi
```

### 4.2 Menerbitkan (`PublishBlueprint`) — pemeriksaan dan penandaan stok

```text
Koordinator → POST /blueprint/{version}/terbitkan        (can:…publish + Policy)
        → PublishBlueprintVersion
             ├─ PublishBlueprint (domain): slot ada? kuota>0? durasi>0? indikator aktif?
             │     total per seksi terdefinisi?  → gagal: error validasi domain
             ├─ QuestionStockChecker per indikator → daftar kekurangan stok
             └─ status → published, published_at/by tercatat, ringkasan stok disimpan
        → versi terkunci: update slot sesudah ini ditolak Policy dan domain
```

Kekurangan stok adalah **peringatan terdata**, bukan penggagal terbit: blueprint yang sah secara struktur boleh terbit sambil menandai indikator yang stoknya kurang, sehingga tim dapat mengejar produksi soal (Modul 04–06). Penegakan keras "stok harus cukup" terjadi kemudian saat perakitan sesi pada `StartAttempt` (Modul 08), yang membatalkan transaksi bila stok kurang.

### 4.3 Perubahan hanya untuk edisi baru

```text
Kurikulum berubah → koordinator buat BlueprintVersion BARU (draft) → terbitkan
Edisi ujian lama tetap menunjuk ID versi terbit lamanya (tidak ikut berubah)
StartAttempt membaca slot dari versi yang dirujuk edisi — bukan versi terbaru
```

Inilah makna operasional kriteria "versi terbit terkunci; perubahan berlaku untuk edisi baru" — pembekuan terjadi oleh **status domain + ketidakmampuan update**, bukan sekadar konvensi UI.

## 5. Cara modul lain mengonsumsi Modul 03

| Pembaca | Memakai | Untuk apa | Dilarang |
|---|---|---|---|
| Modul 04 `CreateDraft` / `SubmitVersion` (QuestionBank) | `Indicator` sebagai rujukan wajib satu versi soal | Setiap draf menarget tepat satu indikator aktif | Membuat indikator baru di luar struktur kurikulum |
| Modul 05 generator AI (QuestionBank) | Indikator target + kuota slot | Kandidat dibuat & divalidasi per indikator yang ditugaskan | Mengarang indikator di payload model |
| Modul 07/08 edisi & `StartAttempt` (Commerce/Assessment) | `GetPublishedBlueprint` / ID versi terbit pada edisi | Kuota & durasi per seksi diambil dari versi terpilih; stok kurang menggagalkan pembuatan sesi | Membaca draf blueprint atau versi terbaru secara global |
| Modul 06 kalibrasi (QuestionBank) | Implementasi `QuestionStockChecker` | Menyediakan hitungan butir lolos per indikator untuk editor & penerbitan | Curriculum menghitung stok dari tabel soal sendiri |

Arah dependensi tetap satu arah: QuestionBank/Assessment mengenal kontrak & struktur referensi Curriculum; Curriculum tidak mengenal isi soal, order, maupun attempt.

## 6. Urutan implementasi Modul 03

1. **Referensi dulu:** migration + seeder levels/subjects (dan competencies bila datanya siap), model & repository bacaan struktur. Tanpa ini editor tidak punya apa pun untuk dipilih.
2. **Domain blueprint:** entity agregat, slot, domain service `PublishBlueprint`, interface repository — diuji unit.
3. **Persistensi agregat:** migration `blueprint_versions`/`blueprint_slots`, model, `EloquentBlueprintVersionRepository` (transaksi + kunci baris).
4. **Application:** tiga use case, tiga query, DTO, dan kontrak `QuestionStockChecker` (implementasi palsu untuk test modul ini).
5. **HTTP & layar:** `BlueprintController`, tiga Form Request, `BlueprintPolicy`, `routes/web/curriculum.php`, `blueprint-editor.tsx` + dua komponen fitur + `types/curriculum.ts`; daftarkan permission & provider.
6. **Bukti:** jalankan test §3.7 — kunci kriteria modul: versi terbit tidak dapat diubah, slot tidak berubah oleh terbitnya versi baru, dan edisi tetap menunjuk versi lamanya.

## 7. Kriteria selesai (pemetaan ke Modul_Garuda_Cerdas.md)

| Kriteria sumber | Bukti pada modul ini |
|---|---|
| "Level, Subject, Indicator, BlueprintVersion dan slot; PublishBlueprint" | Entity + agregat + domain service pada §3.1; `PublishBlueprint` dipecah menjadi invariant domain dan use case `PublishBlueprintVersion` (§3.2). |
| "Editor kuota per kompetensi/mapel, indikator kekurangan stok" | `blueprint-editor.tsx` + `blueprint-slot-editor.tsx`; panel `stock-shortage-panel.tsx` dari data stok server (§3.5). |
| "Versi terbit terkunci" | Status `published` menolak perubahan slot di domain **dan** Policy; dibuktikan `BlueprintVersionTest` + `BlueprintPublishTest`. |
| "Perubahan berlaku untuk edisi baru" | Edisi menyimpan ID versi terbit (§8.03); versi baru adalah baris baru — bukti lintas modul penuh pada test integrasi Modul 07/08 (§3.7). |

## 8. Keputusan turunan dan celah sumber yang perlu disahkan

Item berikut tidak ditentukan oleh kedua dokumen sumber; dicatat eksplisit agar tidak menyamar sebagai kutipan:

1. **Tabel `levels` tidak tercantum di penyimpanan §8.03** padahal entity `Level` tercantum di data §8.03. Dokumen ini mengusulkan migration `levels` mengikuti pola tabel referensi lain (§3.6) — alternatifnya `level` menjadi kolom kode string di `subjects`/`blueprint_versions`, yang lebih lemah untuk label & urutan jenjang.
2. **Seksi sebagai atribut slot** (bukan entity) mengikuti daftar penyimpanan §8.03; pengangkatan menjadi `BlueprintSection` adalah usulan lanjutan bila atribut seksi bertambah (§3.1).
3. **Kekurangan stok = peringatan terdata saat terbit**, bukan penggagal terbit, mengikuti kata "menandai" pada §8.03; penegakan kerasnya di `StartAttempt` Modul 08 (§4.2).
4. **Boleh banyak versi `published` per jenjang**; pengikatnya adalah ID pada edisi ujian (kalimat terakhir §8.03), bukan "versi aktif tunggal" global.
5. **Daftar subjects & indicators awal** adalah data tim akademik (seeder), bukan konstanta kode; pengelompokan wajib/pilihan SMA menjadi wewenang koordinator atas data tersebut.
6. **Pengikatan `QuestionStockChecker`** dilakukan Provider QuestionBank (Modul 06); sebelum itu editor menampilkan stok sebagai belum terhubung — keputusan fase pembangunan mengikuti urutan rilis "01–04 dahulu" pada *Modul_Garuda_Cerdas.md*.

## Referensi

- [Arsitektur_Laravel_Garuda_Cerdas.md](../Arsitektur_Laravel_Garuda_Cerdas.md) — §2 struktur folder, §3 pemetaan domain, §8.03 spesifikasi modul ini, §4 arah dependensi.
- [Modul_Garuda_Cerdas.md](../Modul_Garuda_Cerdas.md) — baris modul 03 pada tabel peta modul dan urutan pembangunan.
- [Akun dan otorisasi — Identity.md](Akun dan otorisasi — Identity.md) — Modul 01: role/permission & pemeriksaan `can:` yang dipakai Policy kurikulum.
