<?php

class Prototype
{
    private PDO $db;
    private string $table = 'prototypes';

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findByMac(string $mac): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT prototype_id, code, mac_address, status, user_id, registered_at
             FROM {$this->table} WHERE mac_address = :mac LIMIT 1"
        );
        $stmt->execute([':mac' => $mac]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByCode(string $code): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT prototype_id, code, mac_address, status, user_id, registered_at
             FROM {$this->table} WHERE code = :code LIMIT 1"
        );
        $stmt->execute([':code' => $code]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(string $mac, string $secretHash): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO {$this->table} (mac_address, secret_hash)
             VALUES (:mac, :secret_hash)"
        );
        $stmt->execute([':mac' => $mac, ':secret_hash' => $secretHash]);
        return (int) $this->db->lastInsertId();
    }

    public function setCode(int $prototypeId, string $code): void
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table} SET code = :code WHERE prototype_id = :id"
        );
        $stmt->execute([':code' => $code, ':id' => $prototypeId]);
    }

    public function replaceSecret(int $prototypeId, string $secretHash): void
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table} SET secret_hash = :secret_hash WHERE prototype_id = :id"
        );
        $stmt->execute([':secret_hash' => $secretHash, ':id' => $prototypeId]);
    }

    // Atomic: only succeeds while nobody owns the prototype, so two users can't claim it at once.
    public function claim(string $code, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table}
             SET user_id = :user_id, status = 'registered', registered_at = NOW()
             WHERE code = :code AND user_id IS NULL AND status <> 'disabled'"
        );
        $stmt->execute([':user_id' => $userId, ':code' => $code]);
        return $stmt->rowCount() === 1;
    }

    public function listByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT prototype_id, code, status, registered_at
             FROM {$this->table}
             WHERE user_id = :user_id
             ORDER BY registered_at DESC, prototype_id DESC"
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}