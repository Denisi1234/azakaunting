<?php

namespace App\Commands;

use App\Libraries\PlatformOperator;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

class PlatformOperatorBootstrap extends BaseCommand
{
    protected $group = 'AZA';
    protected $name = 'platform:bootstrap-operator';
    protected $description = 'Create the first Super Admin on an installation without platform operators.';
    protected $usage = 'platform:bootstrap-operator <username>';

    public function run(array $params): int
    {
        $username = trim((string) ($params[0] ?? ''));
        $password = getenv('AZA_BOOTSTRAP_PASSWORD');
        if ($username === '' || mb_strlen($username) > 150 || ! is_string($password) || ! PlatformOperator::validPassword($password)) {
            CLI::error('Supply a username and set AZA_BOOTSTRAP_PASSWORD to a password of at least 12 characters and at most 72 bytes.');

            return EXIT_ERROR;
        }

        $db = Database::connect();
        $lockName = hash('sha256', $db->getDatabase() . ':aza-platform-operator-bootstrap');
        $lock = $db->query('SELECT GET_LOCK(?, 5) AS acquired', [$lockName])->getRowArray();
        if ((int) $lock['acquired'] !== 1) {
            CLI::error('Could not lock platform operator setup. Try again.');

            return EXIT_ERROR;
        }

        try {
            if ($db->table('platform_users')->countAllResults() !== 0) {
                CLI::error('Platform operators already exist. Manage accounts from the Super Admin portal.');

                return EXIT_ERROR;
            }
            $created = $db->table('platform_users')->insert([
                'email'         => $username,
                'full_name'     => 'Super Admin',
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role'          => 'super_admin',
                'status'        => 'active',
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
            if (! $created) {
                CLI::error('The operator could not be created.');

                return EXIT_ERROR;
            }

            CLI::write('The first Super Admin was created.', 'green');

            return EXIT_SUCCESS;
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
        }
    }
}
