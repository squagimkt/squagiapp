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
        return [
            'company_id' => 'required|exists:companies,id',
            'priority' => 'required|in:low,medium,high,urgent',
            'type' => 'required|in:development,vectorization',
            'logo_elements' => 'nullable|string|max:1000',
            'products_description' => 'nullable|string|max:1000',
            'long_term_goals' => 'nullable|string|max:1000',
            'logo_reason' => 'nullable|string|max:1000',
            'desired_feelings' => 'nullable|string|max:1000',
            'main_competitors' => 'nullable|string|max:1000',
            'competitors_differentials' => 'nullable|string|max:1000',
            'target_audience' => 'nullable|string|max:1000',
            'preferred_style' => 'nullable|string|max:1000',
            'preferred_colors' => 'nullable|string|max:500',
            'colors_to_avoid' => 'nullable|string|max:500',
            'inspiring_logos' => 'nullable|string|max:1000',
            'inspiring_logos_observations' => 'nullable|string|max:1000',
            'typography_style' => 'nullable|string|max:1000',
            'reference_file_path' => 'nullable|string|max:255',
        ];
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
        ];
    }

    /**
     * Validates that at least 2 fields are filled in the briefing form
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $filledFields = $this->countFilledFields();

            if ($filledFields < 2) {
                $validator->errors()->add('briefing', 'Você deve preencher pelo menos 2 campos do formulário de briefing.');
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
            'reference_file_path',
        ];

        $count = 0;
        foreach ($fields as $field) {
            if (!empty($this->input($field))) {
                $count++;
            }
        }

        return $count;
    }
}
