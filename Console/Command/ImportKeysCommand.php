<?php
declare(strict_types=1);

/**
 * Copyright © Focus. All rights reserved.
 * @author Focus Team
 * @package Focus_LicenseServer
 */

namespace Focus\LicenseServer\Console\Command;

use Focus\LicenseServer\Service\KeyPairManager;
use Magento\Framework\Console\Cli;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/magento focus:license:import-keys --key-id=... --public-key=... --private-key=...
 *
 * Installs an EXISTING signing identity on this instance. Use this when moving
 * the license server to its permanent production home (or when rebuilding it),
 * so every already-deployed client keeps validating — their bundled public key
 * stays correct because the identity did not change.
 *
 * The key pair is verified with a sign/verify round-trip before being stored,
 * and the private key is re-encrypted with this store's crypt key.
 */
class ImportKeysCommand extends Command
{
    /**
     * @param KeyPairManager $keyPairManager
     */
    public function __construct(
        private readonly KeyPairManager $keyPairManager
    ) {
        parent::__construct();
    }

    /**
     * @return void
     */
    protected function configure(): void
    {
        $this->setName('focus:license:import-keys')
            ->setDescription('Import an existing Ed25519 signing identity (migration / disaster recovery)')
            ->addOption('key-id', null, InputOption::VALUE_REQUIRED, 'Signing key id, e.g. focus-2026-8228d3')
            ->addOption('public-key', null, InputOption::VALUE_REQUIRED, 'Base64 Ed25519 public key')
            ->addOption('private-key', null, InputOption::VALUE_REQUIRED, 'Base64 Ed25519 private key')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Replace a different identity already present here');
        parent::configure();
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return int
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $keyId      = (string) $input->getOption('key-id');
        $publicKey  = (string) $input->getOption('public-key');
        $privateKey = (string) $input->getOption('private-key');

        if ($keyId === '' || $publicKey === '' || $privateKey === '') {
            $output->writeln('<error>--key-id, --public-key and --private-key are all required.</error>');
            $output->writeln('Get them from the current server with <comment>bin/magento focus:license:export-keys --yes</comment>');

            return Cli::RETURN_FAILURE;
        }

        try {
            $this->keyPairManager->import($keyId, $publicKey, $privateKey, (bool) $input->getOption('force'));
        } catch (\Throwable $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');

            return Cli::RETURN_FAILURE;
        }

        $output->writeln('<info>Signing identity imported: ' . $keyId . '</info>');
        $output->writeln('Key pair verified (sign/verify round-trip) and re-encrypted for this store.');
        $output->writeln('<comment>Run bin/magento cache:flush, then confirm a client can still validate.</comment>');

        return Cli::RETURN_SUCCESS;
    }
}
