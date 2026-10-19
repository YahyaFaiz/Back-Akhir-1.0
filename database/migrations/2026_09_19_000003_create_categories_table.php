<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('icon', 50)->default('💡');
            $table->string('nama', 255);
            $table->string('group', 255);
            $table->string('hint', 255)->nullable();
            $table->json('subkategori')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('group');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
