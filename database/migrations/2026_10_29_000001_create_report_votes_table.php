<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('reports')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('voter_identifier');
            $table->string('vote'); // 'setuju' or 'tidak'
            $table->text('comment')->nullable();
            $table->string('photo_path')->nullable();
            $table->decimal('lat', 10, 8);
            $table->decimal('lng', 11, 8);
            $table->timestamps();

            $table->unique(['report_id', 'voter_identifier']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_votes');
    }
};
