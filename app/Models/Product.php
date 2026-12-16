<?php

namespace App\Models;

use App\Support\Cop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nombre',
        'slug',
        'descripcion',
        'precio',
        'category_id',
        'subcategory_id',
        'activo',
        'destacado',
        'needs_price_review',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'integer',
            'activo' => 'boolean',
            'destacado' => 'boolean',
            'needs_price_review' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('orden')->orderBy('id');
    }

    public function colors(): HasMany
    {
        return $this->hasMany(ProductColor::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function scopeActivo(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function scopeDestacado(Builder $query): Builder
    {
        return $query->where('destacado', true);
    }

    public function scopeBuscar(Builder $query, string $term): Builder
    {
        return $query->whereRaw(
            "nombre_busqueda ILIKE '%' || replace(replace(replace(unaccent(?), '!', '!!'), '%', '!%'), '_', '!_') || '%' ESCAPE '!'",
            [$term],
        );
    }

    public function getPrecioFormateadoAttribute(): string
    {
        return Cop::format($this->precio);
    }
}
