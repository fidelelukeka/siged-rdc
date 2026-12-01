<?php

namespace App\Models;

use App\Models\EducationPool;
use App\Models\EducationProvince;
use App\Models\Establishment;
use App\Models\UserRoleAssignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EducationSubdivision extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'education_province_id',
        'code',
        'name',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function educationProvince(): BelongsTo
    {
        return $this->belongsTo(EducationProvince::class);
    }

    public function pools(): HasMany
    {
        return $this->hasMany(EducationPool::class);
    }

    public function establishments(): HasMany
    {
        return $this->hasMany(Establishment::class);
    }

    public function userRoleAssignments(): HasMany
    {
        return $this->hasMany(UserRoleAssignment::class);
    }
}
