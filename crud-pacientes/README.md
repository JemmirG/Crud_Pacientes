# CRUD Pacientes

Sistema completo de gestión de pacientes con PHP + MySQL + HTML/CSS/JS vanilla.

---

## Requisitos

| Herramienta | Versión mínima |
|-------------|---------------|
| PHP         | 8.1           |
| MySQL       | 5.7 / 8.0     |
| Apache      | 2.4 (con mod_rewrite) |
| Composer    | 2.x           |

---

## Instalación

### 1. Base de datos

```sql
-- En MySQL Workbench o phpMyAdmin:
SOURCE database/schema.sql;
```

Esto crea la BD `crud_pacientes`, las tablas y carga los datos de prueba.

### 2. Backend – configuración

Edita `backend/config/Database.php` con tus credenciales:

```php
private string $host     = 'localhost';
private string $dbname   = 'crud_pacientes';
private string $user     = 'root';       // ← tu usuario
private string $password = '';           // ← tu contraseña
```

### 3. Apache – Virtual Host (XAMPP / WAMP)

Coloca el proyecto en `htdocs/crud-pacientes/` y accede a:

```
http://localhost/crud-pacientes/frontend/index.html
```

> El archivo `.htaccess` redirige `/api/*` → `backend/routes.php`.

Si usas un subdominio, ajusta `API_BASE` en `frontend/index.html`:

```js
const API_BASE = 'http://localhost/crud-pacientes/api';
```

### 4. Pruebas unitarias

```bash
composer install
composer test
```

---

## Credenciales de prueba

| Campo    | Valor            |
|----------|------------------|
| Email    | admin@crud.com   |
| Password | 1234567890       |

> En producción regenera el hash con `password_hash()` y cambia `$secret` en `Auth.php`.

---

## Endpoints API

| Método | Ruta                  | Descripción              | Auth |
|--------|-----------------------|--------------------------|------|
| POST   | /api/login            | Obtener JWT              | No   |
| GET    | /api/catalogos        | Listas desplegables      | Sí   |
| GET    | /api/pacientes        | Listar (búsqueda/paginación) | Sí |
| GET    | /api/pacientes/{id}   | Obtener uno              | Sí   |
| POST   | /api/pacientes        | Crear                    | Sí   |
| PUT    | /api/pacientes/{id}   | Actualizar               | Sí   |
| DELETE | /api/pacientes/{id}   | Eliminar                 | Sí   |

### Parámetros GET /api/pacientes

| Parámetro | Tipo   | Descripción                         |
|-----------|--------|-------------------------------------|
| page      | int    | Página (default: 1)                 |
| limit     | int    | Registros por página (default: 10)  |
| search    | string | Busca en nombre, apellido, correo, documento |

### Ejemplo POST /api/pacientes

```json
{
  "tipo_documento_id": 1,
  "numero_documento": "1000999001",
  "nombre1": "Laura",
  "nombre2": "Sofía",
  "apellido1": "Vargas",
  "apellido2": "Pérez",
  "genero_id": 2,
  "departamento_id": 1,
  "municipio_id": 2,
  "correo": "laura.vargas@email.com",
  "foto": "data:image/jpeg;base64,..."
}
```

---

## Estructura del proyecto

```
crud-pacientes/
├── .htaccess
├── composer.json
├── README.md
├── database/
│   └── schema.sql          ← Tablas + seeders
├── backend/
│   ├── routes.php          ← Enrutador de la API
│   ├── config/
│   │   └── Database.php    ← Conexión PDO
│   ├── middleware/
│   │   └── Auth.php        ← JWT (generación y validación)
│   ├── controllers/
│   │   ├── UserController.php     ← Login
│   │   └── PacienteController.php ← CRUD + validaciones
│   └── tests/
│       └── PacienteTest.php ← Pruebas PHPUnit
└── frontend/
    ├── index.html           ← SPA completa (login + CRUD)
    └── uploads/             ← Fotos de pacientes (auto-creado)
```

---

## Seguridad implementada

- **PDO con prepared statements** → sin inyección SQL
- **JWT HS256** → autenticación stateless
- **Validación dual** → cliente (JS) y servidor (PHP)
- **password_hash / password_verify** → contraseñas hasheadas con bcrypt
- **CORS headers** configurados en `routes.php`
- **Sanitización** de foto base64 con validación de tipo MIME

---

## Extras implementados

- ✅ Paginación (server-side)
- ✅ Búsqueda por nombre, apellido, correo, documento
- ✅ Validaciones JS del lado del cliente
- ✅ Foto de paciente (base64 → archivo)
- ✅ Filtrado dinámico de municipios por departamento
- ✅ Mensajes toast para feedback al usuario
