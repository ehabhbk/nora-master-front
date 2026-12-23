<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('demand_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('market_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('demand_quantity', 14, 2);
            $table->decimal('supplied_quantity', 14, 2)->nullable();
            $table->string('unit')->default('kg');
            $table->enum('demand_level', ['low','medium','high','critical'])->default('medium');
            $table->string('source_type')->nullable(); // sales, survey, market
            $table->foreignId('data_source_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['crop_id','period_start']);
            $table->index(['region_id','demand_level']);
        });
    }
    public function down(): void { Schema::dropIfExists('demand_records'); }
};
