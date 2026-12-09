# Torneos 1v1 · League of Legends

MVP funcional para organizar torneos individuales de League of Legends. Está construido con Laravel 13, Inertia 2, Vue 3 en JavaScript, Tailwind CSS 4 y Laravel Reverb.

## Inicio local

Requisitos: PHP 8.3+, Composer, Node 20+ y npm. El entorno validado usa PHP 8.4, Composer 2.8, Node 24 y npm 11.

```powershell
composer install
npm install
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

La base local usa SQLite para que el MVP funcione sin servicios externos. Para una prueba en InfinityFree con MySQL, consulta [`docs/INFINITYFREE.md`](docs/INFINITYFREE.md) y usa `.env.infinityfree.example` como plantilla. Reverb se inicia con `php artisan reverb:start`; el navegador escucha actualizaciones del canal `tournament.{id}`. InfinityFree no mantiene procesos WebSocket permanentes, por lo que esa parte requiere un servicio separado.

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

## Publicación de prueba

El repositorio no incluye `.env`, credenciales, SQLite local, `vendor` ni `node_modules`. Genera los assets con `npm run build`, instala las dependencias PHP con Composer y configura las variables del hosting antes de publicar. No ejecutes el seeder de demostración en una base compartida.
