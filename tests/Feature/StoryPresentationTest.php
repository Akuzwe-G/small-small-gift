<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class StoryPresentationTest extends TestCase
{
    public function test_private_local_presentation_matches_the_original_text_and_visual_structure(): void
    {
        $private = storage_path('app/private');
        foreach (['story.json', 'gift.original.blade.php', 'interaction.original.blade.php', 'scene.original.blade.php'] as $file) {
            if (! is_file($private.'/'.$file)) {
                $this->markTestSkipped('Optional private originals are not present in CI.');
            }
        }
        $this->withoutVite();
        $directory = $private.'/comparison-'.bin2hex(random_bytes(6));
        mkdir($directory, 0700);
        try {
            foreach (['gift', 'interaction', 'scene'] as $name) {
                $source = file_get_contents($private.'/'.$name.'.original.blade.php');
                $source = str_replace(["@include('scene'", "@include('interaction'"], ["@include('baseline::scene'", "@include('baseline::interaction'"], $source);
                file_put_contents($directory.'/'.$name.'.blade.php', $source);
            }
            View::addNamespace('baseline', $directory);
            $data = ['story' => json_decode(file_get_contents($private.'/story.json'), true, flags: JSON_THROW_ON_ERROR)];
            $original = $this->presentation(view('baseline::gift', $data)->render());
            $current = $this->presentation(view('gift', $data)->render());
            $this->assertTrue($original['text'] === $current['text'], 'Rendered personal text changed.');
            $this->assertTrue($original['structure'] === $current['structure'], 'Visual markup or illustrations changed.');
        } finally {
            foreach (['gift', 'interaction', 'scene'] as $name) {
                @unlink($directory.'/'.$name.'.blade.php');
            }
            rmdir($directory);
        }
    }

    /** @return array{text: string, structure: array<int, array<string, mixed>>} */
    private function presentation(string $html): array
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument;
            $document->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET);
            $xpath = new DOMXPath($document);
            $structure = [];
            foreach ($xpath->query('//*') as $element) {
                $attributes = [];
                foreach ($element->attributes as $attribute) {
                    if (in_array($attribute->name, ['class', 'style', 'viewbox', 'd', 'fill', 'stroke', 'stroke-width', 'cx', 'cy', 'rx', 'ry', 'r', 'x', 'y', 'height', 'width', 'transform', 'patternunits', 'id', 'role', 'aria-labelledby'], true)) {
                        $attributes[$attribute->name] = $attribute->value;
                    }
                }
                $structure[] = ['tag' => $element->tagName, 'attributes' => $attributes];
            }

            return ['text' => preg_replace('/\s+/u', ' ', $document->textContent), 'structure' => $structure];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
