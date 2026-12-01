<?php

namespace App\Models;

use App\Models\AdministrativeArea;
use App\Models\EducationPool;
use App\Models\EducationSubdivision;
use App\Models\UserRoleAssignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Establishment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'type',
        'regime',
        'status',
        'creation_year',
        'education_subdivision_id',
        'education_pool_id',
        'administrative_area_id',
        'address',
        'latitude',
        'longitude',
        'location_accuracy_meters',
        'location_verified_at',
        'connectivity_status',
        'phone',
        'email',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'creation_year' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'location_accuracy_meters' => 'decimal:2',
            'location_verified_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function educationSubdivision(): BelongsTo
    {
        return $this->belongsTo(EducationSubdivision::class);
    }

    public function educationPool(): BelongsTo
    {
        return $this->belongsTo(EducationPool::class);
    }

    public function administrativeArea(): BelongsTo
    {
        return $this->belongsTo(AdministrativeArea::class);
    }

    public function userRoleAssignments(): HasMany
    {
        return $this->hasMany(UserRoleAssignment::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }
}
