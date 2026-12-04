<?php

namespace App\Editorial;

use App\Models\EditorialEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class PublicSite
{
    public function __construct(private Edition $edition, private Hero $hero, private Categories $categories) {}

    public function home(): Response
    {
        return $this->show('');
    }

    public function missing(Request $request): Response
    {
        return $this->show($request->path());
    }

    public function show(string $path): Response
    {
        $route = trim($path, '/');

        if (str_ends_with($route, '/index.html') || $route === 'index.html') {
            $canonical = trim(substr($route, 0, -10), '/');
            if (! str_starts_with($canonical, '@') && $this->edition->published($canonical)) {
                $query = request()->getQueryString();

                return response('', 301, ['Location' => '/'.$canonical.($query ? '?'.$query : '')]);
            }
        }

        $entry = str_starts_with($route, '@') ? null : $this->edition->published($route);
        if ($entry?->published !== null) {
            return $this->render($entry, $entry->published, $route === '404.html' ? 404 : 200);
        }

        $notFound = $this->edition->published('404.html');

        return $notFound?->published !== null ? $this->render($notFound, $notFound->published, 404) : response('Página não encontrada', 404);
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  array<string, mixed>|null  $layoutDraft
     */
    public function render(EditorialEntry $entry, array $content, int $status = 200, ?array $layoutDraft = null): Response
    {
        $template = $this->edition->template($entry->template);
        abort_if($template === null, 404);
        $layout = $this->edition->published('@layout/'.$entry->language);
        $layoutTemplate = $this->edition->template($entry->language.':@layout');
        abort_if($layoutTemplate === null, 404);
        $shell = $layoutDraft ?? $layout->published ?? $this->edition->defaults($layoutTemplate);
        $upper = ['global-1', 'global-2', 'global-3'];
        $listing = match (true) {
            $entry->key === 'newsletter' => 'issue',
            $entry->key === 'arquivo' || $entry->kind === 'category' => 'article',
            default => null,
        };
        $related = collect();
        if ($listing !== null) {
            $related = EditorialEntry::query()->where('kind', $listing)->where('language', $entry->language)
                ->whereNotNull('published_at')
                ->when(! str_ends_with($entry->template, ':@category'), fn ($query) => $query->where('template', $entry->language.':@'.$listing))
                ->latest('published_at')->get()->map(fn (EditorialEntry $item): array => $this->summary($item))
                ->filter(fn (array $item): bool => $entry->kind !== 'category' || $item['categoryRoute'] === $entry->route);
        }

        if ($related->isNotEmpty()) {
            $emptyStates = array_column(array_filter($template['blocks'], fn (array $block): bool => $block['emptyState'] ?? false), 'key');
            $content['blocks'] = array_filter($content['blocks'], fn (array $block): bool => ! in_array($block['type'], $emptyStates, true));
        }

        if ($entry->kind === 'category') {
            $name = $this->categories->name($content['title']);
            foreach ($content['blocks'] as &$block) {
                if ($block['type'] === 'section-1') {
                    $block['fields'] = [...$block['fields'], 'f3' => $name, 'f4' => $name, 'f5' => $content['description']];
                }
            }
            unset($block);
        }
        if ($entry->kind === 'article' && str_ends_with($entry->template, ':@article')) {
            $labels = $this->categories->published($entry->language);
            foreach ($content['blocks'] as &$block) {
                if ($block['type'] === 'heading') {
                    $slug = $this->categories->slug($block['fields']['f4'] ?? '');
                    $block['fields']['f4'] = $labels[$slug] ?? '';
                }
            }
            unset($block);
        }

        $overrides = [];
        if ($entry->key === 'home') {
            $slides = $this->hero->slides($entry->language, $content)
                ->map(fn (EditorialEntry $article): array => $this->summary($article));
            $overrides[Hero::BLOCK] = view('editorial.hero', ['slides' => $slides, 'english' => $entry->language === 'en'])->render();
        }
        $markup = $this->edition->blocks($template, $content, overrides: $overrides);
        if (str_contains($markup, '__AWEGEE_ARTICLE_META__')) {
            $date = ($entry->published_at ?? now())->copy();
            $date->locale($entry->language);
            $dateLabel = $date->translatedFormat($entry->language === 'en' ? 'j F Y' : 'j \\d\\e F \\d\\e Y');
            $minutes = $entry->kind === 'article' ? $this->readingTime($content, $entry->language) : '';
            $markup = str_replace('__AWEGEE_ARTICLE_META__', e('· '.$dateLabel.($minutes === '' ? '' : ' · '.$minutes)), $markup);
        }

        return response()->view('editorial.public', [
            'entry' => $entry,
            'title' => $content['title'],
            'description' => $content['description'],
            'mainClass' => $template['mainClass'] ?? null,
            'wrapper' => $template['wrapper'] ?? null,
            'upper' => $this->edition->blocks($layoutTemplate, [
                'blocks' => array_filter($shell['blocks'], fn (array $block): bool => in_array($block['type'], $upper, true)),
                'menu' => $shell['menu'] ?? [],
            ], $entry->kind === 'category' ? '/'.$entry->route : ($template['active'] ?? null)),
            'lower' => $this->edition->blocks($layoutTemplate, ['blocks' => array_filter($shell['blocks'], fn (array $block): bool => ! in_array($block['type'], $upper, true))]),
            'content' => $markup,
            'related' => $related,
            'listing' => $listing,
            'canonical' => url('/'.$entry->route),
            'indexable' => config('editorial.indexable') && $status === 200 && ! request()->routeIs('cms.preview'),
        ], $status);
    }

    public function searchIndex(): Response
    {
        $articles = EditorialEntry::query()->where('kind', 'article')->whereNotNull('published_at')->get()
            ->map(fn (EditorialEntry $entry): array => $this->summary($entry));

        return response('window.AWEGEE_SEARCH_INDEX = '.$articles->toJson(JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).';', 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
        ]);
    }

    public function sitemap(): Response
    {
        abort_unless(config('editorial.indexable') === true, 404);
        $routes = EditorialEntry::query()->whereNotNull('published_at')
            ->where('kind', '!=', 'layout')->where('route', '!=', '404.html')
            ->orderBy('route')->pluck('route');

        return response()->view('editorial.sitemap', ['routes' => $routes])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /** @return array<string, string> */
    public function summary(EditorialEntry $entry): array
    {
        $template = $this->edition->template($entry->template);
        $blocks = $this->edition->visibleBlocks($entry->published ?? []);
        $heading = $blocks->firstWhere('type', 'heading')['fields'] ?? [];
        $cover = $blocks->firstWhere('type', 'cover')['fields'] ?? [];
        if ($entry->kind === 'article' && ! str_ends_with($entry->template, ':@article')) {
            $importedHeading = $blocks->firstWhere('type', 'section-1')['fields'] ?? [];
            $heading['f1'] = trim(implode(' ', array_intersect_key($importedHeading, array_flip(['f1', 'f2', 'f3']))));
            $cover = $blocks->firstWhere('type', 'section-2')['fields'] ?? [];
        }
        $category = $heading['f4'] ?? $template['category'] ?? '';
        $slug = $this->categories->slug($category);
        $label = $entry->kind === 'article' ? ($this->categories->published($entry->language)[$slug] ?? '') : $category;
        $prefix = $entry->language === 'en' ? 'en/' : '';

        return [
            'title' => ($heading['f1'] ?? '') ?: $entry->published['title'],
            'excerpt' => ($heading['f2'] ?? '') ?: $entry->published['description'],
            'category' => $label,
            'language' => $entry->language,
            'categoryRoute' => $prefix.($entry->kind === 'article' && $label !== '' ? 'categoria/'.$slug : 'arquivo'),
            'readingTime' => $template['readingTime'] ?? $this->readingTime($entry->published ?? [], $entry->language),
            'route' => $entry->route,
            'image' => ($cover['f1'] ?? '') ?: ($template['image'] ?? '/awegee/media/edition/world-gallery.webp'),
            'alt' => $cover['f2'] ?? $template['imageAlt'] ?? '',
        ];
    }

    /** @param array<string, mixed> $content */
    private function readingTime(array $content, string $language): string
    {
        $body = $this->edition->visibleBlocks($content)->where('type', 'body')->pluck('fields.f2')->implode(' ');
        $minutes = max(1, (int) ceil(Str::wordCount($body) / 200));

        return $minutes.($language === 'en' ? ' min read' : ' min de leitura');
    }
}
