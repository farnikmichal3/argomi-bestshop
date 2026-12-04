--TEST--
EnvironmentTaxRegistrationKeyProvider loads versioned secrets from strict Base64 process environment and fails closed
--FILE--
<?php

use App\Modules\Tax\Infrastructure\Security\EnvironmentTaxRegistrationKeyProvider;
use App\Modules\Tax\Infrastructure\Security\TaxRegistrationIdentifierProtectorFactory;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$variables = [
    'ARGOMI_TAX_ENCRYPTION_KEYS',
    'ARGOMI_TAX_ACTIVE_ENCRYPTION_KEY_VERSION',
    'ARGOMI_TAX_BLIND_INDEX_KEYS',
    'ARGOMI_TAX_ACTIVE_BLIND_INDEX_KEY_VERSION',
];

$original = [];
foreach ($variables as $variable) {
    $value = getenv($variable);
    $original[$variable] = $value === false ? null : $value;
}

try {
    putenv('ARGOMI_TAX_ENCRYPTION_KEYS=' . json_encode([
        'enc-v1' => base64_encode(str_repeat('E', 32)),
        'enc-v2' => base64_encode(str_repeat('F', 32)),
    ], JSON_THROW_ON_ERROR));
    putenv('ARGOMI_TAX_ACTIVE_ENCRYPTION_KEY_VERSION=enc-v2');
    putenv('ARGOMI_TAX_BLIND_INDEX_KEYS=' . json_encode([
        'index-v1' => base64_encode(str_repeat('I', 32)),
        'index-v2' => base64_encode(str_repeat('J', 32)),
    ], JSON_THROW_ON_ERROR));
    putenv('ARGOMI_TAX_ACTIVE_BLIND_INDEX_KEY_VERSION=index-v2');

    $provider = new EnvironmentTaxRegistrationKeyProvider();
    $keyRing = $provider->getKeyRing();

    Assert::same(2, count($keyRing->encryptionKeys));
    Assert::same(2, count($keyRing->blindIndexKeys));
    Assert::same('enc-v2', $keyRing->activeEncryptionKeyVersion);
    Assert::same('index-v2', $keyRing->activeBlindIndexKeyVersion);

    $protector = (new TaxRegistrationIdentifierProtectorFactory($provider))->create();
    Assert::type(App\Modules\Tax\Infrastructure\Security\TaxRegistrationIdentifierProtector::class, $protector);

    putenv('ARGOMI_TAX_ENCRYPTION_KEYS');
    Assert::exception(
        static fn () => $provider->getKeyRing(),
        RuntimeException::class,
    );

    putenv('ARGOMI_TAX_ENCRYPTION_KEYS=not-json');
    Assert::exception(
        static fn () => $provider->getKeyRing(),
        RuntimeException::class,
    );

    putenv('ARGOMI_TAX_ENCRYPTION_KEYS={"enc-v1":"%%%"}');
    Assert::exception(
        static fn () => $provider->getKeyRing(),
        RuntimeException::class,
    );

    putenv('ARGOMI_TAX_ENCRYPTION_KEYS={"enc-v1":"' . base64_encode(str_repeat('E', 31)) . '"}');
    Assert::exception(
        static fn () => $provider->getKeyRing(),
        InvalidArgumentException::class,
    );

    putenv('ARGOMI_TAX_ENCRYPTION_KEYS=' . json_encode([
        'enc-v1' => base64_encode(str_repeat('E', 32)),
    ], JSON_THROW_ON_ERROR));
    putenv('ARGOMI_TAX_ACTIVE_ENCRYPTION_KEY_VERSION=missing');
    Assert::exception(
        static fn () => $provider->getKeyRing(),
        InvalidArgumentException::class,
    );
} finally {
    foreach ($original as $variable => $value) {
        if ($value === null) {
            putenv($variable);
        } else {
            putenv($variable . '=' . $value);
        }
    }
}

echo "OK\n";
?>
--EXPECT--
OK
