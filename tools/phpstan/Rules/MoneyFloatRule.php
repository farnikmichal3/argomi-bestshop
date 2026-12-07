<?php

declare(strict_types=1);

namespace App\Tools\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\NullableType;
use PhpParser\Node\UnionType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Property;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Hlídá, aby se peněžní hodnoty v signaturách a vlastnostech nedefinovaly jako float.
 *
 * Peníze patří do Money/minor units nebo přesného desetinného vstupu.
 * Neznámé a nepeněžní názvy (např. weight nebo taxRate) pravidlo neblokuje.
 *
 * @implements Rule<Node>
 */
final class MoneyFloatRule implements Rule
{
    /** @var list<string> */
    private const MONEY_TERMS = [
        'price',
        'amount',
        'money',
        'cost',
        'total',
        'subtotal',
        'fee',
        'discount',
        'surcharge',
        'gross',
        'net',
        'balance',
        'refund',
        'payment',
        'tax',
    ];

    /** @var list<string> */
    private const NON_MONEY_SUFFIXES = [
        'rate',
        'percentage',
        'percent',
        'factor',
        'ratio',
        'class',
        'type',
        'included',
        'excluded',
    ];

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($node instanceof Param && $node->var instanceof Variable && is_string($node->var->name)) {
            if (self::isForbiddenMoneyFloat($node->var->name, $node->type)) {
                return [self::error(sprintf('Peněžní parametr $%s nesmí používat float; použij Money, minor units nebo přesný desetinný vstup.', $node->var->name))];
            }

            return [];
        }

        if ($node instanceof Property) {
            foreach ($node->props as $property) {
                if (self::isForbiddenMoneyFloat($property->name->toString(), $node->type)) {
                    return [self::error(sprintf('Peněžní vlastnost $%s nesmí používat float; použij Money nebo minor units.', $property->name->toString()))];
                }
            }

            return [];
        }

        if (($node instanceof ClassMethod || $node instanceof Function_) && self::isForbiddenMoneyFloat($node->name->toString(), $node->returnType)) {
            return [self::error(sprintf('Návratová hodnota %s() představuje peněžní hodnotu a nesmí používat float.', $node->name->toString()))];
        }

        return [];
    }

    /**
     * Určí peněžní význam podle názvu parametru, vlastnosti nebo metody.
     *
     * @internal Použito také v regresních testech pravidla.
     */
    public static function isMonetaryName(string $name): bool
    {
        $snakeCase = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $name) ?? $name);
        $parts = explode('_', $snakeCase);
        $last = $parts[array_key_last($parts)] ?? '';

        if (in_array($last, self::NON_MONEY_SUFFIXES, true)) {
            return false;
        }

        foreach ($parts as $part) {
            if (in_array($part, self::MONEY_TERMS, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Určí, zda daná deklarace porušuje zákaz float pro peněžní hodnotu.
     */
    public static function isForbiddenMoneyFloat(string $name, ?Node $type): bool
    {
        return self::isMonetaryName($name) && self::hasFloatType($type);
    }

    /**
     * Rozpozná float i v nullable/union/intersection type deklaraci.
     */
    public static function hasFloatType(?Node $type): bool
    {
        if ($type instanceof Identifier) {
            return strtolower($type->toString()) === 'float';
        }

        if ($type instanceof NullableType) {
            return self::hasFloatType($type->type);
        }

        if ($type instanceof UnionType || $type instanceof IntersectionType) {
            foreach ($type->types as $innerType) {
                if (self::hasFloatType($innerType)) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function error(string $message): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)
            ->identifier('money.float')
            ->build();
    }
}
