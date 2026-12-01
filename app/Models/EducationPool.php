<?php

namespace App\Models;

use App\Models\EducationSubdivision;
use App\Models\Establishment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EducationPool extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'education_subdivision_id',
        'code',
        'name',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function educationSubdivision(): BelongsTo
    {
        return $this->belongsTo(EducationSubdivision::class);
    }

    public function establishments(): HasMany
    {
        return $this->hasMany(Establishment::class);
    }
}
