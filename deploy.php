<?php

namespace Deployer;

use Closure;
use RuntimeException;

require 'recipe/laravel.php';
require 'contrib/npm.php';

// Config
set('application', getenv('DEPLOYER_APP'));
set('repository', getenv('DEPLOYER_REPO'));
set('keep_releases', 3);
// The containers run as root, so the shared directories need no permission changes.
set('writable_mode', 'skip');
// The repository is public, so Titan never needs the runner's SSH key.
set('forward_agent', false);
// The deploy account has no Docker access. This root-owned helper runs a fixed list of
// operations in the Spark containers. See ops/titan/spark-release.
set('bin/release', 'sudo /usr/local/sbin/spark-release');

// Docker gives the containers their settings from /srv/spark-secrets/app.env, so releases have no .env.
set('shared_files', []);
add('shared_dirs', ['storage']);
add('writable_dirs', []);

// Hosts
host('prod')
    ->set('remote_user', getenv('DEPLOYER_USER'))
    ->set('hostname', getenv('DEPLOYER_HOSTNAME'))
    ->set('deploy_path', getenv('DEPLOYER_PATH'))
    ->set('port', (int) (getenv('DEPLOYER_PORT') ?: 22));

host('dev')
    ->set('remote_user', getenv('DEPLOYER_USER'))
    ->set('branch', 'dev')
    ->set('hostname', getenv('DEPLOYER_HOSTNAME'))
    ->set('port', (int) (getenv('DEPLOYER_PORT') ?: 22))
    ->set('deploy_path', getenv('DEPLOYER_PATH'));

// Deploy task sequence
task('deploy', [
    'version:prepare',
    'deploy:prepare',
    'composer:prepare',
    'deploy:vendors',
    'version:set',
    'artisan:storage:link',
    'artisan:view:cache',
    'artisan:config:cache',
    'artisan:migrate',
    'npm:install',
    'npm:run:prod',
    'deploy:symlink',      // ← symlink swap happens here
    'scheduler:restart',   // ← start scheduler in the new release directory
    'octane:reload',       // ← reload Octane workers to pick up new release
    'horizon:restart',     // ← graceful Horizon restart
    'reverb:restart',      // ← restart Reverb WebSocket server
    'deploy:unlock',
    'deploy:cleanup',      // ← last, so a failure here can't leave old code running
    'deploy:success',
]);

// Restart the scheduler shell so its working directory resolves to the new release.
// Otherwise it keeps running in the old release, which deploy:cleanup may remove.
task('scheduler:restart', function () {
    run('{{bin/release}} restart-scheduler');
});

// Reload Octane gracefully after symlink swap
// octane:reload sends SIGUSR1 to workers — zero-downtime reload
task('octane:reload', function () {
    run('{{bin/release}} reload-octane');
});

// Terminate Horizon — Docker restart policy brings it back automatically with new code
task('horizon:restart', function () {
    run('{{bin/release}} restart-horizon');
});

// Restart Reverb — Docker restart policy brings it back automatically with new code.
// Use restart (not stop) so the container is guaranteed to come back even if the
// long-lived process exits cleanly with a zero exit code.
task('reverb:restart', function () {
    run('{{bin/release}} restart-reverb');
});

// Inject Wire credentials before composer install
task('composer:prepare', function () {
    run(
        "printf '%s\\n' %secret% | {{bin/release}} composer-auth {{release_name}}",
        secret: escapeshellarg(getenv('WIRE_SECRET') ?: '')
    );
});

// Override the recipe task, which runs Composer on the host path.
task('deploy:vendors', function () {
    run('{{bin/release}} composer-install {{release_name}} 2>&1');
});

// Install npm dependencies and build frontend assets inside the container
task('npm:install', function () {
    run('{{bin/release}} npm-install {{release_name}}');
});

task('npm:run:prod', function () {
    run(
        "printf '%s\\n' %secret% | {{bin/release}} npm-build {{release_name}} "
        . escapeshellarg(getenv('SENTRY_ORG') ?: '') . ' '
        . escapeshellarg(getenv('SENTRY_PROJECT_ARRAY') ?: '') . ' '
        . escapeshellarg(get('version')),
        secret: escapeshellarg(getenv('SENTRY_TOKEN') ?: '')
    );
});

// Version tasks
task('version:prepare', function () {
    runLocally('php artisan version:absorb');
    $ver = runLocally('php artisan version:show --format=version-only --suppress-app-name');
    $commit = substr(runLocally('git rev-parse --verify HEAD'), 0, 6);
    $prefix = getenv('SENTRY_PREFIX');
    if ($prefix === false || $prefix === '') {
        throw new RuntimeException('SENTRY_PREFIX is required for a consistent Sentry release name');
    }
    set('version', $prefix . $ver . '+' . $commit);
    writeln('<info>' . get('version') . '</info>');
});

task('version:set', function () {
    $ver = get('version');
    run("echo {$ver} > {{release_path}}/VERSION");
    runLocally("echo {$ver} > VERSION.txt");
    run("echo {$ver} > {{release_path}}/public/VERSION.txt");
});

// Upload version.yml after code checkout
after('deploy:update_code', 'deploy:upload_version');
task('deploy:upload_version', function () {
    $localPath = __DIR__ . '/config/version.yml';
    $remotePath = '{{release_path}}/config/version.yml';
    if (! file_exists($localPath)) {
        writeln("<comment>⚠️ version.yml not found locally at {$localPath}, skipping upload.</comment>");

        return;
    }
    writeln('<info>Uploading version.yml to {{release_path}}</info>');
    upload($localPath, $remotePath);
});

// Override built-in artisan tasks: the recipe runs them on the host path, but PHP runs in the container.
function releaseArtisan(string $command): Closure
{
    return function () use ($command) {
        run('{{bin/release}} artisan {{release_name}} ' . $command);
    };
}

task('artisan:storage:link', releaseArtisan('storage:link'));
task('artisan:view:cache', releaseArtisan('view:cache'));
task('artisan:config:cache', releaseArtisan('config:cache'));
task('artisan:migrate', releaseArtisan('migrate'));

// Fix git safe.directory for the repo inside the container
after('deploy:vendors', 'deploy:version:prepare');
task('deploy:version:prepare', function () {
    run('{{bin/release}} trust-repo');
});

// Override the recipe task: old releases contain files owned by the container's root user.
task('deploy:cleanup', function () {
    run('cd {{deploy_path}} && if [ -e release ]; then rm release; fi');

    foreach (array_slice(get('releases_list'), get('keep_releases')) as $release) {
        run('{{bin/release}} remove-release ' . escapeshellarg($release));
    }
});

// The recipe task copies .env.example to .env when a release has none. Its example values would
// then apply to every setting that app.env leaves out.
task('deploy:env', function () {});

after('deploy:failed', 'deploy:unlock');
