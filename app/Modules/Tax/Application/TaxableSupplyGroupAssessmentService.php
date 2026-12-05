<?php

declare(strict_types=1);

namespace App\Modules\Tax\Application;

use App\Modules\Tax\Api\CustomerOptionSupplyRole;
use App\Modules\Tax\Api\Dto\TaxableSupplyGroupAssessment as AssessmentDto;
use App\Modules\Tax\Api\Dto\TaxableSupplyGroupInput;
use App\Modules\Tax\Api\TaxableSupplyGroupAssessor;
use App\Modules\Tax\Domain\TaxableSupplyComponent;
use App\Modules\Tax\Domain\TaxableSupplyGroup;
use App\Modules\Tax\Domain\TaxableSupplyGroupValidator;
use App\Modules\Tax\Domain\TaxableSupplyRole;

/** Převádí veřejný vstup na doménový model a provede fail-closed kontrolu. */
final readonly class TaxableSupplyGroupAssessmentService implements TaxableSupplyGroupAssessor
{
    public function __construct(private TaxableSupplyGroupValidator $validator) {}

    public function assess(TaxableSupplyGroupInput $input): AssessmentDto
    {
        $components = array_map(
            static fn ($component): TaxableSupplyComponent => new TaxableSupplyComponent(
                $component->optionValueId,
                $component->taxClassId,
                TaxableSupplyRole::from($component->role->value),
            ),
            $input->components,
        );

        $assessment = $this->validator->assess(new TaxableSupplyGroup($input->mainTaxClassId, $components));

        return new AssessmentDto(
            $assessment->unclassifiedOptionValueIds,
            $assessment->compositeOptionValueIds,
        );
    }
}
