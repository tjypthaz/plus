<?php

declare(strict_types=1);

namespace app\components;

use PDO;
use PDOException;
use PDOStatement;
use Throwable;
use Yii;
use yii\base\Component;

/**
 * Koneksi PDO ke basis data SIMGoS.
 *
 * Kredensial dibaca dari params `simgosDb` dengan format SIMpelAdapter
 * (hostname, username, password, database) dan bisa ditimpa lewat variabel
 * lingkungan GOS_DB_HOST / GOS_DB_PORT / GOS_DB_USER / GOS_DB_PASSWORD.
 */
class SimgosDb extends Component
{
    public string $host = '127.0.0.1';
    public string|int $port = 3306;
    public string $user = 'root';
    public string $password = '';
    public string $database = 'aplikasi';
    public string $charset = 'utf8mb4';
    public int $timeout = 5;

    private ?PDO $pdo = null;

    public function init(): void
    {
        parent::init();

        /** @var array<string, mixed> $params */
        $params = Yii::$app->params['simgosDb'] ?? [];

        $hostname = (string) ($params['hostname'] ?? $params['host'] ?? $this->host);
        $port = (string) ($params['port'] ?? $this->port);
        if (str_contains($hostname, ':')) {
            [$hostname, $hostnamePort] = explode(':', $hostname, 2);
            $hostname = trim($hostname) !== '' ? trim($hostname) : $this->host;
            $port = trim($hostnamePort) !== '' ? trim($hostnamePort) : $port;
        }

        $this->host = (string) (getenv('GOS_DB_HOST') ?: $hostname);
        $this->port = (string) (getenv('GOS_DB_PORT') ?: $port);
        $this->user = (string) (getenv('GOS_DB_USER') ?: ($params['username'] ?? $params['user'] ?? $this->user));
        $this->password = (string) (getenv('GOS_DB_PASSWORD') ?: ($params['password'] ?? $this->password));
        $this->database = (string) ($params['database'] ?? $this->database);
    }

    public function getPdo(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $this->host,
            $this->port,
            $this->database,
            $this->charset,
        );

        $this->pdo = new PDO($dsn, $this->user, $this->password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => $this->timeout,
        ]);

        return $this->pdo;
    }

    /**
     * Cek apakah server basis data SIMGoS bisa dihubungi.
     */
    public function isAvailable(): bool
    {
        try {
            $this->getPdo()->query('SELECT 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param array<int|string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public function query(string $sql, array $params = []): array
    {
        /** @var array<int, array<string, mixed>> $rows */
        $rows = $this->prepare($sql, $params)->fetchAll();

        return $rows;
    }

    /**
     * @param array<int|string, mixed> $params
     * @return array<string, mixed>|null
     */
    public function one(string $sql, array $params = []): ?array
    {
        /** @var array<string, mixed>|false $row */
        $row = $this->prepare($sql, $params)->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param array<int|string, mixed> $params
     */
    public function execute(string $sql, array $params = []): int
    {
        return $this->prepare($sql, $params)->rowCount();
    }

    public function lastInsertId(): string
    {
        return (string) $this->getPdo()->lastInsertId();
    }

    /**
     * @param array<int|string, mixed> $params
     */
    private function prepare(string $sql, array $params): PDOStatement
    {
        $stmt = $this->getPdo()->prepare($sql);
        if ($stmt === false) {
            throw new PDOException('Gagal menyiapkan query SIMGoS.');
        }

        foreach ($params as $key => $value) {
            $param = is_int($key) ? $key + 1 : (str_starts_with($key, ':') ? $key : ':' . $key);
            $stmt->bindValue($param, $value, match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            });
        }

        $stmt->execute();

        return $stmt;
    }
}
