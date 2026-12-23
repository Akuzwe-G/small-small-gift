<?php

namespace Tests\Feature;

use App\Support\StoryContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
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
            ->assertSee('images/reading-cover.png', false)
            ->assertSee('Front cover of the book')
            ->assertDontSee('Open fixture book')
            ->assertDontSee('https://drive.google.com/file/d/fixture-reference-17/view', false);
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
        $this->withoutVite();
        $html = view('gift', ['story' => StoryFixture::data()])->render();
        $this->assertStringContainsString('data-frame="8" data-kind="memory" data-theme="day" data-mood="tender" data-layout="bookshelf"', $html);
        $this->assertStringContainsString('Read KWIGIRA', $html);
        $this->assertStringContainsString('go(8)">08 · KWIGIRA', $html);
        $this->assertSame(1, substr_count($html, 'data-layout="bookshelf"'));
    }

    public function test_the_book_is_a_static_cover_without_a_pdf_embed_or_book_backend(): void
    {
        $this->withoutVite();
        $story = $this->expandedStory();
        $html = view('gift', ['story' => $story])->render();
        $this->assertStringContainsString('images/reading-cover.png', $html);
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringContainsString('https://drive.google.com/file/d/1QMB6dSD7OZRRBHV7GLldyg7bipc5mlkR/view?usp=sharing', $html);
        $this->assertStringNotContainsString('application/pdf', $html);
        $this->assertArrayNotHasKey('reference', $story['memories'][16]);
        $this->assertArrayNotHasKey('pdf', $story['memories'][16]);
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
