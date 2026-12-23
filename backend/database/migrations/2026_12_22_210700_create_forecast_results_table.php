<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('forecast_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forecast_id')->constrained()->cascadeOnDelete();
            $table->date('target_date');
            $table->decimal('predicted_demand', 14, 2)->nullable();
            $table->decimal('predicted_price', 12, 2)->nullable();
            $table->decimal('lower_bound', 14, 2)->nullable();
            $table->decimal('upper_bound', 14, 2)->nullable();
            $table->decimal('confidence_percent', 5, 2)->nullable();
            $table->decimal('actual_demand', 14, 2)->nullable();
            $table->string('unit')->default('kg');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['forecast_id','target_date']);
        });
    }
    public function down(): void { Schema::dropIfExists('forecast_results'); }
};
