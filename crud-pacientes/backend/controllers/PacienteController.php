<?php
// backend/controllers/PacienteController.php

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../middleware/Auth.php';

class PacienteController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    // ── GET /api/pacientes  (lista con búsqueda y paginación) ─────────────
    public function index(): void
    {
        $page    = max(1, (int)($_GET['page']   ?? 1));
        $limit   = min(50, max(1, (int)($_GET['limit']  ?? 10)));
        $search  = trim($_GET['search'] ?? '');
        $offset  = ($page - 1) * $limit;

        $where  = '';
        $params = [];

        if ($search !== '') {
            $where  = "WHERE (p.nombre1 LIKE ? OR p.apellido1 LIKE ? OR p.correo LIKE ?
                             OR p.numero_documento LIKE ?)";
            $like   = "%$search%";
            $params = [$like, $like, $like, $like];
        }

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM paciente p $where");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "
            SELECT p.*,
                   td.nombre  AS tipo_documento,
                   g.nombre   AS genero,
                   d.nombre   AS departamento,
                   m.nombre   AS municipio
            FROM paciente p
            JOIN tipos_documento td ON td.id = p.tipo_documento_id
            JOIN genero           g  ON g.id  = p.genero_id
            JOIN departamentos    d  ON d.id  = p.departamento_id
            JOIN municipios       m  ON m.id  = p.municipio_id
            $where
            ORDER BY p.id DESC
            LIMIT $limit OFFSET $offset
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $pacientes = $stmt->fetchAll();

        $this->json([
            'data'        => $pacientes,
            'total'       => $total,
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => (int)ceil($total / $limit),
        ]);
    }

    // ── GET /api/pacientes/{id} ───────────────────────────────────────────
    public function show(int $id): void
    {
        $paciente = $this->findOrFail($id);
        $this->json($paciente);
    }

    // ── POST /api/pacientes ───────────────────────────────────────────────
    public function store(): void
    {
        $data   = $this->jsonBody();
        $errors = $this->validate($data);

        if ($errors) {
            $this->json(['errors' => $errors], 422);
        }

        // Foto (opcional) enviada como base64
        $foto = $this->handleFoto($data['foto'] ?? null);

        $sql = "INSERT INTO paciente
                    (tipo_documento_id, numero_documento, nombre1, nombre2,
                     apellido1, apellido2, genero_id, departamento_id, municipio_id, correo, foto)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['tipo_documento_id'],
            $data['numero_documento'],
            $data['nombre1'],
            $data['nombre2'] ?? null,
            $data['apellido1'],
            $data['apellido2'] ?? null,
            $data['genero_id'],
            $data['departamento_id'],
            $data['municipio_id'],
            $data['correo'],
            $foto,
        ]);

        $this->json(['message' => 'Paciente creado', 'id' => (int)$this->db->lastInsertId()], 201);
    }

    // ── PUT /api/pacientes/{id} ───────────────────────────────────────────
    public function update(int $id): void
    {
        $this->findOrFail($id);
        $data   = $this->jsonBody();
        $errors = $this->validate($data, $id);

        if ($errors) {
            $this->json(['errors' => $errors], 422);
        }

        $foto = $this->handleFoto($data['foto'] ?? null);

        $sql = "UPDATE paciente SET
                    tipo_documento_id = ?,
                    numero_documento  = ?,
                    nombre1           = ?,
                    nombre2           = ?,
                    apellido1         = ?,
                    apellido2         = ?,
                    genero_id         = ?,
                    departamento_id   = ?,
                    municipio_id      = ?,
                    correo            = ?" .
               ($foto !== null ? ", foto = ?" : "") .
               " WHERE id = ?";

        $params = [
            $data['tipo_documento_id'],
            $data['numero_documento'],
            $data['nombre1'],
            $data['nombre2'] ?? null,
            $data['apellido1'],
            $data['apellido2'] ?? null,
            $data['genero_id'],
            $data['departamento_id'],
            $data['municipio_id'],
            $data['correo'],
        ];

        if ($foto !== null) {
            $params[] = $foto;
        }
        $params[] = $id;

        $this->db->prepare($sql)->execute($params);
        $this->json(['message' => 'Paciente actualizado']);
    }

    // ── DELETE /api/pacientes/{id} ────────────────────────────────────────
    public function destroy(int $id): void
    {
        $this->findOrFail($id);
        $this->db->prepare('DELETE FROM paciente WHERE id = ?')->execute([$id]);
        $this->json(['message' => 'Paciente eliminado']);
    }

    // ── GET /api/catalogos ────────────────────────────────────────────────
    public function catalogos(): void
    {
        $tiposDoc    = $this->db->query('SELECT * FROM tipos_documento ORDER BY nombre')->fetchAll();
        $generos     = $this->db->query('SELECT * FROM genero ORDER BY nombre')->fetchAll();
        $departamentos = $this->db->query('SELECT * FROM departamentos ORDER BY nombre')->fetchAll();
        $municipios  = $this->db->query('SELECT * FROM municipios ORDER BY nombre')->fetchAll();

        $this->json(compact('tiposDoc', 'generos', 'departamentos', 'municipios'));
    }

    // ── Validaciones ─────────────────────────────────────────────────────
    private function validate(array $data, ?int $excludeId = null): array
    {
        $errors = [];

        $required = ['tipo_documento_id', 'numero_documento', 'nombre1',
                     'apellido1', 'genero_id', 'departamento_id', 'municipio_id', 'correo'];

        foreach ($required as $field) {
            if (empty($data[$field]) && $data[$field] !== '0') {
                $errors[$field] = "El campo $field es obligatorio";
            }
        }

        if (!empty($data['correo']) && !filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
            $errors['correo'] = 'El correo no tiene un formato válido';
        }

        if (!empty($data['numero_documento'])) {
            $sql    = 'SELECT id FROM paciente WHERE numero_documento = ?';
            $params = [$data['numero_documento']];
            if ($excludeId) {
                $sql   .= ' AND id != ?';
                $params[] = $excludeId;
            }
            $exists = $this->db->prepare($sql);
            $exists->execute($params);
            if ($exists->fetch()) {
                $errors['numero_documento'] = 'El número de documento ya está registrado';
            }
        }

        return $errors;
    }

    // ── Foto (base64 → archivo) ───────────────────────────────────────────
    private function handleFoto(?string $base64): ?string
    {
        if (!$base64) {
            return null;
        }

        if (!preg_match('/^data:(image\/(?:jpeg|png|gif|webp));base64,/', $base64, $m)) {
            return null;
        }

        $ext  = str_replace('image/', '', $m[1]);
        $data = base64_decode(preg_replace('/^data:image\/\w+;base64,/', '', $base64));
        $name = 'foto_' . uniqid() . '.' . $ext;
        $dir  = __DIR__ . '/../../frontend/uploads/';

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents($dir . $name, $data);

        return 'uploads/' . $name;
    }

    // ── Helpers ──────────────────────────────────────────────────────────
    private function findOrFail(int $id): array
    {
        $stmt = $this->db->prepare('SELECT * FROM paciente WHERE id = ?');
        $stmt->execute([$id]);
        $row  = $stmt->fetch();

        if (!$row) {
            $this->json(['error' => 'Paciente no encontrado'], 404);
        }

        return $row;
    }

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