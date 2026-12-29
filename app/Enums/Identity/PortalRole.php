<?php

namespace App\Enums\Identity;

enum PortalRole: string
{
    case SuperAdmin = 'super-admin';
    case Admin = 'admin';
    case Koordinator = 'koordinator';
    case Guru = 'guru';
    case AhliMapel = 'ahli-mapel';
    case Psikolog = 'psikolog';
    case Siswa = 'siswa';
    case Wali = 'wali';
    case OperatorSekolah = 'operator-sekolah';
    case Tutor = 'tutor';
    case Proktor = 'proktor';
    case Bendahara = 'bendahara';
}
