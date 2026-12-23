<?php

namespace Config;

use CodeIgniter\Database\Config;
use Nox\Core\Foundation\Security\SecretBox;

/**
 * Database Configuration
 */
class Database extends Config
{
    /**
     * Folder that holds project migrations and seeds.
     */
    public string $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;

    public string $defaultGroup = 'default';

    /**
     * Restricted account of the running application.
     * Every value comes from the environment file.
     *
     * @var array<string, mixed>
     */
    public array $default = self::POSTGRE;

    /**
     * Schema owner account. Only migrations use it.
     *
     * @var array<string, mixed>
     */
    public array $owner = self::POSTGRE;

    /**
     * Automated tests only.
     *
     * @var array<string, mixed>
     */
    public array $tests = self::POSTGRE;

    private const POSTGRE = [
        'DSN'          => '',
        'hostname'     => 'localhost',
        'username'     => '',
        'password'     => '',
        'database'     => '',
        'schema'       => 'nox_core',
        'DBDriver'     => 'Postgre',
        'DBPrefix'     => '',
        'pConnect'     => false,
        'DBDebug'      => true,
        'charset'      => 'utf8',
        'swapPre'      => '',
        'failover'     => [],
        'port'         => 5432,
        'numberNative' => false,
        'dateFormat'   => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    /**
     * To read the environment and decrypt the stored passwords
     */
    public function __construct()
    {
        parent::__construct();

        // To decrypt each configured password
        foreach (['default', 'owner', 'tests'] as $group)
        {
            $this->{$group}['password'] = SecretBox::Reveal((string) $this->{$group}['password']);
        }

        // To keep automated tests away from the application database
        if (ENVIRONMENT === 'testing')
        {
            $this->defaultGroup = 'tests';
        }
    }
}
