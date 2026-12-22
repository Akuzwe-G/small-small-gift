<?php

namespace App\Console\Commands;

use App\Support\StoryContent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class CheckProduction extends Command
{
    protected $signature = 'gift:production-check {--require-story : Also verify the encrypted story can be read}';

    protected $description = 'Check deployment settings without printing secrets, personal content or sending email';

    public function handle(StoryContent $content): int
    {
        $emails = config('gift.emails');
        $checks = [
            'Production environment' => $this->laravel->environment('production'),
            'Debug disabled' => config('app.debug') === false,
            'HTTPS application URL' => filter_var(config('app.url'), FILTER_VALIDATE_URL) && parse_url(config('app.url'), PHP_URL_SCHEME) === 'https',
            'Persistent PostgreSQL or MySQL database' => in_array(config('database.default'), ['pgsql', 'mysql'], true),
            'Two distinct valid allowlisted emails' => count(array_unique($emails)) === 2 && count(array_filter($emails, fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL) && ! str_ends_with($email, '@example.com'))) === 2,
            'Secure encrypted HttpOnly host-only session' => config('session.secure') && config('session.encrypt') && config('session.http_only') && ! config('session.domain') && config('session.same_site') === 'lax',
            'Shared sessions and rate-limit cache' => in_array(config('session.driver'), ['database', 'redis'], true) && in_array(config('cache.default'), ['database', 'redis'], true),
            'Private file serving disabled' => config('filesystems.disks.local.serve') === false,
            'SMTP configured with required TLS' => config('mail.default') === 'smtp' && config('mail.mailers.smtp.require_tls') && filled(config('mail.mailers.smtp.host')) && filled(config('mail.mailers.smtp.username')) && filled(config('mail.mailers.smtp.password')) && filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL),
        ];
        try {
            DB::connection()->getPdo();
            $checks['Database reachable'] = true;
        } catch (Throwable) {
            $checks['Database reachable'] = false;
        }
        if ($this->option('require-story')) {
            try {
                $content->load();
                $checks['Encrypted story readable'] = true;
            } catch (Throwable) {
                $checks['Encrypted story readable'] = false;
            }
        }
        foreach ($checks as $label => $passed) {
            $this->line(($passed ? 'PASS ' : 'FAIL ').$label);
        }
        $this->line(config('gift.send_mail') ? 'Login email delivery is enabled; no email was sent by this check.' : 'Login email delivery is disabled; no email was sent.');

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
