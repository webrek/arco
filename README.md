# Arco

[![Latest Version on Packagist](https://img.shields.io/packagist/v/webrek/arco.svg?style=flat-square)](https://packagist.org/packages/webrek/arco)
[![Total Downloads](https://img.shields.io/packagist/dt/webrek/arco.svg?style=flat-square)](https://packagist.org/packages/webrek/arco)
[![Tests](https://img.shields.io/github/actions/workflow/status/webrek/arco/tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/webrek/arco/actions/workflows/tests.yml)
[![PHP Version](https://img.shields.io/packagist/php-v/webrek/arco.svg?style=flat-square)](https://php.net)
[![License](https://img.shields.io/packagist/l/webrek/arco.svg?style=flat-square)](LICENSE)

Track **ARCO data-subject requests** with their legal deadline, and keep an
**append-only consent ledger** — the two things Mexico's LFPDPPP asks you to be
able to show: that you answered rights requests on time, and that you can prove
when and for what someone consented.

A **framework-agnostic core** (depends only on PHP and
[nesbot/carbon](https://github.com/briannesbitt/Carbon)) with an **optional
Laravel bridge** — Eloquent storage, facades, migrations and a command — wired
up automatically when you're on Laravel.

```php
use Webrek\Arco\Laravel\Facades\{Arco, Consent};
use Webrek\Arco\ArcoRight;

$request = Arco::receive(ArcoRight::Acceso, $user);   // logged with its 20-business-day deadline
Arco::complete($request, 'Información entregada.');

Consent::grant($user, 'marketing', ['privacy_version' => 'v3', 'ip' => request()->ip()]);
Consent::granted($user, 'marketing');   // true
```

> This package gives you the **records and deadlines** compliance asks for. It
> does not, by itself, make an organization compliant — that needs a privacy
> notice, internal procedures and someone accountable.

## Install

```bash
composer require webrek/arco
```

### On Laravel

The service provider is auto-discovered. Publish and run the migrations:

```bash
php artisan vendor:publish --tag=arco-migrations
php artisan migrate
php artisan vendor:publish --tag=arco-config   # optional: deadline, holidays, tables
```

### Anywhere else

There is no framework requirement. Construct the services with your own storage
by implementing two interfaces — `Webrek\Arco\Contracts\ArcoRequestRepository`
and `Webrek\Arco\Contracts\ConsentRepository`:

```php
use Webrek\Arco\{ArcoService, ConsentService, ArcoRight, Subject};

$arco = new ArcoService($yourRequestRepository, responseBusinessDays: 20);
$request = $arco->receive(ArcoRight::Acceso, Subject::email('titular@example.com'));

$consent = new ConsentService($yourConsentRepository);
$consent->grant(Subject::email('titular@example.com'), 'marketing');
```

A subject is a `Subject` value object — `Subject::model($type, $id)`,
`Subject::email($email)` or `Subject::anonymous()` — so nothing in the core
knows about your ORM.

## ARCO requests

The four rights are an enum: `ArcoRight::Acceso`, `Rectificacion`,
`Cancelacion`, `Oposicion`. Each request gets a `dueAt` — **20 business days**
from receipt (LFPDPPP art. 32), skipping weekends and the holidays you
configure.

```php
$request->markInProgress();          // (entity) or Arco::markInProgress($request) (persisting)
Arco::complete($request, 'Hecho.');  // or Arco::reject($request, 'No localizado.')

$request->isOverdue($now);
Arco::pending();   // open requests, soonest deadline first
Arco::overdue();   // the late ones
```

```bash
php artisan arco:pending            # the open queue
php artisan arco:pending --overdue  # only the late ones
```

`ArcoRequestReceived` and `ArcoRequestResolved` events fire on each step.

### Holidays

The deadline skips weekends automatically. Mexico's statutory rest days shift
year to year, so list the concrete dates you observe in config:

```php
'response_business_days' => 20,
'holidays' => ['2026-01-01', '2026-02-02', '2026-03-16', '2026-05-01'],
```

## Consent ledger

Consent is recorded as an **append-only** series of events — a grant and a later
revocation are two rows, never an update — so the full history stays as
evidence. The latest event for a `(subject, purpose)` is the current state.

```php
Consent::grant($user, 'marketing', [
    'privacy_version' => 'v3',
    'source' => 'signup-form',
    'ip' => request()->ip(),
    'user_agent' => request()->userAgent(),
]);

Consent::granted($user, 'marketing');   // true
Consent::revoke($user, 'marketing');
Consent::history($user, 'marketing');   // every event, newest first
```

## The `HasDataRights` trait (Laravel)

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
$user->arcoRequests;     // their ARCO requests
$user->consentRecords;   // their consent events
```

## Testing

```bash
composer test
```

The core suite (`tests/Unit`) runs with no framework, against in-memory
repositories; the Laravel suite (`tests/Feature`) exercises the Eloquent bridge.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Run `make check` before opening a PR.

## Security

Please report vulnerabilities through the
[security advisory form](https://github.com/webrek/arco/security/advisories/new),
not as public issues. See [SECURITY.md](SECURITY.md).

## License

The MIT License (MIT). See [LICENSE](LICENSE).
