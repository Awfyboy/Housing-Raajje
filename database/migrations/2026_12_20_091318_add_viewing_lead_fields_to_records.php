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
        Schema::table('viewings', function (Blueprint $table) {
            $table->timestamp('completed_at')->nullable()->after('scheduled_at');
        });

        Schema::table('viewing_feedback', function (Blueprint $table) {
            $table->string('reason_category')->nullable()->after('interested')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('viewing_feedback', function (Blueprint $table) {
            $table->dropIndex(['reason_category']);
            $table->dropColumn('reason_category');
        });

        Schema::table('viewings', function (Blueprint $table) {
            $table->dropColumn('completed_at');
        });
    }
};
