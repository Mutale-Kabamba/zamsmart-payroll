<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerateVapidKeysCommand extends Command
{
    protected $signature = 'zamsmart:vapid-keys';

    protected $description = 'Generate VAPID public/private keys for Web Push attendance notifications';

    public function handle(): int
    {
        try {
            $keys = VAPID::createVapidKeys();
        } catch (\Throwable $e) {
            $keys = $this->createKeysWithBundledOpenSslConfig();
            if (! $keys) {
                $this->error('Could not generate VAPID keys: '.$e->getMessage());

                return self::FAILURE;
            }
        }

        $this->line('Add these lines to your .env file:');
        $this->newLine();
        $this->line('VAPID_SUBJECT="mailto:zamsmartpayroll@gmail.com"');
        $this->line('VAPID_PUBLIC_KEY="'.$keys['publicKey'].'"');
        $this->line('VAPID_PRIVATE_KEY="'.$keys['privateKey'].'"');

        return self::SUCCESS;
    }

    /**
     * Fallback for Windows PHP installs where OPENSSL_CONF is unset.
     *
     * @return array{publicKey: string, privateKey: string}|null
     */
    private function createKeysWithBundledOpenSslConfig(): ?array
    {
        $candidates = [
            getenv('OPENSSL_CONF') ?: null,
            dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf',
        ];

        $configPath = collect($candidates)->first(fn ($p) => $p && is_file($p));
        if (! $configPath) {
            return null;
        }

        $key = openssl_pkey_new([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'config' => $configPath,
        ]);
        if ($key === false) {
            return null;
        }

        $details = openssl_pkey_get_details($key);
        if (! $details || ! isset($details['ec']['x'], $details['ec']['y'], $details['ec']['d'])) {
            return null;
        }

        $pad = fn (string $bin, int $len): string => str_pad($bin, $len, "\0", STR_PAD_LEFT);
        $b64url = fn (string $bin): string => rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');

        // Uncompressed P-256 point (65 bytes) and raw scalar d (32 bytes) per RFC 8292.
        $publicKey = $b64url("\x04".$pad($details['ec']['x'], 32).$pad($details['ec']['y'], 32));
        $privateKey = $b64url($pad($details['ec']['d'], 32));

        return ['publicKey' => $publicKey, 'privateKey' => $privateKey];
    }
}
