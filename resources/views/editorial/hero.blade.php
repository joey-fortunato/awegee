@if ($slides->isNotEmpty())
    <section class="edition-container edition-hero" aria-label="{{ $english ? 'AWEGEE highlights' : 'Destaques AWEGEE' }}"
        data-entrance @if ($slides->count() > 1) data-hero-slider @endif>
        <h1 class="sr-only">AWEGEE</h1>
        @foreach ($slides as $slide)
            <article class="edition-slide" id="destaque-{{ $loop->iteration }}" data-hero-slide @if (!$loop->first) hidden @endif>
                <a class="hero-image" href="/{{ $slide['route'] }}" aria-labelledby="destaque-titulo-{{ $loop->iteration }}">
                    <div class="picture picture--landscape" data-image-reveal>
                        <img src="{{ $slide['image'] }}" alt="{{ $slide['alt'] }}" width="1512" height="745"
                            @if ($loop->first) fetchpriority="high" @else loading="lazy" decoding="async" @endif>
                    </div>
                </a>
                <div class="edition-slide-copy">
                    <h2 id="destaque-titulo-{{ $loop->iteration }}" data-intro><a href="/{{ $slide['route'] }}">{{ $slide['title'] }}</a></h2>
                    @if ($slide['excerpt'] !== '')
                        <p data-intro>{{ $slide['excerpt'] }}</p>
                    @endif
                </div>
            </article>
        @endforeach
        @if ($slides->count() > 1)
            <div class="edition-slide-controls" role="group" aria-label="{{ $english ? 'Highlight controls' : 'Controlos dos destaques' }}" hidden>
                @foreach ($slides as $slide)
                    <button type="button" data-slide-to aria-controls="destaque-{{ $loop->iteration }}"
                        aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        aria-label="{{ $english ? "Highlight {$loop->iteration} of {$loop->count}" : "Destaque {$loop->iteration} de {$loop->count}" }}">
                        <span data-slide-progress aria-hidden="true"></span>
                    </button>
                @endforeach
            </div>
        @endif
    </section>
@endif
