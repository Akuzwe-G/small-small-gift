# A Small Small Small Gift

A private Laravel 13 / Blade / Tailwind 4 / Alpine 3 storybook. Local development uses SQLite. Production uses managed PostgreSQL or MySQL. The complete story, private illustration SVGs and personal interface copy are stored together in an application-encrypted database record. The existing writing and visual design are preserved.

The deployed production application is managed separately. The cinematic redesign described below is prepared locally; it has not been deployed and no mail has been sent while developing it.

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

The cinematic player has an opening, sixteen individually composed memories, an assessment, the complete letter and a closing scene. Reading durations depend on the rendered word count and mood; quiet memories get slower pacing. Long scenes gently move through their text and cannot advance until the final paragraph has been visible for at least 3.5 seconds. Hold any non-interactive reading area to pause; release to resume. The explicit pause control and Space key provide another way to linger. Manual scrolling, game interactions, inactive tabs and the chapter dialog pause progression. After an interaction, choose Resume when ready. Arrow keys and the chapter browser support manual navigation. The final letter never advances automatically: open it, read it at your own pace and choose Finish the gift. Reduced-motion mode starts with automatic playback paused and removes animation and parallax; the reader may explicitly resume the timer.

All original memories, letter paragraphs, game responses, assessment text and joke interactions are preserved. Joke interactions create no agreements, notifications or persistent records. Optional ambient tones and soft interaction sounds are synthesized locally and stay off until the reader enables sound. Background audio is suspended when the tab loses visibility or focus. No external media or font services are used.

## Cinematic redesign and private artwork update

Each memory has its own layout: delivery desk, project timeline, split debate, open notebook, idea constellation, lunch receipt, intimate butterfly scene, travel journal, birthday vignette, unadorned typography, airmail postcard, greenhouse, subscription ledger, product workbench, construction scene and night-time trust scene. The original character identities are retained, with new poses, expressions, outfits, environments and animated layers in all sixteen SVGs. Generic animation code and styling live in source; the personal illustration paths and all writing remain in encrypted content.

The new private source is `storage/app/private/story.cinematic.json`. It has already been validated and imported into the **local SQLite database only**. The original `story.json`, existing exported package, production database, SMTP settings, allowlist and APP_KEY are untouched. Keep both private sources and encrypted backups outside Git. The illustration preparation script is also private and ignored; do not force-add it to Git or public assets.

The schema remains version 1. The optional `artwork_revision: 2` marker is informational, and the artwork uses only the SVG elements and attributes already accepted by the importer. New code works with the currently deployed story and its original illustrations. There is no database migration or key rotation for this redesign.

After approving the local redesign, deploy the sanitized code with the existing Cloud build/deploy configuration. Then transfer the enhanced art as a separate encrypted content update. If `story.transfer.enc` already exists, move it to a **new protected backup filename** first; never overwrite your only backup. From the local application root:

```powershell
php artisan gift:story:export storage/app/private/story.cinematic.json --check
php artisan gift:story:export storage/app/private/story.cinematic.json
```

Enter a new 32+ random ASCII-character transfer passphrase at the hidden prompts and save it separately. The resulting package is still `storage/app/private/story.transfer.enc`. Transfer only that encrypted package using the same restricted temporary-file/Base64 console procedure used for the original import. For this intentional artwork update, use the existing importer with **--replace** in the same Cloud interactive console session:

```sh
php artisan gift:story:import "$package" --encrypted --force --replace
php artisan gift:production-check --require-story
```

Here `$package` is the restricted temporary file created by that transfer procedure. Verify its SHA-256 against the local encrypted package before import and remove the temporary file afterwards using the cleanup trap below. This replaces only the encrypted story record; it does not reset any database, change keys, touch login sessions or send email. The current writing is identical to the original writing, verified by tests. For rollback, the original protected `story.json` can be exported and deliberately re-imported using the same mechanism. Code can be deployed and rolled back independently of the artwork.

For a **console-only transfer**, open the approved production environment's interactive console and run the following complete block first. It waits for encrypted Base64 input without echoing it. It imports only after a checksum match and removes its restricted temporary file on success, error or a catchable interruption. Forced termination cannot guarantee cleanup.

```sh
(
  set -eu
  umask 077
  terminal_state=$(stty -g)
  transfer_dir=$(mktemp -d /tmp/gift-import.XXXXXXXX)
  package="$transfer_dir/story.transfer.enc"
  cleanup() {
    stty "$terminal_state" 2>/dev/null || true
    rm -f -- "$package"
    rmdir -- "$transfer_dir"
  }
  trap cleanup EXIT
  trap 'exit 130' INT
  trap 'exit 143' HUP TERM
  printf 'Paste wrapped Base64, then press Ctrl+D on an empty line.\n'
  stty -echo
  base64 --decode > "$package"
  stty "$terminal_state"
  printf '\nPaste the local SHA-256 hash (64 characters): '
  IFS= read -r expected_hash
  case "$expected_hash" in ''|*[!0-9a-fA-F]*) exit 1 ;; esac
  [ "${#expected_hash}" -eq 64 ]
  printf '%s  %s\n' "$expected_hash" "$package" | sha256sum --check --status
  printf 'Checksum verified. Importing the approved artwork update.\n'
  php artisan gift:story:import "$package" --encrypted --force --replace
  php artisan gift:production-check --require-story
)
```

When that console is waiting, run these commands **locally in Windows PowerShell**. They encode only the encrypted package and copy wrapped Base64 to the clipboard without printing it:

```powershell
Set-Location 'C:\laragon\www\small-small-gift'
$giftPackage = (Resolve-Path -LiteralPath 'storage/app/private/story.transfer.enc').Path
(Get-FileHash -LiteralPath $giftPackage -Algorithm SHA256).Hash
$giftBase64 = [Convert]::ToBase64String([IO.File]::ReadAllBytes($giftPackage), [Base64FormattingOptions]::InsertLineBreaks)
Set-Clipboard -Value ($giftBase64.Replace("`r`n", "`n") + "`n")
Remove-Variable giftBase64
```

Paste into the waiting Cloud console, press Ctrl+D on an empty line, enter the displayed local hash, then enter the transfer passphrase only at the importer's hidden prompt. Never put the passphrase on the shell command line or in a transcript. After completion, clear the clipboard locally with `Set-Clipboard -Value ''`. Keep your independent encrypted backup and verify the production gift with an allowlisted account. This flow needs no AWS CLI, bucket, extra service or application changes for transfer.

For local review, use the existing email-link authentication flow; do not enable development email without approval. Reloading the story resets reading/game state. Check the hold gesture, pause/resume, scrolling, chapter navigation, all games, optional audio, reduced motion and the full letter on desktop and mobile before approving deployment.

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
npm test
npm run build
php vendor/bin/pint --test
```

The tests use synthetic public-safe data, fake mail and temporary files. They cover ciphertext storage and exact roundtrips, import validation and overwrite protection, separate transfer encryption, wrong-passphrase rejection, private download import, secure production settings, missing-content failure, allowlists, expiry/replay, logout, rate limits and unauthenticated direct URLs. JavaScript tests cover automatic progression, independent pause reasons, held pointers, manual scrolling, background tabs, reduced motion, chapter navigation, every game action and the final letter remaining open. Optional local tests additionally verify every real memory and letter paragraph, new artwork validity, unique layouts and absence of private writing/artwork in public bundles without printing content. CI runs against SQLite, PostgreSQL and MySQL using service databases and synthetic data; it never needs personal content or production credentials. Managed Cloud connectivity and real SMTP delivery must be verified in the approved environment.
