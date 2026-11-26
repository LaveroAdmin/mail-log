<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = config('admin.database.connection') ?: config('database.default');
        if (!Schema::connection($connection)->hasTable('mail_logs')) {
            Schema::connection($connection)->create('mail_logs', function (Blueprint $table) {
                $table->id();
                $table->string('to', 255)->index();
                $table->string('from', 255)->nullable();
                $table->string('subject', 255)->nullable()->index();
                $table->longText('body')->nullable();
                $table->string('status', 20)->default('sent')->index();
                $table->timestamps();
                $table->index('created_at');
            });
        }
    }

    public function down(): void
    {
        $connection = config('admin.database.connection') ?: config('database.default');
        Schema::connection($connection)->dropIfExists('mail_logs');
    }
};
