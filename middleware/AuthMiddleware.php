<?php

require_once __DIR__ . '/../utils/Response.php';

class AuthMiddleware
{
    // Returns the logged-in user (user_id, name, email, role) or stops with a 401.
    public static function requireUser(PDO $db): array
    {
        $header = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        if ($header === '' && function_exists('getallheaders')) {
            foreach (getallheaders() as $name => $value) {
                if (strtolower($name) === 'authorization') {
                    $header = $value;
                    break;
                }
            }
        }

        if (!preg_match('/^Bearer\s+(\S+)$/i', $header, $matches)) {
            Response::error('Please log in to continue.', 401);
        }

        try {
            $stmt = $db->prepare(
                'SELECT u.user_id, u.name, u.email, u.role
                 FROM auth_tokens t
                 JOIN users u ON u.user_id = t.user_id
                 WHERE t.token_hash = :token_hash AND t.expires_at > NOW()
                 LIMIT 1'
            );
            $stmt->execute([':token_hash' => hash('sha256', $matches[1])]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Token lookup failed: ' . $e->getMessage());
            Response::error('Something went wrong. Please try again.', 500);
        }

        if (!$user) {
            Response::error('Your session has expired. Please log in again.', 401);
        }

        return $user;
    }
}