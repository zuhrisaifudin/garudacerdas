# Prompt development per modul — pola & cara pakai

Folder ini berisi **prompt siap tempel** untuk coding agent (atau developer) per modul, diturunkan dari dokumen `Modul/` dan `Arsitektur_Laravel_Garuda_Cerdas.md`. Setiap prompt harus bisa dijalankan **tanpa membaca enam belas dokumen modul sekaligus** — semua keputusan yang sudah dikunci diringkas di dalam prompt, dan dokumen modul cukup dibuka sebagai rujukan detail bila ada yang ambigu.

## Status

| Prompt | Status |
|---|---|
| `01. Akun dan otorisasi — Identity.md` | ✅ Dibuat — contoh acuan (termasuk Fase 0 scaffold) |
| `02`–`16` | Menyusul dengan pola yang sama, satu berkas per modul |

## Urutan eksekusi

1. **Prompt 01 dijalankan pertama kali pada proyek kosong.** Di dalamnya ada *Fase 0 — Scaffold* (membuat aplikasi Laravel + React/Inertia + auth starter) yang hanya terjadi sekali.
2. Prompt modul berikutnya **mengasumsikan seluruh modul sebelumnya sudah selesai dan ter-merge**. Karena itu prompt selalu dikerjakan berurutan sesuai nomor: 01 → 02 → … → 16.
3. **Satu prompt = satu branch = satu pull request.** Jangan menggabungkan dua modul dalam satu putaran agent: kriteria selesai tiap modul dirancang dapat diverifikasi sendiri-sendiri.

## Anatomi setiap prompt (pola tetap)

| # | Bagian | Isi |
|---|---|---|
| 1 | Peran & tugas | Satu paragraf: “Kamu adalah senior Laravel…” + kalimat tugas tunggal modul ini. |
| 2 | Sumber kebenaran | Daftar berkas dokumen yang wajib dibaca dulu (beserta bagian yang relevan bila perlu). Bila coding agent tidak punya akses repo dokumen, berkas-berkas ini dilampirkan/ditempel bersama prompt. |
| 3 | Prasyarat versi | Versi framework/paket yang dikunci (mis. Spatie `^8.0`), termasuk *fallback* bila resolusi Composer gagal. |
| 4 | Fase 0 — Scaffold | Hanya pada prompt 01. Langkah membuat proyek dari nol sampai `php artisan serve` + Vite jalan. |
| 5 | Ruang lingkup & luar ruang lingkup | Dua daftar tegas. Bagian “di luar” mencegah agent membangun modul tetangga terlalu dini. |
| 6 | Pohon berkas target | Struktur folder yang harus dihasilkan modul ini saja — diambil dari §2 dokumen modul. |
| 7 | Langkah implementasi berurutan | Urutan kerja mengikuti lapisan dokumen modul (Domain → Application → Infrastructure → Http → frontend → seeder → test). |
| 8 | Keputusan yang sudah dikunci | Ringkasan keputusan turunan modul (§8 dokumen modul) + konvensi lintas modul (mis. pola seeder Modul 01 §5.2). Agent **tidak boleh** menanyakan ulang atau mengubahnya diam-diam; menyimpang harus dicatat di laporan akhir. |
| 9 | Kriteria selesai & pengujian wajib | Pemetaan kriteria `Modul_Garuda_Cerdas.md` ke bukti yang dapat dijalankan (nama test + skenario manual). |
| 10 | Perintah verifikasi akhir | Daftar perintah eksplisit: test suite modul, seed dua kali (idempotensi), `route:list`, build aset. |
| 11 | Format laporan akhir | Agent wajib melaporkan: berkas dibuat/diubah, hasil test mentah, akun demo (bila ada), dan penyimpangan dari prompt. Tanpa laporan ini putaran dianggap belum selesai. |

## Cara memakai

1. Pastikan proyek berada pada keadaan yang diasumsikan prompt (kosong untuk prompt 01; modul sebelumnya ter-merge untuk prompt berikutnya).
2. Tempel **seluruh isi berkas prompt** ke coding agent, dan pastikan agent dapat membaca berkas-berkas pada bagian “Sumber kebenaran” (di repo yang sama, atau dilampirkan).
3. Biarkan agent bekerja sampai selesai **tanpa commit** — review diff-nya dulu sebagai manusia.
4. Jalankan sendiri perintah pada bagian 10 (bagian 9 prompt 01 mencantumkannya), lalu commit sebagai satu PR per modul.
5. Bila hasil agent menyimpang dari prompt, perbaiki prompt-nya untuk putaran berikutnya — prompt adalah kontrak kerja, bukan sekali pakai.

## Aturan lintas modul yang selalu dibawa prompt

- Portal web satu cara masuk (starter kit); tidak ada sistem login kedua. Sanctum/API mobile hanya pada Modul 16.
- Permission hanya guard `web`, nama `{resource}.{action}`; matriks kanonis role × permission ada di dokumen Modul 01 §5.3.
- Seeder permission konteks bersifat aditif (`firstOrCreate` + `givePermissionTo`, flush cache dua titik) — pola Modul 01 §5.2. `DatabaseSeeder` bertambah satu panggilan per modul yang selesai.
- Folder kosong tidak dibuat “untuk nanti”: lokasi modul lain hanya dicatat sebagai cadangan seperti pada dokumen modul.
- Frontend memakai folder huruf kecil `resources/js/pages/` dan nama komponen Inertia harus cocok persis dengan berkas `.tsx`.

## Bila memakai Linear

Linear sudah terhubung ke sesi kerja ini. Bila diinginkan, setiap prompt di folder ini dapat diubah menjadi satu issue berurutan (judul prompt, isi = badan prompt, urutan mengikuti daftar di atas) agar progres pembangunan per modul terpantau di sana. Katakan saja bila ingin dibuatkan.
