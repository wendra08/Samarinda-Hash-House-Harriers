<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        $now = now();

        $weekly = DB::table('categories')->where('slug', 'weekly-run')->first();
        if ($weekly) {
            DB::table('categories')->where('id', $weekly->id)->update([
                'name' => 'Weekly Run',
                'description' => 'Lari rutin mingguan SH3 (jarak fleksibel Short, Medium, atau Long sesuai stamina peserta)',
                'distance_km' => null,
                'sort_order' => 1,
                'is_active' => true,
                'updated_at' => $now,
            ]);
            $weeklyId = (int) $weekly->id;
        } else {
            $weeklyId = (int) DB::table('categories')->insertGetId([
                'name' => 'Weekly Run',
                'slug' => 'weekly-run',
                'description' => 'Lari rutin mingguan SH3 (jarak fleksibel Short, Medium, atau Long sesuai stamina peserta)',
                'distance_km' => null,
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $major = DB::table('categories')
            ->where('slug', 'major-events')
            ->orWhereRaw('LOWER(TRIM(name)) = ?', ['major events'])
            ->first();

        if ($major) {
            DB::table('categories')->where('id', $major->id)->update([
                'name' => 'Major Events',
                'slug' => 'major-events',
                'sort_order' => 2,
                'is_active' => true,
                'updated_at' => $now,
            ]);
            $majorId = (int) $major->id;
        } else {
            $majorId = (int) DB::table('categories')->insertGetId([
                'name' => 'Major Events',
                'slug' => 'major-events',
                'description' => 'Event utama / perayaan besar SH3',
                'distance_km' => null,
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Reassign all non-Major events to unified Weekly Run category
        if (Schema::hasTable('events') && Schema::hasColumn('events', 'category_id')) {
            DB::table('events')
                ->where('category_id', '!=', $majorId)
                ->update([
                    'category_id' => $weeklyId,
                    'updated_at' => $now,
                ]);
        }

        if (Schema::hasTable('activities') && Schema::hasColumn('activities', 'category_id')) {
            DB::table('activities')
                ->whereNotNull('category_id')
                ->where('category_id', '!=', $majorId)
                ->update([
                    'category_id' => $weeklyId,
                    'updated_at' => $now,
                ]);
        }

        // Deactivate legacy distance-split categories (Short Run, Long Run, Super Long, etc.)
        DB::table('categories')
            ->whereNotIn('id', [$weeklyId, $majorId])
            ->update([
                'is_active' => false,
                'updated_at' => $now,
            ]);

        try {
            Cache::forget('api:categories');
            Cache::forget('api:events:list');
            Cache::forget('api:events:upcoming');
        } catch (\Throwable) {
            // Ignore cache driver errors during fresh migration
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        DB::table('categories')
            ->whereIn('slug', ['long-run', 'short-run', 'super-long', 'medium-run'])
            ->update(['is_active' => true, 'updated_at' => now()]);
    }
};
