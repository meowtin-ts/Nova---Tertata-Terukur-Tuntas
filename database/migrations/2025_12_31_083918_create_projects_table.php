<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();

            $table->string('project_code')->unique();
            $table->string('project_name');

            $table->foreignId('client_id')
                  ->constrained()
                  ->cascadeOnDelete();

            $table->text('description')->nullable();

            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();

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

            $table->string('project_type')->nullable();

            $table->enum('priority', [
                'low',
                'medium',
                'high'
            ])->default('medium');

            $table->unsignedTinyInteger('progress')->default(0);

            $table->string('contract_number')->nullable();
            $table->decimal('contract_value', 15, 2)->nullable();

            $table->string('wbs_code')->nullable();

            $table->string('pic_internal')->nullable();
            $table->string('pic_client')->nullable();

            $table->enum('risk_level', [
                'low',
                'medium',
                'high'
            ])->default('low');

            $table->boolean('is_active')->default(true);

            $table->foreignId('created_by')->nullable();
            $table->foreignId('updated_by')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
