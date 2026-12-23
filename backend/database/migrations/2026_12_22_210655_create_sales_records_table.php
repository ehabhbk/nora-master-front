<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('sales_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('market_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('farm_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('seller_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('buyer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('sale_type', ['wholesale','retail','direct'])->default('wholesale');
            $table->date('sale_date');
            $table->decimal('quantity', 14, 2);
            $table->string('unit')->default('kg');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 14, 2);
            $table->string('currency', 10)->default('SDG');
            $table->enum('status', ['pending','completed','cancelled'])->default('completed');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['crop_id','sale_date']);
            $table->index(['market_id','sale_date']);
        });
    }
    public function down(): void { Schema::dropIfExists('sales_records'); }
};
