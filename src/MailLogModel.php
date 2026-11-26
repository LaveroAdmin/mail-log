<?php

namespace LaveroAdmin\Admin\MailLog;

use Illuminate\Database\Eloquent\Model;

class MailLogModel extends Model
{
    protected $table = 'mail_logs';
    protected $fillable = ['to', 'from', 'subject', 'body', 'status'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setConnection(config('admin.database.connection') ?: config('database.default'));
    }
}
