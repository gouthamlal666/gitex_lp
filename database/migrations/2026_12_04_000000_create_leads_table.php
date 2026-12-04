<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('whatsapp', 32);
            $table->string('email')->nullable();
            $table->string('company_website')->nullable();
            $table->string('meet_how')->nullable();
            $table->string('setting_up')->nullable();
            $table->string('start_when')->nullable();
            $table->string('visas', 16)->nullable();

            $table->string('utm_source')->nullable()->index();
            $table->string('utm_medium')->nullable();
            $table->string('utm_campaign')->nullable();
            $table->string('utm_content')->nullable();
            $table->text('page_url')->nullable();
            $table->text('referrer')->nullable();
            $table->string('device', 16)->nullable();
            $table->string('page_state', 16)->nullable();
            $table->string('form_location', 16)->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->string('status', 24)->default('new')->index();
            $table->text('notes')->nullable();
            $table->timestamp('contacted_at')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
