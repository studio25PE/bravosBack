# 🧡 Bravos Backend API

API RESTful para el sistema de facturación electrónica Bravos, desarrollado con Laravel 11 para el mercado peruano con integración SUNAT.

## 🚀 Stack Tecnológico

- **Framework**: Laravel 11
- **PHP**: 8.3+
- **Base de Datos**: PostgreSQL 15
- **Cache/Queue**: Redis 7
- **WebSockets**: Laravel Reverb
- **Authentication**: Laravel Sanctum
- **Testing**: PHPUnit

## 📋 Requisitos

- PHP 8.3+
- Composer 2.6+
- PostgreSQL 15+
- Redis 7+
- Git

## 🔧 Instalación

### 1. Clonar repositorio

```bash
git clone https://github.com/tu-usuario/bravos_back.git
cd bravos_back
```

### 2. Instalar dependencias

```bash
composer install
```

### 3. Configurar entorno

```bash
# Copiar archivo de configuración
cp .env.example .env

# Generar key de aplicación
php artisan key:generate
```

### 4. Configurar base de datos

Editar `.env` con tus credenciales de PostgreSQL:

```env
DB_CONNECTION=pgsql
DB_HOST=localhost
DB_PORT=5432
DB_DATABASE=bravos_db
DB_USERNAME=tu_usuario
DB_PASSWORD=tu_password
```

### 5. Ejecutar migraciones

```bash
php artisan migrate --seed
```

### 6. Iniciar servidor

```bash
php artisan serve
```

La API estará disponible en: `http://localhost:8000`

## 🐋 Docker (Opcional)

```bash
# Construir imagen
docker build -t bravos-backend .

# Ejecutar contenedor
docker run -p 8000:8000 bravos-backend
```

## 📁 Estructura del Proyecto

```
app/
├── Http/
│   ├── Controllers/
│   │   └── Api/
│   │       ├── V1/              # API v1
│   │       │   ├── Auth/        # Autenticación
│   │       │   ├── Companies/   # Empresas
│   │       │   ├── Client/      # Clientes
│   │       │   ├── Inventory/   # Inventario
│   │       │   ├── Billing/     # Facturación
│   │       │   ├── POS/         # Punto de Venta
│   │       │   └── Reports/     # Reportes
│   │       └── Public/          # Endpoints públicos
│   └── Middleware/
├── Models/                       # 47 modelos de base de datos
├── Services/                     # Lógica de negocio
│   ├── Sunat/                   # Integración SUNAT
│   ├── Validation/              # Validación RUC/DNI
│   └── Notification/            # Notificaciones
├── Events/                       # Broadcasting events
├── Listeners/                    # Event listeners
├── Jobs/                         # Queue jobs
├── Policies/                     # Autorización
└── Mail/                         # Emails

database/
├── migrations/                   # 34 migraciones
├── seeders/                      # Datos iniciales
└── factories/                    # Factories para testing

routes/
├── api.php                       # Rutas API
└── channels.php                  # Broadcasting channels
```

## 🔌 API Endpoints

### Autenticación

```
POST   /api/v1/auth/register      # Registro
POST   /api/v1/auth/login         # Login
POST   /api/v1/auth/logout        # Logout
GET    /api/v1/auth/me            # Usuario actual
PUT    /api/v1/auth/profile       # Actualizar perfil
```

### Empresas (Requiere autenticación)

```
GET    /api/v1/companies                    # Listar empresas
POST   /api/v1/companies                    # Crear empresa
GET    /api/v1/companies/{id}               # Ver empresa
PUT    /api/v1/companies/{id}               # Actualizar empresa
DELETE /api/v1/companies/{id}               # Eliminar empresa

# Recursos de empresa
GET    /api/v1/companies/{id}/clients       # Clientes
GET    /api/v1/companies/{id}/products      # Productos
GET    /api/v1/companies/{id}/invoices      # Facturas
GET    /api/v1/companies/{id}/pos           # POS
GET    /api/v1/companies/{id}/dashboard     # Dashboard
```

### Validación (Pública)

```
GET    /api/v1/validation/ruc/{ruc}         # Validar RUC
GET    /api/v1/validation/dni/{dni}         # Validar DNI
```

### Ubigeo (Pública)

```
GET    /api/v1/ubigeo/departments           # Departamentos
GET    /api/v1/ubigeo/provinces/{dept}      # Provincias
GET    /api/v1/ubigeo/districts/{prov}      # Distritos
```

Documentación completa de API: `/api/documentation` (en desarrollo)

## 🧪 Testing

```bash
# Ejecutar todos los tests
php artisan test

# Con coverage
php artisan test --coverage

# Tests específicos
php artisan test --filter=AuthTest
```

## 🔐 Seguridad

- **Autenticación**: Laravel Sanctum (API Tokens)
- **Autorización**: Spatie Laravel Permission (RBAC)
- **Rate Limiting**: Configurado en `app/Http/Kernel.php`
- **CORS**: Configurado en `config/cors.php`
- **Activity Log**: Spatie Activity Log para auditoría

## 📊 Módulos Principales

### 1. Facturación Electrónica (SUNAT)
- Facturas electrónicas
- Boletas de venta
- Notas de crédito/débito
- Guías de remisión
- Integración con APISUNAT

### 2. Punto de Venta (POS)
- Ventas rápidas
- Control de caja
- Múltiples formas de pago
- Sesiones de caja

### 3. Inventario
- Productos y variantes
- Multi-almacén
- Control de stock
- Kardex automático

### 4. Clientes & Proveedores
- Validación RUC/DNI
- Historial de compras
- Control de créditos
- Categorización

### 5. Reportes & Contabilidad
- Reportes SUNAT
- Cuentas por cobrar/pagar
- Dashboard analítico
- Exportación Excel/PDF

## 🔄 Queue Workers

```bash
# Iniciar queue worker
php artisan queue:work

# Con supervisor (producción)
php artisan queue:work --tries=3 --timeout=90
```

## 📡 WebSockets (Reverb)

```bash
# Iniciar servidor Reverb
php artisan reverb:start

# Con puerto personalizado
php artisan reverb:start --host=0.0.0.0 --port=6001
```

## 🌍 Integraciones Externas

### SUNAT (Obligatorio)
```env
APISUNAT_URL=https://back.apisunat.com
APISUNAT_TOKEN=tu_token
APISUNAT_MODE=test|production
```

### Validación de documentos
```env
VALIDATION_API_URL=https://api.apis.net.pe/v2
VALIDATION_API_TOKEN=tu_token
```

### Pagos (Opcional)
```env
MERCADOPAGO_ACCESS_TOKEN=tu_token
CULQI_PUBLIC_KEY=tu_public_key
CULQI_SECRET_KEY=tu_secret_key
```

### AWS S3 (Almacenamiento documentos)
```env
AWS_ACCESS_KEY_ID=tu_key
AWS_SECRET_ACCESS_KEY=tu_secret
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=bravos-documents
```

## 📝 Comandos Útiles

```bash
# Limpiar caché
php artisan optimize:clear

# Recrear base de datos
php artisan migrate:fresh --seed

# Generar IDE helpers
php artisan ide-helper:generate
php artisan ide-helper:models

# Ver rutas
php artisan route:list

# Tinker (REPL)
php artisan tinker
```

## 🚀 Deployment

### Con Docker

```bash
# Build
docker build -t bravos-backend:latest .

# Run
docker run -d \
  -p 8000:8000 \
  --env-file .env.production \
  bravos-backend:latest
```

### Producción (Manual)

```bash
# Optimizar para producción
composer install --optimize-autoloader --no-dev
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Ejecutar migraciones
php artisan migrate --force
```

## 📄 Licencia

Propietario - Bravos © 2025

## 👥 Soporte

Para reportar bugs o solicitar features, contacta al equipo de desarrollo.

---

**Nota**: Este es el backend API. Para los frontends, ver:
- Dashboard: `bravos_front`
- Storefront: `bravos_store`
