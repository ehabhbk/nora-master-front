<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('weather_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('region_id')->constrained()->cascadeOnDelete();
            $table->date('record_date');
            $table->decimal('temperature_avg', 5, 2)->nullable();
            $table->decimal('temperature_min', 5, 2)->nullable();
            $table->decimal('temperature_max', 5, 2)->nullable();
            $table->decimal('rainfall_mm', 8, 2)->nullable();
            $table->decimal('humidity_percent', 5, 2)->nullable();
            $table->string('condition')->nullable();
            $table->string('source')->nullable();
            $table->foreignId('data_source_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['region_id','record_date']);
        });
    }
    public function down(): void { Schema::dropIfExists('weather_records'); }
};
