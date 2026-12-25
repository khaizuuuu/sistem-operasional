<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['program', 'company_rate', 'employee_rate', 'wage_cap', 'effective_from'])]
class BpjsRate extends Model
{
    protected function casts(): array
    {
        return [
            'company_rate' => 'decimal:4',
            'employee_rate' => 'decimal:4',
            'wage_cap' => 'decimal:2',
            'effective_from' => 'date',
        ];
    }
}
