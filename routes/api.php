<?php

use App\Editorial\Api\EditorialContent;
use App\Editorial\Api\PublishedContent;
use App\Editorial\Subscriptions;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/newsletter/subscriptions', [Subscriptions::class, 'api'])->middleware('throttle:10,1');

    Route::prefix('{locale}')->where(['locale' => 'pt|en'])->middleware('throttle:120,1')->group(function () {
        Route::get('/site', [PublishedContent::class, 'settings']);
        Route::get('/articles', [PublishedContent::class, 'index'])->defaults('kind', 'article');
        Route::get('/articles/{slug}', [PublishedContent::class, 'show'])->defaults('kind', 'article');
        Route::get('/categories', [PublishedContent::class, 'index'])->defaults('kind', 'category');
        Route::get('/newsletter/issues', [PublishedContent::class, 'index'])->defaults('kind', 'issue');
        Route::get('/newsletter/issues/{slug}', [PublishedContent::class, 'show'])->defaults('kind', 'issue');
        Route::get('/pages/{slug}', [PublishedContent::class, 'show'])->where('slug', '[a-zA-Z0-9/_-]+')->defaults('kind', 'page');
    });

    Route::prefix('editorial')->middleware(['throttle:60,1', 'cache.headers:private;no_store'])->group(function () {
        foreach (['articles' => 'article', 'pages' => 'page', 'newsletter/issues' => 'issue'] as $path => $kind) {
            Route::post($path, [EditorialContent::class, 'create'])->defaults('kind', $kind);
            $translation = $path.'/{entry}/translations/{locale}';
            Route::get($translation, [EditorialContent::class, 'show'])->whereUuid('entry')->where('locale', 'pt|en')->defaults('kind', $kind);
            Route::patch($translation, [EditorialContent::class, 'update'])->whereUuid('entry')->where('locale', 'pt|en')->defaults('kind', $kind);
            Route::post($translation.'/publish', [EditorialContent::class, 'publish'])->whereUuid('entry')->where('locale', 'pt|en')->defaults('kind', $kind);
        }
    });
});

Route::fallback(fn () => abort(404));
