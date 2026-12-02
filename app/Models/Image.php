<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Image extends Model
{
    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'label',
        'path',
        'preview',
        'detail',
        'slot',
        'rows',
        'position',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slot' => 'integer',
            'rows' => 'integer',
            'position' => 'integer',
        ];
    }

    public function brands(): HasMany
    {
        return $this->hasMany(Brand::class, 'image_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'image_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'image_id');
    }
}
