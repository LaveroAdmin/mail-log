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

    /**
     * Bootstrap the Mail Log extension services.
     *
     * @return void
     */
    public function boot(): void
    {
        $this->loadUnpublishedMigrations(__DIR__ . '/../database/migrations');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'lavero-admin-mail-log');

        $this->registerPublishing();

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

    /**
     * Register publishable resources for safe customization.
     *
     * @return void
     */
    protected function registerPublishing(): void
    {
        $langPath = function_exists('lang_path')
            ? lang_path('vendor/lavero-admin-mail-log')
            : resource_path('lang/vendor/lavero-admin-mail-log');

        $this->publishes([
            __DIR__ . '/../resources/lang' => $langPath,
        ], 'lavero-admin-mail-log-lang');

        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ], 'lavero-admin-mail-log-migrations');
    }

    /**
     * Register package migrations that have not been published to the application.
     *
     * @param string $directory Absolute path to the package migrations directory.
     *
     * @return void
     */
    protected function loadUnpublishedMigrations(string $directory): void
    {
        $this->callAfterResolving('migrator', static function ($migrator) use ($directory): void {
            foreach (glob($directory . '/*.php') ?: [] as $file) {
                if (!file_exists(database_path('migrations/' . basename($file)))) {
                    $migrator->path($file);
                }
            }
        });
    }
}
