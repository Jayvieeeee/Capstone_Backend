<?php

class Token
{
    private const TTL_DAYS = 30;

    // Creates a login token, stores only its SHA-256 hash, and returns the plain token once.
    public static function issue(PDO $db, int $userId): string
    {
        $db->exec('DELETE FROM auth_tokens WHERE expires_at < NOW()');

        $token = bin2hex(random_bytes(32));

        $stmt = $db->prepare(
            'INSERT INTO auth_tokens (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL :days DAY))'
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':token_hash', hash('sha256', $token));
        $stmt->bindValue(':days', self::TTL_DAYS, PDO::PARAM_INT);
        $stmt->execute();

        return $token;
    }

    public static function revoke(PDO $db, string $token): void
    {
        $stmt = $db->prepare('DELETE FROM auth_tokens WHERE token_hash = :token_hash');
        $stmt->execute([':token_hash' => hash('sha256', $token)]);
    }
}