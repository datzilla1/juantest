# Torneos 1v1 · League of Legends

MVP funcional para organizar torneos individuales de League of Legends. Está construido con Laravel 13, Inertia 2, Vue 3 en JavaScript, Tailwind CSS 4 y Laravel Reverb.

## Inicio local

Requisitos: Docker Desktop. El entorno sin Docker requiere PHP 8.3+, Composer, Node 20+ y npm.

### Con Docker

```powershell
Copy-Item .env.example .env
docker compose up --build
```

La aplicación queda disponible en `http://localhost:8000`. El contenedor ejecuta las migraciones al iniciar y PostgreSQL conserva sus datos en el volumen `postgres_data`.

### Sin Docker

La aplicación también puede ejecutarse con SQLite local, cambiando `DB_CONNECTION=sqlite` y `DB_DATABASE=database/database.sqlite` en `.env`.

```powershell
composer install
npm install
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Reverb se inicia con `php artisan reverb:start`; el navegador escucha actualizaciones del canal `tournament.{id}`. En Render, Reverb requiere un proceso/servicio separado si se necesita tiempo real; la aplicación web puede desplegarse sin él usando `BROADCAST_CONNECTION=log`.

## Demo

El seeder crea `admin@torneos.test` con contraseña `password`, seis jugadores, una Copa Aurora abierta, inscripciones, check-ins y partidas en estados `en curso` e `invitando`.

## Cobertura actual

- Registro, login, logout, sesiones HTTP-only y protección CSRF mediante Laravel Breeze.
- Roles base `user`, `mod` y `admin`, más Riot ID y región.
- Torneo con horario global, cupo, suplentes, inscripción y check-in.
- Bracket público con estados de partida, moderador y espacio para VOD.
- Regeneración determinista del bracket con tamaño potencia de dos y BYEs.
- Búsqueda de jugadores por prefijo con orden alfabético estable.
- Actualización en vivo vía Reverb/Echo y descarga PNG optimizada para Discord.
- Pruebas de autenticación/perfil y flujo de inscripción/check-in.

## Despliegue en Render

El archivo [`render.yaml`](render.yaml) define una web Docker y una base PostgreSQL. Al sincronizar el Blueprint, Render genera `APP_KEY` y enlaza `DATABASE_URL` con la base interna. Antes de desplegar, configura el valor real de `APP_URL` en el panel de Render y revisa el plan de PostgreSQL.

El contenedor compila Vite, instala Composer, sirve `public/` con Apache en `$PORT` y ejecuta `php artisan migrate --force` al arrancar. No ejecutes el seeder de demostración en una base de producción.

El sistema de archivos del servicio web de Render es efímero. PostgreSQL sí es persistente; si posteriormente se agregan archivos subidos por usuarios, deben migrarse a un almacenamiento externo o a un disco persistente.

El repositorio no incluye `.env`, credenciales, SQLite local, `vendor` ni `node_modules`.
