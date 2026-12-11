<?php

namespace App\Service;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;

/** One DBAL connection to the marketplace MySQL database (TLS when DB_SSL=true, as on Azure). */
final class Database
{
    private ?Connection $connection = null;

    public function __construct(
        private readonly string $databaseHost,
        private readonly string $databasePort,
        private readonly string $databaseUser,
        private readonly string $databasePassword,
        private readonly string $databaseName,
        private readonly bool $databaseSsl,
    ) {
    }

    public function connection(): Connection
    {
        if (null === $this->connection) {
            $options = [];
            if ($this->databaseSsl) {
                $options[\PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
            }
            $this->connection = DriverManager::getConnection([
                'driver' => 'pdo_mysql',
                'host' => $this->databaseHost,
                'port' => (int) $this->databasePort,
                'user' => $this->databaseUser,
                'password' => $this->databasePassword,
                'dbname' => $this->databaseName,
                'charset' => 'utf8mb4',
                'driverOptions' => $options,
            ]);
        }

        return $this->connection;
    }
}
