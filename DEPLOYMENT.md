# Despliegue de ASISPRO en Hostinger

## 1. Preparación local

1. Ejecuta `npm run build`.
2. Ejecuta `composer install --no-dev --optimize-autoloader`.
3. Ejecuta `php artisan optimize:clear`.
4. Conserva una copia de `.env` y de la base de datos.
5. No subas `.env`, `vendor`, `node_modules`, `storage/logs` ni archivos SQLite.

## 2. Base de datos

Crea una base MySQL desde Hostinger y conserva:

- Nombre de base de datos
- Usuario
- Contraseña
- Host
- Puerto

### Conservación de datos actuales

Exporta una copia de MySQL desde phpMyAdmin antes de desplegar:

1. Abre phpMyAdmin.
2. Selecciona la base `asispro`.
3. Elige Exportar.
4. Usa el formato SQL.
5. Descarga la copia.

Para conservar usuarios, empresas, empleados y asistencias:

1. Importa el SQL completo en la base nueva de Hostinger.
2. No ejecutes `migrate:fresh`.
3. Solo ejecuta `php artisan migrate --force` si faltan migraciones nuevas.

No incluyas contraseñas en el paquete de archivos. Los usuarios ya mantienen sus hashes en la base exportada.

## 3. Archivos para Hostinger

Sube el proyecto completo, excluyendo:

- `.env`
- `.git`
- `node_modules`
- `vendor`
- `storage/logs/*.log`
- `database/*.sqlite`
- `public/hot`

Si Composer no está disponible en Hostinger, también sube `vendor` generado localmente. Nunca subas el `.env` local.

En la raíz del proyecto debe existir:

- `app`
- `bootstrap`
- `config`
- `database`
- `public`
- `resources`
- `routes`
- `storage`
- `vendor` si no usa Composer en el servidor
- `artisan`
- `composer.json`
- `composer.lock`

## 4. Configurar dominio

Configura el Document Root de Hostinger apuntando a:

```text
/tu-carpeta-del-proyecto/public
```

Si Hostinger obliga a instalar dentro de `public_html`, coloca Laravel con esta estructura:

```text
public_html/          # carpeta pública creada por Hostinger
laravel/              # resto del proyecto fuera de public_html
```

En ese caso, mueve el contenido de `laravel/public` a `public_html` y ajusta los archivos `index.php` y `../` dentro de `index.php` para apuntar a la carpeta Laravel real.

## 5. Archivo `.env` remoto

Crea `.env` en el servidor con:

```dotenv
APP_NAME=ASISPRO
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://tu-dominio.com
APP_LOCALE=es

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nombre_base_hostinger
DB_USERNAME=usuario_base_hostinger
DB_PASSWORD="contraseña_base_hostinger"

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=587
MAIL_USERNAME=correo@tu-dominio.com
MAIL_PASSWORD="contraseña_correo"
MAIL_FROM_ADDRESS="correo@tu-dominio.com"
MAIL_FROM_NAME="ASISPRO"
```

Genera `APP_KEY` con:

```bash
php artisan key:generate --force
```

## 6. Permisos

En Linux/Hostinger ejecuta:

```bash
chmod -R 775 storage bootstrap/cache
```

Si el servidor usa otro propietario, permite escritura a:

- `storage`
- `bootstrap/cache`

## 7. Comandos remotos

Desde SSH dentro de la carpeta Laravel:

```bash
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
php artisan storage:link
```

No uses `php artisan migrate:fresh` ni `db:wipe`.

## 8. Requisitos recomendados

- PHP 8.2 o superior
- Extensiones PHP `mbstring`, `openssl`, `pdo_mysql`, `intl`, `zip`, `gd`, `fileinfo`, `xml`
- MySQL 8 o MariaDB compatible
- HTTPS activo
- Composer disponible o `vendor` incluido

## 9. Superadministrador

El correo principal actual debe existir en la base importada. Si haces una instalación completamente nueva, crea el superadministrador por SSH:

```bash
php artisan superadmin:create "Xavier" "correo@example.com"
```

En esa pantalla la contraseña se solicita de forma oculta.

## 10. Verificación final

Comprueba:

- `/login`
- `/superadmin/empresas`
- `/dashboard`
- `/colaboradores`
- `/reportes-asistencia`
- Una URL `/terminal/{token}`
- Descargas XLSX y PDF
- Registro de entrada, descanso y salida
- Recuperación de contraseña
- Cierre de sesión y reingreso
