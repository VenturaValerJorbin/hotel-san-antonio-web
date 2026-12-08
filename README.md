# Hotel San Antonio · Laravel MVC

Aplicación migrada a **Laravel 12**, compatible con el PHP 8.2 de XAMPP. Conserva el diseño, las imágenes, las tablas y los datos del proyecto anterior.

## Abrir en este equipo

1. Mantener MySQL de XAMPP encendido. La aplicación usa el puerto configurado en `DB_PORT` dentro de `.env`. El servidor aislado de pruebas utiliza el puerto **3308**.
2. Ejecutar `iniciar.cmd` desde esta carpeta, o ejecutar:

   ```powershell
   C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8000
   ```

3. Abrir **http://127.0.0.1:8000**. El acceso del personal está en **http://127.0.0.1:8000/login**.

Las cuentas existentes se conservan: Laravel utiliza `usuario.correo`, `usuario.clave` y su relación con `rol`. No se reemplazaron contraseñas. Para crear otra cuenta, el siguiente comando solicita una contraseña en la consola sin mostrarla:

```powershell
C:\xampp\php\php.exe artisan hotel:usuario correo@ejemplo.com --nombre="Nombre del personal" --rol=administrador
```

También admite `--rol=recepcionista` y `--rol=superadministrador`. El comando conserva las cuentas existentes y limita la creación a una cuenta de superadministrador. Por defecto, recepción puede gestionar reservas, entradas, salidas, disponibilidad y mensajes. Sus permisos se ajustan desde el panel.

## Organización MVC

| Carpeta | Responsabilidad |
| --- | --- |
| `routes/web.php` | Direcciones públicas y del panel, permisos y límites de peticiones. |
| `app/Http/Controllers` | Recibir peticiones, coordinar servicios y entregar vistas o respuestas. |
| `app/Http/Requests` | Validar reservas, habitaciones y contacto antes de guardar. |
| `app/Models` | Modelos Eloquent con los nombres y relaciones de las tablas existentes. |
| `app/Services` | Reglas del hotel: disponibilidad, alimentación, descuentos, puntos y transacciones. |
| `app/Repositories` | Persistencia; Eloquent para las escrituras principales y consultas SQL preparadas para informes y vistas existentes. |
| `app/Dto` | Objetos usados para presentar los datos del hotel. |
| `resources/views` | Vistas Blade y layouts público y de recepción. Conservan los componentes visuales originales. |
| `public/assets` | CSS, JavaScript, fuentes e imágenes. |
| `database/migrations` | Creación de una base vacía o adopción de una base existente compatible. |

Ejemplo: `POST /reservas` → `ReservaRequest` → `OperacionController::reservar` → servicio `Reserva` → modelos/repositorios → comprobante. Si falla una operación, se revierten conjuntamente el huésped, la reserva y el pago. Las asignaciones utilizan bloqueos para evitar conflictos entre operaciones simultáneas.

Las vistas no abren conexiones ni consultan la base directamente. Los formularios usan protección CSRF y sesión de Laravel. El panel exige inicio de sesión y comprueba el rol y el estado activo del usuario en cada petición. Las consultas de puntos, el contacto y el inicio de sesión tienen límites de intentos.

## Funciones conservadas

- Catálogo, fotografías, servicios y búsqueda de habitaciones disponibles.
- Reservas por tipo, piso y fechas; planes de alimentación y cálculo del importe en el servidor.
- Pago completo o fraccionado, beneficios por puntos, consulta y comprobante de reserva.
- Recepción: reservas, filtros, check-in, check-out y tablero de disponibilidad.
- Gestión de habitaciones, contacto, mensajes, restaurante e información turística y legal.
- Redirecciones desde las antiguas direcciones `.php` a las rutas de Laravel.

**El pago local simulado sigue disponible por defecto.** Para la demostración también se puede usar Checkout Pro en modo de prueba. La aplicación no está publicada en Internet.

### Activar Mercado Pago de prueba

1. En Mercado Pago Developers, crea una integración de **Checkout Pro con Orders API** para Perú. Copia el **Access Token del entorno de prueba** al `.env` local como `MERCADO_PAGO_ACCESS_TOKEN` y activa `MERCADO_PAGO_PRUEBAS=true`.
2. Configura `APP_URL` con la dirección del sitio a la que regresará el navegador. Para una prueba con retorno y notificaciones desde Internet, usa una URL HTTPS que llegue a tu instalación de prueba.
3. Ejecuta `php artisan config:clear` y `php artisan migrate`. Abre Reservar, elige pago total o adelanto si el huésped tiene los puntos requeridos, y continúa a Mercado Pago con una tarjeta de prueba.
4. En el panel de Mercado Pago, si dispones de una URL HTTPS pública, configura el evento **Order** del entorno de prueba en `/pagos/mercado-pago/webhook` y coloca la firma secreta en `MERCADO_PAGO_WEBHOOK_SECRET`. El retorno del navegador también verifica la orden aunque no se haya configurado el webhook.
5. Para reconciliar pagos pendientes y liberar reservas de prueba abandonadas, ejecuta `php artisan schedule:work` en otra terminal o `php artisan hotel:conciliar-pagos` al probar manualmente. Las órdenes duran 30 minutos. La habitación se libera cuando vence el pago o se confirma un reembolso total antes del check-in. Las notificaciones autorizadas y la pantalla de estado consultan el resultado directamente. El trabajo programado vuelve a revisar los pagos aprobados una vez al día para detectar reembolsos. Los reembolsos parciales descuentan solo el importe devuelto del total pagado.

### Mostrar el autocompletado de DNI en la reserva web

Con `APP_ENV=local`, abre **Reservar** y escribe `00000001` para completar el nombre ficticio «Ana Pérez Demo». La demostración funciona sin credenciales ni peticiones a VerificaPE.

### Activar la consulta de DNI en recepción

1. Registra y verifica tu cuenta en VerificaPE. Copia la clave de la API en `VERIFICAPE_API_KEY` dentro de tu `.env` local y ejecuta `php artisan config:clear`.
2. En el panel, abre **Reservas → Check-in → Datos del huésped → Consultar DNI**. La reserva debe estar confirmada, con fechas vigentes y un DNI registrado.
3. Contrasta el nombre devuelto con el documento presentado por el huésped. La consulta muestra el nombre y el registro del check-in sigue siendo manual.

## Base existente y respaldo

La migración `2026_10_14_000001_adopt_hotel_schema` reconoce las 23 tablas originales, comprueba sus columnas y vistas y registra la adopción sin reemplazar registros. Durante esta migración se compararon hashes del contenido de todas las tablas; el informe quedó en `storage/qa/conservacion-datos.json`.

Se conservan estas copias locales:

- `storage/backups/hotel-antes-laravel.zip`: proyecto antes de la migración.
- `storage/backups/original`: fuentes y recursos de la versión anterior.
- `storage/backups/hotel-datos-antes-laravel.sql`: respaldo SQL de la base del hotel.
- `storage/backups/mysql-data-before-repair`: archivos completos de MySQL antes de reparar `mysql.global_priv`.

MySQL no arrancaba por un índice dañado en esa tabla interna. La reparación se probó sobre una copia, recuperó cuatro cuentas con permisos JSON válidos y se aplicó solo a sus archivos `.MAI` y `.MAD`. No se sustituyeron las tablas del hotel ni las cuentas por valores de fábrica.

El instalador histórico `sql/daw2_hotel_san_antonio.sql` contiene `DROP DATABASE` y se reserva para una base desechable. Para adoptar una instalación existente, realiza primero un respaldo y usa `php artisan migrate`. Si necesitas verificar que la adopción conserve las filas de la base original, coloca el respaldo en `storage/backups/hotel-datos-antes-laravel.sql` y ejecuta `php tools/adopt-database.php`. La herramienta solo registra la migración de adopción y deja las actualizaciones del sistema para `php artisan migrate`. La reversión automática de la migración está bloqueada para no eliminar datos anteriores a Laravel. Tampoco debe usarse `migrate:fresh` en la base real.

## Instalación en otro equipo

Requiere PHP 8.2 o superior compatible con Laravel 12, Composer y MySQL/MariaDB. Las extensiones de PHP incluyen `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `dom`, `xml` y `curl`.

```text
composer install
```

Copiar `.env.example` a `.env`, ajustar la conexión a una base creada previamente y ejecutar:

```text
php artisan key:generate
php artisan migrate
```

Si es una base completamente vacía y se desean los catálogos y datos de demostración:

```text
php artisan db:seed
php artisan hotel:usuario correo@ejemplo.com --nombre="Administrador" --rol=administrador
php artisan serve
```

El seeder se niega a ejecutarse si las tablas ya contienen registros. No crea usuarios con contraseñas públicas. No es necesario instalar Node ni compilar recursos para ejecutar este proyecto: Bootstrap, CSS y JavaScript se sirven desde `public/assets`.

En Apache, el `DocumentRoot` recomendado es la carpeta `public`. El acceso por la raíz del proyecto incluye reglas `.htaccess` para dirigir las peticiones y bloquear carpetas privadas. No publicar respaldos, `.env` ni herramientas de mantenimiento.

## Pruebas

Las pruebas usan exclusivamente `hotel_san_antonio_testing` en el servidor aislado del puerto **3308**; nunca la base real. Incluyen navegación pública, permisos, login/logout, reserva y comprobante, entrada/salida, puntos, disponibilidad sin solapamientos, rollback, validaciones, habitaciones, contacto, CSRF y límites de intentos.

Para preparar esa instancia local con las herramientas de XAMPP, si todavía no existe:

```powershell
C:\xampp\mysql\bin\mysql_install_db.exe --datadir="$PWD/storage/testing-mysql" --port=3308
```

Iniciarla en otra consola y después preparar y ejecutar las pruebas:

```powershell
C:\xampp\mysql\bin\mysqld.exe --defaults-file="$PWD/storage/testing-mysql/my.ini" --bind-address=127.0.0.1 --console
```

```powershell
C:\xampp\php\php.exe tools/prepare-test-db.php
C:\xampp\php\php.exe vendor/phpunit/phpunit/phpunit --testdox
```

Para detener únicamente el servidor de pruebas:

```powershell
C:\xampp\mysql\bin\mysqladmin.exe --host=127.0.0.1 --port=3308 -u root shutdown
```

El código de la aplicación y la configuración pública se pueden compartir; `.env`, respaldos, registros y bases de prueba se excluyen mediante `.gitignore`.

## Vistas y componentes Blade

Las páginas conservan `layouts.publico` y `layouts.panel`. Las condiciones y bucles usan `@if` y `@foreach`; los textos dinámicos se imprimen con `{{ }}`, que escapa HTML.

Los bloques reutilizables están en `resources/views/components`:

- `hero`: título, descripción, navegación y fondo de las cabeceras.
- `foto` y `carrusel`: fotografías, marcadores y controles de navegación.
- `tarjeta-habitacion`: tarjeta compartida por inicio y catálogo.
- `logo`: logotipo público y variante clara del panel/pie.
- `error-campo`: mensajes de validación, incluyendo los contenedores que necesita JavaScript.
- `estado-pago` y `acciones-reserva`: presentación compartida entre tabla y tarjetas móviles de reservas.

Ejemplo en `resources/views/publico/restaurante.blade.php`:

```blade
<x-hero
    titulo="Carta del restaurante"
    descripcion="Sabores amazónicos del corazón de Bagua."
    :migas="[['Inicio', ''], ['Restaurante', null]]"
    clase="sa-hero-foto-restaurante" />
```

El componente recibe datos de presentación; no consulta MySQL. Los cálculos de puntos se preparan en el controlador. Los menús comunes se preparan mediante los compositores de vistas de `AppServiceProvider`. En el carrusel se conserva un `@php` breve únicamente para generar su identificador visual.

La conversión tiene respaldo en `storage/backups/blade-antes-20261029-181928.zip` y `storage/backups/AppServiceProvider-antes-blade.php`.


## Usuarios, permisos y seguridad (Unidad II)

**Usuarios** permite buscar, crear, editar y desactivar cuentas del personal según la jerarquía. El superadministrador gestiona cuentas de administrador y de recepción. El administrador con permiso de gestión administra cuentas de recepción. Cada integrante puede actualizar su nombre y su foto desde **Mi perfil**. Los cambios de contraseña desde Usuarios se aplican al completar el campo correspondiente y la clave se guarda como hash.

**Permisos** permite al superadministrador ajustar el acceso de administradores y de recepción. Un administrador con permiso de gestión puede ajustar los permisos operativos de recepción. La cuenta de superadministrador se crea por consola y conserva acceso a todas las operaciones del catálogo. Las rutas y la API comprueban en el servidor tanto el permiso como el alcance del rol. Las tablas `permiso` y `permiso_rol` representan el catálogo y su relación con cada rol. Los valores iniciales están en `config/permisos.php` y `PermisoSeeder`. No ejecutar nuevamente ese seeder para actualizar una instalación: restaura permisos predeterminados que el administrador podría haber retirado.

La migración `2026_10_30_000002_add_permissions_and_session_version` añade esas tablas y `usuario.auth_version`, sin reemplazar huéspedes, reservas, pagos ni contraseñas. Cambiar contraseña, rol o estado incrementa la versión y expira las sesiones anteriores en su siguiente petición. Al desplegar esta actualización, las sesiones anteriores a la versión deberán iniciar sesión otra vez.

Las respuestas incluyen CSP, `nosniff`, protección contra iframes y políticas de referente. CSP solo permite scripts locales; el mapa permite específicamente el iframe de Google Maps. Se conservan estilos inline por compatibilidad con el diseño y Bootstrap. Las secciones privadas y las consultas de comprobantes/puntos no se almacenan en caché. Los datos de beneficios y puntos se insertan con DOM/textContent, sin interpretarlos como HTML. El botón de impresión utiliza un listener externo.

Antes de publicar con HTTPS: configurar `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://tu-dominio`, `SESSION_SECURE_COOKIE=true`, credenciales propias de base de datos y un servidor cuyo directorio público sea `public`. `HttpOnly=true` y `SameSite=lax` permanecen activos. HSTS solo se envía en producción sobre HTTPS. Si hay proxy inverso, configurar únicamente los proxies de confianza del despliegue. No activar cookies Secure en el HTTP local de XAMPP. Esta preparación no instala un certificado ni publica la aplicación.

Los servicios reciben sus repositorios por constructor; Laravel entrega la misma conexión a las transacciones y consultas. `DescuentoReserva` contiene la regla de descuentos aislada y `LimiteIntento` recibe la IP como dato, sin depender del request global. Los layouts ofrecen `@stack('styles')` y `@stack('scripts')`; las páginas pueden usar `@push` con archivos externos cuando necesiten recursos específicos.

Pruebas de altas/edición/desactivación de personal, validación de datos y contraseñas, jerarquía de roles, CSRF, permisos por ruta, revocación de sesiones, escape de nombres, cabeceras en errores y redirecciones, descuentos y servicios con repositorios simulados sin MySQL. `tools/check-fresh-install.php` verifica migraciones y datos iniciales en una base temporal del servidor 3308 y elimina únicamente esa base creada por la propia ejecución.

Referencias técnicas: [Gates y autorización de Laravel 12](https://laravel.com/docs/12.x/authorization), [sesiones de Laravel](https://laravel.com/docs/12.x/session), [CSP de OWASP](https://cheatsheetseries.owasp.org/cheatsheets/Content_Security_Policy_Cheat_Sheet.html).


## Duración de las sesiones del personal

La sesión usa una cookie sin fecha persistente (`SESSION_EXPIRE_ON_CLOSE=true`) y caduca tras 15 minutos sin peticiones al servidor (`SESSION_LIFETIME=15`). Cerrar una pestaña no cierra la sesión; los navegadores que restauran sesiones también pueden recuperar esta cookie. El botón **Cerrar sesión** invalida la sesión en el servidor. Después de actualizar esta configuración, cerrar sesión y volver a ingresar reemplaza las cookies anteriores. No se usa un evento JavaScript de cierre como control de seguridad.
