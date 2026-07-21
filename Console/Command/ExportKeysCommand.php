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
 * bin/magento focus:license:export-keys [--yes]
 *
 * Prints the signing identity (key_id + public + private key) so it can be
 * moved ONCE to the machine that will actually issue licenses, and stored in a
 * password manager as the master backup.
 *
 * The private key cannot be moved by copying the database row: it is encrypted
 * with each store's own crypt key. This command emits the decrypted value so
 * the import command can re-encrypt it on the target.
 *
 * SECURITY: whoever holds the private key can mint licenses for every
 * customer. Never paste it into a ticket, chat or CI log.
 */
class ExportKeysCommand extends Command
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
        $this->setName('focus:license:export-keys')
            ->setDescription('Export the Ed25519 signing identity for migration/backup (prints the PRIVATE key)')
            ->addOption('yes', 'y', InputOption::VALUE_NONE, 'Skip the confirmation prompt');
        parent::configure();
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return int
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $keyId      = $this->keyPairManager->getKeyId();
        $publicKey  = $this->keyPairManager->getPublicKey();
        $privateKey = $this->keyPairManager->getPrivateKey();

        if ($keyId === '' || $privateKey === null) {
            $output->writeln('<error>No signing key pair exists on this instance.</error>');
            $output->writeln('Run <comment>bin/magento focus:license:generate-keys</comment> on the production license server only.');

            return Cli::RETURN_FAILURE;
        }

        if (!$input->getOption('yes')) {
            $output->writeln('<comment>This prints the PRIVATE signing key. Anyone holding it can issue licenses.</comment>');
            $output->writeln('Re-run with <comment>--yes</comment> to confirm.');

            return Cli::RETURN_FAILURE;
        }

        $output->writeln('<info>Focus signing identity</info>');
        $output->writeln('  key_id      : ' . $keyId);
        $output->writeln('  public_key  : ' . $publicKey);
        $output->writeln('  private_key : ' . base64_encode($privateKey));
        $output->writeln('');
        $output->writeln('<comment>Import on the target instance with:</comment>');
        $output->writeln(sprintf(
            '  bin/magento focus:license:import-keys --key-id="%s" --public-key="%s" --private-key="<private_key>"',
            $keyId,
            $publicKey
        ));
        $output->writeln('');
        $output->writeln('<comment>Store the private key in a password manager. It is the master key of the licensing platform.</comment>');

        return Cli::RETURN_SUCCESS;
    }
}
