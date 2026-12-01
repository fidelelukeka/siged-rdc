<?php

namespace App\Models;

use App\Models\EducationSubdivision;
use App\Models\Province;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EducationProvince extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'province_id',
        'code',
        'name',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    public function subdivisions(): HasMany
    {
        return $this->hasMany(EducationSubdivision::class);
    }
}
