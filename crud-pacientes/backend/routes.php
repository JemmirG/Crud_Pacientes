<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/middleware/Auth.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/PacienteController.php';

$method = $_SERVER['REQUEST_METHOD'];

// Obtener ruta desde ?route=
$route  = $_GET['route'] ?? '';
$parts  = explode('/', trim($route, '/'));
$base   = $parts[0] ?? '';
$id     = isset($parts[1]) && is_numeric($parts[1]) ? (int)$parts[1] : null;

match (true) {
    $method === 'POST' && $base === 'login'
        => (new UserController())->login(),

    $method === 'GET' && $base === 'catalogos'
        => (new PacienteController())->catalogos(),

    $method === 'GET' && $base === 'pacientes' && !$id
        => (new PacienteController())->index(),

    $method === 'GET' && $base === 'pacientes' && $id
        => (new PacienteController())->show($id),

    $method === 'POST' && $base === 'pacientes'
        => (new PacienteController())->store(),

    $method === 'PUT' && $base === 'pacientes' && $id
        => (new PacienteController())->update($id),

    $method === 'DELETE' && $base === 'pacientes' && $id
        => (new PacienteController())->destroy($id),

    default => (function () {
        http_response_code(404);
        echo json_encode(['error' => 'Ruta no encontrada']);
    })(),
};