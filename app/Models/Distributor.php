<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Distributor extends Model
{
    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'position',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class, 'distributor_brand', 'distributor_id', 'brand_id')
            ->withPivot('position')
            ->orderBy('distributor_brand.position');
    }
}
