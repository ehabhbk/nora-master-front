<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('crop_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('market_id')->nullable()->constrained()->nullOnDelete();
            $table->string('target_role')->nullable(); // farmer, authority, trader...
            $table->string('type'); // crop, market, alert, data_quality
            $table->string('title');
            $table->text('message');
            $table->json('evidence')->nullable();
            $table->enum('priority', ['low','medium','high'])->default('medium');
            $table->enum('status', ['new','seen','acted','dismissed'])->default('new');
            $table->timestamp('valid_until')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['target_role','status']);
        });
    }
    public function down(): void { Schema::dropIfExists('recommendations'); }
};
