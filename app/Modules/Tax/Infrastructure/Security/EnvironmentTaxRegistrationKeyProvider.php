<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Security;

use JsonException;
use RuntimeException;
use stdClass;

/**
 * Načítá klíče z proměnných prostředí procesu.
 *
 * Produkční tajemství se nastavují mimo repozitář a databázi, například
 * v secret manageru hostingu nebo v chráněné konfiguraci procesu.
 */
final class EnvironmentTaxRegistrationKeyProvider implements TaxRegistrationKeyProvider
{
    public function getKeyRing(): TaxRegistrationKeyRing
    {
        return new TaxRegistrationKeyRing(
            $this->decodeKeyMap('ARGOMI_TAX_ENCRYPTION_KEYS'),
            $this->requiredEnvironmentValue('ARGOMI_TAX_ACTIVE_ENCRYPTION_KEY_VERSION'),
            $this->decodeKeyMap('ARGOMI_TAX_BLIND_INDEX_KEYS'),
            $this->requiredEnvironmentValue('ARGOMI_TAX_ACTIVE_BLIND_INDEX_KEY_VERSION'),
        );
    }

    /**
     * @return array<string, string>
     */
    private function decodeKeyMap(string $environmentVariable): array
    {
        $json = $this->requiredEnvironmentValue($environmentVariable);

        try {
            $decoded = json_decode($json, false, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new RuntimeException(sprintf('Proměnná %s neobsahuje platný JSON key ring.', $environmentVariable));
        }

        if (!$decoded instanceof stdClass || get_object_vars($decoded) === []) {
            throw new RuntimeException(sprintf('Proměnná %s musí obsahovat neprázdný JSON objekt verzí klíčů.', $environmentVariable));
        }

        /** @var array<string, string> $keys */
        $keys = [];
        foreach (get_object_vars($decoded) as $version => $encodedKey) {
            if (!is_string($encodedKey) || $encodedKey === '') {
                throw new RuntimeException(sprintf('Proměnná %s obsahuje neplatný záznam klíče.', $environmentVariable));
            }

            $key = base64_decode($encodedKey, true);
            if ($key === false || base64_encode($key) !== $encodedKey) {
                throw new RuntimeException(sprintf('Proměnná %s obsahuje klíč, který není kanonické Base64.', $environmentVariable));
            }

            $keys[(string) $version] = $key;
        }

        return $keys;
    }

    private function requiredEnvironmentValue(string $name): string
    {
        $value = getenv($name);
        if (!is_string($value) || $value === '') {
            throw new RuntimeException(sprintf('Chybí povinná proměnná prostředí %s.', $name));
        }

        return $value;
    }
}
