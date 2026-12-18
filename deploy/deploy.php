<?php

declare(strict_types=1);

namespace Deployer;

use function escapeshellarg;
use function vsprintf;

require 'recipe/yii.php';

set('repository', 'git@github.com:fetus-hina/stat.ink.git');
set('shared_dirs', [
    'runtime/logs',
    // The serial number of the C-MDS copy (passkey-aaguid/update)
    'runtime/passkey-aaguid',
]);
set('writable_dirs', [
    'runtime',
    'runtime/logs',
    'runtime/passkey-aaguid',
]);
add('shared_files', []);

set('bin/make', static fn (): string => which('make'));
set('bin/npm', static fn (): string => which('npm'));
set('branch', 'master');
set('composer_options', '--verbose --prefer-dist --no-progress --no-interaction');
set('http_user', '{{remote_user}}');
set('nproc', 2);
set('update_code_strategy', 'clone');

// Hosts

host('app2.stat.ink')
    ->set('hostname', '192.168.0.27')
    ->set('remote_user', 'stat.ink')
    ->set('deploy_path', '~/app.dep')
    ->set('nproc', 8);

// Hooks
after('deploy:update_code', 'deploy:production');
after('deploy:update_code', 'deploy:copy_config');
after('deploy:update_code', 'deploy:link_storages');

task('deploy:production', static function (): void {
    within('{{release_or_current_path}}', static function (): void {
        run('touch .production');
    });
});

task('deploy:copy_config', static function (): void {
    within('{{release_or_current_path}}', static function (): void {
        run('rm -rf ./config');
        run('cp -a {{deploy_path}}/shared/config/ ./config/');
    });
});

task('deploy:link_storages', static function (): void {
    $paths = [
        'runtime' => [
            'dl-stats' => '/mnt/dl-stats',
            'hasegaw-export' => '/mnt/hasegaw-export',
            'image-archive' => '/mnt/image-archive',
            'salmon-json3' => '/mnt/salmon-json3',
            'user-json' => '/mnt/user-json',
            'user-json3' => '/mnt/user-json3',
        ],
        'web' => [
            'images' => '/mnt/images',
            'profile-images' => '/mnt/profile-images',
        ],
    ];

    foreach ($paths as $baseDir => $pathMap) {
        within("{{release_or_current_path}}/{$baseDir}", static function () use ($pathMap): void {
            foreach ($pathMap as $dstPath => $srcPath) {
                run(
                    vsprintf('ln -s %s %s', [
                        escapeshellarg($srcPath),
                        escapeshellarg($dstPath),
                    ]),
                );
            }
        });
    }
});

before('deploy:vendors', static function (): void {
    within('{{release_or_current_path}}', static function (): void {
        run(
            vsprintf('ln -sf %s %s', [
                escapeshellarg(which('composer')),
                escapeshellarg('composer.phar'),
            ]),
        );
    });
});

task('deploy:vendors', static function (): void {
    within('{{release_or_current_path}}', static function (): void {
        run('{{bin/composer}} {{composer_action}} {{composer_options}} 2>&1');
        run('{{bin/npm}} clean-install --include=dev');
    });
});

after('deploy:vendors', 'deploy:build');

task('deploy:build', static function (): void {
    within('{{release_or_current_path}}', static function (): void {
        run('{{bin/make}} -j {{nproc}} init-no-resource resource');
        run('{{bin/php}} yii asset/up-revision');
    });
});

after('deploy:build', 'deploy:geoip');

// Decrypts the GeoIP database committed to the repository.
// It does nothing if config/geoip-secret.php is not placed in the shared config.
task('deploy:geoip', static function (): void {
    within('{{release_or_current_path}}', static function (): void {
        run('{{bin/php}} yii geoip/decrypt 2>&1');
    });
});

after('deploy:symlink', 'deploy:install-systemd-units');
after('deploy:symlink', 'deploy:restart-queue-runner');
after('deploy:symlink', 'deploy:reload-php-fpm');

task('deploy:install-systemd-units', static function (): void {
    within('{{current_path}}/bin', static function (): void {
        run('sudo ./install-systemd-units.sh');
    });
});

task('deploy:restart-queue-runner', static function (): void {
    within('{{current_path}}/bin', static function (): void {
        run('sudo ./restart-queue-runner.sh');
    });
});

task('deploy:reload-php-fpm', static function (): void {
    within('{{release_or_current_path}}', static function (): void {
        run('sudo /usr/bin/systemctl reload php-fpm.service');
    });
});

after('deploy:failed', 'deploy:unlock');
