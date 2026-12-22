<?php

namespace Tests\Feature;

use App\Console\Commands\ExportStory;
use App\Support\StoryContent;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\StoryFixture;
use Tests\TestCase;

class StoryExportTest extends TestCase
{
    private string $directory;

    private string $originalStorage;

    private string $source;

    private string $output;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->directory = sys_get_temp_dir().'/gift-export-test-'.bin2hex(random_bytes(8));
        mkdir($this->directory.'/app/private', 0700, true);
        $this->originalStorage = $this->app->storagePath();
        $this->app->useStoragePath($this->directory);
        $this->source = $this->directory.'/app/private/story.json';
        $this->output = $this->directory.'/app/private/story.transfer.enc';
        file_put_contents($this->source, StoryFixture::json());
    }

    protected function tearDown(): void
    {
        $this->app->useStoragePath($this->originalStorage);
        foreach (glob($this->directory.'/app/private/{*,.*}', GLOB_BRACE) as $path) {
            if (is_file($path) || is_link($path)) {
                unlink($path);
            }
        }
        rmdir($this->directory.'/app/private');
        rmdir($this->directory.'/app');
        rmdir($this->directory);
        parent::tearDown();
    }

    public function test_check_validates_source_and_encryption_without_a_passphrase_or_package(): void
    {
        $before = hash_file('sha256', $this->source);
        $this->artisan('gift:story:export', ['--check' => true])
            ->expectsOutputToContain('PASS Source JSON')
            ->expectsOutputToContain('PASS OpenSSL')
            ->expectsOutputToContain('PASS Private output directory')
            ->expectsOutputToContain('No passphrase was requested')->assertSuccessful();
        $this->assertSame($before, hash_file('sha256', $this->source));
        $this->assertFileDoesNotExist($this->output);
        $this->assertSame([], glob(dirname($this->source).'/.gift-export-check-*.tmp'));
        Mail::assertNothingSent();
    }

    public function test_short_passphrase_reports_the_exact_cause_without_a_confirmation_or_package(): void
    {
        $this->artisan('gift:story:export')
            ->expectsQuestion('New transfer passphrase (24+ bytes, hidden; save it separately)', 'short-fixture-secret')
            ->expectsOutputToContain('Export failed [PASSPHRASE_LENGTH]')
            ->expectsOutputToContain('24–1024 bytes')
            ->doesntExpectOutputToContain('short-fixture-secret')
            ->doesntExpectOutputToContain('Confidential fixture')->assertFailed();
        $this->assertFileDoesNotExist($this->output);
    }

    public function test_oversized_passphrase_is_rejected_without_exposing_it(): void
    {
        $this->artisan('gift:story:export')
            ->expectsQuestion('New transfer passphrase (24+ bytes, hidden; save it separately)', str_repeat('x', 1025))
            ->expectsOutputToContain('Export failed [PASSPHRASE_LENGTH]')->assertFailed();
        $this->assertFileDoesNotExist($this->output);
    }

    public function test_mismatch_is_distinguished_from_length_and_write_failures(): void
    {
        $this->artisan('gift:story:export')
            ->expectsQuestion('New transfer passphrase (24+ bytes, hidden; save it separately)', 'first-fixture-passphrase-32-characters')
            ->expectsQuestion('Confirm transfer passphrase (hidden)', 'other-fixture-passphrase-32-characters')
            ->expectsOutputToContain('Export failed [PASSPHRASE_MISMATCH]')
            ->doesntExpectOutputToContain('first-fixture-passphrase')
            ->doesntExpectOutputToContain('other-fixture-passphrase')->assertFailed();
        $this->assertFileDoesNotExist($this->output);
    }

    public function test_empty_hidden_input_is_a_terminal_error_and_never_falls_back_to_visible_input(): void
    {
        $command = \Mockery::mock(ExportStory::class.'[secret]', []);
        $command->shouldReceive('secret')->once()
            ->with('New transfer passphrase (24+ bytes, hidden; save it separately)', false)->andReturn(null);
        $this->app->instance(ExportStory::class, $command);
        $this->artisan('gift:story:export')->expectsOutputToContain('Export failed [HIDDEN_INPUT]')->assertFailed();
        $this->assertFileDoesNotExist($this->output);
    }

    public function test_hidden_input_failure_does_not_print_exception_details_even_in_verbose_mode(): void
    {
        $command = \Mockery::mock(ExportStory::class.'[secret]', []);
        $command->shouldReceive('secret')->once()
            ->with('New transfer passphrase (24+ bytes, hidden; save it separately)', false)
            ->andThrow(new RuntimeException('DO-NOT-LOG-THIS-SECRET'));
        $this->app->instance(ExportStory::class, $command);
        $this->artisan('gift:story:export', ['--verbose' => true])
            ->expectsOutputToContain('Export failed [HIDDEN_INPUT]')
            ->doesntExpectOutputToContain('DO-NOT-LOG-THIS-SECRET')->assertFailed();
    }

    public function test_missing_source_is_reported_without_printing_its_path(): void
    {
        $this->artisan('gift:story:export', ['path' => $this->directory.'/private-person-name.json', '--check' => true])
            ->expectsOutputToContain('Export failed [SOURCE_PATH]')
            ->doesntExpectOutputToContain('private-person-name')->assertFailed();
    }

    public function test_json_errors_and_incomplete_schemas_have_different_safe_diagnostics(): void
    {
        file_put_contents($this->source, '{"private": "DO-NOT-PRINT-ME"');
        $this->artisan('gift:story:export', ['--check' => true])
            ->expectsOutputToContain('Export failed [SOURCE_JSON]')
            ->doesntExpectOutputToContain('DO-NOT-PRINT-ME')->assertFailed();
        file_put_contents($this->source, '{"private": "DO-NOT-PRINT-ME"}');
        $this->artisan('gift:story:export', ['--check' => true])
            ->expectsOutputToContain('Export failed [SOURCE_SCHEMA]')
            ->doesntExpectOutputToContain('DO-NOT-PRINT-ME')->assertFailed();
    }

    public function test_byte_order_mark_and_oversize_sources_fail_safely(): void
    {
        file_put_contents($this->source, "\xEF\xBB\xBF".StoryFixture::json());
        $this->artisan('gift:story:export', ['--check' => true])
            ->expectsOutputToContain('Export failed [SOURCE_JSON]')->assertFailed();
        file_put_contents($this->source, str_repeat('x', StoryContent::MAX_BYTES + 1));
        $this->artisan('gift:story:export', ['--check' => true])
            ->expectsOutputToContain('Export failed [SOURCE_SIZE]')->assertFailed();
    }

    public function test_existing_destination_is_never_opened_or_overwritten(): void
    {
        file_put_contents($this->output, 'existing-fixture-package');
        $this->artisan('gift:story:export', ['--check' => true])
            ->expectsOutputToContain('Export failed [OUTPUT_EXISTS]')->assertFailed();
        $this->assertSame('existing-fixture-package', file_get_contents($this->output));
    }

    public function test_filesystem_failures_are_reported_by_stage_without_raw_os_details(): void
    {
        $command = \Mockery::mock(ExportStory::class.'[createPrivateFile]', [])->shouldAllowMockingProtectedMethods();
        $command->shouldReceive('createPrivateFile')->once()->andReturn(false);
        $this->app->instance(ExportStory::class, $command);
        $this->artisan('gift:story:export', ['--check' => true])
            ->expectsOutputToContain('Export failed [OUTPUT_DIRECTORY]')->assertFailed();
        $this->assertFileDoesNotExist($this->output);
    }

    public function test_a_racing_export_cannot_overwrite_another_destination(): void
    {
        $command = \Mockery::mock(ExportStory::class.'[secret]', []);
        $passphrase = 'fixture-passphrase-with-32-characters';
        $command->shouldReceive('secret')->once()->with('New transfer passphrase (24+ bytes, hidden; save it separately)', false)->andReturn($passphrase);
        $command->shouldReceive('secret')->once()->with('Confirm transfer passphrase (hidden)', false)->andReturnUsing(function () use ($passphrase): string {
            file_put_contents($this->output, 'other-export-fixture-package');

            return $passphrase;
        });
        $this->app->instance(ExportStory::class, $command);
        $this->artisan('gift:story:export')->expectsOutputToContain('Export failed [OUTPUT_CREATE]')->assertFailed();
        $this->assertSame('other-export-fixture-package', file_get_contents($this->output));
    }

    public function test_failed_writes_remove_only_the_incomplete_package_and_keep_the_source(): void
    {
        $before = hash_file('sha256', $this->source);
        $command = \Mockery::mock(ExportStory::class.'[writePackage]', [])->shouldAllowMockingProtectedMethods();
        $command->shouldReceive('writePackage')->twice()->andReturnUsing(function ($handle, string $package): void {
            if ($package === 'probe') {
                fwrite($handle, $package);

                return;
            }
            fwrite($handle, substr($package, 0, 10));
            throw new RuntimeException('DO-NOT-PRINT-PRIVATE-WRITE-DETAILS');
        });
        $this->app->instance(ExportStory::class, $command);
        $passphrase = 'fixture-passphrase-with-32-characters';
        $this->artisan('gift:story:export')
            ->expectsQuestion('New transfer passphrase (24+ bytes, hidden; save it separately)', $passphrase)
            ->expectsQuestion('Confirm transfer passphrase (hidden)', $passphrase)
            ->expectsOutputToContain('Export failed [OUTPUT_WRITE]')
            ->doesntExpectOutputToContain('DO-NOT-PRINT-PRIVATE-WRITE-DETAILS')->assertFailed();
        $this->assertFileDoesNotExist($this->output);
        $this->assertSame($before, hash_file('sha256', $this->source));
    }

    public function test_noninteractive_execution_does_not_request_or_accept_a_passphrase(): void
    {
        $this->artisan('gift:story:export', ['--no-interaction' => true])
            ->expectsOutputToContain('Export failed [HIDDEN_INPUT]')->assertFailed();
        $this->assertFileDoesNotExist($this->output);
    }
}
