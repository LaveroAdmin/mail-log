<?php

namespace LaveroAdmin\Admin\MailLog;

use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class MailLogServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'lavero-admin-mail-log');
        MailLog::boot();

        Event::listen(MessageSent::class, function (MessageSent $event) {
            try {
                $model = new MailLogModel();
                $conn = $model->getConnectionName();
                if (!Schema::connection($conn)->hasTable('mail_logs')) {
                    return;
                }

                $msg = $event->message;
                $to = implode(', ', array_map(fn ($a) => $a->getAddress(), $msg->getTo()));
                $from = implode(', ', array_map(fn ($a) => $a->getAddress(), $msg->getFrom()));
                $body = (string) ($msg->getHtmlBody() ?: $msg->getTextBody() ?: '');

                // Redact reset/auth tokens in URLs
                $body = preg_replace('/([?&](?:token|password|secret|code)=)[^&\s"\'<>]+/i', '$1[REDACTED]', $body) ?? $body;

                MailLogModel::create([
                    'to'      => substr($to, 0, 255),
                    'from'    => substr($from, 0, 255),
                    'subject' => substr((string) $msg->getSubject(), 0, 255),
                    'body'    => $body,
                    'status'  => 'sent',
                ]);
            } catch (\Throwable) {
            }
        });
    }
}
