<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreServiceLogoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $type = $this->input('type');
        
        $baseRules = [
            'company_id' => 'required|exists:companies,id',
            'priority' => 'required|in:low,medium,high,urgent',
            'type' => 'required|in:development,vectorization',
        ];

        $briefingRules = [
            'logo_elements' => 'nullable|string|max:5000',
            'products_description' => 'nullable|string|max:5000',
            'long_term_goals' => 'nullable|string|max:5000',
            'logo_reason' => 'nullable|string|max:5000',
            'desired_feelings' => 'nullable|string|max:5000',
            'main_competitors' => 'nullable|string|max:5000',
            'competitors_differentials' => 'nullable|string|max:5000',
            'target_audience' => 'nullable|string|max:5000',
            'preferred_style' => 'nullable|string|max:5000',
            'preferred_colors' => 'nullable|string|max:2000',
            'colors_to_avoid' => 'nullable|string|max:2000',
            'inspiring_logos' => 'nullable|string|max:5000',
            'inspiring_logos_observations' => 'nullable|string|max:5000',
            'typography_style' => 'nullable|string|max:5000',
        ];

        if ($type === 'development') {
            // Para development: campos de briefing são opcionais, arquivos também
            return array_merge($baseRules, $briefingRules, [
                'reference_files' => 'nullable|array|max:10',
                'reference_files.*' => 'file|mimes:jpeg,jpg,png,webp,pdf|max:524288000',
            ]);
        } else if ($type === 'vectorization') {
            // Para vectorization: arquivo é obrigatório, briefing é ignorado
            return array_merge($baseRules, [
                'reference_files' => 'required|array|min:1|max:1',
                'reference_files.*' => 'file|mimes:jpeg,jpg,png,webp,pdf|max:524288000',
            ]);
        }

        // Fallback: return base rules
        return $baseRules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'company_id.required' => 'O estabelecimento é obrigatório.',
            'company_id.exists' => 'O estabelecimento selecionado é inválido.',
            'priority.required' => 'A prioridade é obrigatória.',
            'priority.in' => 'A prioridade selecionada é inválida.',
            'reference_files.required' => 'Por favor, selecione uma imagem para vetorizar.',
            'reference_files.min' => 'Por favor, selecione uma imagem para vetorizar.',
            'reference_files.max' => 'Máximo de 1 arquivo permitido.',
            'reference_files.*.mimes' => 'O arquivo deve ser uma imagem ou PDF (jpeg, jpg, png, webp, pdf).',
            'reference_files.*.max' => 'O arquivo não pode exceder 500MB.',
        ];
    }

    /**
     * Validates that at least 2 fields are filled in the briefing form (only for development type)
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Apenas valida briefing se for do tipo development
            if ($this->input('type') === 'development') {
                $filledFields = $this->countFilledFields();

                if ($filledFields < 2) {
                    $validator->errors()->add('briefing', 'Você deve preencher pelo menos 2 campos do formulário de briefing.');
                }
            }
        });
    }

    /**
     * Count the number of filled briefing fields
     */
    protected function countFilledFields(): int
    {
        $fields = [
            'logo_elements',
            'products_description',
            'long_term_goals',
            'logo_reason',
            'desired_feelings',
            'main_competitors',
            'competitors_differentials',
            'target_audience',
            'preferred_style',
            'preferred_colors',
            'colors_to_avoid',
            'inspiring_logos',
            'inspiring_logos_observations',
            'typography_style',
        ];

        $count = 0;
        foreach ($fields as $field) {
            $value = $this->input($field);
            if (!empty($value) && is_string($value) && trim($value) !== '') {
                $count++;
            }
        }

        return $count;
    }
}
