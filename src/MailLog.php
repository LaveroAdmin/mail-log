<?php

namespace LaveroAdmin\Admin\MailLog;

use Illuminate\Routing\Router;
use LaveroAdmin\Admin\Admin;
use LaveroAdmin\Admin\Extension;

class MailLog extends Extension
{
    public static function boot(): void
    {
        parent::routes(function (Router $router) {
            $router->resource('mail-logs', 'LaveroAdmin\Admin\MailLog\MailLogController');
        });
        Admin::extend('mail-log', __CLASS__);
    }

    public static function import(): void
    {
        parent::createMenu('Mail Log', 'mail-logs', 'icon-envelope');
        parent::createPermission('Mail Log', 'ext.mail-log', 'mail-logs*');
    }
}
