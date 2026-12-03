<?php

namespace Database\Seeders;

use App\Editorial\Edition;
use App\Models\EditorialEntry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EditorialDemoSeeder extends Seeder
{
    public function run(Edition $edition): void
    {
        foreach ($edition->templates() as $key => $template) {
            $content = $edition->defaults($template);
            $revision = Str::uuid()->toString();

            EditorialEntry::query()->firstOrCreate([
                'key' => $template['key'],
                'language' => $template['language'],
            ], [
                'kind' => $template['kind'],
                'route' => $template['route'] ?? '@layout/'.$template['language'],
                'template' => $key,
                'draft' => $content,
                'published' => $content,
                'draft_revision' => $revision,
                'published_revision' => $revision,
                'published_at' => now(),
            ]);
        }
    }
}
