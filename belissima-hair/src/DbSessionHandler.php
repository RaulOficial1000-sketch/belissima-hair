<?php
declare(strict_types=1);

/** Sessões PHP no MySQL: funcionam em várias instâncias (Vercel) e sobrevivem a deploys. */
final class DbSessionHandler implements SessionHandlerInterface
{
    public function __construct(private PDO $db, private int $ttl = 7200) {}

    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string|false
    {
        $st = $this->db->prepare('SELECT data FROM sessions WHERE id = ? AND last_activity > ?');
        $st->execute([$id, time() - $this->ttl]);
        $d = $st->fetchColumn();
        return $d === false ? '' : (string)$d;
    }

    public function write(string $id, string $data): bool
    {
        $st = $this->db->prepare(
            'INSERT INTO sessions (id, data, last_activity) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE data = VALUES(data), last_activity = VALUES(last_activity)'
        );
        return $st->execute([$id, $data, time()]);
    }

    public function destroy(string $id): bool
    {
        return $this->db->prepare('DELETE FROM sessions WHERE id = ?')->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $st = $this->db->prepare('DELETE FROM sessions WHERE last_activity < ?');
        $st->execute([time() - $this->ttl]);
        return $st->rowCount();
    }
}
