<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('avatar')->nullable()->after('phone');
            $table->enum('status', ['active','inactive','suspended'])->default('active')->after('avatar');
            $table->foreignId('region_id')->nullable()->after('status')->constrained('regions')->nullOnDelete();
            $table->string('organization')->nullable()->after('region_id');
            $table->timestamp('last_login_at')->nullable()->after('organization');
            $table->softDeletes();
        });
    }
    public function down(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('region_id');
            $table->dropColumn(['phone','avatar','status','organization','last_login_at','deleted_at']);
        });
    }
};
