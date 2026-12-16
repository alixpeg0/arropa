# Arropa

Financiamiento colaborativo para estudiantes foráneos. Laravel 13, PHP 8.3, MySQL 8, Vue 3, Inertia y Tailwind. Cobros CoDi con Pey.

## Video: cómo funciona
[Ver el video explicativo (MP4, 4 min, con narración y subtítulos)](https://github.com/alixpeg0/arropa/raw/main/docs/Arropa-como-funciona.mp4). Los nombres y montos que aparecen son de demostración.

## Abrir en este equipo
1. Arranca MySQL en Laragon.
2. Ejecuta `iniciar.cmd` y entra en http://127.0.0.1:8090

## Instalación desde cero
    composer install
    npm install && npm run build
    cp .env.example .env          # configura DB_* y PEY_*
    php artisan key:generate
    php artisan migrate --seed
    php artisan viajanda:admin

Pruebas: `php vendor/bin/phpunit` (usa SQLite en memoria; Pey simulado).

## Pey
- Llave en `PEY_API_KEY` (portal.pey.mx, Desarrollador). No hay entorno de pruebas: todo cobro es real.
- Webhook (requiere HTTPS público): `https://TU-DOMINIO/webhooks/pey`, secreto en `PEY_WEBHOOK_SECRET`.
- Sin webhook, se confirma consultando a Pey: pantalla de pago y `php artisan schedule:work` (cada 5 min).
- El dinero llega a la cuenta ligada a la llave, salvo que la campaña tenga el ID de una cuenta Pey del beneficiario.

## Manual de usuario
- Estudiante: Crear cuenta > Mi panel > Crear campaña (con documento) > esperar autorización > compartir el enlace.
- Colaborador: Explorar > Ver campaña > Aportar (QR o notificación) > pagar en tu banco > esperar la confirmación.

## Manual de administrador
- Entra con admin@viajanda.local y abre Admin.
- Revisa documentos; autoriza, rechaza o cierra campañas; verifica estudiantes; consulta transacciones.

## Publicar en un servidor
Apunta el dominio a `public/`, usa HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, ejecuta `php artisan config:cache`
y programa `php artisan schedule:run` cada minuto.

## Pendiente
Registro de incidencias, comisiones, permisos granulares,
verificación de correo, historias y simulador de la app anterior.

## Tandas
Un estudiante la crea y comparte el enlace. Cada quien acepta las reglas al unirse. Al completarse el grupo se genera el calendario.
Las cuotas se pagan con CoDi y no hay intereses ni reparto de ganancias.

## Avisos push
`php artisan push:keys` crea las llaves una vez. Cada persona los activa en Mi panel. En Windows, PHP necesita `OPENSSL_CONF`
(ya lo define `iniciar.cmd`). Los recordatorios los envía `php artisan schedule:work`.

## Reportes
Admin > Reportes: transacciones, campañas y tandas, con código, revisión, folio, firmas y huella SHA-256.
El formato sigue prácticas de control documental ISO 9001; no certifica nada.
