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
    }
}
