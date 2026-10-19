<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('admin_prodi')->after('name');
            $table->foreignId('faculty_id')->nullable()->after('role')->constrained()->nullOnDelete();
            $table->foreignId('study_program_id')->nullable()->after('faculty_id')->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('study_program_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['study_program_id']);
            $table->dropForeign(['faculty_id']);
            $table->dropColumn(['role', 'faculty_id', 'study_program_id', 'is_active']);
        });
    }
};
