<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('survey_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained('consumer_surveys')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('survey_questions')->cascadeOnDelete();
            $table->foreignId('consumer_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('answer_text')->nullable();
            $table->decimal('answer_number', 12, 2)->nullable();
            $table->json('answer_json')->nullable();
            $table->timestamps();
            $table->index(['survey_id','question_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('survey_responses'); }
};
