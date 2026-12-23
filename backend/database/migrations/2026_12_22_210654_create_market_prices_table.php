<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('market_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('market_id')->constrained()->cascadeOnDelete();
            $table->foreignId('crop_id')->constrained()->cascadeOnDelete();
            $table->date('price_date');
            $table->decimal('wholesale_price', 12, 2)->nullable();
            $table->decimal('retail_price', 12, 2)->nullable();
            $table->decimal('min_price', 12, 2)->nullable();
            $table->decimal('max_price', 12, 2)->nullable();
            $table->string('currency', 10)->default('SDG');
            $table->string('unit')->default('kg');
            $table->enum('price_trend', ['up','down','stable'])->nullable();
            $table->decimal('change_percent', 8, 2)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('data_source_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['crop_id','price_date']);
            $table->index(['market_id','price_date']);
            $table->unique(['market_id','crop_id','price_date','unit'], 'market_crop_date_unit_unique');
        });
    }
    public function down(): void { Schema::dropIfExists('market_prices'); }
};
