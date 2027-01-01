<?php

namespace App\Console\Commands;

use App\Services\ExamService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('academia:close-exams')]
#[Description('Califica las evaluaciones cuyo tiempo terminó')]
class CloseExpiredExams extends Command
{
    public function handle(ExamService $exams): int
    {
        $this->info("Intentos cerrados: {$exams->submitExpired()}");

        return self::SUCCESS;
    }
}
