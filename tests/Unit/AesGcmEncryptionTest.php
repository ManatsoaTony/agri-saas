<?php

namespace Tests\Unit;

use App\Services\AesGcmEncryption;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class AesGcmEncryptionTest extends TestCase
{
    private AesGcmEncryption $encryption;

    protected function setUp(): void
    {
        parent::setUp();
        $this->encryption = new AesGcmEncryption('0123456789abcdef0123456789abcdef');
    }

    public function test_ciphertext_round_trip_returns_plaintext(): void
    {
        $ciphertext = $this->encryption->encrypt('Données sensibles de la ferme');

        $this->assertSame('Données sensibles de la ferme', $this->encryption->decrypt($ciphertext));
    }

    public function test_ciphertext_is_authenticated_and_does_not_expose_plaintext(): void
    {
        $plaintext = 'Rakoto Jean';
        $ciphertext = $this->encryption->encrypt($plaintext);

        $this->assertStringStartsWith('gcm:v1:', $ciphertext);
        $this->assertStringNotContainsString($plaintext, $ciphertext);
        $this->assertNotSame($ciphertext, $this->encryption->encrypt($plaintext));
    }

    public function test_tampering_rejects_ciphertext(): void
    {
        $ciphertext = $this->encryption->encrypt('Texte confidentiel');
        $tampered = substr($ciphertext, 0, -1).($ciphertext[-1] === 'A' ? 'B' : 'A');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Altération détectée');

        $this->encryption->decrypt($tampered);
    }
}
