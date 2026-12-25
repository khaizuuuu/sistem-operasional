<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['min_income', 'max_income', 'rate', 'effective_from'])]
class TaxBracket extends Model
{
    protected function casts(): array
    {
        return [
            'min_income' => 'decimal:2',
            'max_income' => 'decimal:2',
            'rate' => 'decimal:4',
            'effective_from' => 'date',
        ];
    }
}
