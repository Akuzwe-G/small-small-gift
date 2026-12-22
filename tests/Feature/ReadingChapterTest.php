<?php

namespace Tests\Feature;

use App\Support\StoryContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Tests\StoryFixture;
use Tests\TestCase;

class ReadingChapterTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function expandedStory(): array
    {
        $story = StoryFixture::data();
        $story['memories'][] = [
            'id' => 17,
            'title' => 'Private fixture reading chapter',
            'paragraphs' => ['A private fixture paragraph about a meaningful book.'],
            'reference' => ['title' => 'Fixture book', 'label' => 'Open fixture book', 'url' => 'https://drive.google.com/file/d/fixture-reference-17/view'],
        ];
        $story['illustrations'][17] = $story['illustrations'][1];

        return $story;
    }

    public function test_seventeen_memories_render_without_skipping_the_assessment_or_letter(): void
    {
        $this->withoutVite();
        Mail::fake();
        $story = $this->expandedStory();
        $json = json_encode($story, JSON_THROW_ON_ERROR);
        app(StoryContent::class)->store($json);
        config(['gift.emails' => ['reader@example.com']]);
        $this->get('/gift')->assertRedirect('/')->assertDontSee('Private fixture reading chapter');
        $response = $this->withSession(['gift_email' => 'reader@example.com'])->get('/gift')->assertOk();
        foreach ($story['memories'] as $memory) {
            $response->assertSee($memory['title']);
            foreach ($memory['paragraphs'] as $paragraph) {
                $response->assertSee($paragraph);
            }
        }
        $response->assertSee('data-frame="17" data-kind="memory"', false)
            ->assertSee('data-frame="18" data-kind="assessment"', false)
            ->assertSee('data-frame="19" data-kind="letter"', false)
            ->assertSee('data-frame="20" data-kind="closing"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('Open fixture book');
        foreach ($story['letter'] as $paragraph) {
            $response->assertSee($paragraph);
        }
        $this->assertSame($json, Crypt::decryptString(DB::table('private_stories')->value('payload')));
        $this->assertStringNotContainsString('Private fixture reading chapter', DB::table('private_stories')->value('payload'));
        Mail::assertNothingSent();
    }

    public function test_existing_sixteen_memory_packages_are_still_valid(): void
    {
        $this->assertCount(16, app(StoryContent::class)->decode(StoryFixture::json())['memories']);
    }

    public function test_reference_links_cannot_execute_scripts_or_point_to_an_unexpected_host(): void
    {
        foreach (['javascript:alert(1)', 'http://drive.google.com/file/d/fixture/view', 'https://untrusted.example/file/d/fixture/view', 'https://drive.google.com.untrusted.example/file/d/fixture/view'] as $url) {
            $story = $this->expandedStory();
            $story['memories'][16]['reference']['url'] = $url;
            try {
                app(StoryContent::class)->decode(json_encode($story));
                $this->fail('An unsafe reference URL was accepted.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_the_private_release_preserves_original_memories_and_letter(): void
    {
        $source = storage_path('app/private/story.cinematic.json');
        $release = storage_path('app/private/story.release.json');
        if (! is_file($source) || ! is_file($release)) {
            $this->markTestSkipped('Optional private release source is unavailable in CI.');
        }
        $original = app(StoryContent::class)->decode(file_get_contents($source));
        $updated = app(StoryContent::class)->decode(file_get_contents($release));
        $this->assertCount(17, $updated['memories']);
        $this->assertTrue(array_slice($updated['memories'], 0, 16) === $original['memories'], 'An original memory changed.');
        foreach (['letter', 'copy', 'lists', 'chapter_titles'] as $key) {
            $this->assertTrue($updated[$key] === $original[$key], 'An original content section changed.');
        }
        $this->assertCount(17, $updated['illustrations']);
    }
}
