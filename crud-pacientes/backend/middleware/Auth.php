<?php
class Auth
{
    private static string $secret = 'SECRETO_SEGURO';

    public static function generateToken(array $payload): string
    {
        $header  = self::base64url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = self::base64url(json_encode(array_merge($payload, [
            'iat' => time(),
            'exp' => time() + 3600 * 8,
        ])));
        $signature = self::base64url(hash_hmac('sha256', "$header.$payload", self::$secret, true));
        return "$header.$payload.$signature";
    }

    public static function validate(): array
    {
        // Buscar token en múltiples lugares
        $authHeader = '';
        
        if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        } elseif (function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $key => $value) {
                if (strtolower($key) === 'authorization') {
                    $authHeader = $value;
                    break;
                }
            }
        }

        // Si no hay token, buscar en query string como fallback
        if (empty($authHeader) && !empty($_GET['token'])) {
            $authHeader = 'Bearer ' . $_GET['token'];
        }

        if (!preg_match('/Bearer\s+(.+)/i', $authHeader, $m)) {
            self::unauthorized('Token no proporcionado');
        }

        $parts = explode('.', $m[1]);
        if (count($parts) !== 3) {
            self::unauthorized('Token malformado');
        }

        [$header, $payload, $sig] = $parts;
        $expected = self::base64url(hash_hmac('sha256', "$header.$payload", self::$secret, true));
        if (!hash_equals($expected, $sig)) {
            self::unauthorized('Firma inválida');
        }

        $data = json_decode(self::base64urlDecode($payload), true);
        if (!$data || ($data['exp'] ?? 0) < time()) {
            self::unauthorized('Token expirado');
        }

        return $data;
    }

    private static function base64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64urlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }

    private static function unauthorized(string $msg): never
    {
        http_response_code(401);
        echo json_encode(['error' => $msg]);
        exit;
    }
}