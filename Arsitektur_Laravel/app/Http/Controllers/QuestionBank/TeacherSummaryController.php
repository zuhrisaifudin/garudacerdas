<?php

namespace App\Http\Controllers\QuestionBank;

use App\Application\QuestionBank\Queries\CountTeacherSubmissions;
use App\Domain\QuestionBank\ReviewStatus;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class TeacherSummaryController
{
    public function __invoke(Request $request, CountTeacherSubmissions $query): Response
    {
        $counts = $query->byStatus((int) $request->user()->getAuthIdentifier());
        $rows = array_map(fn (ReviewStatus $status) => [
            'status' => $status->value,
            'label' => $status->label(),
            'count' => $counts[$status->value] ?? 0,
        ], ReviewStatus::cases());

        return Inertia::render('question-bank/teacher-summary', ['rows' => $rows]);
    }
}
