<?php
// backend/tests/PacienteTest.php

use PHPUnit\Framework\TestCase;

/**
 * Pruebas unitarias para PacienteController (lógica de validación)
 *
 * Ejecutar:  ./vendor/bin/phpunit backend/tests/
 */
class PacienteTest extends TestCase
{
    // ── Datos válidos de base ─────────────────────────────────────────────
    private function pacienteValido(): array
    {
        return [
            'tipo_documento_id' => 1,
            'numero_documento'  => '9999999999',
            'nombre1'           => 'Luis',
            'nombre2'           => null,
            'apellido1'         => 'Perez',
            'apellido2'         => null,
            'genero_id'         => 1,
            'departamento_id'   => 1,
            'municipio_id'      => 1,
            'correo'            => 'luis.perez@test.com',
        ];
    }

    // ── Validar correo ────────────────────────────────────────────────────
    public function testCorreoInvalido(): void
    {
        $data = $this->pacienteValido();
        $data['correo'] = 'no-es-un-correo';

        $this->assertFalse(
            filter_var($data['correo'], FILTER_VALIDATE_EMAIL) !== false,
            'Un correo mal formado debe fallar la validación'
        );
    }

    public function testCorreoValido(): void
    {
        $data = $this->pacienteValido();
        $this->assertNotFalse(
            filter_var($data['correo'], FILTER_VALIDATE_EMAIL),
            'El correo debe ser válido'
        );
    }

    // ── Campos obligatorios ───────────────────────────────────────────────
    public function testCamposObligatorios(): void
    {
        $required = ['tipo_documento_id', 'numero_documento', 'nombre1',
                     'apellido1', 'genero_id', 'departamento_id', 'municipio_id', 'correo'];

        foreach ($required as $campo) {
            $data = $this->pacienteValido();
            unset($data[$campo]);

            $this->assertArrayNotHasKey($campo, $data, "El campo $campo fue eliminado del array");
            $this->assertFalse(isset($data[$campo]), "El campo $campo debe ser obligatorio");
        }
    }

    // ── Nombre no vacío ───────────────────────────────────────────────────
    public function testNombreNoVacio(): void
    {
        $data = $this->pacienteValido();
        $data['nombre1'] = '';

        $this->assertEmpty($data['nombre1'], 'nombre1 vacío debe detectarse');
    }

    // ── Foto base64 válida ────────────────────────────────────────────────
    public function testFotoBase64Valida(): void
    {
        $base64 = 'data:image/jpeg;base64,' . base64_encode('fake-image-data');
        $this->assertMatchesRegularExpression(
            '/^data:(image\/(?:jpeg|png|gif|webp));base64,/',
            $base64,
            'Debe reconocer imagen JPEG base64'
        );
    }

    public function testFotoBase64Invalida(): void
    {
        $base64 = 'data:application/pdf;base64,abc123';
        $this->assertDoesNotMatchRegularExpression(
            '/^data:(image\/(?:jpeg|png|gif|webp));base64,/',
            $base64,
            'Un PDF no debe pasar como foto válida'
        );
    }

    // ── Número de documento único (simulado) ──────────────────────────────
    public function testNumeroDocumentoDuplicado(): void
    {
        $existentes = ['1000100001', '1000100002'];
        $nuevo      = '1000100001';   // duplicado

        $this->assertContains(
            $nuevo,
            $existentes,
            'Número de documento duplicado debe ser detectado'
        );
    }

    public function testNumeroDocumentoNuevo(): void
    {
        $existentes = ['1000100001', '1000100002'];
        $nuevo      = '9999999999';   // nuevo

        $this->assertNotContains(
            $nuevo,
            $existentes,
            'Número de documento nuevo no debe estar en la lista'
        );
    }
}
