<?php
final class FimuraSession implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface {
    public function __construct(private PDO $pdo) {
        $pdo->exec('CREATE TABLE IF NOT EXISTS app_sessions (id VARCHAR(128) PRIMARY KEY, payload MEDIUMBLOB NOT NULL, expires INT NOT NULL)');
    }
    public function open(string $path,string $name): bool { return true; }
    public function close(): bool { return true; }
    public function read(string $id): string|false { $q=$this->pdo->prepare('SELECT payload FROM app_sessions WHERE id=? AND expires>?'); $q->execute([$id,time()]); return (string)$q->fetchColumn(); }
    public function write(string $id,string $data): bool { $q=$this->pdo->prepare('INSERT INTO app_sessions VALUES (?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload), expires=VALUES(expires)'); return $q->execute([$id,$data,time()+86400]); }
    public function destroy(string $id): bool { return $this->pdo->prepare('DELETE FROM app_sessions WHERE id=?')->execute([$id]); }
    public function gc(int $max_lifetime): int|false { $q=$this->pdo->prepare('DELETE FROM app_sessions WHERE expires<?'); $q->execute([time()]); return $q->rowCount(); }
    public function validateId(string $id): bool { $q=$this->pdo->prepare('SELECT 1 FROM app_sessions WHERE id=? AND expires>?'); $q->execute([$id,time()]); return (bool)$q->fetchColumn(); }
    public function updateTimestamp(string $id,string $data): bool { return $this->write($id,$data); }
}
