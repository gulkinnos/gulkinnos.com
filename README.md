# gulkinnos.com

Laravel serves the original landing page at `/`, a Blade sign-in screen at `/login`, and the Composer-installed résumé manager at `/admin/resumes`. The public résumé is available at `/resume` after you publish one. Each published résumé has its own URL and a print view for printing or saving as PDF.

## Install the private Composer dependency

The site installs `gulkinnos/resume` from the separate private Git repository at `git@github.com:gulkinnos/gulkinnos-resume.git`. `composer.lock` pins the module to a specific commit. To install after the private repository exists, give your Git client read access through an authorized SSH key. A deployment machine can use a read-only GitHub deploy key for that repository.

Before the private remote exists, run Composer with a temporary Git URL rewrite from this host checkout. It uses the committed tree in the sibling `gulkinnos-resume` checkout and applies only to the command below.

```sh
resume_repo="$(cd ../gulkinnos-resume && pwd)"
GIT_CONFIG_COUNT=1 \
GIT_CONFIG_KEY_0="url.file://${resume_repo}.insteadOf" \
GIT_CONFIG_VALUE_0="git@github.com:gulkinnos/gulkinnos-resume.git" \
composer install
```

Once the private remote has the locked commit, use `composer install` directly. To take a newer module revision, run `composer update gulkinnos/resume` with read access and review the resulting lockfile change.

## Run locally

Use PHP 8.3 or newer with `pdo_mysql`, Composer, and Node.js 20.19 or newer within the 20.x series, or Node.js 22.12 or newer. Create a local MySQL database and set the connection in your local configuration after copying the example. Set `DB_CONNECTION=mariadb` for MariaDB.

```sh
cp -n .env.example .env
php artisan key:generate
php artisan migrate
npm ci --ignore-scripts
npm run build
php artisan admin:create
php artisan serve
```

Open [the landing page](http://127.0.0.1:8000/) or [sign in](http://127.0.0.1:8000/login) to manage résumés. Generate an application key only for a new environment. For frontend development, run `npm run dev` alongside Laravel.

Run `vendor/bin/phpunit` after the asset build. The host tests use in-memory SQLite and cover the landing page, host authentication, package access, and host asset resolution. The module's feature tests run in its own checkout.

## Frontend assets

The application owns the npm dependencies and Vite build. The landing route serves [the original HTML](resources/landing.html) directly, with its original inline stylesheet and CSP. The saved browser snapshot contained a hosting-provider analytics script injected into its response. The preserved page source matches the live HTML without that injected script.

| Page | Asset entries |
| --- | --- |
| Landing | Its original stylesheet |
| Sign-in | Host Fomantic CSS |
| Public résumé | Host Fomantic CSS, package screen CSS and print CSS |
| Résumé administration | Host Fomantic CSS, package admin CSS and interaction scripts where needed |
| Résumé editor | Administration assets and the host jQuery/Fomantic checkbox entry |
| Analytics | Administration CSS and a separate Chart.js entry when data is present |

Vite bundles the selected Fomantic modules with their local fonts and icons. The production CSP allows same-origin scripts and styles and the data fonts and icons embedded by Fomantic. Destructive confirmations use the browser dialog element with Fomantic styling and a server-rendered confirmation page as the fallback. The public résumé and print view are server-rendered.

The dashboard counts successful public résumé GET requests by résumé and calendar day in the application timezone. Print routes and HEAD requests do not increase the count. The feature stores aggregate counts without a visitor identifier or tracking cookie. Set `RESUME_TRACK_VIEWS=false` to disable collection and the analytics display.

Vite uses the assets installed under `vendor/gulkinnos/resume/resources/assets`. The host maps those paths in `config/resume.php`. Install the Composer dependencies before starting Vite or running the frontend build.

## Production build

Run `composer install --no-dev --optimize-autoloader`, `npm ci --ignore-scripts`, and `npm run build` from the project root. Serve Laravel's `public/` directory over HTTPS and include `public/build` in the release. Configure the production environment with its own application key, database, `APP_ENV=production`, `APP_DEBUG=false`, and `SESSION_SECURE_COOKIE=true`. Run `php artisan migrate --force` against the target database.
