<?php

namespace App\Http\Requests;

use App\Models\Report;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('create', Report::class);
        return true;
//        return $this->user()->can('generate-reports');
    }

    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date'],
            'end_date'   => ['required', 'date', 'after_or_equal:start_date'],
            'status'     => ['nullable', 'string', 'in:pending,paid,completed,cancelled'],
        ];
    }
}
