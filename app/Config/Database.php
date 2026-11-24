<?php

namespace Config;

use CodeIgniter\Database\Config;

class Database extends Config
{
    public string $defaultGroup = 'default';

    public string $filesPath = APPPATH . 'Database/';

    public array $default = [
        'DSN'          => '',
        'hostname'     => '',
        'username'     => '',
        'password'     => '',
        'database'     => '',
        'DBDriver'     => 'MySQLi',
        'DBPrefix'     => 'bpdd_',
        'pConnect'     => false,
        'DBDebug'      => true,
        'charset'      => 'utf8mb4',
        'DBCollat'     => 'utf8mb4_unicode_ci',
        'swapPre'      => '',
        'encrypt'      => false,
        'compress'     => false,
        'strictOn'     => false,
        'failover'     => [],
        'port'         => 3306,
        'foreignKeys'  => true,
        'busyTimeout'  => 1000,
        'dateFormat'   => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    public array $tests = [
        'DSN' => '', 'hostname' => '127.0.0.1', 'username' => '', 'password' => '',
        'database' => ':memory:', 'DBDriver' => 'SQLite3', 'DBPrefix' => 'bpdd_',
        'pConnect' => false, 'DBDebug' => true, 'charset' => 'utf8', 'DBCollat' => '',
        'swapPre' => '', 'encrypt' => false, 'compress' => false, 'strictOn' => false,
        'failover' => [], 'port' => 3306, 'foreignKeys' => true, 'busyTimeout' => 1000,
        'dateFormat' => ['date' => 'Y-m-d', 'datetime' => 'Y-m-d H:i:s', 'time' => 'H:i:s'],
    ];

    public function __construct()
    {
        parent::__construct();
        $this->default['hostname'] = env('database.default.hostname', 'localhost');
        $this->default['username'] = env('database.default.username', 'root');
        $this->default['password'] = env('database.default.password', '');
        $this->default['database'] = env('database.default.database', 'bpdd');
        $this->default['port'] = (int) env('database.default.port', 3306);
        $this->default['DBDebug'] = ENVIRONMENT !== 'production';

        // Tests can run against a real MySQL schema (bpdd_test) instead of the
        // in-memory SQLite default, because the BPDD migrations use MySQL
        // features. tests/bootstrap.php sets this flag before CodeIgniter boots.
        if (ENVIRONMENT === 'testing' && env('BPDD_TEST_DB', '') === 'mysql') {
            $this->tests = array_merge($this->default, [
                'DBDriver' => 'MySQLi',
                'database' => env('database.default.database', 'bpdd_test'),
                'DBPrefix' => 'bpdd_',
                'pConnect' => false,
                'DBDebug'  => true,
            ]);
        }
    }
}
