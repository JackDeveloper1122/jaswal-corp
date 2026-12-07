<?php

namespace App\Services;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebPushService
{
    private function b64url(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    private function b64urlDecode(string $str): string
    {
        $str .= str_repeat('=', (4 - strlen($str) % 4) % 4);

        return base64_decode(strtr($str, '-_', '+/'));
    }

    /**
     * Rebuild a usable EC private key from the raw 32-byte scalar + 65-byte
     * uncompressed public point stored in .env. Every field length below is
     * fixed for P-256, so this is a deterministic byte template, not
     * variable-length ASN.1 parsing.
     */
    private function buildEcPrivateKeyPem(string $d32, string $pub65): string
    {
        $version = "\x02\x01\x01";
        $privateKey = "\x04\x20".$d32;
        $oid = "\x06\x08\x2A\x86\x48\xCE\x3D\x03\x01\x07";
        $parameters = "\xA0\x0A".$oid;
        $bitString = "\x03\x42\x00".$pub65;
        $publicKey = "\xA1\x44".$bitString;

        $body = $version.$privateKey.$parameters.$publicKey;
        $der = "\x30".chr(strlen($body)).$body;

        return "-----BEGIN EC PRIVATE KEY-----\n"
            .chunk_split(base64_encode($der), 64, "\n")
            ."-----END EC PRIVATE KEY-----\n";
    }

    /**
     * openssl_sign() returns a DER-encoded ECDSA-Sig-Value
     * (SEQUENCE{INTEGER r, INTEGER s}), but JWS ES256 needs the raw,
     * fixed-width 64-byte R||S concatenation. Each DER INTEGER can be
     * 31/32/33 bytes depending on ASN.1 sign-padding, so this strips that
     * padding then left-pads to exactly 32 bytes each — never a plain slice.
     */
    private function derToJoseSignature(string $der): string
    {
        $offset = 0;
        if (ord($der[$offset++]) !== 0x30) {
            throw new \RuntimeException('Invalid ECDSA DER signature: missing SEQUENCE tag');
        }
        $offset += $this->derLengthSize($der, $offset);

        $r = $this->readDerInteger($der, $offset);
        $s = $this->readDerInteger($der, $offset);

        return $this->padTo32($r).$this->padTo32($s);
    }

    private function readDerInteger(string $der, int &$offset): string
    {
        if (ord($der[$offset++]) !== 0x02) {
            throw new \RuntimeException('Invalid ECDSA DER signature: expected INTEGER tag');
        }
        $len = ord($der[$offset++]);
        if ($len & 0x80) {
            $nBytes = $len & 0x7F;
            $len = 0;
            for ($i = 0; $i < $nBytes; $i++) {
                $len = ($len << 8) | ord($der[$offset++]);
            }
        }
        $int = substr($der, $offset, $len);
        $offset += $len;

        while (strlen($int) > 1 && $int[0] === "\x00" && (ord($int[1]) & 0x80)) {
            $int = substr($int, 1);
        }

        return $int;
    }

    private function padTo32(string $bin): string
    {
        $len = strlen($bin);
        if ($len === 32) {
            return $bin;
        }
        if ($len > 32) {
            return substr($bin, $len - 32);
        }

        return str_repeat("\x00", 32 - $len).$bin;
    }

    private function derLengthSize(string $der, int $offset): int
    {
        $len = ord($der[$offset]);

        return ($len & 0x80) ? 1 + ($len & 0x7F) : 1;
    }

    public function send(PushSubscription $subscription, string $title, string $body, string $url): bool
    {
        $endpointHost = parse_url($subscription->endpoint, PHP_URL_SCHEME).'://'.parse_url($subscription->endpoint, PHP_URL_HOST);

        $publicKeyRaw = $this->b64urlDecode(config('services.vapid.public_key'));
        $privateKeyRaw = $this->b64urlDecode(config('services.vapid.private_key'));

        $pem = $this->buildEcPrivateKeyPem($privateKeyRaw, $publicKeyRaw);
        $pkey = openssl_pkey_get_private($pem);

        if ($pkey === false) {
            Log::error('WebPushService: failed to load VAPID private key — check VAPID_PRIVATE_KEY/PUBLIC_KEY format.');

            return false;
        }

        $header = $this->b64url(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = $this->b64url(json_encode([
            'aud' => $endpointHost,
            'exp' => time() + 12 * 3600,
            'sub' => config('services.vapid.subject'),
        ]));
        $signingInput = "$header.$claims";

        openssl_sign($signingInput, $derSignature, $pkey, OPENSSL_ALGO_SHA256);
        $jwt = $signingInput.'.'.$this->b64url($this->derToJoseSignature($derSignature));

        try {
            $response = Http::withHeaders([
                'Authorization' => 'vapid t='.$jwt.', k='.config('services.vapid.public_key'),
                'TTL' => '86400',
                'Content-Length' => '0',
            ])
                ->timeout(6)
                ->connectTimeout(3)
                ->send('POST', $subscription->endpoint);
        } catch (\Throwable $e) {
            Log::warning("WebPushService: push request failed for subscription #{$subscription->id}: ".$e->getMessage());

            return false;
        }

        $status = $response->status();

        if (in_array($status, [404, 410], true)) {
            $subscription->delete();

            return false;
        }

        if (! $response->successful()) {
            Log::warning("WebPushService: push failed (HTTP {$status}) for subscription #{$subscription->id}: ".$response->body());

            return false;
        }

        return true;
    }
}
