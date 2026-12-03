<?php

namespace App\Editorial;

use App\Models\EditorialMedia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class MediaLibrary
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $query = $filters['q'] ?? '';
        $assets = EditorialMedia::query()->when($query !== '', fn ($builder) => $builder->whereLike('name', '%'.$query.'%'))
            ->latest()->orderBy('id')->paginate(24)->withQueryString()
            ->through(fn (EditorialMedia $asset): array => $this->resource($asset));

        return Inertia::render('cms/media', ['assets' => $assets, 'query' => $query]);
    }

    public function search(Request $request): JsonResponse
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $query = $filters['q'] ?? '';
        $assets = EditorialMedia::query()->when($query !== '', fn ($builder) => $builder->whereLike('name', '%'.$query.'%'))
            ->latest()->orderBy('id')->paginate(24)->through(fn (EditorialMedia $asset): array => $this->resource($asset));

        return response()->json($assets);
    }

    public function upload(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:8192'],
            ...$this->metadataRules(),
        ]);
        $file = $request->file('image');
        $path = $file->store('editorial-media', 'local');
        abort_if($path === false, 503);

        try {
            $asset = EditorialMedia::query()->create([
                'path' => $path,
                'name' => $data['name'] ?? mb_substr($file->getClientOriginalName(), 0, 180),
                'alt' => $data['alt'] ?? '',
                'credit' => $data['credit'] ?? '',
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        return $request->expectsJson() ? response()->json($this->resource($asset), 201) : back();
    }

    public function update(Request $request, EditorialMedia $asset): RedirectResponse
    {
        $data = $request->validate([
            ...$this->metadataRules(),
            'name' => ['required', 'string', 'max:180'],
        ]);
        $asset->update(['name' => $data['name'], 'alt' => $data['alt'] ?? '', 'credit' => $data['credit'] ?? '']);

        return back();
    }

    /** @return array<string, list<string>> */
    private function metadataRules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:180'],
            'alt' => ['nullable', 'string', 'max:250'],
            'credit' => ['nullable', 'string', 'max:180'],
        ];
    }

    /** @return array<string, mixed> */
    private function resource(EditorialMedia $asset): array
    {
        return [...$asset->only(['id', 'name', 'alt', 'credit', 'mime', 'size']),
            'url' => route('editorial.media', basename($asset->path), absolute: false)];
    }
}
