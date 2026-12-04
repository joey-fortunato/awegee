<?php

namespace App\Editorial;

use App\Models\EditorialEntry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class Edition
{
    public function createDraft(string $kind, string $language, string $slug, string $title): EditorialEntry
    {
        $prefix = match ($kind) {
            'article' => 'artigo/',
            'category' => 'categoria/',
            'issue' => 'newsletter/edicoes/',
            'page' => 'paginas/',
            default => abort(422, 'Tipo de conteúdo inválido.'),
        };
        $key = $prefix.$slug;
        $route = match (true) {
            $language === 'pt' => $key,
            $kind === 'article' => $key.'/en',
            default => 'en/'.$key,
        };
        $template = $language.':@'.$kind;
        $definition = $this->template($template);
        abort_if($definition === null, 404);
        $draft = $this->defaults($definition);
        $draft['title'] = $title;
        if ($kind === 'category') {
            $draft['blocks'][0]['fields']['f3'] = $title;
            $draft['blocks'][0]['fields']['f4'] = $title;
            $draft['blocks'][0]['fields']['f5'] = '';
        } else {
            $draft['blocks'][0]['fields']['f1'] = $title;
        }

        return EditorialEntry::query()->firstOrCreate(['key' => $key, 'language' => $language], [
            'kind' => $kind, 'route' => $route, 'template' => $template,
            'draft' => $draft, 'draft_revision' => Str::uuid()->toString(),
        ]);
    }

    /** @var Collection<string, array<string, mixed>>|null */
    private ?Collection $templates = null;

    /** @return Collection<string, array<string, mixed>> */
    public function templates(): Collection
    {
        return $this->templates ??= $this->loadTemplates();
    }

    /** @return Collection<string, array<string, mixed>> */
    private function loadTemplates(): Collection
    {
        $pages = File::json(resource_path('editorial/edition.json'), JSON_THROW_ON_ERROR);
        $templates = [];
        foreach ($pages as $page) {
            $templates[$page['language'].':'.$page['key']] = $page;
        }

        return collect($templates);
    }

    /** @return array<string, mixed>|null */
    public function template(string $key): ?array
    {
        if (str_ends_with($key, ':@category')) {
            return $this->templates()->get(substr($key, 0, 2).':categoria/ancestral');
        }

        $template = $this->templates()->get($key) ?? config('editorial.templates.'.$key);
        if ($template !== null && str_ends_with($key, ':@article')) {
            $example = $this->templates()->get(substr($key, 0, 2).':artigo/arte-e-cultura');
            foreach ($example['blocks'] ?? [] as $block) {
                if (str_contains($block['markup'], 'data-article-gallery')) {
                    $template['blocks'][] = [...$block, 'key' => 'gallery', 'optional' => true];
                    break;
                }
            }
        }

        return $template;
    }

    /**
     * @param  array<string, mixed>  $template
     * @return array<string, mixed>
     */
    public function defaults(array $template): array
    {
        return [
            'title' => $template['title'],
            'description' => $template['description'],
            'blocks' => array_map(fn (array $block): array => [
                'id' => $block['key'],
                'type' => $block['key'],
                'visible' => true,
                'fields' => array_map(fn (array $field): string => $field['value'], $block['fields']),
            ], array_values(array_filter($template['blocks'], fn (array $block): bool => ! ($block['optional'] ?? false)))),
        ];
    }

    /**
     * @param  array<string, mixed>  $template
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $overrides
     */
    public function blocks(array $template, array $payload, ?string $active = null, array $overrides = []): string
    {
        $definitions = array_column($template['blocks'], null, 'key');
        $rendered = [];

        foreach ($payload['blocks'] as $block) {
            if (! ($block['visible'] ?? true) || ! isset($definitions[$block['type']])) {
                continue;
            }

            if (isset($overrides[$block['type']])) {
                $rendered[] = $overrides[$block['type']];

                continue;
            }

            $definition = $definitions[$block['type']];
            $source = $definition['markup'];
            if (! is_string($source)) {
                continue;
            }

            $markup = preg_replace_callback('/__AWEGEE_FIELD_(f\d+)__/', function (array $match) use ($block, $definition): string {
                $field = $definition['fields'][$match[1]];
                $value = e($block['fields'][$match[1]] ?? $field['value']);

                return ($field['multiline'] ?? false) ? nl2br($value) : $value;
            }, $source);
            $markup = str_replace('__AWEGEE_CSRF__', e(csrf_token()), $markup ?? '');

            if ($definition['key'] === 'global-2' || $definition['key'] === 'global-3') {
                $links = $payload['menu'] ?? [];
                $desktop = $this->menuLinks($links, 'desktop');
                $mobile = $this->menuLinks($links, 'mobile');
                $markup = preg_replace_callback(
                    '~(<nav[^>]*class="[^"]*(?:desktop-nav|mobile-fallback|mobile-dialog-navigation)"[^>]*>)(.*?)(</nav>)~s',
                    function (array $parts) use ($desktop, $mobile): string {
                        $isDesktop = str_contains($parts[1], 'desktop-nav');
                        $opening = $isDesktop && $desktop !== '' ? substr($parts[1], 0, -1).' data-added-links>' : $parts[1];

                        return $opening.$parts[2].($isDesktop ? $desktop : $mobile).$parts[3];
                    },
                    $markup,
                ) ?? $markup;
            }

            if ($active !== null && in_array($definition['key'], ['global-2', 'global-3'], true)) {
                $markup = str_replace('href="'.e($active).'"', 'href="'.e($active).'" aria-current="page"', $markup);
            }

            $rendered[] = $markup;
        }

        return implode("\n", $rendered);
    }

    public function published(string $route): ?EditorialEntry
    {
        return EditorialEntry::query()->where('route', $route)->whereNotNull('published_at')->first();
    }

    /**
     * @param  array<string, mixed>  $content
     * @return Collection<int, mixed>
     */
    public function visibleBlocks(array $content): Collection
    {
        $blocks = $content['blocks'] ?? [];

        return collect(is_array($blocks) ? array_values($blocks) : [])->where('visible', true);
    }

    /** @param list<array{label: string, url: string, area: string}> $items */
    private function menuLinks(array $items, string $area): string
    {
        $links = array_filter($items, fn (array $item): bool => in_array($item['area'], [$area, 'both'], true));

        return implode('', array_map(fn (array $link): string => '<a href="'.e($link['url']).'">'.e($link['label']).'</a>', $links));
    }
}
