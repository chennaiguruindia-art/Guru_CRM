<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $mergeData = [];

        // Normalize salesperson
        if ($this->has('salesperson_id') && !$this->has('sales_person_id')) {
            $mergeData['sales_person_id'] = $this->input('salesperson_id');
        }

        // Normalize discount
        if ($this->has('discount_amount') && !$this->has('discount_value')) {
            $mergeData['discount_value'] = $this->input('discount_amount');
        }
        if ($this->input('discount_type') === 'percent') {
            $mergeData['discount_type'] = 'percentage';
        }

        // Normalize terms
        if ($this->has('terms') && !$this->has('terms_conditions')) {
            $mergeData['terms_conditions'] = $this->input('terms');
        }

        // Normalize items array
        $items = $this->input('items', []);
        if (empty($items) && $this->filled('items_json')) {
            $decoded = json_decode($this->input('items_json'), true);
            if (is_array($decoded)) {
                $items = $decoded;
            }
        }

        if (is_array($items)) {
            $normalizedItems = [];
            foreach ($items as $key => $item) {
                if (!is_array($item)) continue;

                $normalizedItems[$key] = [
                    'item_type' => $item['item_type'] ?? $item['category'] ?? 'Plant',
                    'item_name' => $item['item_name'] ?? $item['description'] ?? 'Item',
                    'description' => $item['description'] ?? $item['item_name'] ?? null,
                    'quantity' => (float) ($item['quantity'] ?? 1),
                    'unit' => $item['unit'] ?? 'Nos',
                    'unit_price' => (float) ($item['unit_price'] ?? 0),
                    'discount' => (float) ($item['discount'] ?? $item['discount_percent'] ?? 0),
                    'tax_percent' => (float) ($item['tax_percent'] ?? 18),
                ];
            }
            $mergeData['items'] = $normalizedItems;
        }

        if (!empty($mergeData)) {
            $this->merge($mergeData);
        }
    }

    public function rules(): array
    {
        $quotationParam = $this->route('quotation');
        $quotationId = is_object($quotationParam) ? $quotationParam->id : $quotationParam;

        return [
            'quotation_number' => ['nullable', 'string', 'max:50', Rule::unique('quotations', 'quotation_number')->ignore($quotationId)],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'date' => ['required', 'date'],
            'client_name' => ['required_without:customer_id', 'nullable', 'string', 'max:255'],
            'client_address' => ['nullable', 'string'],
            'contact' => ['required', 'string', 'max:100'],
            'type_of_service' => ['nullable', 'string', 'max:255'],
            'area' => ['nullable', 'string', 'max:255'],
            'frequency' => ['nullable', 'string', 'max:255'],
            'approximate_value' => ['nullable', 'numeric', 'min:0'],
            'approved_value' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'string', 'max:50'],
            'remarks' => ['nullable', 'string'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:date'],
            'sales_person_id' => ['nullable', 'exists:users,id'],
            'discount_type' => ['nullable', 'in:fixed,percentage'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'tax_percent' => ['nullable', 'numeric', 'min:0'],
            'terms_conditions' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.item_type' => ['required_with:items', 'string'],
            'items.*.item_name' => ['required_with:items', 'string'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'min:0.01'],
            'items.*.unit' => ['required_with:items', 'string'],
            'items.*.unit_price' => ['required_with:items', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'items.*.tax_percent' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
