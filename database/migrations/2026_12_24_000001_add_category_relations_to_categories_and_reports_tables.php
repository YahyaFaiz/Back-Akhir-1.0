<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('categories') && Schema::hasTable('category_groups')) {
            Schema::table('categories', function (Blueprint $table) {
                if (! Schema::hasColumn('categories', 'category_group_id')) {
                    $table->foreignId('category_group_id')
                        ->nullable()
                        ->after('id')
                        ->constrained('category_groups')
                        ->nullOnDelete();
                }
            });

            // Backfill categories.category_group_id by matching categories.group to category_groups.name
            $groupMap = DB::table('category_groups')
                ->select('id', 'name')
                ->get()
                ->mapWithKeys(fn (object $row): array => [
                    mb_strtolower(trim((string) $row->name)) => (int) $row->id,
                ])
                ->all();

            $categories = DB::table('categories')
                ->whereNull('category_group_id')
                ->select('id', 'group')
                ->get();

            foreach ($categories as $category) {
                $groupKey = mb_strtolower(trim((string) ($category->group ?? '')));
                if ($groupKey !== '' && isset($groupMap[$groupKey])) {
                    DB::table('categories')
                        ->where('id', $category->id)
                        ->update(['category_group_id' => $groupMap[$groupKey]]);
                }
            }
        }

        if (Schema::hasTable('reports') && Schema::hasTable('categories')) {
            Schema::table('reports', function (Blueprint $table) {
                if (! Schema::hasColumn('reports', 'category_id')) {
                    $table->foreignId('category_id')
                        ->nullable()
                        ->after('area_group')
                        ->constrained('categories')
                        ->nullOnDelete();
                }
            });

            // Backfill reports.category_id by matching reports.kategori to categories.nama
            $categoryMap = DB::table('categories')
                ->select('id', 'nama')
                ->get()
                ->mapWithKeys(fn (object $row): array => [
                    mb_strtolower(trim((string) $row->nama)) => (int) $row->id,
                ])
                ->all();

            $reports = DB::table('reports')
                ->whereNull('category_id')
                ->select('id', 'kategori')
                ->get();

            foreach ($reports as $report) {
                $categoryKey = mb_strtolower(trim((string) ($report->kategori ?? '')));
                if ($categoryKey !== '' && isset($categoryMap[$categoryKey])) {
                    DB::table('reports')
                        ->where('id', $report->id)
                        ->update(['category_id' => $categoryMap[$categoryKey]]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('reports') && Schema::hasColumn('reports', 'category_id')) {
            Schema::table('reports', function (Blueprint $table) {
                $table->dropConstrainedForeignId('category_id');
            });
        }

        if (Schema::hasTable('categories') && Schema::hasColumn('categories', 'category_group_id')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->dropConstrainedForeignId('category_group_id');
            });
        }
    }
};
