<?php

declare(strict_types=1);

namespace App\Modules\Tax\Domain;

/** Fail-closed kontrola klasifikace skupiny plnění před daňovým rozhodnutím. */
final class TaxableSupplyGroupValidator
{
    public function assess(TaxableSupplyGroup $group): TaxableSupplyGroupAssessment
    {
        $unclassifiedIds = [];
        $compositeIds = [];

        foreach ($group->components as $component) {
            match ($component->role) {
                TaxableSupplyRole::Unclassified => $unclassifiedIds[] = $component->optionValueId,
                TaxableSupplyRole::CompositeComponent => $compositeIds[] = $component->optionValueId,
                TaxableSupplyRole::AncillaryToMain,
                TaxableSupplyRole::IndependentSupply => null,
            };
        }

        return new TaxableSupplyGroupAssessment($unclassifiedIds, $compositeIds);
    }
}
