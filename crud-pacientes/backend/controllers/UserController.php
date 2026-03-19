<?php
// backend/controllers/UserController.php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../middleware/Auth.php';

class UserController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // POST /api/login
    public function login(): void
    {
        $body = $this->jsonBody();

        $email    = trim($body['email']    ?? '');
        $password = trim($body['password'] ?? '');

        if (!$email || !$password) {
            $this->json(['error' => 'Email y contraseña son obligatorios'], 400);
        }

        $stmt = $this->db->prepare('SELECT id, nombre, email, password FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || $user['password'] !== $password) { 
            $this->json(['error' => 'Credenciales incorrectas'], 401);
        }

        $token = Auth::generateToken(['sub' => $user['id'], 'email' => $user['email']]);

        $this->json([
            'token' => $token,
            'user'  => ['id' => $user['id'], 'nombre' => $user['nombre'], 'email' => $user['email']],
        ]);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────
    private function jsonBody(): array
    {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }

    private function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
