<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            if (! Schema::hasColumn('reports', 'severity_level')) {
                $table->string('severity_level', 20)
                    ->nullable()
                    ->default('ringan')
                    ->after('detail_kategori');
            }

            if (! Schema::hasColumn('reports', 'verified_severity_level')) {
                $table->string('verified_severity_level', 20)
                    ->nullable()
                    ->after('severity_level');
            }

            if (! Schema::hasColumn('reports', 'severity_verified_by')) {
                $table->foreignId('severity_verified_by')
                    ->nullable()
                    ->after('verified_severity_level')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('reports', 'severity_verified_at')) {
                $table->timestamp('severity_verified_at')
                    ->nullable()
                    ->after('severity_verified_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            if (Schema::hasColumn('reports', 'severity_verified_by')) {
                $table->dropConstrainedForeignId('severity_verified_by');
            }

            $dropColumns = [];
            foreach (['severity_verified_at', 'verified_severity_level', 'severity_level'] as $col) {
                if (Schema::hasColumn('reports', $col)) {
                    $dropColumns[] = $col;
                }
            }

            if (! empty($dropColumns)) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
