<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('user_settings', 'enable_translate')) {
            Schema::table('user_settings', function (Blueprint $table) {
                $table->dropColumn('enable_translate');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('user_settings', 'enable_translate')) {
            Schema::table('user_settings', function (Blueprint $table) {
                $table->boolean('enable_translate')->default(false);
            });
        }
    }
};
