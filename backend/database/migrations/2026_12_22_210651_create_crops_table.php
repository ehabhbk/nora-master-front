<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crop_category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('name_en')->nullable();
            $table->string('variety')->nullable();
            $table->string('unit')->default('kg'); // kg, ton, sack
            $table->unsignedSmallInteger('shelf_life_days')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['crop_category_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crops');
    }
};
