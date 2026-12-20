<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('campaign_links')) {
            Schema::create('campaign_links', function (Blueprint $table) {
                $table->id();
                $table->string('ref_code', 100)->unique();
                $table->string('label', 255)->nullable();
                $table->string('contact_name', 255)->nullable();
                $table->string('contact_phone', 50)->nullable();
                $table->string('contact_email', 255)->nullable();
                $table->string('source', 100)->default('sms');
                $table->string('campaign', 100)->default('6months_free');
                $table->unsignedSmallInteger('trial_months')->default(6);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('campaign_clicks')) {
            Schema::create('campaign_clicks', function (Blueprint $table) {
                $table->id();
                $table->string('ref_code', 100)->nullable()->index();
                $table->string('source', 100)->nullable()->index();
                $table->string('campaign', 100)->nullable()->index();
                $table->text('user_agent')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('landing_url', 500)->nullable();
                $table->string('referer', 500)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
                $table->timestamp('updated_at')->nullable();
            });
        }

        if (Schema::hasTable('academies')) {
            Schema::table('academies', function (Blueprint $table) {
                if (!Schema::hasColumn('academies', 'referral_code')) {
                    $table->string('referral_code', 100)->nullable()->index()->after('account_manager');
                }
                if (!Schema::hasColumn('academies', 'signup_source')) {
                    $table->string('signup_source', 100)->nullable()->after('referral_code');
                }
                if (!Schema::hasColumn('academies', 'signup_campaign')) {
                    $table->string('signup_campaign', 100)->nullable()->after('signup_source');
                }
                if (!Schema::hasColumn('academies', 'trial_months')) {
                    $table->unsignedSmallInteger('trial_months')->nullable()->after('signup_campaign');
                }
                if (!Schema::hasColumn('academies', 'trial_ends_at')) {
                    $table->date('trial_ends_at')->nullable()->after('trial_months');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('academies')) {
            Schema::table('academies', function (Blueprint $table) {
                $cols = [];
                foreach (['trial_ends_at', 'trial_months', 'signup_campaign', 'signup_source', 'referral_code'] as $col) {
                    if (Schema::hasColumn('academies', $col)) {
                        $cols[] = $col;
                    }
                }
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }

        Schema::dropIfExists('campaign_clicks');
        Schema::dropIfExists('campaign_links');
    }
};
