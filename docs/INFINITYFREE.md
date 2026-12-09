# Prueba en InfinityFree con MySQL

Esta guía prepara una publicación de prueba. No contiene credenciales reales.

## 1. Crear la base de datos

InfinityFree asigna el nombre, usuario, host y contraseña desde su panel. No se debe inventar ni cambiar el nombre de la base de datos en el archivo `.env`.

1. Crear una base MySQL desde el panel de InfinityFree.
2. Copiar sus datos en `.env` usando `.env.infinityfree.example` como referencia.
3. Ejecutar las migraciones desde un entorno que tenga PHP/Composer:

```bash
php artisan migrate --force
```

Si el plan de prueba no permite comandos SSH, se debe ejecutar primero el proyecto localmente contra MySQL y exportar las tablas desde phpMyAdmin para importarlas en InfinityFree.

También puedes importar directamente `database/infinityfree-mysql.sql` desde la pestaña **Importar** de phpMyAdmin. Debe hacerse sobre la base vacía recién creada. Este archivo solo crea la estructura; no crea usuarios ni torneos.

## 2. Preparar los archivos

Desde el proyecto local:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan optimize
```

InfinityFree sirve siempre la carpeta `htdocs`, así que no se debe dejar el proyecto dentro de `htdocs/juantest-main` esperando que el hosting cambie automáticamente el document root. Sube el contenido de este proyecto directamente dentro de `htdocs`, incluyendo el `.htaccess` de la raíz. Ese archivo dirige las peticiones hacia `public`, que es el directorio público de Laravel. El proyecto conserva `public/build` en Git para que el frontend ya compilado esté disponible en un hosting compartido sin Node/npm.

La estructura debe quedar así:

```text
htdocs/
  .htaccess
  .env
  artisan
  app/
  bootstrap/
  config/
  database/
  public/
    index.php
    build/
  resources/
  routes/
  vendor/
```

Si el panel solo permite subir un ZIP, descomprime `juantest-main` y mueve su contenido, no la carpeta `juantest-main` completa. `vendor` no está en Git; debe subirse desde la instalación local después de ejecutar `composer install --no-dev --optimize-autoloader`.

No se debe subir `.env`, contraseñas, claves SMTP ni la base SQLite local.

## 3. Crear el primer administrador

No ejecutar `php artisan db:seed` en la prueba de InfinityFree, porque el seeder contiene datos de demostración. Crear el administrador desde el flujo seguro del proyecto o mediante un comando/tinker en un entorno que tenga acceso a la base de datos.

## 4. Limitaciones de esta prueba

- `BROADCAST_CONNECTION=log` permite cargar la aplicación, pero no ofrece actualizaciones del bracket en tiempo real.
- InfinityFree no es adecuado para ejecutar un proceso permanente de Laravel Reverb, workers de cola o tareas programadas.
- La recuperación de contraseña necesita SMTP configurado. Gmail debe usar una contraseña de aplicación y `MAIL_SCHEME=smtps` con el puerto 465.
- Para una publicación completa con tiempo real se necesitará un servidor o servicio WebSocket separado.

## 5. Checklist

- [ ] `APP_DEBUG=false`
- [ ] `APP_KEY` generado
- [ ] `APP_URL` con HTTPS
- [ ] Credenciales MySQL del panel configuradas
- [ ] `php artisan migrate --force` completado
- [ ] SMTP probado con recuperación de contraseña
- [ ] Registro, login, logout y cambio de contraseña probados
- [ ] Crear torneo, inscripción, check-in y bracket probados
- [ ] Permisos de admin y moderador probados
- [ ] No se subió `.env` ni ninguna contraseña al repositorio
