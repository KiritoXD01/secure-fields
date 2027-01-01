<?php

declare(strict_types=1);

namespace SecureFields\Laravel\Console;

use Illuminate\Console\Command;
use SecureFields\Exception\KeyException;
use SecureFields\Key\KeyPair;

/**
 * Prints a generated backend keypair. Operators must store it outside Git.
 */
final class GenerateKeyCommand extends Command
{
    protected $signature = 'secure-fields:generate-key {key_id : Experimental key_id to assign}';

    protected $description = 'Generate an experimental Secure Fields keypair for backend secret storage';

    public function handle(): int
    {
        $keyId = $this->argument('key_id');
        if (!is_string($keyId)) {
            $this->error('The key_id is invalid.');

            return self::FAILURE;
        }

        try {
            $keyPair = KeyPair::generate($keyId);
        } catch (KeyException) {
            $this->error('The key_id is invalid.');

            return self::FAILURE;
        }

        $this->warn('Store this keypair on trusted backend infrastructure only. Do not commit it, log it, or send it to a browser.');
        $this->line('key_id=' . $keyPair->keyId);
        $this->line('keypair=' . $keyPair->exportKeypairBase64());
        $keyPair->wipe();

        return self::SUCCESS;
    }
}
