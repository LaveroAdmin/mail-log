# Mail Log for LaveroAdmin

Log and preview outgoing Laravel emails with automatic sensitive token redaction.

## Requirements

- PHP >= 8.1
- `laveroadmin/laveroadmin`: `^1.0`

## Installation

```bash
composer require laveroadmin/mail-log
php artisan migrate
php artisan admin:import mail-log
```

## Features

- Automatically captures `Illuminate\Mail\Events\MessageSent` events
- Stores recipient, subject, status, and HTML preview in the `mail_logs` table
- Redacts sensitive tokens and password-reset secrets before storing previews
- Full English and Russian localization

## Publishing

Publish extension resources safely for customization:

```bash
php artisan admin:publish mail-log
php artisan vendor:publish --tag=lavero-admin-mail-log-lang
php artisan vendor:publish --tag=lavero-admin-mail-log-migrations
```

## License

The MIT License (MIT). See [LICENSE](LICENSE).
