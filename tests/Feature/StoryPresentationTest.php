<?php

namespace Tests\Feature;

use App\Support\StoryContent;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\StoryFixture;
use Tests\TestCase;

class StoryPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_memories_use_distinct_compositions_and_keep_their_complete_text(): void
    {
        $this->withoutVite();
        $story = StoryFixture::data();
        app(StoryContent::class)->store(StoryFixture::json());
        config(['gift.emails' => ['reader@example.com']]);
        $response = $this->withSession(['gift_email' => 'reader@example.com'])->get('/gift')->assertOk();
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$response->getContent(), LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($document);
        $frames = $xpath->query('//*[@data-frame]');
        $this->assertCount(21, $frames);
        $layouts = [];
        foreach ($story['memories'] as $memory) {
            $position = $memory['id'] > 7 ? $memory['id'] + 1 : $memory['id'];
            $frame = $xpath->query('//*[@data-frame="'.$position.'"]')->item(0);
            $this->assertNotNull($frame);
            $layouts[] = $frame->getAttribute('data-layout');
            $this->assertStringContainsString($memory['title'], $frame->textContent);
            foreach ($memory['paragraphs'] as $paragraph) {
                $this->assertStringContainsString($paragraph, $frame->textContent);
            }
        }
        $this->assertCount(16, array_unique($layouts));
        $this->assertCount(1, $xpath->query('//*[@data-frame="19" and @data-kind="letter"]'));
        foreach ($story['letter'] as $paragraph) {
            $response->assertSee($paragraph);
        }
        $response->assertSee('Pause automatic story')->assertSee('Browse all scenes')->assertSee('Finish the gift');
    }

    public function test_cinematic_content_preserves_all_original_writing_and_uses_valid_distinct_layered_art(): void
    {
        $originalPath = storage_path('app/private/story.json');
        $updatedPath = storage_path('app/private/story.cinematic.json');
        if (! is_file($originalPath) || ! is_file($updatedPath)) {
            $this->markTestSkipped('Optional private local artwork is not present in CI.');
        }
        $original = json_decode(file_get_contents($originalPath), true, flags: JSON_THROW_ON_ERROR);
        $updated = app(StoryContent::class)->decode(file_get_contents($updatedPath));
        foreach (['version', 'memories', 'letter', 'copy', 'lists', 'chapter_titles'] as $key) {
            $this->assertTrue($original[$key] === $updated[$key], 'An original writing section changed.');
        }
        $this->assertSame(2, $updated['artwork_revision']);
        $this->assertCount(16, array_unique($updated['illustrations']));
        foreach ($updated['illustrations'] as $id => $svg) {
            $this->assertTrue($svg !== $original['illustrations'][$id], 'A scene was not illustrated anew.');
            $this->assertTrue(str_contains($svg, 'eye-blink') && str_contains($svg, 'character-breath'), 'Animation layers missing.');
        }
        $this->withoutVite();
        $html = view('gift', ['story' => $updated])->render();
        foreach ($updated['memories'] as $memory) {
            foreach ($memory['paragraphs'] as $paragraph) {
                $this->assertTrue(str_contains($html, e($paragraph)), 'An original memory paragraph is missing.');
            }
        }
        foreach ($updated['letter'] as $paragraph) {
            $this->assertTrue(str_contains($html, e($paragraph)), 'An original letter paragraph is missing.');
        }
    }

    public function test_public_bundles_do_not_contain_private_writing_or_personal_illustrations(): void
    {
        $source = storage_path('app/private/story.cinematic.json');
        if (! is_file($source) || ! is_dir(public_path('build'))) {
            $this->markTestSkipped('Optional local content and built assets are required for the privacy audit.');
        }
        $story = json_decode(file_get_contents($source), true, flags: JSON_THROW_ON_ERROR);
        $privateStrings = array_merge($story['letter'], array_values($story['copy']));
        foreach ($story['memories'] as $memory) {
            $privateStrings = array_merge($privateStrings, $memory['paragraphs']);
        }
        foreach (File::allFiles(public_path('build')) as $file) {
            $asset = $file->getContents();
            foreach ($privateStrings as $text) {
                if (strlen($text) > 40) {
                    $this->assertFalse(str_contains($asset, $text), 'Private writing found in a public asset.');
                }
            }
            $this->assertFalse(str_contains($asset, 'cinema-caption-'), 'Personal illustration found in a public asset.');
        }
    }
}
