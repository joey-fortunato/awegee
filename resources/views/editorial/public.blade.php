<!doctype html>
<html lang="{{ $entry->language }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if ($indexable)
        <link rel="canonical" href="{{ $canonical }}">
    @else
        <meta name="robots" content="noindex,nofollow">
    @endif
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:type" content="{{ $entry->kind === 'article' ? 'article' : 'website' }}">
    <link rel="icon" href="/awegee/media/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/awegee/styles.css">
    <link rel="stylesheet" href="/awegee/site.css">
    <link rel="stylesheet" href="/awegee/edition.css">
    <script defer src="/awegee/vendor/gsap.min.js"></script>
    <script defer src="/awegee/vendor/ScrollTrigger.min.js"></script>
    <script defer src="/awegee/vendor/ScrollToPlugin.min.js"></script>
    <script defer src="/site-search-index.js"></script>
    <script defer src="/awegee/site.js"></script>
    @if ($entry->kind === 'article')
        <script defer src="/awegee/article-audio.js"></script>
    @endif
</head>
<body id="topo" tabindex="-1" data-root="/">
    {!! $upper !!}
    <main id="conteudo" tabindex="-1" @if ($mainClass) class="{{ $mainClass }}" @endif>
        @if ($wrapper)
            <{{ $wrapper['tag'] }} @foreach ($wrapper['attributes'] as $name => $value) {{ $name }}="{{ $value }}" @endforeach>
        @endif
        {!! $content !!}
        @if ($related->isNotEmpty())
            <section class="article-measure article-related" data-reveal>
                <h2>{{ $entry->language === 'en' ? ($listing === 'issue' ? 'Newsletter editions' : 'Latest articles') : ($listing === 'issue' ? 'Edições da newsletter' : 'Últimos artigos') }}</h2>
                <div class="three-grid">
                    @foreach ($related as $item)
                        <article class="story-card story-card--regular" data-reveal-item>
                            <a class="story-picture" href="/{{ $item['route'] }}">
                                <div class="picture picture--landscape">
                                    <img src="{{ $item['image'] }}" alt="{{ $item['alt'] }}" loading="lazy" width="407" height="314">
                                </div>
                            </a>
                            <div class="story-copy">
                                <p class="category">{{ $item['category'] }}</p>
                                <h3><a href="/{{ $item['route'] }}">{{ $item['title'] }}</a></h3>
                                @if ($listing === 'article' && $item['readingTime'])
                                    <p class="meta-time">{{ $item['readingTime'] }}</p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
        @if ($wrapper)
            </{{ $wrapper['tag'] }}>
        @endif
    </main>
    {!! $lower !!}
</body>
</html>
