<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('campaign_leads')) {
            Schema::table('campaign_leads', function (Blueprint $table) {
                if (!Schema::hasColumn('campaign_leads', 'academy_name')) {
                    $table->string('academy_name', 150)->nullable()->after('phone');
                }
                if (!Schema::hasColumn('campaign_leads', 'players_count')) {
                    $table->unsignedInteger('players_count')->nullable()->after('academy_name');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('campaign_leads')) {
            Schema::table('campaign_leads', function (Blueprint $table) {
                $cols = [];
                foreach (['players_count', 'academy_name'] as $col) {
                    if (Schema::hasColumn('campaign_leads', $col)) {
                        $cols[] = $col;
                    }
                }
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
