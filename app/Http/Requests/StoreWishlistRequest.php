<?php

namespace App\Http\Requests;

use App\Models\Wishlist;
use App\Models\WishlistGroup;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;

class StoreWishlistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ((int) $this->input('type') !== 2) {
            $this->merge(['end_date' => null]);
        }

        if ($this->isMethod('post') && ($this->input('saved_amount') === '' || $this->input('saved_amount') === null)) {
            $this->merge(['saved_amount' => 0]);
        }
    }

    public function rules(): array
    {
        return [
            'type'                 => ['required', 'integer', 'in:1,2'],
            'item'                 => ['required', 'string', 'max:255'],
            'wishlist_category_id' => ['nullable', 'integer', 'exists:wishlist_categories,id'],
            'category'             => ['required', 'integer', 'exists:wishlist_categories,id'],
            'priority'             => ['required', 'integer', 'in:1,2,3'],
            'status'               => ['required', 'integer', 'in:1,2,3'],
            'estimated_cost'       => ['required', 'numeric', 'min:0'],
            'saved_amount'         => ['nullable', 'numeric', 'min:0'],
            'actual_cost'          => ['nullable', 'required_if:status,3', 'numeric', 'min:0'],
            'target_date'          => ['nullable', 'date'],
            'end_date'             => array_values(array_filter([
                'nullable',
                'date',
                $this->filled('target_date') ? 'after_or_equal:target_date' : null,
            ])),
            'completed_at'         => ['nullable', 'date'],
            'notes'                => ['nullable', 'string', 'max:1000'],
            'wishlist_group_id'    => [
                'nullable',
                'integer',
                'exists:wishlist_groups,id',
                function ($attribute, $value, $fail) {
                    if (! $value || ! Schema::hasColumn('wishlist_groups', 'is_active')) {
                        return;
                    }

                    $group = WishlistGroup::find($value);
                    if (! $group || $group->is_active) {
                        return;
                    }

                    // Allow keeping an already-assigned disabled group when editing an existing item
                    if ($this->isMethod('put') || $this->isMethod('patch')) {
                        $wishlistId = $this->route('id');
                        $existing = $wishlistId ? Wishlist::find($wishlistId) : null;
                        if ($existing && (int) $existing->wishlist_group_id === (int) $value) {
                            return;
                        }
                    }

                    $fail('Selected wishlist group is disabled and not available.');
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required'               => 'Please choose Purchase or Travel.',
            'item.required'               => 'Please enter an item or destination.',
            'category.required'           => 'Please select a category.',
            'category.exists'             => 'Selected category does not exist.',
            'wishlist_category_id.exists' => 'Selected category does not exist.',
            'wishlist_group_id.exists'    => 'Selected group does not exist.',
            'priority.required'           => 'Please select a priority level.',
            'status.required'             => 'Please select a status.',
            'estimated_cost.required'     => 'Please enter an estimated cost.',
            'actual_cost.required_if'     => 'Actual cost is required when marked as Done.',
            'end_date.after_or_equal'     => 'End date must be on or after the start date.',
        ];
    }
}