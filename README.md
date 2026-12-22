# A Small Small Small Gift

A private Christmas storybook using Laravel 13, Blade, Tailwind 4, Alpine 3 and SQLite. Includes sixteen memories, original SVG characters, interactive games, an assessment and a sealed letter. All artwork and optional synthesized audio are local; there are no external tracking services.

## Local setup

Requires PHP 8.3+, Composer, Node 22.12+ and PHP SQLite extensions.

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm ci
npm run build
php artisan serve
```

On Windows use `Copy-Item .env.example .env`. Create `database/database.sqlite` if missing before migrating. The current working directory already includes private content in `storage/app/private/story.json`. This file, database, sessions, logs and `.env` are intentionally ignored by Git. Transfer the content separately over a secure channel when moving the app. Never commit the personal brief or private content to a public repository. Story rendering tests require this local private file.

Set `GIFT_SENDER_EMAIL` and `GIFT_RECIPIENT_EMAIL` in `.env`. Bill's provided address is configured only in the current local `.env`. Replace Gisele's placeholder before real use. There is no registration. Every private request checks the current allowlist, so removing an address also revokes existing session access.

## Email and access

`GIFT_SEND_MAIL=false` prevents all login email generation, including logs. No email has been sent during development. Obtain approval before enabling it.

After approval, set `MAIL_MAILER=log` and `GIFT_SEND_MAIL=true` for local testing. Request a link at `/`, retrieve it from the private `storage/logs/laravel.log`, open it and confirm. The log contains a sign-in secret: keep it private and delete it after testing. For production configure SMTP using `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME` and a verified `MAIL_FROM_ADDRESS` instead of the log transport.

Links expire in 15 minutes, are stored only as SHA-256 hashes, are invalidated by newer requests, and are consumed atomically. GET requests do not consume links, protecting against email scanners. Confirmation and logout use CSRF-protected POST requests. Sessions rotate at login and are invalidated at logout. Login requests are rate limited and return the same message for unknown and permitted addresses.

All personal content and artwork are served inside the protected `/gift` response. Private text never enters public JavaScript or assets. Progress and joke interactions are held only in page memory and reset on reload. Chapters unlock as the reader advances; nothing advances while reading. Sound starts off and reduced motion disables animation. The lunch interaction creates no record, agreement or notification.

## Verification

```sh
php artisan test
npm run build
vendor/bin/pint --test
```

Check desktop, mobile, keyboard navigation and reduced motion. Follow all memories with Next and Previous; revisit unlocked chapters. Try both PHP/React options and quiz answers, the notebook, focus game, mock invoice, tiny journey, birthday box, certificate, letter and close button. Confirm sound is silent until enabled. Test `/gift` and direct private file paths from an unauthorized browser.

## Secure deployment — approval required

Do not deploy or publish until Gisele approves the final version. Use a private VPS or managed Laravel host with HTTPS. Configure the document root to **public/** only. Never expose the repository root, storage, `.env`, SQLite files or logs.

1. Install production dependencies with `composer install --no-dev --optimize-autoloader`; build assets with `npm ci` and `npm run build`.
2. Transfer private JSON separately. Use an absolute SQLite path outside public. Give the application account only the necessary access to the database, storage and bootstrap/cache. Keep encrypted private backups.
3. Set `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, a new production `APP_KEY`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `SESSION_ENCRYPT=true`, `SESSION_DRIVER=database`, `SESSION_LIFETIME=60` and `CACHE_STORE=database`. Configure trusted proxies correctly if TLS terminates upstream.
4. Set the two approved addresses and production SMTP credentials. Enable `GIFT_SEND_MAIL=true` only after approval.
5. Run `php artisan migrate --force`, `php artisan config:cache`, `php artisan route:cache` and `php artisan view:cache`. Rebuild configuration caches after allowlist or mail changes.
6. Enforce HTTPS and HSTS at the web server. Avoid logging login URLs or request bodies: links contain bearer secrets. Ensure monitoring and error services do not export private content. Do not add analytics.
7. Verify unauthorized and revoked users cannot read private pages, storage or backups. Test expiration, replay, logout and delivery to both approved accounts. Keep dependencies patched and periodically remove expired login rows and old sessions/logs.

Robots exclusion and noindex headers discourage indexing; authentication provides privacy. Anyone with an unused email link can authenticate, so secure both mailboxes and avoid sharing links or screenshots containing private text.
