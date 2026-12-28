<?php

use App\Http\Controllers\QuestionBank\TeacherSummaryController;
use Illuminate\Support\Facades\Route;

Route::get('/bank-soal/ringkasan', TeacherSummaryController::class)
    ->middleware(['auth', 'can:questions.create'])
    ->name('bank.summary');

