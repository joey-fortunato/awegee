<?php

namespace App\Editorial;

use App\Models\EditorialEntry;
use Illuminate\Support\Str;

class Categories
{
    private const LEGACY = [
        'Ancestral' => 'ancestral',
        'Cultura' => 'cultura',
        'Culture' => 'cultura',
        'Lifestyle' => 'lifestyle',
        'Saúde e Bem-Estar' => 'saude-e-bem-estar',
        'Health and Wellbeing' => 'saude-e-bem-estar',
        'Sustentabilidade' => 'sustentabilidade',
        'Sustainability' => 'sustentabilidade',
    ];

    /** @var array<string, array<string, string>> */
    private array $published = [];

    public function slug(string $value): string
    {
        return self::LEGACY[$value] ?? $value;
    }

    public function name(string $title): string
    {
        return Str::beforeLast($title, ' | AWEGEE');
    }

    /** @return array<string, string> */
    public function published(string $language): array
    {
        if (! isset($this->published[$language])) {
            $this->published[$language] = EditorialEntry::query()
                ->where('kind', 'category')->where('language', $language)
                ->whereNotNull('published_at')->whereNotNull('published_revision')->get()
                ->mapWithKeys(fn (EditorialEntry $entry): array => [
                    Str::after($entry->key, 'categoria/') => $this->name($entry->published['title']),
                ])->sort(SORT_NATURAL | SORT_FLAG_CASE)->all();
        }

        return $this->published[$language];
    }
}
