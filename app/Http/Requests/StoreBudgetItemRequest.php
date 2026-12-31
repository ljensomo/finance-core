<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreBudgetItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $description = $this->input('description');
        if (is_string($description)) {
            $plainText = trim(strip_tags(str_replace('&nbsp;', ' ', $description)));
            if ($plainText === '') {
                $this->merge(['description' => null]);
            }
        }

        if ($this->has('item_name') && is_string($this->input('item_name'))) {
            $this->merge(['item_name' => trim($this->input('item_name'))]);
        }

        if ($this->has('tag') && is_string($this->input('tag'))) {
            $trimmedTag = trim($this->input('tag'));
            $this->merge(['tag' => $trimmedTag !== '' ? $trimmedTag : null]);
        }

        $isRecurring = filter_var($this->input('is_recurring', false), FILTER_VALIDATE_BOOLEAN);
        $this->merge([
            'is_recurring' => $isRecurring,
            'recurrence_frequency' => $isRecurring
                ? ($this->input('recurrence_frequency') ?: 'every_budget')
                : null,
            'recurrence_end_date' => $isRecurring && $this->input('recurrence_end_date')
                ? $this->input('recurrence_end_date')
                : null,
        ]);
    }

    public function rules(): array
    {
        $userId = Auth::id();

        $rules = [
            'item_name' => ['required', 'string', 'max:255'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $userId),
            ],
            'sub_category_id' => ['nullable', 'integer', 'exists:sub_categories,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'tag' => ['nullable', 'string', 'max:100'],
            'is_recurring' => ['boolean'],
            'recurrence_frequency' => ['nullable', 'string', Rule::in(['every_budget', 'monthly', 'quarterly'])],
            'recurrence_end_date' => ['nullable', 'date'],
        ];

        if ($this->isMethod('post')) {
            $rules['budget_id'] = [
                'required',
                'integer',
                Rule::exists('budgets', 'id')->where('user_id', $userId),
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'budget_id.required'   => 'Budget reference is missing. Please reopen this page from Budgets.',
            'budget_id.exists'     => 'The selected budget was not found.',
            'item_name.required'   => 'Please enter a title for this budget item.',
            'item_name.max'        => 'Title cannot exceed 255 characters.',
            'category_id.required' => 'Please select a category.',
            'category_id.exists'   => 'The selected category is invalid.',
            'amount.required'      => 'Please enter a budget amount (enter 0 for planning).',
            'amount.numeric'       => 'Budget amount must be a valid number.',
            'amount.min'           => 'Budget amount cannot be negative.',
            'recurrence_frequency.in' => 'Selected repeating frequency is invalid.',
            'recurrence_end_date.date' => 'Recurrence end date must be a valid date.',
        ];
    }
}
