<?php

namespace App\Providers;

use App\Application\QuestionBank\Queries\CountTeacherSubmissions;
use App\Infrastructure\Database\QuestionBank\SqlCountTeacherSubmissions;
use Illuminate\Support\ServiceProvider;

final class QuestionBankServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CountTeacherSubmissions::class, SqlCountTeacherSubmissions::class);
    }
}
