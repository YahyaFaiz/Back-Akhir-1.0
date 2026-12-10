<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            if (! Schema::hasColumn('reports', 'area_group')) {
                $table->string('area_group', 100)
                    ->nullable()
                    ->after('judul');
            }

            if (! Schema::hasColumn('reports', 'gedung_id')) {
                $table->foreignId('gedung_id')
                    ->nullable()
                    ->after('status_geofence')
                    ->constrained('gedungs')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('reports', 'lantai')) {
                $table->string('lantai', 50)
                    ->nullable()
                    ->after('lokasi_fisik');
            }

            if (! Schema::hasColumn('reports', 'ruangan')) {
                $table->string('ruangan', 100)
                    ->nullable()
                    ->after('lantai');
            }

            if (! Schema::hasColumn('reports', 'ruangan_norm')) {
                $table->string('ruangan_norm', 100)
                    ->nullable()
                    ->after('ruangan')
                    ->index('reports_ruangan_norm_index');
            }
        });

        Schema::table('report_votes', function (Blueprint $table) {
            if (! Schema::hasColumn('report_votes', 'source')) {
                $table->string('source', 40)
                    ->nullable()
                    ->default('public_voting')
                    ->after('vote');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('report_votes', 'source')) {
            Schema::table('report_votes', function (Blueprint $table) {
                $table->dropColumn('source');
            });
        }

        Schema::table('reports', function (Blueprint $table) {
            if (Schema::hasColumn('reports', 'ruangan_norm')) {
                $table->dropIndex('reports_ruangan_norm_index');
            }

            if (Schema::hasColumn('reports', 'gedung_id')) {
                $table->dropConstrainedForeignId('gedung_id');
            }

            $dropColumns = [];
            foreach (['ruangan_norm', 'ruangan', 'lantai', 'area_group'] as $col) {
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
