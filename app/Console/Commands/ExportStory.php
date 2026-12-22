<?php

namespace App\Console\Commands;

use App\Support\StoryContent;
use App\Support\StoryTransfer;
use Illuminate\Console\Command;
use Throwable;

class ExportStory extends Command
{
    protected $signature = 'gift:story:export {path? : Private story JSON file}';

    protected $description = 'Create a passphrase-encrypted transfer package in storage/app/private/story.transfer.enc';

    public function handle(StoryContent $content, StoryTransfer $transfer): int
    {
        if (! $this->laravel->environment('local', 'testing')) {
            $this->error('Export is available only in local and testing environments.');

            return self::FAILURE;
        }
        $handle = false;
        $output = storage_path('app/private/story.transfer.enc');
        try {
            $path = realpath($this->argument('path') ?? storage_path('app/private/story.json'));
            if (! $path || ! is_file($path) || filesize($path) > StoryContent::MAX_BYTES) {
                throw new \RuntimeException('Invalid source.');
            }
            $json = file_get_contents($path);
            $content->decode($json);
            $passphrase = (string) $this->secret('New transfer passphrase (24+ bytes, hidden; save it separately)');
            if (! hash_equals($passphrase, (string) $this->secret('Confirm transfer passphrase (hidden)'))) {
                throw new \RuntimeException('Passphrases differ.');
            }
            $package = $transfer->encrypt($json, $passphrase);
            $mask = umask(0077);
            try {
                $handle = fopen($output, 'x');
            } finally {
                umask($mask);
            }
            if (! $handle || fwrite($handle, $package) !== strlen($package)) {
                throw new \RuntimeException('Cannot write package.');
            }
            $this->info('Encrypted package created at storage/app/private/story.transfer.enc. Keep the passphrase separate.');

            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('Export failed. Check the private source, passphrase and output permissions. Existing packages are never overwritten.');

            return self::FAILURE;
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
        }
    }
}
