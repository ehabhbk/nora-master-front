<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('production_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->foreignId('crop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('season_id')->nullable()->constrained('agricultural_seasons')->nullOnDelete();
            $table->date('planting_date')->nullable();
            $table->date('harvest_date')->nullable();
            $table->decimal('planted_area', 12, 2)->nullable();
            $table->decimal('expected_quantity', 14, 2)->nullable();
            $table->decimal('actual_quantity', 14, 2)->nullable();
            $table->string('unit')->default('kg');
            $table->decimal('estimated_cost', 14, 2)->nullable();
            $table->enum('quality_grade', ['A','B','C','D'])->nullable();
            $table->enum('status', ['planned','planted','growing','harvested','cancelled'])->default('planned');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('data_source_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['crop_id','season_id','status']);
            $table->index(['farm_id','harvest_date']);
        });
    }
    public function down(): void { Schema::dropIfExists('production_records'); }
};
