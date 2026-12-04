<?php

namespace App\Editorial;

use App\Models\EditorialEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class Hero
{
    public const BLOCK = 'section-1';

    public const LIMIT = 4;

    /** @return Builder<EditorialEntry> */
    public function articles(string $language): Builder
    {
        return EditorialEntry::query()->where('kind', 'article')->where('language', $language)
            ->whereNotNull('published_at')->whereNotNull('published_revision')
            ->latest('published_at')->orderByDesc('id');
    }

    /**
     * @param  array<string, mixed>  $content
     * @return Collection<int, EditorialEntry>
     */
    public function slides(string $language, array $content): Collection
    {
        $published = $this->articles($language);
        $configuration = $content['hero'] ?? [];
        $articles = $configuration['articles'] ?? [];
        $ids = is_array($articles) ? array_values(array_filter($articles, 'is_string')) : [];

        if (($configuration['mode'] ?? 'latest') === 'manual' && $ids !== []) {
            $selected = (clone $published)->whereKey($ids)->get()->keyBy('id');
            $ordered = collect($ids)->map(fn (string $id) => $selected->get($id))->filter()->values();
            if ($ordered->isNotEmpty()) {
                return $ordered;
            }
        }

        return $published->limit(self::LIMIT)->get();
    }
}
