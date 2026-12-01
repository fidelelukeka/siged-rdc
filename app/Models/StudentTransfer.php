<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentTransfer extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'source_establishment_id',
        'destination_establishment_id',
        'source_enrollment_id',
        'destination_enrollment_id',
        'transfer_date',
        'effective_date',
        'reason',
        'status',
        'requested_by',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'decision_remarks',
    ];

    protected function casts(): array
    {
        return [
            'transfer_date' => 'date',
            'effective_date' => 'date',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    /**
     * Élève concerné.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Établissement d'origine.
     */
    public function sourceEstablishment(): BelongsTo
    {
        return $this->belongsTo(
            Establishment::class,
            'source_establishment_id'
        );
    }

    /**
     * Établissement d'accueil.
     */
    public function destinationEstablishment(): BelongsTo
    {
        return $this->belongsTo(
            Establishment::class,
            'destination_establishment_id'
        );
    }

    /**
     * Inscription dans l'établissement d'origine.
     */
    public function sourceEnrollment(): BelongsTo
    {
        return $this->belongsTo(
            Enrollment::class,
            'source_enrollment_id'
        );
    }

    /**
     * Inscription dans l'établissement d'accueil.
     */
    public function destinationEnrollment(): BelongsTo
    {
        return $this->belongsTo(
            Enrollment::class,
            'destination_enrollment_id'
        );
    }

    /**
     * Utilisateur ayant demandé le transfert.
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * Utilisateur ayant approuvé le transfert.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Utilisateur ayant rejeté le transfert.
     */
    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }
}
