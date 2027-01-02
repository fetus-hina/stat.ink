<?php

declare(strict_types=1);

namespace Deployer;

use function array_map;
use function escapeshellarg;
use function implode;
use function vsprintf;

require 'recipe/yii.php';

// The host keys of GitHub to trust. Compare with "ssh_keys" of https://api.github.com/meta when updating.
// Only the RSA key is listed because the others are on 256-bit elliptic curves.
const GITHUB_HOST_KEYS = [
    'github.com ssh-rsa AAAAB3NzaC1yc2EAAAADAQABAAABgQCj7ndNxQowgcQnjshcLrqPEiiphnt+VTTvDP6mHBL9j1aNUkY4Ue1gvwnGLVlOhGeYrnZaMgRK6+PKCUXaDbC7qtbW8gIkhL7aGCsOr/C56SJMy/BCZfxd1nWzAOxSDPgVsmerOBYfNqltV9/hWCqBywINIR+5dIg6JTJ72pcEpEjcYgXkE2YEFXV1JHnsKgbLWNlhScqb2UmyRkQyytRLtL+38TGxkxCflmO+5Z8CSSNY7GidjMIZ7Q4zMjA2n1nGrlTDkzwDCsw+wqFPGQA179cnfGWOWRVruj16z6XyvxvjJwbz0wQZ75XK5tKSb7FNyeIEs4TT4jk+S4dhPeAUC5y+bDYirYgM4GC7uEnztnZyaVWQ7B381AK4Qdrwt51ZqExKbQpTUNn+EjqoTwvqNj4kqx5QUCI0ThS/YkOxJCXmPUWZbhjpCg56i+2aB6CmK2JGhn57K5mj0MNdBXA4/WnwH6XoPWJzK5Nyu2zB3nAZp+S5hpQs+p1vN1/wsjk=',
];

// Only for GITHUB_HOST_KEYS, and overwritten by every deployment. ssh expands the tilde.
const GITHUB_KNOWN_HOSTS_FILE = '~/.ssh/known_hosts.github';

// Do not rely on a 256-bit elliptic curve (Ed25519, Curve25519, P-256) alone.
// mlkem768x25519 is allowed because it is a hybrid with ML-KEM (requires OpenSSH 9.9 or later).
// The server must present one of GITHUB_HOST_KEYS: no other known_hosts file is read.
const GIT_SSH_COMMAND = 'ssh'
    . ' -o HostKeyAlgorithms=rsa-sha2-512,rsa-sha2-256'
    . ' -o KexAlgorithms=mlkem768x25519-sha256,ecdh-sha2-nistp521,ecdh-sha2-nistp384'
    . ' -o StrictHostKeyChecking=yes'
    . ' -o UserKnownHostsFile=' . GITHUB_KNOWN_HOSTS_FILE
    . ' -o GlobalKnownHostsFile=/dev/null';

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
set('git_ssh_command', GIT_SSH_COMMAND);
// Deployer passes git_ssh_command only to the git commands of deploy:update_code.
// Apply it also to git run by others, such as Composer and npm.
set('env', [
    'GIT_SSH_COMMAND' => GIT_SSH_COMMAND,
]);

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
before('deploy:update_code', 'deploy:github_known_hosts');
after('deploy:update_code', 'deploy:production');
after('deploy:update_code', 'deploy:copy_config');
after('deploy:update_code', 'deploy:link_storages');

task('deploy:github_known_hosts', static function (): void {
    run('mkdir -p --mode=700 ~/.ssh');
    run(
        vsprintf("printf '%%s\\n' %s > %s", [
            implode(' ', array_map(escapeshellarg(...), GITHUB_HOST_KEYS)),
            GITHUB_KNOWN_HOSTS_FILE,
        ]),
    );
})->oncePerNode();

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
