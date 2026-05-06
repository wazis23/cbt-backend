<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Services\TokenService;

class RotateExamToken extends Command
{
    /*
    |--------------------------------------------------------------------------
    | COMMAND
    |--------------------------------------------------------------------------
    */

    protected $signature =
        'cbt:rotate-token';

    protected $description =
        'Rotate CBT Exam Token';

    /*
    |--------------------------------------------------------------------------
    | HANDLE
    |--------------------------------------------------------------------------
    */

    public function handle(
        TokenService $service
    ) {

        $service->cleanupExpired();

        $service->rotateAllActiveExamTokens();

        $this->info(
            'Exam token rotated successfully'
        );
    }
}