<?php

namespace App\Application\QuestionBank\Queries;

interface CountTeacherSubmissions
{
    /** @return array<string, int> Jumlah kiriman guru per status. */
    public function byStatus(int $teacherId): array;
}
