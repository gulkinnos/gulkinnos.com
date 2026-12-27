#!/usr/bin/env bash
set -Eeuo pipefail
umask 027

state=/var/lib/gulkinnos-deploy
stage=''

write_status() {
    printf '%s\n' "$1" > "$state/status.$$.tmp"
    mv -f -- "$state/status.$$.tmp" "$state/status"
}

finish() {
    local exit_code=$?
    if [[ -n "$stage" ]]; then
        rm -rf -- "$stage" || echo "Unable to remove temporary build: $stage" >&2
    fi
    if (( exit_code == 0 )); then
        write_status Completed
    else
        write_status Failed
    fi
    exit "$exit_code"
}

# The unit runs as deploy. Keep the function in memory while Git updates this file.
main() {
    cd /var/www/gulkinnos-app
    local php=/usr/bin/php8.6
    local composer=/opt/gulkinnos-composer/composer.phar
    local current target database backup module_revision

    exec 9>"$state/deploy.lock"
    flock -n 9 || { echo 'Another deployment is running.' >&2; exit 1; }
    trap finish EXIT
    trap 'exit 143' TERM
    trap 'exit 130' INT
    write_status Running

    if [[ -n $(git status --porcelain --untracked-files=no) ]]; then
        echo 'Tracked changes exist in the production checkout.' >&2
        exit 1
    fi

    current=$(git rev-parse HEAD)
    git fetch --no-tags origin refs/heads/main:refs/remotes/origin/main
    target=$(git rev-parse refs/remotes/origin/main)
    git merge-base --is-ancestor "$current" "$target" || {
        echo 'The release would move production away from its current history.' >&2
        exit 1
    }

    [[ -r "$composer" ]] || { echo "Dedicated Composer PHAR is not readable: $composer" >&2; exit 1; }
    "$php" "$composer" --version --no-interaction

    echo "Preparing release $target (current: $current)"
    stage=$(mktemp -d "$state/stage.XXXXXX")
    git archive "$target" | tar -x -C "$stage"

    (
        cd "$stage"
        "$php" "$composer" update gulkinnos/resume --no-dev --prefer-dist --no-interaction --optimize-autoloader
        "$php" "$composer" check-platform-reqs --no-dev
        npm ci --include=dev --ignore-scripts
        npm ci --prefix vendor/gulkinnos/files
        npm run build
        test -s public/build/manifest.json
    )
    module_revision=$(cd "$stage" && "$php" -r 'require "vendor/autoload.php"; echo Composer\InstalledVersions::getReference("gulkinnos/resume");')
    [[ "$module_revision" =~ ^[a-f0-9]{40}$ ]] || { echo 'Could not determine the resolved résumé package revision.' >&2; exit 1; }
    echo "Resolved résumé package: $module_revision"

    # Obtain the effective database name without printing credentials or parsing .env in Bash.
    database=$("$php" -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $db = $app["db"]->connection();
        if ($db->getDriverName() !== "mysql" || $db->getConfig("host") !== "127.0.0.1"
            || (int) $db->getConfig("port") !== 3306 || $db->getConfig("unix_socket")) {
            fwrite(STDERR, "Expected the production MySQL listener at 127.0.0.1:3306.\n");
            exit(1);
        }
        echo $db->getDatabaseName();
    ')
    [[ "$database" =~ ^[a-zA-Z0-9_]+$ ]] || { echo 'Unexpected database name.' >&2; exit 1; }

    echo 'Entering maintenance mode. A failure from this point requires SSH recovery.'
    "$php" artisan down --render='errors::503' --retry=60

    mkdir -p -m 700 "$state/backups"
    chmod 700 "$state/backups"
    backup=$(mktemp -d "$state/backups/$(date -u +%Y%m%dT%H%M%SZ).XXXXXX")
    chmod 700 "$backup"
    printf '%s\n' "$current" > "$backup/host-revision"
    "$php" -r 'require "vendor/autoload.php"; echo Composer\InstalledVersions::getReference("gulkinnos/resume"), PHP_EOL;' > "$backup/module-revision"
    cp .env "$backup/production.env"
    chmod 600 "$backup/production.env"
    tar -czf "$backup/frontend.tar.gz" public/build
    mysqldump --login-path=gulkinnos-deploy --host=127.0.0.1 --port=3306 --protocol=TCP \
        --single-transaction --quick --no-tablespaces --set-gtid-purged=OFF "$database" > "$backup/mysql.sql"
    test -s "$backup/mysql.sql"
    (
        cd "$backup"
        sha256sum host-revision module-revision production.env frontend.tar.gz mysql.sql > SHA256SUMS
        sha256sum -c SHA256SUMS
    )
    echo "Backup verified: $backup"

    # Clear the old bootstrap caches while the old application can still boot.
    "$php" artisan config:clear
    "$php" artisan route:clear
    "$php" artisan event:clear
    "$php" artisan view:clear
    "$php" artisan clear-compiled

    git checkout --detach "$target"
    # Preserve destination group inheritance and group read access for the FPM worker.
    rsync -a --no-owner --no-group --chmod=Dg+rx,Dg+s,Fg+r,o-rwx --delete "$stage/vendor/" vendor/
    rsync -a --no-owner --no-group --chmod=Dg+rx,Dg+s,Fg+r,o-rwx --delete "$stage/public/build/" public/build/
    test -s public/build/manifest.json

    "$php" artisan package:discover
    "$php" artisan migrate --force --no-interaction
    "$php" artisan cache:clear
    "$php" artisan config:cache
    "$php" artisan event:cache
    "$php" artisan route:cache
    "$php" artisan view:cache
    "$php" artisan queue:restart
    "$php" artisan up
    echo "Deployment completed: host $target, résumé $module_revision"
}

main "$@"
