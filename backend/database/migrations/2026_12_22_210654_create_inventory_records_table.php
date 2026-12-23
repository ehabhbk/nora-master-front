<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('inventory_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('market_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('crop_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 14, 2);
            $table->decimal('reserved_quantity', 14, 2)->default(0);
            $table->string('unit')->default('kg');
            $table->string('storage_location')->nullable();
            $table->date('last_updated_date')->nullable();
            $table->enum('status', ['available','low','out_of_stock','damaged'])->default('available');
            $table->text('notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['crop_id','status']);
        });
    }
    public function down(): void { Schema::dropIfExists('inventory_records'); }
};
