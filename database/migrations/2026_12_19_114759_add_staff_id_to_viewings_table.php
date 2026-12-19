<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('viewings', function (Blueprint $table) {
            $table->foreignId('staff_id')
                ->nullable()
                ->after('scheduled_by')
                ->constrained('staff')
                ->nullOnDelete();

            $table->index(['staff_id', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::table('viewings', function (Blueprint $table) {
            $table->dropForeign(['staff_id']);
            $table->dropIndex(['staff_id', 'scheduled_at']);
            $table->dropColumn('staff_id');
        });
    }
};
