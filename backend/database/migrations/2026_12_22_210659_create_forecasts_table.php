<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('forecasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('market_id')->nullable()->constrained()->nullOnDelete();
            $table->string('model_type'); // moving_average, exponential_smoothing, arima
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedSmallInteger('horizon_days')->default(30);
            $table->json('input_summary')->nullable();
            $table->json('parameters')->nullable();
            $table->enum('status', ['pending','completed','insufficient_data','failed'])->default('pending');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['crop_id','status']);
        });
    }
    public function down(): void { Schema::dropIfExists('forecasts'); }
};
