<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class UpdatePpdbPeriodRequest extends StorePpdbPeriodRequest
{
    public function rules(): array
    {
        $period = $this->route('period');
        $rules = parent::rules();
        $rules['name'] = [
            'required', 'string', 'max:150',
            Rule::unique('ppdb_periods', 'name')
                ->where('school_year', $this->input('school_year'))
                ->ignore($period),
        ];

        return $rules;
    }
}
