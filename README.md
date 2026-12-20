# Arco

[![Última versión](https://img.shields.io/github/v/tag/webrek/arco?sort=semver&label=versión&style=flat-square)](https://github.com/webrek/arco/releases)
[![Tests](https://img.shields.io/github/actions/workflow/status/webrek/arco/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/webrek/arco/actions/workflows/tests.yml)
[![PHP](https://img.shields.io/badge/php-%5E8.2-777bb4?style=flat-square)](https://php.net)
[![Licencia](https://img.shields.io/github/license/webrek/arco?style=flat-square)](LICENSE)

Lleva el control de las **solicitudes de derechos ARCO** con su plazo legal y una
**bitácora de consentimiento** de solo-agregado — las dos cosas que la LFPDPPP de
México te pide poder demostrar: que respondiste las solicitudes a tiempo y que
puedes probar cuándo y para qué te dieron consentimiento.

Un **núcleo independiente de framework** (depende solo de PHP y de
[nesbot/carbon](https://github.com/briannesbitt/Carbon)) con un **puente
opcional para Laravel** — almacenamiento con Eloquent, *facades*, migraciones y
un comando — que se conecta solo cuando trabajas en Laravel.

```php
use Webrek\Arco\Laravel\Facades\{Arco, Consent};
use Webrek\Arco\ArcoRight;

$solicitud = Arco::receive(ArcoRight::Acceso, $user);   // registrada con su plazo de 20 días hábiles
Arco::complete($solicitud, 'Información entregada.');

Consent::grant($user, 'marketing', ['privacy_version' => 'v3', 'ip' => request()->ip()]);
Consent::granted($user, 'marketing');   // true
```

> Este paquete te da los **registros y los plazos** que el cumplimiento exige.
> No vuelve "conforme" a una organización por sí solo — eso requiere un aviso de
> privacidad, procedimientos internos y un responsable.

## Instalación

```bash
composer require webrek/arco
```

### En Laravel

El *service provider* se descubre automáticamente. Publica y corre las
migraciones:

```bash
php artisan vendor:publish --tag=arco-migrations
php artisan migrate
php artisan vendor:publish --tag=arco-config   # opcional: plazo, días festivos, tablas
```

### En cualquier otro lado

No hay dependencia de framework. Construye los servicios con tu propio
almacenamiento implementando dos interfaces —
`Webrek\Arco\Contracts\ArcoRequestRepository` y
`Webrek\Arco\Contracts\ConsentRepository`:

```php
use Webrek\Arco\{ArcoService, ConsentService, ArcoRight, Subject};

$arco = new ArcoService($tuRepositorioDeSolicitudes, responseBusinessDays: 20);
$solicitud = $arco->receive(ArcoRight::Acceso, Subject::email('titular@example.com'));

$consent = new ConsentService($tuRepositorioDeConsentimiento);
$consent->grant(Subject::email('titular@example.com'), 'marketing');
```

El titular es un *value object* `Subject` — `Subject::model($tipo, $id)`,
`Subject::email($correo)` o `Subject::anonymous()` — para que nada del núcleo
conozca tu ORM.

## Solicitudes ARCO

Los cuatro derechos son un *enum*: `ArcoRight::Acceso`, `Rectificacion`,
`Cancelacion`, `Oposicion`. Cada solicitud recibe un `dueAt` — **20 días
hábiles** desde su recepción (LFPDPPP art. 32), saltando fines de semana y los
días festivos que configures.

```php
$solicitud->markInProgress();           // (entidad) o Arco::markInProgress($solicitud) (persistiendo)
Arco::complete($solicitud, 'Hecho.');   // o Arco::reject($solicitud, 'No localizado.')

$solicitud->isOverdue($ahora);
Arco::pending();   // solicitudes abiertas, plazo más próximo primero
Arco::overdue();   // las que ya están vencidas
```

```bash
php artisan arco:pending            # la cola de solicitudes abiertas
php artisan arco:pending --overdue  # solo las vencidas
```

Los eventos `ArcoRequestReceived` y `ArcoRequestResolved` se disparan en cada
paso.

### Días festivos

El plazo salta los fines de semana automáticamente. Los días de descanso
obligatorio en México cambian de fecha cada año, así que lista las fechas
concretas que observes en la configuración:

```php
'response_business_days' => 20,
'holidays' => ['2026-01-01', '2026-02-02', '2026-03-16', '2026-05-01'],
```

## Bitácora de consentimiento

El consentimiento se registra como una serie de eventos de **solo-agregado** —
un otorgamiento y una revocación posterior son dos renglones, nunca una
actualización — para que el historial completo quede como evidencia. El último
evento de un par `(titular, finalidad)` es el estado actual.

```php
Consent::grant($user, 'marketing', [
    'privacy_version' => 'v3',
    'source' => 'formulario-registro',
    'ip' => request()->ip(),
    'user_agent' => request()->userAgent(),
]);

Consent::granted($user, 'marketing');   // true
Consent::revoke($user, 'marketing');
Consent::history($user, 'marketing');   // todos los eventos, del más reciente al más antiguo
```

Un titular puede ser cualquier modelo de Eloquent **o** un correo, así que
puedes registrar el consentimiento antes de que la persona tenga cuenta.

## El trait `HasDataRights` (Laravel)

```php
use Webrek\Arco\Laravel\Concerns\HasDataRights;

class User extends Authenticatable
{
    use HasDataRights;
}
```

```php
$user->grantConsent('marketing', ['privacy_version' => 'v3']);
$user->hasConsentedTo('marketing');
$user->arcoRequests;     // sus solicitudes ARCO
$user->consentRecords;   // sus eventos de consentimiento
```

## Actualizar una instalación existente

Antes de desplegar esta versión, pausa los procesos que escriben consentimientos,
respalda las tablas y publica **solo** la migración de actualización:

```bash
php artisan vendor:publish --tag=arco-upgrade-migrations
php artisan migrate
```

No vuelvas a publicar las migraciones de creación de tablas en una instalación
existente. Las instalaciones nuevas siguen usando `arco-migrations`, que ya
incluye la secuencia. Si personalizas nombres, conserva `arco.tables.consents` y
configura `arco.tables.consent_sequence` (por defecto `consent_record_sequence`)
en la misma conexión.

La secuencia se asigna dentro de la transacción que inserta el consentimiento.
`latest()` e `history()` mantienen primero el orden por `occurred_at` y
`created_at`; la secuencia resuelve los empates exactos. Insertar un evento
histórico no reemplaza uno con una fecha de ocurrencia posterior.

Los registros antiguos no contienen su orden real cuando ambos timestamps
empatan. La migración conserva UUID, contenido y fechas, y usa el UUID como
orden estable para esos empates. Revisa los sujetos con eventos contradictorios
empatados y registra un nuevo evento correcto si corresponde: una migración no
puede reconstruir información que nunca se guardó. El backfill trabaja por lotes.

La migración de actualización no elimina la secuencia al hacer rollback, para
conservar el orden registrado. Un rollback de código requiere mantener pausados
los escritores antiguos: estos no saben asignar la nueva columna obligatoria.
Planifica la reversión de aplicación y esquema conjuntamente; no borres la
secuencia como parte de una reversión automática.

## Pruebas

```bash
composer test
```

La suite del núcleo (`tests/Unit`) corre sin framework, contra repositorios en
memoria; la suite de Laravel (`tests/Feature`) ejercita el puente de Eloquent.

## Contribuir

Consulta [CONTRIBUTING.md](CONTRIBUTING.md). Corre `make check` antes de abrir un
*pull request*.

## Seguridad

Reporta vulnerabilidades a través del
[formulario de avisos de seguridad](https://github.com/webrek/arco/security/advisories/new),
no como *issues* públicos. Consulta [SECURITY.md](SECURITY.md).

## Licencia

Licencia MIT (MIT). Consulta [LICENSE](LICENSE).
