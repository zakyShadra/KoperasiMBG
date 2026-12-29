<?php

namespace App\Http\Requests;

use App\Policies\StocktakePolicy;
use Illuminate\Foundation\Http\FormRequest;

class VerifyStocktakeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $stocktake = $this->route('stocktake');

        return $stocktake && app(StocktakePolicy::class)->verify($this->user(), $stocktake);
    }

    public function rules(): array
    {
        return [
            'verification_note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
