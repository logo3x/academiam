# Guía de publicación

Pensada para hosting compartido con cPanel. En un VPS los pasos son los mismos.

## Requisitos

- PHP 8.3 o superior con `gd`, `intl`, `mbstring`, `pdo_mysql`, `zip`, `dom`, `fileinfo`, `openssl` y `curl`.
- MySQL 8 o MariaDB 10.6 o superior, y el comando `mysqldump`.
- Acceso SSH, tareas cron y certificado HTTPS.
- Límites de PHP: `upload_max_filesize=50M`, `post_max_size=55M`, `memory_limit=256M`.

## Instalación

1. Ubica el proyecto fuera de la carpeta pública y apunta el dominio a `public/`. **Nunca publiques la raíz del proyecto:** ahí está `.env`.
2. Instala las dependencias:

   ```bash
   composer install --no-dev --optimize-autoloader
   ```

3. En tu equipo ejecuta `npm ci && npm run build` y sube la carpeta `public/build`.
4. Copia `.env.example` a `.env` y completa:

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://tu-dominio
   SESSION_SECURE_COOKIE=true
   LOG_LEVEL=warning
   ```

   Completa también la base de datos, el correo SMTP, Wompi y las copias.
5. Prepara la aplicación:

   ```bash
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --force
   php artisan storage:link
   php artisan academia:create-admin
   php artisan optimize
   php artisan filament:optimize
   ```

   `db:seed` carga los textos provisionales. No uses `DemoSeeder` en producción: el sistema lo impide.

Si el sitio queda detrás de un proxy o CDN, por ejemplo Cloudflare, escribe sus direcciones en `TRUSTED_PROXIES`. Sin eso, todos los visitantes comparten la misma IP y los límites de intentos los bloquean en grupo.

## Tarea cron

Es indispensable: envía correos, consulta pagos, cierra evaluaciones y hace la copia diaria.

```cron
* * * * * cd /ruta/del/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

## Wompi

1. Copia en `.env` las cuatro llaves del comercio: pública, privada, secreto de integridad y secreto de eventos.
2. Registra la URL de eventos: `https://tu-dominio/webhooks/wompi`.
3. Prueba primero con llaves `pub_test_` y `https://sandbox.wompi.co/v1`.
4. Para cobrar, cambia a las llaves de producción y a `https://production.wompi.co/v1`.

Mientras falten las llaves, el sitio ofrece solo transferencia.

## Correo

Usa un SMTP autenticado y configura SPF, DKIM y DMARC en el dominio. Comprueba que lleguen los correos de cuenta, compra y constancia.

## Seguridad

- El sitio envía una política de seguridad de contenido que solo permite código propio. Para agregar un servicio externo, como analítica o un chat, hay que autorizarlo en `app/Http/Middleware/SecurityHeaders.php`.
- Los pagos se confirman consultando a Wompi. El servidor necesita salida HTTPS hacia `production.wompi.co`.
- Si el escritorio muestra **Correos sin enviar**, revisa el SMTP y reintenta:

  ```bash
  php artisan queue:failed
  php artisan queue:retry all
  ```

- En producción se rechazan las claves que aparecen en filtraciones públicas. El servidor consulta `api.pwnedpasswords.com` y solo envía los primeros cinco caracteres del hash. Si el servidor no tiene salida a internet, define `REJECT_LEAKED_PASSWORDS=false`.
- Antes de publicar cambios ejecuta `composer verify`. Revisa el formato, hace el análisis estático, corre las pruebas y busca vulnerabilidades en las dependencias.

## Copias de seguridad

- Se hacen cada día a las 2:10 con cifrado AES-256. Incluyen la base de datos y los archivos privados y públicos.
- Sin `BACKUP_ARCHIVE_PASSWORD` no se ejecutan. Guarda esa clave fuera del servidor: sin ella no se pueden abrir.
- Quedan en `storage/backups` o en `BACKUP_PATH`. Descarga una copia con frecuencia: si se pierde el servidor, se pierden también las copias locales.

**Restaurar**

1. Abre el `.zip` con 7-Zip y la clave.
2. Importa `db-dumps/*.sql`.
3. Copia `storage/app` en su lugar y restaura el mismo `APP_KEY`. Sin él no se puede leer la doble verificación.

Prueba una restauración antes de la entrega.

## Actualizar

```bash
php artisan down
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
php artisan filament:optimize
php artisan up
```

Sube de nuevo `public/build` si cambió el diseño.

## Lista de verificación

- [ ] El sitio abre con HTTPS y `APP_DEBUG=false`.
- [ ] `https://tu-dominio/.env` responde 404 o 403.
- [ ] `https://tu-dominio/storage/logs/laravel.log` responde 404 o 403.
- [ ] Compra de prueba con tarjeta y PSE, y acceso activado.
- [ ] Transferencia con soporte, aprobación y correo.
- [ ] Curso terminado, constancia descargada y QR leído desde un celular.
- [ ] Retracto y PQR con radicado.
- [ ] Copia generada, descargada y restaurada.
- [ ] Textos legales revisados por el asesor jurídico.
- [ ] Logo definitivo en `public/images/logo.png`.
