<?php

namespace App\Rules;

use App\Models\LeadStage;
use App\Services\LeadConversionService;
use Illuminate\Contracts\Validation\ValidationRule;

class ConvertedStageValidation implements ValidationRule
{
    private LeadConversionService $conversionService;
    private $lead;
    private $stageId;

    public function __construct($lead, $stageId = null)
    {
        $this->lead = $lead;
        $this->stageId = $stageId;
        $this->conversionService = app(LeadConversionService::class);
    }

    /**
     * Run the validation rule.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, \Closure $fail): void
    {
        $stageId = $this->stageId ?? $value;
        
        if (!$stageId) {
            return;
        }

        $stage = LeadStage::find($stageId);
        
        // Check if trying to move to "Convertido" stage
        if ($stage && strtolower($stage->name) === 'convertido') {
            // Only allow if the lead is actually converted
            if (!$this->conversionService->isConvertedLead($this->lead)) {
                $fail('Apenas leads com empresa vinculada e pelo menos uma fatura paga podem ser movidos para a etapa "Convertido".');
            }
        }
    }
}
