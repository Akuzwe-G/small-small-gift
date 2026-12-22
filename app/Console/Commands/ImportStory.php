<?php

namespace App\Console\Commands;

use App\Support\StoryContent;
use App\Support\StoryTransfer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

class ImportStory extends Command
{
    protected $signature = 'gift:story:import {path? : Private local source file} {--encrypted : Import an encrypted transfer package} {--download : Prompt for an HTTPS package URL instead of a path} {--replace : Explicitly replace an existing story} {--force : Acknowledge production import}';

    protected $description = 'Validate and encrypt a private story into the configured database without printing its contents';

    public function handle(StoryContent $content, StoryTransfer $transfer): int
    {
        if ($this->laravel->environment('production') && (! $this->option('force') || ! $this->option('encrypted'))) {
            $this->error('Production imports require --encrypted and --force.');

            return self::FAILURE;
        }

        try {
            if ($this->option('download')) {
                if (! $this->option('encrypted') || $this->argument('path')) {
                    throw new \RuntimeException('Invalid source.');
                }
                $url = $this->secret('Paste the short-lived HTTPS download URL (hidden)');
                if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
                    throw new \RuntimeException('Invalid source.');
                }
                $response = Http::withoutRedirecting()->connectTimeout(10)->timeout(30)->withOptions([
                    'on_headers' => function ($response): void {
                        if ((int) $response->getHeaderLine('Content-Length') > StoryContent::MAX_BYTES * 2) {
                            throw new \RuntimeException('Package too large.');
                        }
                    },
                    'progress' => function ($total, $downloaded): void {
                        if ($downloaded > StoryContent::MAX_BYTES * 2) {
                            throw new \RuntimeException('Package too large.');
                        }
                    },
                ])->get($url)->throw();
                $source = $response->body();
            } else {
                $path = realpath($this->argument('path') ?? storage_path('app/private/story.json'));
                if (! $path || ! is_file($path) || str_starts_with(str_replace('\\', '/', $path), str_replace('\\', '/', realpath(public_path())).'/') || filesize($path) > StoryContent::MAX_BYTES * 2) {
                    throw new \RuntimeException('Invalid source.');
                }
                $source = file_get_contents($path);
            }
            if (! is_string($source) || strlen($source) > StoryContent::MAX_BYTES * 2) {
                throw new \RuntimeException('Invalid source.');
            }
            $json = $this->option('encrypted') ? $transfer->decrypt($source, (string) $this->secret('Transfer passphrase (hidden)')) : $source;
            $content->store($json, (bool) $this->option('replace'));
            $this->info('Private story imported and encrypted. No content was printed.');

            return self::SUCCESS;
        } catch (Throwable) {
            $this->error('Import failed. Check the private source, passphrase, schema, database and existing record. Nothing was printed; an existing story was not changed.');

            return self::FAILURE;
        }
    }
}
