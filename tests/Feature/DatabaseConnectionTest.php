<?php

use Illuminate\Support\Facades\DB;

it('connects to the dedicated PostgreSQL test database', function () {
    expect(config('database.default'))->toBe('pgsql');

    expect(config('database.connections.pgsql.database'))
        ->toBe('siged_rdc_test');

    $database = DB::connection()->selectOne(
        'SELECT current_database() AS database'
    );

    expect($database->database)->toBe('siged_rdc_test');
});
