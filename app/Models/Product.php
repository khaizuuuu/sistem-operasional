<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['sku', 'name', 'unit', 'price', 'min_stock'])]
class Product extends Model
{
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'min_stock' => 'integer',
        ];
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function scopeWithCurrentStock(Builder $query): Builder
    {
        if ($query->getQuery()->columns === null) {
            $query->select('products.*');
        }

        return $query->addSelect([
            'current_stock' => StockMovement::query()
                ->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN qty WHEN type = 'out' THEN -qty ELSE qty END), 0)")
                ->whereColumn('product_id', 'products.id'),
        ]);
    }

    public function currentStock(): int
    {
        return (int) $this->stockMovements()
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'in' THEN qty WHEN type = 'out' THEN -qty ELSE qty END), 0) as balance")
            ->value('balance');
    }
}
