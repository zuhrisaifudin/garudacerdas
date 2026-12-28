<?php

namespace App\Infrastructure\Database\QuestionBank;

use App\Application\QuestionBank\Queries\CountTeacherSubmissions;
use Illuminate\Support\Facades\DB;

final class SqlCountTeacherSubmissions implements CountTeacherSubmissions
{
    public function byStatus(int $teacherId): array
    {
        return DB::table('question_submissions')
            ->where('author_id', $teacherId)
            ->select('status')->selectRaw('COUNT(*) AS total')
            ->groupBy('status')->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)->all();
    }
}
