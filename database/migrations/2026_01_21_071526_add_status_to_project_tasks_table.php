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
        Schema::table('project_tasks', function (Blueprint $table) {
            $table->enum('status', [
                'planning',
                'running',
                'completed',
                'cancelled'
            ])->default('planning');

            $table->enum('phase', [
                'pra',
                'pelaksanaan',
                'pasca'
            ])->default('pra');
            $table->string('nama');
            $table->integer('updated_by')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('project_tasks', function (Blueprint $table) {
            //
        });
    }
};
