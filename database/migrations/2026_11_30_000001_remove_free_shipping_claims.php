<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The store does not offer free shipping (it is included in the price), so the
 * generated SEO copy and product text must not promise it. Rewrites the stored
 * phrases to the truthful "shipped worldwide" wording; idempotent.
 */
return new class extends Migration
{
    private const REPLACEMENTS = [
        ' Free worldwide shipping by RJ Motorbike.' => ' Shipped worldwide by RJ Motorbike.',
        'Ships to 50+ countries with free worldwide shipping.' => 'Ships to 50+ countries.',
        'We also offer free worldwide shipping.' => 'We ship worldwide.',
        'Free worldwide shipping on qualifying orders: production times, tracked delivery estimates' => 'Production times, tracked worldwide delivery estimates',
        'shipping policy, free worldwide shipping, delivery times' => 'shipping policy, worldwide delivery, delivery times',
        ' with free worldwide shipping.' => ' and shipped worldwide.',
        'Free worldwide shipping.' => 'Shipped worldwide.',
    ];

    private const COLUMNS = [
        'products' => ['meta_description', 'description', 'short_description'],
        'categories' => ['meta_description', 'description'],
        'seo_meta' => ['meta_description', 'meta_keywords'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $columns = array_values(array_filter($columns, fn ($column) => Schema::hasColumn($table, $column)));
            if ($columns === []) {
                continue;
            }

            DB::table($table)
                ->where(function ($query) use ($columns) {
                    foreach ($columns as $column) {
                        $query->orWhere($column, 'like', '%free worldwide shipping%');
                    }
                })
                ->orderBy('id')
                ->select(array_merge(['id'], $columns))
                ->chunkById(200, function ($rows) use ($table, $columns) {
                    foreach ($rows as $row) {
                        $changes = [];
                        foreach ($columns as $column) {
                            $value = $row->{$column};
                            if (! is_string($value) || stripos($value, 'free worldwide shipping') === false) {
                                continue;
                            }
                            $changes[$column] = strtr($value, self::REPLACEMENTS);
                        }
                        if ($changes !== []) {
                            DB::table($table)->where('id', $row->id)->update($changes);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        // Copy rewrite only; the old claims are intentionally not restored.
    }
};
