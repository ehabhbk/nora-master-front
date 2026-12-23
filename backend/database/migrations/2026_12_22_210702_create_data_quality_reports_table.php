<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('data_quality_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('data_source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('entity_type'); // crops, prices, production...
            $table->unsignedInteger('total_records')->default(0);
            $table->unsignedInteger('complete_records')->default(0);
            $table->unsignedInteger('missing_values')->default(0);
            $table->unsignedInteger('duplicate_records')->default(0);
            $table->decimal('completeness_percent', 5, 2)->default(0);
            $table->json('issues')->nullable();
            $table->enum('status', ['good','warning','critical'])->default('good');
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('data_quality_reports'); }
};
