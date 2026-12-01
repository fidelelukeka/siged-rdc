<?php
namespace App\Models;

use App\Models\Enrollment;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    /**
     * Attributs pouvant être assignés en masse.
     */
    protected $fillable = [
        'student_code',
        'last_name',
        'first_name',
        'middle_name',
        'gender',
        'date_of_birth',
        'place_of_birth',
        'nationality',
    ];

    /**
     * Conversion des attributs.
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    /**
     * Nom complet de l'élève.
     */
    public function getFullNameAttribute(): string
    {
        return implode(' ', array_filter([
            $this->last_name,
            $this->first_name,
            $this->middle_name,
        ]));
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }
    /**
        * Parents et tuteurs associés à l'élève.
    */
    public function guardians(): HasMany
    {
        return $this->hasMany(StudentGuardian::class);
    }
    /**
        * Documents justificatifs de l'élève.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }
    /**
        * Historique des transferts de l'élève.
     */
    public function transfers(): HasMany
    {
        return $this->hasMany(StudentTransfer::class);
    }
}
