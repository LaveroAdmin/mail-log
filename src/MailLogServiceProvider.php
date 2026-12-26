<?php

namespace LaveroAdmin\Admin\MailLog;

use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class MailLogServiceProvider extends ServiceProvider
{
    /**
     * Request-scoped cache for mail_logs table existence.
     *
     * @var array<string, bool>
     */
    protected static array $tableExistsCache = [];

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'lavero-admin-mail-log');
        MailLog::boot();

        Event::listen(MessageSent::class, function (MessageSent $event) {
            try {
                $model = new MailLogModel();
                $conn = (string) ($model->getConnectionName() ?: config('database.default'));
                if (!isset(static::$tableExistsCache[$conn])) {
                    static::$tableExistsCache[$conn] = Schema::connection($conn)->hasTable('mail_logs');
                }
                if (!static::$tableExistsCache[$conn]) {
                    return;
                }

                $msg = $event->message;
                $to = implode(', ', array_map(fn ($a) => $a->getAddress(), $msg->getTo()));
                $from = implode(', ', array_map(fn ($a) => $a->getAddress(), $msg->getFrom()));
                $body = (string) ($msg->getHtmlBody() ?: $msg->getTextBody() ?: '');

                if (class_exists(\LaveroAdmin\Admin\Support\SensitiveDataRedactor::class)) {
                    $body = \LaveroAdmin\Admin\Support\SensitiveDataRedactor::redactString($body);
                } else {
                    $body = preg_replace('/([?&](?:token|password|secret|code|signature)=)[^&\s"\'<>]+/i', '$1[REDACTED]', $body) ?? $body;
                    $body = preg_replace('#(/reset-password/)[A-Za-z0-9_-]{16,}#i', '$1[REDACTED]', $body) ?? $body;
                }

                MailLogModel::create([
                    'to'      => mb_substr($to, 0, 255),
                    'from'    => mb_substr($from, 0, 255),
                    'subject' => mb_substr((string) $msg->getSubject(), 0, 255),
                    'body'    => $body,
                    'status'  => 'sent',
                ]);
            } catch (\Throwable) {
            }
        });
    }
}
