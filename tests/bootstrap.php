<?php

/**
 * PHPUnit bootstrap for BPDD.
 *
 * The integration tests talk to a separate `bpdd_test` MySQL schema. The
 * environment is set before CodeIgniter reads `.env` (DotEnv does not
 * overwrite variables already in the process environment), and
 * Config\Database turns the `tests` connection group into MySQL when
 * BPDD_TEST_DB=mysql is present.
 */
putenv('BPDD_TEST_DB=mysql');
$_ENV['BPDD_TEST_DB'] = 'mysql';
$_SERVER['BPDD_TEST_DB'] = 'mysql';

putenv('database.default.database=bpdd_test');
$_ENV['database.default.database'] = 'bpdd_test';
$_SERVER['database.default.database'] = 'bpdd_test';

require __DIR__ . '/../system/Test/bootstrap.php';
