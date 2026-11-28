<?php

namespace App\Services\Media;

use App\Models\MediaUsage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use WeakMap;

/**
 * Loads media usages for every library-media record a storefront page has fetched, in one query per model type,
 * instead of several queries per product card. Only active while a routed GET/HEAD request renders, when no media
 * can change; everywhere else (admin writes, console, jobs) callers read usages fresh from the database.
 */
final class LibraryMediaBatch
{
    private const LIMIT = 200;

    /** @var array<class-string, array<int|string, Model>> */
    private array $pending = [];

    /** Request each model's usages were loaded for, so long-lived instances never reuse another request's copy. */
    private WeakMap $loadedFor;

    public function __construct()
    {
        $this->loadedFor = new WeakMap;
    }

    public function active(): bool
    {
        if (! app()->bound('request')) {
            return false;
        }
        $request = app('request');

        return $request->route() !== null && $request->isMethodSafe();
    }

    public function track(Model $model): void
    {
        if ($model->getKey() !== null && $this->active()) {
            // Keyed by instance: one record can be loaded twice (e.g. in two sliders) and each copy needs its usages.
            $this->pending[$model::class][spl_object_id($model)] = $model;
        }
    }

    /** All usages of the model, ordered for display, with their assets and files. */
    public function usages(Model $model): Collection
    {
        $request = spl_object_id(app('request'));
        if (($this->loadedFor[$model] ?? null) !== $request || ! $model->relationLoaded('mediaUsages')) {
            $batch = [spl_object_id($model) => $model];
            // The most recently loaded records are the ones this page is rendering; cap the batch size.
            foreach (array_slice($this->pending[$model::class] ?? [], -self::LIMIT, null, true) as $id => $sibling) {
                if (($this->loadedFor[$sibling] ?? null) !== $request) {
                    $batch[$id] = $sibling;
                }
            }
            unset($this->pending[$model::class]);
            foreach (array_chunk($batch, 500, true) as $chunk) {
                $keys = array_values(array_unique(array_map(fn (Model $owner) => $owner->getKey(), $chunk)));
                $usages = MediaUsage::query()->where('mediable_type', $model->getMorphClass())->whereIn('mediable_id', $keys)
                    ->with('asset.media')->orderBy('sort_order')->orderBy('id')->get()->groupBy('mediable_id');
                foreach ($chunk as $owner) {
                    $owner->setRelation('mediaUsages', $usages->get($owner->getKey(), new Collection));
                    $this->loadedFor[$owner] = $request;
                }
            }
        }

        return $model->getRelation('mediaUsages');
    }
}
