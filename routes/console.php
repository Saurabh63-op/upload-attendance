<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment('Track time. Build trust. — Medusa');
})->purpose('Display an inspiring quote');
