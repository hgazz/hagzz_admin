<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('campaign_leads')) {
            Schema::create('campaign_leads', function (Blueprint $table) {
                $table->id();
                $table->string('ref_code', 100)->nullable()->index();
                $table->string('name', 150);
                $table->string('phone', 40)->index();
                $table->string('source', 100)->default('sms')->index();
                $table->string('campaign', 100)->default('6months_free')->index();
                $table->unsignedSmallInteger('trial_months')->default(6);
                $table->string('status', 30)->default('new');
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_leads');
    }
};
