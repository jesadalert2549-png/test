<?php
declare(strict_types=1);
namespace Beluga\Core;

use PDO, PDOException;
require_once BELUGA_ROOT . '/config/config.php';

/** Singleton PDO wrapper. Transactions supported natively via ->pdo(). */
final class Database {
  private static ?Database $instance = null;
  private PDO $pdo;

  private function __construct() {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s',
      DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);
    $this->pdo = new PDO($dsn, DB_USER, DB_PASS, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,      // true prepared statements => anti-SQLi
      PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
  }

  public static function i(): self { return self::$instance ??= new self(); }
  public function pdo(): PDO { return $this->pdo; }

  public function q(string $sql, array $params = []): \PDOStatement {
    $st = $this->pdo->prepare($sql);
    $st->execute($params);
    return $st;
  }

  public function one(string $sql, array $params = []): ?array {
    $row = $this->q($sql, $params)->fetch();
    return $row === false ? null : $row;
  }

  public function all(string $sql, array $params = []): array {
    return $this->q($sql, $params)->fetchAll();
  }

  public function val(string $sql, array $params = []): mixed {
    $v = $this->q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
  }

  public function insert(string $sql, array $params = []): int {
    $this->q($sql, $params);
    return (int)$this->pdo->lastInsertId();
  }

  public function exec(string $sql, array $params = []): int {
    return $this->q($sql, $params)->rowCount();
  }

  public function query(string $sql, array $params = []): \PDOStatement {
    return $this->q($sql, $params);
  }

  public function lastInsertId(): int {
    return (int)$this->pdo->lastInsertId();
  }

  public function lastId(): int {
    return $this->lastInsertId();
  }

  /** Run a set of operations atomically; roll back and rethrow on error. */
  public function transaction(callable $fn): mixed {
    $this->pdo->beginTransaction();
    try { $r = $fn($this->pdo); $this->pdo->commit(); return $r; }
    catch (\Throwable $e) { $this->pdo->rollBack(); throw $e; }
  }
}
