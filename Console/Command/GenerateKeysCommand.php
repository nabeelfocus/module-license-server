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
 * bin/magento focus:license:generate-keys [--force]
 *
 * Generates the Ed25519 response-signing key pair. The printed public key must
 * be embedded in the client module (Focus\Licensing\Model\ServerKeyring) before
 * distributing it to stores.
 */
class GenerateKeysCommand extends Command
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
        $this->setName('focus:license:generate-keys')
            ->setDescription('Generate the Ed25519 key pair used to sign license API responses')
            ->addOption(
                'force',
                null,
                InputOption::VALUE_NONE,
                'Replace an existing key pair (invalidates all deployed clients)'
            );
        parent::configure();
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return int
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $result = $this->keyPairManager->generate((bool) $input->getOption('force'));

            $output->writeln('<info>Signing key pair generated.</info>');
            $output->writeln('  key_id     : ' . $result['key_id']);
            $output->writeln('  public key : ' . $result['public_key']);
            $output->writeln('');
            $output->writeln('<comment>Embed this key_id => public key pair in '
                . 'Focus\Licensing\Model\ServerKeyring::PUBLIC_KEYS before shipping the client module.</comment>');

            return Cli::RETURN_SUCCESS;
        } catch (\Throwable $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Cli::RETURN_FAILURE;
        }
    }
}
