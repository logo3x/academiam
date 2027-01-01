# Academia virtual CARE MEDIX

Sitio, venta de cursos, aula, evaluaciones, constancias con QR, cupos para empresas y panel administrativo.

Laravel 13, Filament 5, Tailwind CSS 4 y MySQL.

## Desarrollo

```bash
composer install
cp .env.example .env          # completa la base de datos
php artisan key:generate
php artisan migrate --seed
php artisan db:seed --class=DemoSeeder   # opcional
php artisan storage:link
npm install && npm run build
php artisan serve
```

Con los datos de demostración, la clave de todas las cuentas es `password`:

| Cuenta | Ingreso |
|---|---|
| admin@academia.test | `/admin` |
| docente@academia.test | `/admin` |
| estudiante@academia.test | `/ingresar` |

Sin datos de demostración, crea el primer administrador con `php artisan academia:create-admin`.

Para enviar los correos en cola durante el desarrollo ejecuta `php artisan queue:work`.

## Pruebas

```bash
php artisan test
```

## Estructura

| Carpeta | Contenido |
|---|---|
| `app/Services` | Reglas de negocio: compra, pagos, matrículas, evaluaciones, constancias y PQR |
| `app/Filament` | Panel administrativo |
| `app/Http/Controllers` | Sitio, compra y aula |
| `config/academia.php` | Plazos legales, versiones de las políticas y tarifas |

Al cambiar un texto legal, actualiza `policy_version` o `terms_version` en `config/academia.php`. Con una versión nueva de la política, el sistema pide otra vez la autorización.

## Documentos

- [Manual del administrador](docs/manual-administrador.md)
- [Manual del docente](docs/manual-docente.md)
- [Manual del estudiante](docs/manual-estudiante.md)
- [Guía de publicación](docs/publicacion.md)
