# Rencana implementasi Identity 01

Spesifikasi: [Modul 01](../Modul/01.%20Akun%20dan%20otorisasi%20%E2%80%94%20Identity.md).

1. Tulis uji Pest untuk akses langsung, tamu, izin dasbor, super-admin, lintas peran, dan seeder. Jalankan sebelum implementasi.
2. Pasang HasRoles, Gate super-admin, alias Spatie, dan seeder aditif untuk 12 role web. Buat seeder demo terpisah dengan proteksi production.
3. Pertahankan Fortify dan verifikasi email. Arahkan route dashboard ke /dasbor, lindungi URL lama, dan bagikan auth.can lewat Inertia.
4. Gunakan Card dan Badge shadcn lokal. Saring navigasi sesuai izin dan tampilkan panel penetapan peran untuk akun yang berizin.
5. Jalankan ulang tes, Pint, TypeScript, dan build. Route Bank Soal hanya didaftarkan dalam tes sampai modul pemiliknya tersedia.

## Keputusan implementasi

- Akun baru dan akun lama tanpa peran mengikuti proses penetapan peran pilot. Fortify tetap menangani pendaftaran dan verifikasi email.
- Seeder demo hanya membuat akun demo yang belum ada. Jika alamatnya sudah dipakai akun lain, proses berhenti tanpa menimpa akun tersebut.

## Hasil verifikasi

- 55 tes Pest lulus, termasuk 403 pada akses langsung, pemberian izin super-admin lewat Gate, serta seeding aditif dan benturan alamat demo.
- Pint, PHPStan, pemeriksaan TypeScript, dan build frontend lulus.
- Login demo melalui browser membuka dasbor untuk siswa dan admin. Panel otorisasi hanya tampil pada akun admin dalam pengujian ini.
