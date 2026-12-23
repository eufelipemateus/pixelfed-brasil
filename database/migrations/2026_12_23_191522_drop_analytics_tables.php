<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('analytics_page_view_statistics');
        Schema::dropIfExists('analytics_page_views');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
