# A Small Small Small Gift

A private Laravel 13 / Blade / Tailwind 4 / Alpine 3 storybook. Local development uses SQLite. Production uses managed PostgreSQL or MySQL. The complete story, private illustration SVGs and personal interface copy are stored together in an application-encrypted database record. The existing writing and visual design are preserved.

Nothing has been deployed and login email delivery remains disabled.

## Local setup

Requires PHP 8.3+, Composer, Node 22.12+, DOM and PDO SQLite. Production needs PDO PostgreSQL or PDO MySQL for the selected database.

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan gift:story:import
npm ci
npm run build
php artisan serve
```

On Windows, use `Copy-Item .env.example .env`, and create `database/database.sqlite` if it is missing before migrating. Do not replace an existing `.env` or regenerate an existing app key. The supplied working directory already has both real allowlist addresses configured locally and the encrypted story imported into its SQLite database.

The default import source is `storage/app/private/story.json`. This existing local file has been expanded to include the exact personal copy previously embedded in Blade and the original illustrations, as well as the unchanged memories and letter. **Transfer this current, complete file through the encrypted export process below, not an older memories-only JSON backup.** Version/schema validation prevents incomplete imports. A fresh checkout deliberately has no personal content; retrieve it through a private backup or the transfer process. There is no runtime fallback to the local JSON file, in production or development.

To deliberately replace a story after editing your own private source, use `php artisan gift:story:import --replace`. The file is never printed and is not removed by the importer. No import or export sends email.

## Persistence and access control

`private_stories.payload` contains only Laravel authenticated ciphertext, encrypted using the environment's `APP_KEY`. No personal JSON is stored in plaintext database columns. The import validates all sixteen memories, letter paragraphs, interface copy, chapter titles and illustration SVGs before writing. SVG validation excludes scripts, event handlers, external resources and other active content; text is escaped in Blade and interaction messages use Laravel's JavaScript escaping. The importer never evaluates uploaded PHP or Blade.

On a deployment or replica change, content, sessions, login tokens and rate limits remain in shared database storage. Missing, malformed or undecryptable content returns a generic 503 to authorized readers. Unauthorized readers are redirected before the story is queried. There is no public content API, file download route, registration endpoint or storage symlink. Local filesystem serving is explicitly disabled.

Both addresses come exclusively from `GIFT_SENDER_EMAIL` and `GIFT_RECIPIENT_EMAIL`. Every private request rechecks the current allowlist. Links expire after fifteen minutes, are stored as hashes, and are consumed atomically by a CSRF-protected confirmation POST. GET requests do not consume links. Sessions rotate at login and are invalidated on logout. Login requests are rate limited. All application responses carry no-store and noindex headers; private responses must never be cached at the CDN.

Progress, games, optional local synthesized sound and all original interactions remain unchanged. Joke interactions create no agreements, notifications or persistent records.

## Git and build privacy — complete this before connecting Cloud

The current working tree moves personal writing out of Blade and illustrations out of source files. Public assets contain only generic behavior and styling. `.env`, private JSON, transfer packages, databases, database dumps, logs and compiled views are ignored. `.env.example` and `.env.cloud.example` contain placeholders only. Do not upload private originals, attachments, backup views, build caches or a local database with your source.

**The pre-existing Git history contains personal template text. Updating files or adding `.gitignore` does not remove old commits. Do not push this existing history or connect it to Cloud.** Create a new private repository from the sanitized source snapshot. After reviewing and committing these sanitized working-tree changes locally, export only its current tree:

```sh
git archive --format=zip --output=../gift-clean-source.zip HEAD
```

Extract that archive into a new folder, review it for secrets and personal content, initialize a fresh Git repository there, and connect only the new private repository to Cloud. The archive has no `.git` history, ignored files or private story. Keep the source archive private too. If the earlier history was already pushed, deleting files in a new commit is insufficient: restrict the old repository and arrange a coordinated history cleanup. Do not rewrite shared history blindly.

Before committing, inspect `git status --short` and `git diff --cached --name-only`. No `storage/app/private` payload, actual `.env`, SQL dump, transfer package or public personal asset should be staged. Tracked placeholder `.gitignore` files are harmless. Never use `git add -f` on ignored private files. The application should be deployed from sanitized source only; private content is imported separately after approval.

## Laravel Cloud setup — only after deployment approval

Cloud's filesystem is ephemeral, so local SQLite and local story files are unsuitable for production. Use the encrypted database implementation in this app. Cloud supports shared database sessions/cache and manages the database connection variables when a database is attached. See the [Cloud Laravel guide](https://laravel.com/cloud/docs/deploy-guides/laravel).

1. Create the Cloud application from the clean private repository. Keep automatic deployments off until you approve the production configuration. Choose PHP 8.3+ and Node 22.12+.
2. Attach **Serverless Postgres** or **Laravel MySQL** in the same region. Select `DB_CONNECTION=pgsql` or `mysql` accordingly. Keep Cloud's injected host, port, database name, username and password. Remove local `DB_URL`/`DB_DATABASE` overrides; custom variables override Cloud's injected values. Both databases use the same portable migrations. Do not expose a public database endpoint just to import the story.
3. Use `.env.cloud.example` as the configuration checklist. Set the actual two allowlist emails through Cloud's environment settings or Secrets, never in Git. Set `APP_ENV=production`, `APP_DEBUG=false`, and the canonical HTTPS `APP_URL` for the one domain readers will use. Cloud provisions TLS for domains. Keep its stable production `APP_KEY` separate from your local key and back it up in your password manager. **Never run key:generate as a build/deploy command.**
4. Use `SESSION_DRIVER=database`, `CACHE_STORE=database`, `SESSION_LIFETIME=60`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax` and `SESSION_DOMAIN=null`. Production forces secure, encrypted, HttpOnly, host-only cookies and disables debug output. It refuses SQLite, ephemeral sessions/cache and enabled login delivery through non-SMTP transports. HTTP is redirected to the canonical HTTPS host; unexpected hosts are rejected. Laravel's installed framework automatically recognizes Cloud's proxies; do not broadly trust arbitrary proxies on another host. `/up` permits Cloud's internal health-check host but returns no personal content.
5. PostgreSQL defaults to `sslmode=require` in production. Keep any stronger provider-supplied SSL configuration. For external PostgreSQL with a trusted CA, use `DB_SSLMODE=verify-full` and `DB_SSLROOTCERT` as required by that provider. MySQL certificate verification stays enabled; provide `MYSQL_ATTR_SSL_CA` when your provider supplies a CA. Use the provider's supported private connection configuration rather than disabling verification to fix connection errors.
6. Keep `GIFT_SEND_MAIL=false`. Configure SMTP now, but enable delivery only after explicit approval. Use `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtp`, `MAIL_PORT=587`, the provider's host/username/password and a verified `MAIL_FROM_ADDRESS`. STARTTLS is required in production. For a provider requiring implicit TLS, use `MAIL_SCHEME=smtps` and port 465. Keep certificate verification enabled. Set SPF/DKIM as your email provider requires. Passwords belong in Cloud Secrets. There is no log-mail fallback in production. Synchronous delivery needs no queue worker.
7. Set `LOG_CHANNEL=stderr`, `LOG_LEVEL=warning`. Keep analytics and optional request/error monitoring disabled unless configured to exclude private bodies, links and data. Restrict Cloud account access and enable MFA. Login-link paths contain bearer secrets: do not export them to analytics, log drains or support tickets.

Use these **build commands** (do not import content during a build):

```sh
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
npm ci
npm run build
php artisan optimize
```

Use these **deploy commands** after approval:

```sh
php artisan migrate --force
php artisan gift:production-check
```

The readiness command checks settings and database connectivity without printing credentials, content or sending email. It intentionally does not require a story on the initial release. Cloud runs deploy commands before switching traffic; filesystem writes there do not persist. Do not add `storage:link`, `key:generate`, or an unconditional story import/replacement. Environment changes require redeployment. Cloud's [environment documentation](https://laravel.com/cloud/docs/environments) covers builds, deploys, console sessions and variable handling.

## Exactly how to securely transfer the story

Do this only after deployment approval and after the managed database migrations have run. Your local plaintext stays on your computer. Production receives a passphrase-encrypted package, decrypts it in memory and writes new ciphertext using the **production** app key. The local app key is never transferred.

1. **Create the package locally**, from the application root:

   ```sh
   php artisan gift:story:export
   ```

   Enter and confirm a new randomly generated transfer passphrase of at least 24 characters (for example, 32+ random characters saved in your password manager). Both prompts are hidden. Do not reuse either app key or an account password. The command validates the complete current JSON and writes `storage/app/private/story.transfer.enc` with restrictive Unix permissions; on Windows keep the directory under your account's restrictive ACL. It never prints the story or passphrase and refuses to overwrite an existing package. Move an older package to a secure backup location before creating a new one.

2. **Upload only the encrypted `.enc` package** to a **private** Laravel Object Storage/R2 or private S3 bucket. A temporary private bucket is sufficient; it is not needed by the running application after import. Keep public visibility disabled. You do not need to install a storage SDK in the application because the importer uses a temporary HTTPS GET. The [Cloud object storage guide](https://laravel.com/cloud/docs/resources/object-storage) explains bucket visibility and local client credentials.

   For an exact CLI option, use the official AWS CLI on your own computer. Obtain the bucket's endpoint, bucket name and temporary access-key credentials from Cloud's bucket settings. Configure a separate `gift-transfer` profile with `aws configure --profile gift-transfer` (region `auto` for R2); do not put credentials in command arguments or the repository. Replace the uppercase placeholders below with the bucket name and HTTPS endpoint, with no angle brackets:

   ```sh
   aws --profile gift-transfer --region auto --endpoint-url https://YOUR-R2-ENDPOINT s3 cp storage/app/private/story.transfer.enc s3://YOUR-PRIVATE-BUCKET/imports/story.transfer.enc --content-type application/octet-stream
   aws --profile gift-transfer --region auto --endpoint-url https://YOUR-R2-ENDPOINT s3 presign s3://YOUR-PRIVATE-BUCKET/imports/story.transfer.enc --expires-in 300
   ```

   Do not pass per-object ACL flags to R2. Copy the resulting five-minute HTTPS URL from your trusted local terminal. Do not share it in chat, Git, build settings or support logs. The URL gives temporary access to ciphertext; keep the passphrase separately in your password manager.

3. **Import in the running production environment.** In Cloud, select the correct production environment, open **Commands → Open console**, and run:

   ```sh
   php artisan gift:story:import --encrypted --download --force
   ```

   Paste the signed URL into its hidden prompt, then enter the separate transfer passphrase into its hidden prompt. Use the interactive console, not a non-interactive one-off command. Neither value belongs on the shell command line. The importer accepts only HTTPS, does not follow redirects, caps package size and times out failed downloads. It decrypts and validates in memory and writes only application-encrypted ciphertext to the database. It does not save plaintext on production disk, print personal content, send mail or automatically remove your source. Do not `cat` or `echo` the JSON, passphrase or download URL in a Cloud console: console output/history can be retained. Limit console access to trusted administrators.

   Expected success output: `Private story imported and encrypted. No content was printed.` If a record already exists, the command fails safely; only add `--replace` when intentionally updating it. Production refuses unencrypted imports and requires `--force`. For a privately mounted encrypted file, the equivalent is `php artisan gift:story:import /private/path/story.transfer.enc --encrypted --force`.

4. **Verify without exposing content or sending mail:**

   ```sh
   php artisan gift:production-check --require-story
   ```

   Confirm all checks pass and delivery is still disabled. An unauthenticated `/gift` request must redirect to `/`; `/story.json`, `/storage/story.json`, `/storage/app/private/story.json` and `/story.transfer.enc` must return 403/404. After mail approval, test actual links and the full experience with the two approved accounts. Redeploy once and verify the encrypted story is still readable to confirm persistence.

5. **Remove temporary transfer access.** Delete the temporary object, revoke the temporary bucket access key, clear the signed URL from the clipboard, and remove the transfer package when no longer needed. Deleting an R2 object may be irreversible; keep your independent encrypted backup first. Retain the complete local JSON only in protected local storage or an encrypted backup, never in Git. Expiry of a signed URL alone does not delete the object. The production app continues to read its database and no longer needs the temporary bucket or passphrase.

## Backups and key management

Back up the managed database and the matching production `APP_KEY` separately; both are needed to recover encrypted content. Cloud resource credentials and the app key must remain stable across deployments/replicas. Losing the key makes existing ciphertext unreadable; restore the matching key or re-import your private source. When rotating a key, retain required old keys securely through Laravel's `APP_PREVIOUS_KEYS`, re-import with `--replace` under the new key, verify readability, and plan session invalidation before retiring old keys. Do not copy production resources, keys or personal content into preview environments.

## Verification

```sh
php artisan test
npm run build
php vendor/bin/pint --test
```

The tests use synthetic public-safe data, fake mail and temporary files. They cover ciphertext storage and exact roundtrips, import validation and overwrite protection, separate transfer encryption, wrong-passphrase rejection, private download import, secure production settings, missing-content failure, allowlists, expiry/replay, logout, rate limits and unauthenticated direct URLs. An optional local test additionally verifies every real memory and letter paragraph without printing it. CI runs against SQLite, PostgreSQL and MySQL using service databases and synthetic data; it never needs personal content or production credentials. Managed Cloud connectivity and real SMTP delivery must be verified later in the approved environment.
