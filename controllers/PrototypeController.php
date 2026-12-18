<?php

require_once __DIR__ . '/../models/Prototype.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../utils/Response.php';

class PrototypeController
{
    private PDO $db;

    private const CODE_PATTERN = '/^STP-\d{3,6}$/';
    private const MAC_PATTERN = '/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/';

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    private function input(): array
    {
        $input = json_decode(file_get_contents('php://input'), true);
        return is_array($input) ? $input : [];
    }

    private function envValue(string $key): string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        return is_string($value) ? $value : '';
    }

    private function present(array $row): array
    {
        return [
            'prototype_id' => $row['code'],
            'status' => $row['status'],
            'registered_at' => $row['registered_at'],
        ];
    }

    // Phase 1, called by the ESP32.
    // POST prototype-register   header: X-Setup-Key   body: { "mac_address": "AA:BB:CC:DD:EE:FF" }
    // Reply: the Prototype ID (the QR content) and a device secret that is shown only this once.
    public function register(): void
    {
        $expected = $this->envValue('SETUP_KEY');
        if ($expected === '' || $expected === 'change_me') {
            error_log('SETUP_KEY is not configured in .env');
            Response::error('Prototype setup is not configured on the server.', 500);
        }

        $provided = $_SERVER['HTTP_X_SETUP_KEY'] ?? '';
        if (!hash_equals($expected, $provided)) {
            Response::error('Invalid setup key.', 401);
        }

        $input = $this->input();
        $mac = strtoupper(str_replace('-', ':', trim((string) ($input['mac_address'] ?? ''))));
        if (!preg_match(self::MAC_PATTERN, $mac)) {
            Response::error('mac_address must look like AA:BB:CC:DD:EE:FF.', 422);
        }

        // High-entropy random secret, so a fast SHA-256 hash is enough and cheap to check on every request.
        $secret = bin2hex(random_bytes(24));
        $secretHash = hash('sha256', $secret);

        try {
            $model = new Prototype($this->db);
            $existing = $model->findByMac($mac);

            if ($existing) {
                // Same device registering again (for example after a reflash): new secret, same Prototype ID.
                $model->replaceSecret((int) $existing['prototype_id'], $secretHash);
                $code = $existing['code'];
                $status = $existing['status'];
                $httpStatus = 200;
            } else {
                $this->db->beginTransaction();
                $prototypeId = $model->create($mac, $secretHash);
                $code = sprintf('STP-%03d', $prototypeId);
                $model->setCode($prototypeId, $code);
                $this->db->commit();
                $status = 'unregistered';
                $httpStatus = 201;
            }
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Prototype register failed: ' . $e->getMessage());
            Response::error('Could not register the prototype.', 500);
        }

        Response::success([
            'prototype_id' => $code,
            'device_secret' => $secret,
            'status' => $status,
        ], $httpStatus);
    }

    // Phase 2, called by the app after scanning the QR.
    // POST prototype-claim   header: Authorization: Bearer <token>   body: { "prototype_id": "STP-001" }
    public function claim(): void
    {
        $user = AuthMiddleware::requireUser($this->db);

        $input = $this->input();
        $code = strtoupper(trim((string) ($input['prototype_id'] ?? '')));
        if (!preg_match(self::CODE_PATTERN, $code)) {
            Response::error('Invalid prototype code.', 422);
        }

        try {
            $model = new Prototype($this->db);

            if ($model->claim($code, (int) $user['user_id'])) {
                Response::success(['prototype' => $this->present($model->findByCode($code))]);
            }

            $existing = $model->findByCode($code);
            if (!$existing) {
                Response::error('Invalid prototype code.', 404);
            }
            if ($existing['status'] === 'disabled') {
                Response::error('This prototype is not available.', 409);
            }
            if ((int) $existing['user_id'] === (int) $user['user_id']) {
                Response::error('You have already registered this prototype.', 409);
            }
            Response::error('This prototype is already registered.', 409);
        } catch (PDOException $e) {
            error_log('Prototype claim failed: ' . $e->getMessage());
            Response::error('Something went wrong. Please try again.', 500);
        }
    }

    // GET prototypes   header: Authorization: Bearer <token>
    public function mine(): void
    {
        $user = AuthMiddleware::requireUser($this->db);

        try {
            $rows = (new Prototype($this->db))->listByUser((int) $user['user_id']);
        } catch (PDOException $e) {
            error_log('Prototype list failed: ' . $e->getMessage());
            Response::error('Something went wrong. Please try again.', 500);
        }

        Response::success(['prototypes' => array_map([$this, 'present'], $rows)]);
    }
}   