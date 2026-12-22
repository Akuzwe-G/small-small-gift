<?php

namespace Tests\Feature;

use App\Support\StoryContent;
use App\Support\StoryTransfer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\StoryFixture;
use Tests\TestCase;

class StoryStorageTest extends TestCase
{
    use RefreshDatabase;

    private string $path;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        $this->path = tempnam(sys_get_temp_dir(), 'gift-test-');
    }

    protected function tearDown(): void
    {
        if (is_file($this->path)) {
            unlink($this->path);
        }
        parent::tearDown();
    }

    public function test_import_preserves_bytes_and_stores_only_ciphertext(): void
    {
        $json = StoryFixture::json();
        file_put_contents($this->path, $json);
        $this->artisan('gift:story:import', ['path' => $this->path])->assertSuccessful();
        $ciphertext = DB::table('private_stories')->value('payload');
        $this->assertStringNotContainsString('Confidential fixture', $ciphertext);
        $this->assertSame($json, Crypt::decryptString($ciphertext));
        $this->assertSame(StoryFixture::data(), app(StoryContent::class)->load());
        Mail::assertNothingSent();
    }

    public function test_import_will_not_replace_a_story_without_explicit_option(): void
    {
        app(StoryContent::class)->store(StoryFixture::json());
        $original = DB::table('private_stories')->value('payload');
        file_put_contents($this->path, StoryFixture::json());
        $this->artisan('gift:story:import', ['path' => $this->path])->assertFailed();
        $this->assertSame($original, DB::table('private_stories')->value('payload'));
        $this->artisan('gift:story:import', ['path' => $this->path, '--replace' => true])->assertSuccessful();
        $this->assertSame(StoryFixture::data(), app(StoryContent::class)->load());
    }

    public function test_malformed_content_is_rejected_without_printing_it(): void
    {
        file_put_contents($this->path, '{"private": "DO NOT PRINT THIS"}');
        $this->artisan('gift:story:import', ['path' => $this->path])
            ->expectsOutputToContain('Import failed.')->doesntExpectOutputToContain('DO NOT PRINT THIS')->assertFailed();
        $this->assertDatabaseCount('private_stories', 0);
    }

    public function test_active_svg_content_is_rejected(): void
    {
        $data = StoryFixture::data();
        $data['illustrations'][1] = '<svg><script>alert(1)</script></svg>';
        file_put_contents($this->path, json_encode($data));
        $this->artisan('gift:story:import', ['path' => $this->path])->assertFailed();
        $this->assertDatabaseCount('private_stories', 0);
    }

    public function test_encrypted_package_imports_under_a_different_application_key(): void
    {
        $passphrase = 'fixture-only-transfer-passphrase-32';
        $package = app(StoryTransfer::class)->encrypt(StoryFixture::json(), $passphrase);
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->app->forgetInstance('encrypter');
        Crypt::clearResolvedInstance('encrypter');
        file_put_contents($this->path, $package);
        $this->assertStringNotContainsString('Confidential fixture', $package);
        $this->artisan('gift:story:import', ['path' => $this->path, '--encrypted' => true])
            ->expectsQuestion('Transfer passphrase (hidden)', $passphrase)->assertSuccessful();
        $this->assertSame(StoryFixture::data(), app(StoryContent::class)->load());
    }

    public function test_wrong_passphrase_and_modified_packages_leave_existing_data_untouched(): void
    {
        $passphrase = 'fixture-only-transfer-passphrase-32';
        app(StoryContent::class)->store(StoryFixture::json());
        $original = DB::table('private_stories')->value('payload');
        file_put_contents($this->path, app(StoryTransfer::class)->encrypt(StoryFixture::json(), $passphrase));
        $this->artisan('gift:story:import', ['path' => $this->path, '--encrypted' => true, '--replace' => true])
            ->expectsQuestion('Transfer passphrase (hidden)', 'incorrect-fixture-passphrase-32')->assertFailed();
        $this->assertSame($original, DB::table('private_stories')->value('payload'));
    }

    public function test_export_creates_an_encrypted_package_and_does_not_overwrite(): void
    {
        $directory = sys_get_temp_dir().'/gift-export-'.bin2hex(random_bytes(8));
        mkdir($directory.'/app/private', 0700, true);
        $originalStorage = $this->app->storagePath();
        $this->app->useStoragePath($directory);
        $passphrase = 'fixture-only-transfer-passphrase-32';
        try {
            file_put_contents($this->path, StoryFixture::json());
            $this->artisan('gift:story:export', ['path' => $this->path])
                ->expectsQuestion('New transfer passphrase (24+ bytes, hidden; save it separately)', $passphrase)
                ->expectsQuestion('Confirm transfer passphrase (hidden)', $passphrase)->assertSuccessful();
            $package = file_get_contents($directory.'/app/private/story.transfer.enc');
            $this->assertSame(StoryFixture::json(), app(StoryTransfer::class)->decrypt($package, $passphrase));
            $this->artisan('gift:story:export', ['path' => $this->path])
                ->expectsQuestion('New transfer passphrase (24+ bytes, hidden; save it separately)', $passphrase)
                ->expectsQuestion('Confirm transfer passphrase (hidden)', $passphrase)->assertFailed();
            $this->assertSame($package, file_get_contents($directory.'/app/private/story.transfer.enc'));
        } finally {
            $this->app->useStoragePath($originalStorage);
            if (is_file($directory.'/app/private/story.transfer.enc')) {
                unlink($directory.'/app/private/story.transfer.enc');
            }
            rmdir($directory.'/app/private');
            rmdir($directory.'/app');
            rmdir($directory);
        }
    }

    public function test_production_requires_encrypted_import_and_explicit_force(): void
    {
        $this->app['env'] = 'production';
        file_put_contents($this->path, StoryFixture::json());
        $this->artisan('gift:story:import', ['path' => $this->path, '--force' => true])->assertFailed();
        $this->artisan('gift:story:import', ['path' => $this->path, '--encrypted' => true])->assertFailed();
        $this->assertDatabaseCount('private_stories', 0);
    }

    public function test_download_import_uses_hidden_https_url_and_sends_no_email(): void
    {
        $passphrase = 'fixture-only-transfer-passphrase-32';
        Http::preventStrayRequests();
        Http::fake(['https://private.example.test/package' => Http::response(app(StoryTransfer::class)->encrypt(StoryFixture::json(), $passphrase))]);
        $this->artisan('gift:story:import', ['--encrypted' => true, '--download' => true])
            ->expectsQuestion('Paste the short-lived HTTPS download URL (hidden)', 'https://private.example.test/package')
            ->expectsQuestion('Transfer passphrase (hidden)', $passphrase)->assertSuccessful();
        $this->assertSame(StoryFixture::data(), app(StoryContent::class)->load());
        Mail::assertNothingSent();
    }

    public function test_missing_or_unreadable_database_content_fails_closed(): void
    {
        config(['gift.emails' => ['reader@example.com']]);
        $this->get('/gift')->assertRedirect('/');
        $this->withSession(['gift_email' => 'reader@example.com'])->get('/gift')->assertStatus(503)->assertDontSee('Confidential fixture');
        DB::table('private_stories')->insert(['id' => 1, 'payload' => 'invalid ciphertext', 'updated_at' => now()]);
        $this->get('/gift')->assertStatus(503)->assertDontSee('invalid ciphertext');
    }

    public function test_existing_local_personal_content_roundtrips_without_changes(): void
    {
        $path = storage_path('app/private/story.json');
        if (! is_file($path)) {
            $this->markTestSkipped('Optional private local content is not present in CI.');
        }
        $json = file_get_contents($path);
        app(StoryContent::class)->store($json);
        $this->assertTrue(hash_equals($json, Crypt::decryptString(DB::table('private_stories')->value('payload'))), 'Private source bytes changed.');
        $data = app(StoryContent::class)->load();
        $originalPath = storage_path('app/private/story.original.json');
        if (is_file($originalPath)) {
            $original = json_decode(file_get_contents($originalPath), true, flags: JSON_THROW_ON_ERROR);
            $this->assertTrue($original['memories'] === $data['memories'] && $original['letter'] === $data['letter'], 'Original writing changed.');
        }
        config(['gift.emails' => ['reader@example.com']]);
        $response = $this->withSession(['gift_email' => 'reader@example.com'])->get('/gift')->assertOk();
        foreach ($data['memories'] as $memory) {
            $this->assertTrue(str_contains($response->getContent(), e($memory['title'])), 'A memory is missing.');
            foreach ($memory['paragraphs'] as $paragraph) {
                $this->assertTrue(str_contains($response->getContent(), e($paragraph)), 'A paragraph is missing.');
            }
        }
        foreach ($data['letter'] as $paragraph) {
            $this->assertTrue(str_contains($response->getContent(), e($paragraph)), 'A letter paragraph is missing.');
        }
    }
}
