<?php

declare(strict_types=1);

use App\Config;
use App\Infrastructure\Database;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

return static function (Application $app, Config $config): void {
    $app->register('api:token:create')->addArgument('owner', InputArgument::REQUIRED)->addArgument('scope', InputArgument::REQUIRED)
        ->setCode(static function (InputInterface $input, OutputInterface $output) use ($config): int {
            $owner = $input->getArgument('owner');
            $scope = $input->getArgument('scope');
            if (!is_string($owner) || !preg_match('/\A[a-zA-Z0-9_-]{1,64}\z/', $owner) || !in_array($scope, ['read', 'write'], true)) {
                return Command::INVALID;
            }
            $token = bin2hex(random_bytes(32));
            $pdo = Database::connect($config);
            $pdo->prepare('INSERT INTO api_tokens (digest, owner, scope, expires) VALUES (?, ?, ?, ?)')
                ->execute([hash('sha256', $token), $owner, $scope, time() + 86400]);
            $output->writeln($token);
            return Command::SUCCESS;
        });
    $app->register('api:token:revoke')->setCode(static function (InputInterface $input, OutputInterface $output) use ($config): int {
        $token = trim((string) fgets(STDIN, 128));
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return Command::INVALID;
        }
        Database::connect($config)->prepare('DELETE FROM api_tokens WHERE digest = ?')
            ->execute([hash('sha256', $token)]);
        $output->writeln('Revocation complete.');
        return Command::SUCCESS;
    });
};
