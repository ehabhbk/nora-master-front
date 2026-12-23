<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('consumer_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumer_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('crop_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('preference_score')->default(3); // 1-5
            $table->decimal('preferred_quantity', 12, 2)->nullable();
            $table->string('unit')->default('kg');
            $table->string('preferred_price_range')->nullable();
            $table->string('purchase_frequency')->nullable(); // daily, weekly, monthly
            $table->string('seasonality')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->unique(['consumer_profile_id','crop_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('consumer_preferences'); }
};
