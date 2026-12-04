<?php

return [
    'navigation' => [
        ['label' => '', 'items' => [
            ['id' => 'overview', 'label' => 'Visão geral', 'url' => '/cms', 'ability' => 'awegee-edit'],
        ]],
        ['label' => 'Editorial', 'items' => [
            ['id' => 'articles', 'label' => 'Artigos', 'url' => '/cms/artigos', 'ability' => 'awegee-edit'],
            ['id' => 'categories', 'label' => 'Categorias', 'url' => '/cms/categorias', 'ability' => 'awegee-edit'],
            ['id' => 'authors', 'label' => 'Autores', 'url' => '/cms/autores', 'ability' => 'awegee-edit'],
            ['id' => 'media', 'label' => 'Multimédia', 'url' => '/cms/media', 'ability' => 'awegee-edit'],
        ]],
        ['label' => 'Website', 'items' => [
            ['id' => 'homepage', 'label' => 'Homepage', 'url' => '/cms/homepage', 'ability' => 'awegee-edit'],
            ['id' => 'pages', 'label' => 'Páginas', 'url' => '/cms/paginas', 'ability' => 'awegee-edit'],
            ['id' => 'header', 'label' => 'Header e navegação', 'url' => '/cms/header', 'ability' => 'awegee-admin'],
            ['id' => 'footer', 'label' => 'Footer', 'url' => '/cms/footer', 'ability' => 'awegee-admin'],
        ]],
        ['label' => 'Newsletter', 'items' => [
            ['id' => 'issues', 'label' => 'Newsletters', 'url' => '/cms/newsletters', 'ability' => 'awegee-edit'],
            ['id' => 'subscribers', 'label' => 'Subscritores', 'url' => '/cms/contactos', 'ability' => 'awegee-contacts'],
        ]],
        ['label' => 'Administração', 'items' => [
            ['id' => 'users', 'label' => 'Utilizadores', 'url' => '/cms/utilizadores', 'ability' => 'awegee-admin'],
            ['id' => 'activity', 'label' => 'Histórico de actividade', 'url' => '/cms/actividade', 'ability' => 'awegee-admin'],
            ['id' => 'settings', 'label' => 'Configurações', 'url' => '/cms/configuracoes', 'ability' => 'awegee-admin'],
        ]],
    ],
];
