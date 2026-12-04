<?php

namespace App\Editorial\Api;

use App\Editorial\Edition;
use App\Editorial\PublicSite;
use App\Models\EditorialEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PublishedContent
{
    public function __construct(private Edition $edition, private PublicSite $site) {}

    public function index(Request $request, string $locale, string $kind): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,50'],
            'q' => ['sometimes', 'string', 'max:100'],
            'category' => ['sometimes', 'string', 'max:100'],
        ]);
        $page = (int) ($filters['page'] ?? 1);
        $limit = (int) ($filters['per_page'] ?? 20);
        $query = $this->entries($locale, $kind)->orderByDesc('published_at')->orderBy('id');
        if ($kind === 'article' && (isset($filters['q']) || isset($filters['category']))) {
            $items = $query->get()->filter(function (EditorialEntry $entry) use ($filters): bool {
                $article = $this->site->summary($entry);

                return (! isset($filters['category']) || basename($article['categoryRoute']) === $filters['category'])
                    && (! isset($filters['q']) || Str::contains($article['title'].' '.$article['excerpt'], $filters['q'], ignoreCase: true));
            });
            $total = $items->count();
            $slice = $items->forPage($page, $limit);
        } else {
            $paginator = $query->paginate($limit, page: $page);
            $total = $paginator->total();
            $slice = collect($paginator->items());
        }

        return response()->json([
            'data' => $slice->map(fn (EditorialEntry $entry): array => $this->resource($entry))->values(),
            'meta' => ['page' => $page, 'per_page' => $limit, 'total' => $total],
        ]);
    }

    public function show(string $locale, string $slug, string $kind): JsonResponse
    {
        $prefix = $locale === 'en' ? 'en/' : '';
        $routes = match ($kind) {
            'article' => ['artigo/'.$slug.($locale === 'en' ? '/en' : '')],
            'issue' => [$prefix.'newsletter/edicoes/'.$slug],
            'page' => in_array($slug, ['home', 'inicio'], true)
                ? [rtrim($prefix, '/')]
                : [$prefix.$slug, $prefix.'paginas/'.$slug],
            default => abort(404),
        };
        $entry = $this->entries($locale, $kind)->whereIn('route', $routes)
            ->orderBy('route')->firstOrFail();

        return response()->json(['data' => $this->resource($entry, detail: true)]);
    }

    public function settings(string $locale): JsonResponse
    {
        $entry = $this->entries($locale, 'layout')->firstOrFail();

        return response()->json(['data' => [
            'language' => $locale,
            'blocks' => $this->blocks($entry),
            'menu' => $entry->published['menu'] ?? [],
        ]]);
    }

    /** @return Builder<EditorialEntry> */
    private function entries(string $locale, string $kind): Builder
    {
        return EditorialEntry::query()->where('kind', $kind)->where('language', $locale)
            ->whereNotNull('published_at')->where('route', '!=', '404.html');
    }

    /** @return array<string, mixed> */
    private function resource(EditorialEntry $entry, bool $detail = false): array
    {
        $data = [
            'id' => $entry->id, 'language' => $entry->language, 'url' => '/'.$entry->route,
            'title' => $entry->published['title'], 'description' => $entry->published['description'],
            'published_at' => $entry->published_at?->toISOString(),
        ];
        if ($entry->kind === 'article') {
            $data = [...$data, ...array_intersect_key($this->site->summary($entry), array_flip(['title', 'excerpt', 'category', 'image', 'alt', 'readingTime']))];
        }
        if ($detail) {
            $data['blocks'] = $this->blocks($entry);
            $data['translations'] = $this->entries($entry->language === 'pt' ? 'en' : 'pt', $entry->kind)
                ->where('key', $entry->key)->get(['route', 'language'])
                ->map(fn (EditorialEntry $item): array => ['url' => '/'.$item->route, 'language' => $item->language]);
        }

        return $data;
    }

    /** @return list<array{type: string, fields: array<string, string>}> */
    private function blocks(EditorialEntry $entry): array
    {
        $blocks = [];
        foreach ($this->edition->visibleBlocks($entry->published ?? []) as $block) {
            if (! is_array($block) || ! is_string($block['type'] ?? null) || ! is_array($block['fields'] ?? null)) {
                continue;
            }

            $fields = [];
            foreach ($block['fields'] as $name => $value) {
                if (is_string($name) && is_string($value)) {
                    $fields[$name] = $value;
                }
            }
            $blocks[] = ['type' => $block['type'], 'fields' => $fields];
        }

        return $blocks;
    }
}
