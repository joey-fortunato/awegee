<?php

use App\Editorial\Cms;
use App\Editorial\MediaLibrary;
use App\Editorial\Navigation;
use App\Editorial\PublicSite;
use App\Editorial\Subscriptions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

Route::get('/', [PublicSite::class, 'home'])->name('home');
Route::get('/site-search-index.js', [PublicSite::class, 'searchIndex']);
Route::get('/sitemap.xml', [PublicSite::class, 'sitemap']);
Route::get('/awegee/media/edition/{file}', function (string $file) {
    $path = public_path('awegee/media/edition/'.$file);
    if (is_file($path)) {
        return response()->file($path);
    }

    if (str_starts_with($file, 'logo-drive')) {
        return response()->file(public_path('awegee/media/favicon.svg'));
    }

    return response()->file(public_path('awegee/media/demo-placeholder.png'));
})->where('file', '[a-z0-9-]+\.webp');
Route::post('/subscrever', [Subscriptions::class, 'store'])->middleware('throttle:10,1');
Route::get('/media-cms/{file}', function (string $file) {
    $disk = Storage::disk('local');
    $path = 'editorial-media/'.$file;
    abort_unless($disk->exists($path), 404);

    return $disk->response($path, headers: ['X-Content-Type-Options' => 'nosniff']);
})->where('file', '[a-zA-Z0-9]+\.(?:jpg|jpeg|png|webp|avif)')->name('editorial.media');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', function () {
        return Gate::allows('awegee-edit')
            ? to_route('cms.index')
            : Inertia::render('dashboard');
    })->name('dashboard');
});

require __DIR__.'/settings.php';

Route::prefix('cms')->name('cms.')->middleware(['auth', 'can:awegee-edit'])->group(function () {
    Route::get('/', [Navigation::class, 'overview'])->name('index');
    Route::get('/conteudos', [Cms::class, 'index']);
    foreach (['artigos' => 'articles', 'categorias' => 'categories', 'autores' => 'authors', 'homepage' => 'homepage', 'paginas' => 'pages', 'newsletters' => 'issues', 'header' => 'header', 'footer' => 'footer'] as $path => $section) {
        Route::get('/'.$path, [Cms::class, 'index'])->defaults('section', $section);
    }
    Route::get('/utilizadores', [Navigation::class, 'users'])->name('users');
    Route::post('/utilizadores', [Navigation::class, 'storeUser'])->middleware('can:awegee-admin')->name('users.store');
    Route::patch('/utilizadores/{user}', [Navigation::class, 'updateUser'])->middleware('can:awegee-admin')->name('users.update');
    Route::delete('/utilizadores/{user}', [Navigation::class, 'destroyUser'])->middleware('can:awegee-admin')->name('users.destroy');
    Route::get('/actividade', [Navigation::class, 'activity']);
    Route::get('/configuracoes', [Navigation::class, 'settings']);
    Route::delete('/categorias/{entry}', [Cms::class, 'destroyCategory'])->middleware('can:awegee-publish')->name('categories.destroy');
    Route::post('/conteudos', [Cms::class, 'create'])->name('create');
    Route::get('/conteudos/{entry}', [Cms::class, 'edit'])->name('edit');
    Route::patch('/conteudos/{entry}', [Cms::class, 'update'])->name('update');
    Route::get('/conteudos/{entry}/previsualizar', [Cms::class, 'preview'])->name('preview');
    Route::post('/conteudos/{entry}/publicar', [Cms::class, 'publish'])->middleware('can:awegee-publish')->name('publish');
    Route::post('/conteudos/{entry}/restaurar', [Cms::class, 'restore'])->name('restore');
    Route::post('/conteudos/{entry}/arquivar', [Cms::class, 'archive'])->middleware('can:awegee-publish')->name('archive');
    Route::get('/media', [MediaLibrary::class, 'index'])->name('media');
    Route::get('/media/pesquisar', [MediaLibrary::class, 'search'])->name('media.search');
    Route::post('/media', [MediaLibrary::class, 'upload'])->middleware('throttle:15,1')->name('media.upload');
    Route::patch('/media/{asset}', [MediaLibrary::class, 'update'])->name('media.update');
    Route::middleware('can:awegee-contacts')->group(function () {
        Route::get('/contactos', [Cms::class, 'contacts'])->name('contacts');
        Route::patch('/contactos/{subscriber}/cancelar', [Cms::class, 'unsubscribe'])->name('unsubscribe');
    });
});

Route::fallback([PublicSite::class, 'missing']);
