--TEST--
SensitiveDataProcessor redacts sensitive values in nested context, strings, exceptions and extra data
--FILE--
<?php

use App\Core\Logging\SensitiveDataProcessor;
use Monolog\Level;
use Monolog\LogRecord;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$processor = new SensitiveDataProcessor();
$record = new LogRecord(
    new DateTimeImmutable(),
    'argomi',
    Level::Error,
    'Request failed: token=message-secret vat_number=CZ12345678 taxId=DE123456789 sellerTin=123456789 registrationNumber=123456789 eoriNumber=DE123456789012345',
    [
        'user_id' => 42,
        'credentials' => [
            'password' => 'do-not-log',
            'access_token' => 'token-value',
        ],
        'tax_registration' => [
            'sellerVatNumber' => 'CZ12345678',
            'tax_id' => 'DE123456789',
            'tin' => '123456789',
            'registrationNumber' => '123456789',
            'eoriNumber' => 'DE123456789012345',
        ],
        'url' => '/reset?token=query-secret',
        'authorization_header' => 'Bearer header-secret',
        'exception' => new RuntimeException('exception contains private data'),
        'object' => new stdClass(),
    ],
    [
        'api_key' => 'extra-secret',
        'operation' => 'checkout',
    ],
);

$result = $processor($record);

Assert::same('Request failed: token=[REDACTED] vat_number=[REDACTED] taxId=[REDACTED] sellerTin=[REDACTED] registrationNumber=[REDACTED] eoriNumber=[REDACTED]', $result->message);
Assert::same(42, $result->context['user_id']);
Assert::same('[REDACTED]', $result->context['credentials']['password']);
Assert::same('[REDACTED]', $result->context['credentials']['access_token']);
Assert::same('[REDACTED]', $result->context['tax_registration']['sellerVatNumber']);
Assert::same('[REDACTED]', $result->context['tax_registration']['tax_id']);
Assert::same('[REDACTED]', $result->context['tax_registration']['tin']);
Assert::same('[REDACTED]', $result->context['tax_registration']['registrationNumber']);
Assert::same('[REDACTED]', $result->context['tax_registration']['eoriNumber']);
Assert::same('/reset?token=[REDACTED]', $result->context['url']);
Assert::same('checkout', $result->extra['operation']);
Assert::same('[REDACTED]', $result->context['authorization_header']);
Assert::same(['class' => RuntimeException::class], $result->context['exception']);
Assert::same('[object stdClass]', $result->context['object']);
Assert::same('[REDACTED]', $result->extra['api_key']);

echo "OK\n";
?>
--EXPECT--
OK
