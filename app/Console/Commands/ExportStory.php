<?php

namespace App\Console\Commands;

use App\Support\StoryContent;
use App\Support\StoryTransfer;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

class ExportStory extends Command
{
    protected $signature = 'gift:story:export {path? : Private story JSON file} {--check : Check source, encryption and output access without prompting or exporting}';

    protected $description = 'Create a passphrase-encrypted transfer package in storage/app/private/story.transfer.enc';

    public function handle(StoryContent $content, StoryTransfer $transfer): int
    {
        if (! $this->laravel->environment('local', 'testing')) {
            $this->error('Export is available only in local and testing environments.');

            return self::FAILURE;
        }
        $handle = false;
        $created = false;
        $complete = false;
        $stage = 'SOURCE_PATH';
        $output = storage_path('app/private/story.transfer.enc');
        try {
            $path = realpath($this->argument('path') ?? storage_path('app/private/story.json'));
            if (! $path || ! is_file($path)) {
                throw new RuntimeException;
            }
            $stage = 'SOURCE_READ';
            $json = @file_get_contents($path, false, null, 0, StoryContent::MAX_BYTES + 1);
            if (! is_string($json)) {
                throw new RuntimeException;
            }
            $stage = 'SOURCE_SIZE';
            if (strlen($json) > StoryContent::MAX_BYTES) {
                throw new RuntimeException;
            }
            $stage = 'SOURCE_JSON';
            json_decode($json, true, 64, JSON_THROW_ON_ERROR);
            $stage = 'DEPENDENCIES';
            if (! class_exists(\DOMDocument::class) || ! is_callable('openssl_encrypt') || ! is_callable('openssl_decrypt') || ! is_callable('openssl_get_cipher_methods') || ! is_callable('hash_pbkdf2') || ! is_callable('random_bytes') || ! in_array('aes-256-cbc', openssl_get_cipher_methods(), true)) {
                throw new RuntimeException;
            }
            $stage = 'SOURCE_SCHEMA';
            $content->decode($json);
            if ($this->option('check')) {
                $this->info('PASS Source JSON, complete story schema and illustrations.');
            }
            $stage = 'ENCRYPTION';
            $probePassphrase = bin2hex(random_bytes(32));
            $probePackage = $transfer->encrypt('export-self-check', $probePassphrase);
            if ($transfer->decrypt($probePackage, $probePassphrase) !== 'export-self-check') {
                throw new RuntimeException;
            }
            unset($probePassphrase, $probePackage);
            if ($this->option('check')) {
                $this->info('PASS OpenSSL, hash/PBKDF2, random source and transfer encryption roundtrip.');
            }
            $stage = 'OUTPUT_EXISTS';
            clearstatcache(true, $output);
            if (file_exists($output) || is_link($output)) {
                throw new RuntimeException;
            }
            $stage = 'OUTPUT_DIRECTORY';
            $this->checkOutputDirectory(dirname($output));
            if ($this->option('check')) {
                $this->info('PASS Private output directory can create, write and remove a temporary probe; destination is absent.');
                $this->info('Preflight passed. No passphrase was requested and no story package was created.');

                return self::SUCCESS;
            }
            $stage = 'HIDDEN_INPUT';
            if (! $this->input->isInteractive()) {
                throw new RuntimeException;
            }
            $this->line('Use 32+ random ASCII characters (allowed length: 24–1024 bytes). Input stays hidden; no visible fallback is allowed.');
            $passphrase = $this->secret('New transfer passphrase (24+ bytes, hidden; save it separately)', false);
            if (! is_string($passphrase) || $passphrase === '') {
                throw new RuntimeException;
            }
            $stage = 'PASSPHRASE_LENGTH';
            $transfer->validatePassphrase($passphrase);
            $stage = 'HIDDEN_INPUT';
            $confirmation = $this->secret('Confirm transfer passphrase (hidden)', false);
            if (! is_string($confirmation) || $confirmation === '') {
                throw new RuntimeException;
            }
            $stage = 'PASSPHRASE_MISMATCH';
            if (! hash_equals($passphrase, $confirmation)) {
                throw new RuntimeException;
            }
            $stage = 'ENCRYPTION';
            $package = $transfer->encrypt($json, $passphrase);
            unset($passphrase, $confirmation);
            $stage = 'OUTPUT_CREATE';
            $handle = $this->createPrivateFile($output);
            if (! is_resource($handle)) {
                throw new RuntimeException;
            }
            $created = true;
            $stage = 'OUTPUT_WRITE';
            $this->writePackage($handle, $package);
            if (! @fflush($handle)) {
                throw new RuntimeException;
            }
            $stage = 'OUTPUT_CLOSE';
            $closed = @fclose($handle);
            $handle = false;
            if (! $closed) {
                throw new RuntimeException;
            }
            $complete = true;
            $this->info('Encrypted package created at storage/app/private/story.transfer.enc. Keep the passphrase separate.');

            return self::SUCCESS;
        } catch (Throwable) {
            $messages = [
                'SOURCE_PATH' => 'Source is missing, is not a regular file, or cannot be resolved by this PHP process.',
                'SOURCE_READ' => 'PHP cannot read the private source. Check your Windows account ACLs, PHP open_basedir and terminal restrictions.',
                'SOURCE_SIZE' => 'Source exceeds the 2,000,000-byte limit.',
                'SOURCE_JSON' => 'Source must be valid UTF-8 JSON without a byte-order mark. No source bytes were printed.',
                'DEPENDENCIES' => 'This PHP CLI requires DOM, OpenSSL with AES-256-CBC, hash/PBKDF2 and random_bytes. Run php -m and verify the Laragon CLI PHP selection.',
                'SOURCE_SCHEMA' => 'Source does not match the complete version-1 story schema, or an illustration is invalid. Required content includes 16 or 17 memories, the letter, interface copy, lists, chapter titles and one permitted SVG per memory. No field values were printed.',
                'HIDDEN_INPUT' => 'Secure hidden input was unavailable, empty or cancelled. Use an interactive Laragon PowerShell/CMD terminal and retry; do not pipe input or use --no-interaction. Verify Symfony Console\'s bundled hiddeninput.exe and shell_exec are available. Visible input fallback is disabled.',
                'PASSPHRASE_LENGTH' => 'Transfer passphrase must contain 24–1024 bytes. Use 32+ random ASCII characters saved separately. No input was printed; no package was created.',
                'PASSPHRASE_MISMATCH' => 'The two transfer passphrases do not match. Retry with the same value. Neither value was printed; no package was created.',
                'ENCRYPTION' => 'Transfer encryption or its self-check failed. Check PHP OpenSSL/hash support and local runtime restrictions. No private values or exception details were printed.',
                'OUTPUT_EXISTS' => 'story.transfer.enc already exists or is a symbolic link. It was not opened or overwritten. Move it to a protected backup location before exporting again.',
                'OUTPUT_DIRECTORY' => 'Cannot create, write or remove a private temporary file in the output directory. Check Windows ACLs, read-only folders, free space and runtime restrictions; Unix umask does not grant Windows permissions.',
                'OUTPUT_CREATE' => 'Cannot exclusively create story.transfer.enc. Check output-directory access, free space and whether another export created the destination. Existing files are never overwritten.',
                'OUTPUT_WRITE' => 'Cannot completely write or flush the encrypted package. Check available space and filesystem access.',
                'OUTPUT_CLOSE' => 'The filesystem could not close the completed write successfully.',
            ];
            $this->error('Export failed ['.$stage.']: '.$messages[$stage]);

            return self::FAILURE;
        } finally {
            if (is_resource($handle)) {
                @fclose($handle);
            }
            if ($created && ! $complete && ! @unlink($output)) {
                $this->warn('An incomplete encrypted destination may remain. Inspect it locally before retrying; the source was not changed.');
            }
        }
    }

    /** @return resource|false */
    protected function createPrivateFile(string $path): mixed
    {
        $mask = umask(0077);
        try {
            return @fopen($path, 'x+b');
        } finally {
            umask($mask);
        }
    }

    private function checkOutputDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            throw new RuntimeException;
        }
        $probe = $directory.'/.gift-export-check-'.bin2hex(random_bytes(12)).'.tmp';
        $handle = $this->createPrivateFile($probe);
        if (! is_resource($handle)) {
            throw new RuntimeException;
        }
        try {
            $this->writePackage($handle, 'probe');
            if (! @fflush($handle)) {
                throw new RuntimeException;
            }
        } finally {
            @fclose($handle);
            if (! @unlink($probe)) {
                throw new RuntimeException;
            }
        }
    }

    /** @param resource $handle */
    protected function writePackage(mixed $handle, string $package): void
    {
        $offset = 0;
        $length = strlen($package);
        while ($offset < $length) {
            $written = @fwrite($handle, substr($package, $offset));
            if ($written === false || $written === 0) {
                throw new RuntimeException;
            }
            $offset += $written;
        }
    }
}
