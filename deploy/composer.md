# Composer for Gulkinnos deployments

Install an independent Composer PHAR before bootstrapping or deploying the revision that uses it. Composer 2.11.4 was tested in the separate 3D Lab dry run with PHP 8.6.1; verify Gulkinnos separately as described below. Download from Composer and verify against its [published release checksum](https://getcomposer.org/download/) before installation. The directory and PHAR must remain root-owned and not writable by `deploy` or the web worker. PHP reads the PHAR, so it need not be executable. Do not self-update it as `deploy`; review security releases and repeat this verified installation with a supported version when updating it.

```sh
(
set -eu
composer_tmp=$(mktemp -d)
trap 'rm -rf -- "$composer_tmp"' EXIT
curl --fail --location --compressed --output "$composer_tmp/composer.phar" https://getcomposer.org/download/2.11.4/composer.phar
printf '%s  %s\n' '564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de' "$composer_tmp/composer.phar" | sha256sum -c -
sudo install -d -o root -g root -m 0755 /opt/gulkinnos-composer
sudo install -o root -g root -m 0644 "$composer_tmp/composer.phar" /opt/gulkinnos-composer/composer.phar
sudo -H -u deploy /usr/bin/php8.6 /opt/gulkinnos-composer/composer.phar --version
)
```

The service uses this PHAR for its staged `update gulkinnos/resume` and `check-platform-reqs`; it does not use the system Composer or the other application's PHAR. The `deploy` account needs read and traverse access to the PHAR, a writable Composer home/cache, network and SSH access to the configured repositories, and the existing PHP extensions, Git and unzip needed by the locked packages. The unit's `ProtectSystem=full` permits reading `/opt`; keep the PHAR outside the checkout and staging tree. Test with the actual service identity and PHP configuration. Installation alone does not start or restart a service.

For a production preflight, use a private temporary copy of the intended release, run the same two Composer commands shown in `scripts/deploy-updates.sh` as `deploy` with the unit's `GIT_SSH_COMMAND` and PATH, and inspect stderr for deprecations without disabling warnings. This update resolves the résumé package and can access private repositories; avoid printing credentials. Do not run it in the live checkout. After an authorized release, inspect `sudo journalctl -u gulkinnos-deploy.service` for the Composer version, deprecations and successful completion. A `--version` check alone does not exercise dependency resolution.

The service executes the script currently in the live checkout, not the script in the target revision. When upgrading an existing installation through the normal service, the first release that introduces this change therefore still runs the previous script and system Composer; the dedicated PHAR is used on the following deployment. Install and preflight the PHAR before that first release. Alternatively, the documented bootstrap procedure runs the target script for the first release, but it performs a deployment and requires authorization. Installing the PHAR does not require a unit change or restart.

To roll back the application change, follow the failed-deployment recovery procedure and restore a compatible prior host revision; its script uses `/usr/bin/composer` and may emit the original notices. If only the dedicated PHAR needs rollback, reinstall a previously verified compatible PHAR at the same path as root and repeat the preflight. Keep the PHAR in place while any deployed script references it; remove it only after reverting those scripts and confirming no deployment is running.
