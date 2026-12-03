<?php

$templates = [];
foreach (['pt', 'en'] as $language) {
    $english = $language === 'en';
    foreach (['article', 'issue', 'page'] as $kind) {
        $article = $kind === 'article';
        $topics = $english ? 'Category' : 'Categoria';
        $heading = [
            'key' => 'heading',
            'name' => $english ? 'Heading' : 'Cabeçalho',
            'markup' => '<header class="article-heading article-measure" data-entrance><p class="category" data-intro>__AWEGEE_FIELD_f4__</p><h1 data-intro>__AWEGEE_FIELD_f1__</h1><p class="article-excerpt" data-intro>__AWEGEE_FIELD_f2__</p><p class="meta">__AWEGEE_FIELD_f3__ __AWEGEE_ARTICLE_META__</p></header>',
            'fields' => [
                'f1' => ['label' => $english ? 'Headline' : 'Título', 'type' => 'text', 'value' => ''],
                'f2' => ['label' => $english ? 'Standfirst' : 'Texto de abertura', 'type' => 'long', 'value' => ''],
                'f3' => ['label' => $english ? 'Byline' : 'Assinatura', 'type' => 'text', 'value' => 'AWEGEE'],
                'f4' => ['label' => $topics, 'type' => 'text', 'value' => $article ? ($english ? 'Culture' : 'Cultura') : 'Carta AWEGEE',
                    'options' => $article ? ($english ? ['Ancestral', 'Culture', 'Lifestyle', 'Health and Wellbeing', 'Sustainability'] : ['Ancestral', 'Cultura', 'Lifestyle', 'Saúde e Bem-Estar', 'Sustentabilidade']) : null],
            ],
        ];
        $cover = [
            'key' => 'cover',
            'name' => $english ? 'Cover image' : 'Imagem de capa',
            'markup' => '<figure class="article-hero" data-image-reveal><div class="picture picture--landscape"><img src="__AWEGEE_FIELD_f1__" alt="__AWEGEE_FIELD_f2__" width="1200" height="700"></div></figure>',
            'fields' => [
                'f1' => ['label' => $english ? 'Image' : 'Imagem', 'type' => 'image', 'value' => '/awegee/media/edition/world-gallery.webp'],
                'f2' => ['label' => $english ? 'Alt text' : 'Descrição da imagem', 'type' => 'text', 'value' => ''],
            ],
        ];
        $body = [
            'key' => 'body',
            'repeatable' => true,
            'name' => $english ? 'Text section' : 'Secção de texto',
            'markup' => '<section class="reading-column article-measure" data-reveal><h2>__AWEGEE_FIELD_f1__</h2><p>__AWEGEE_FIELD_f2__</p></section>',
            'fields' => [
                'f1' => ['label' => $english ? 'Section title' : 'Título da secção', 'type' => 'text', 'value' => ''],
                'f2' => ['label' => $english ? 'Body' : 'Texto', 'type' => 'long', 'value' => '', 'multiline' => true],
            ],
        ];
        if ($kind === 'page') {
            $heading['markup'] = '<header class="article-heading article-measure" data-entrance><h1 data-intro>__AWEGEE_FIELD_f1__</h1><p class="article-excerpt">__AWEGEE_FIELD_f2__</p></header>';
            $heading['fields'] = array_intersect_key($heading['fields'], array_flip(['f1', 'f2']));
            $cover['optional'] = true;
        }
        $templates[$language.':@'.$kind] = [
            'title' => '', 'description' => '', 'mainClass' => null,
            'wrapper' => ['tag' => 'article', 'attributes' => ['class' => 'article-page', 'data-article' => '']],
            'blocks' => [$heading, $cover, $body],
        ];
    }
}

return ['templates' => $templates, 'indexable' => (bool) env('EDITORIAL_INDEXABLE', false)];
