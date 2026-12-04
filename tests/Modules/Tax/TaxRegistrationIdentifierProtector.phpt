--TEST--
TaxRegistrationIdentifierProtector uses XChaCha20-Poly1305 AEAD and a separate versioned HMAC blind index
--FILE--
<?php

use App\Modules\Tax\Infrastructure\Security\ProtectedTaxIdentifier;
use App\Modules\Tax\Infrastructure\Security\TaxRegistrationIdentifierProtector;
use App\Shared\Domain\PublicId\PublicId;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$registrationId = PublicId::fromString('01ARZ3NDEKTSV4RRFFQ69G5FAV');
$otherRegistrationId = PublicId::fromString('01ARZ3NDEKTSV4RRFFQ69G5FAW');
$protector = new TaxRegistrationIdentifierProtector(
    ['enc-v1' => str_repeat('E', 32)],
    'enc-v1',
    ['index-v1' => str_repeat('I', 32)],
    'index-v1',
);

$protected = $protector->protect($registrationId, 'VAT', 'CZ', 'CZ12345678');
$secondProtection = $protector->protect($registrationId, 'VAT', 'CZ', 'CZ12345678');

Assert::same(24, strlen($protected->nonce));
Assert::same(32, strlen($protected->blindIndex));
Assert::same('enc-v1', $protected->encryptionKeyVersion);
Assert::same('index-v1', $protected->blindIndexKeyVersion);
Assert::notSame($protected->nonce, $secondProtection->nonce);
Assert::notSame($protected->ciphertext, $secondProtection->ciphertext);
Assert::same($protected->blindIndex, $secondProtection->blindIndex);
Assert::same('CZ12345678', $protector->reveal($protected, $registrationId, 'VAT', 'CZ'));
Assert::same($protected->blindIndex, $protector->createBlindIndex('VAT', 'CZ', 'CZ12345678'));
Assert::same(
    ['index-v1' => $protected->blindIndex],
    $protector->createBlindIndexes('VAT', 'CZ', 'CZ12345678'),
);
$maximumLengthIdentifier = $protector->protect($registrationId, 'VAT', 'CZ', str_repeat('A', 128));
Assert::same(144, strlen($maximumLengthIdentifier->ciphertext));
Assert::same(str_repeat('A', 128), $protector->reveal($maximumLengthIdentifier, $registrationId, 'VAT', 'CZ'));
Assert::exception(
    static fn () => $protector->protect($registrationId, 'VAT', 'CZ', str_repeat('A', 129)),
    InvalidArgumentException::class,
);

Assert::notSame($protected->blindIndex, $protector->createBlindIndex('EORI', 'CZ', 'CZ12345678'));
Assert::notSame($protected->blindIndex, $protector->createBlindIndex('VAT', 'DE', 'CZ12345678'));

$tamperedCiphertext = new ProtectedTaxIdentifier(
    $protected->ciphertext . 'x',
    $protected->nonce,
    $protected->encryptionKeyVersion,
    $protected->blindIndex,
    $protected->blindIndexKeyVersion,
);
Assert::exception(
    static fn () => $protector->reveal($tamperedCiphertext, $registrationId, 'VAT', 'CZ'),
    RuntimeException::class,
);

$tamperedBlindIndex = new ProtectedTaxIdentifier(
    $protected->ciphertext,
    $protected->nonce,
    $protected->encryptionKeyVersion,
    str_repeat("\0", 32),
    $protected->blindIndexKeyVersion,
);
Assert::exception(
    static fn () => $protector->reveal($tamperedBlindIndex, $registrationId, 'VAT', 'CZ'),
    RuntimeException::class,
);

Assert::exception(
    static fn () => $protector->reveal($protected, $otherRegistrationId, 'VAT', 'CZ'),
    RuntimeException::class,
);
Assert::exception(
    static fn () => $protector->reveal($protected, $registrationId, 'EORI', 'CZ'),
    RuntimeException::class,
);
Assert::exception(
    static fn () => $protector->reveal($protected, $registrationId, 'VAT', 'DE'),
    RuntimeException::class,
);

$unknownKeyVersion = new ProtectedTaxIdentifier(
    $protected->ciphertext,
    $protected->nonce,
    'enc-v2',
    $protected->blindIndex,
    $protected->blindIndexKeyVersion,
);
Assert::exception(
    static fn () => $protector->reveal($unknownKeyVersion, $registrationId, 'VAT', 'CZ'),
    RuntimeException::class,
);

$rotatedProtector = new TaxRegistrationIdentifierProtector(
    [
        'enc-v1' => str_repeat('E', 32),
        'enc-v2' => str_repeat('F', 32),
    ],
    'enc-v2',
    [
        'index-v1' => str_repeat('I', 32),
        'index-v2' => str_repeat('J', 32),
    ],
    'index-v2',
);
Assert::same('CZ12345678', $rotatedProtector->reveal($protected, $registrationId, 'VAT', 'CZ'));
$newVersion = $rotatedProtector->protect($registrationId, 'VAT', 'CZ', 'CZ12345678');
Assert::same('enc-v2', $newVersion->encryptionKeyVersion);
Assert::same('index-v2', $newVersion->blindIndexKeyVersion);
Assert::same('CZ12345678', $rotatedProtector->reveal($newVersion, $registrationId, 'VAT', 'CZ'));

Assert::exception(
    static fn () => $protector->protect($registrationId, 'VAT', 'CZ', 'cz12345678'),
    InvalidArgumentException::class,
);
Assert::exception(
    static fn () => $protector->protect($registrationId, 'VAT', 'CZ', 'CZ 12345678'),
    InvalidArgumentException::class,
);
Assert::exception(
    static fn () => $protector->protect($registrationId, 'vat', 'CZ', 'CZ12345678'),
    InvalidArgumentException::class,
);

Assert::exception(
    static fn () => new ProtectedTaxIdentifier(str_repeat('x', 16), str_repeat('n', 24), 'enc-v1', str_repeat('i', 32), 'index-v1'),
    InvalidArgumentException::class,
);
Assert::exception(
    static fn () => new ProtectedTaxIdentifier(str_repeat('x', 145), str_repeat('n', 24), 'enc-v1', str_repeat('i', 32), 'index-v1'),
    InvalidArgumentException::class,
);

Assert::exception(
    static fn () => new TaxRegistrationIdentifierProtector(
        ['enc-v1' => str_repeat('E', 31)],
        'enc-v1',
        ['index-v1' => str_repeat('I', 32)],
        'index-v1',
    ),
    InvalidArgumentException::class,
);
Assert::exception(
    static fn () => new TaxRegistrationIdentifierProtector(
        ['enc-v1' => str_repeat('E', 32)],
        'enc-v1',
        ['index-v1' => str_repeat('I', 31)],
        'index-v1',
    ),
    InvalidArgumentException::class,
);

echo "OK\n";
?>
--EXPECT--
OK
