<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Stock and payment locking need transactions, which MyISAM silently ignores.
it('creates every table with InnoDB', function () {
    $tables = collect(Schema::getTables(DB::getDatabaseName()));

    expect($tables)->not->toBeEmpty()
        ->and($tables->pluck('engine')->unique()->all())->toBe(['InnoDB']);
});
