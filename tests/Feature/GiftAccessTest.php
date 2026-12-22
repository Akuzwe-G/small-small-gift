<?php

namespace Tests\Feature;

use App\Support\StoryContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\StoryFixture;
use Tests\TestCase;

class GiftAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['gift.emails' => ['sender@example.com', 'recipient@example.com'], 'gift.send_mail' => true]);
        Mail::fake();
        app(StoryContent::class)->store(StoryFixture::json());
        $this->withoutVite();
    }

    public function test_guests_only_see_the_gate_and_cannot_fetch_private_files(): void
    {
        $this->get('/')->assertOk()->assertSee('reserved for two people')->assertDontSee('Confidential fixture')->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $this->get('/gift')->assertRedirect('/');
        foreach (['/memories/7', '/letter', '/story.json', '/storage/story.json', '/storage/app/private/story.json', '/story.transfer.enc', '/private-stories/1', '/register'] as $path) {
            $this->assertContains($this->get($path)->status(), [403, 404]);
        }
    }

    public function test_only_allowlisted_addresses_receive_links_and_requests_look_identical(): void
    {
        $this->from('/')->post('/login', ['email' => 'stranger@example.com'])->assertRedirect('/')->assertSessionHas('status');
        $this->assertDatabaseCount('login_links', 0);
        Mail::assertNothingSent();
        $this->from('/')->post('/login', ['email' => 'RECIPIENT@example.com'])->assertRedirect('/')->assertSessionHas('status');
        $this->assertDatabaseHas('login_links', ['email' => 'recipient@example.com']);
        $this->assertSame(64, strlen(DB::table('login_links')->value('token_hash')));
        Mail::assertSentCount(1);
    }

    public function test_development_mail_is_disabled_until_explicitly_enabled(): void
    {
        config(['gift.send_mail' => false]);
        $this->post('/login', ['email' => 'recipient@example.com']);
        Mail::assertNothingSent();
        $this->assertDatabaseCount('login_links', 0);
    }

    public function test_link_requires_post_confirmation_and_is_single_use(): void
    {
        $token = str_repeat('a', 64);
        $this->insertLink($token);
        $this->get('/login/'.$token)->assertOk();
        $this->assertDatabaseCount('login_links', 1);
        $this->post('/login/'.$token)->assertRedirect('/gift')->assertSessionHas('gift_email', 'recipient@example.com');
        $this->assertDatabaseCount('login_links', 0);
        $this->post('/logout')->assertRedirect('/')->assertSessionMissing('gift_email');
        $this->get('/gift')->assertRedirect('/');
        $this->post('/login/'.$token)->assertRedirect('/')->assertSessionMissing('gift_email');
    }

    public function test_expired_or_revoked_links_cannot_authenticate(): void
    {
        $token = str_repeat('b', 64);
        $this->insertLink($token, now()->subSecond());
        $this->post('/login/'.$token)->assertRedirect('/')->assertSessionMissing('gift_email');
        DB::table('login_links')->delete();
        $this->insertLink($token);
        config(['gift.emails' => ['sender@example.com']]);
        $this->post('/login/'.$token)->assertRedirect('/')->assertSessionMissing('gift_email');
        $this->withSession(['gift_email' => 'recipient@example.com'])->get('/gift')->assertRedirect('/');
    }

    public function test_authorized_reader_can_read_all_memories_and_the_exact_letter(): void
    {
        $response = $this->withSession(['gift_email' => 'recipient@example.com'])->get('/gift');
        $response->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $story = StoryFixture::data();
        $this->assertCount(16, $story['memories']);
        foreach ($story['memories'] as $memory) {
            $response->assertSee($memory['title']);
        }
        foreach ($story['letter'] as $paragraph) {
            $response->assertSee($paragraph);
        }
    }

    public function test_login_requests_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', ['email' => 'stranger@example.com'])->assertRedirect();
        }
        $this->post('/login', ['email' => 'stranger@example.com'])->assertTooManyRequests();
    }

    private function insertLink(string $token, mixed $expires = null): void
    {
        DB::table('login_links')->insert([
            'email' => 'recipient@example.com',
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expires ?? now()->addMinutes(15),
        ]);
    }
}
