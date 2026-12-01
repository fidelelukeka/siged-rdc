<?php

namespace App\Models;

use App\Models\AdministrativeArea;
use App\Models\EducationProvince;
use App\Models\UserRoleAssignment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Province extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function administrativeAreas(): HasMany
    {
        return $this->hasMany(AdministrativeArea::class);
    }

    public function educationProvinces(): HasMany
    {
        return $this->hasMany(EducationProvince::class);
    }

    public function userRoleAssignments(): HasMany
    {
        return $this->hasMany(UserRoleAssignment::class);
    }
}
