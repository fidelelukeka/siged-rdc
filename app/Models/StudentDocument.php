<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'document_type',
        'document_number',
        'title',
        'description',
        'file_path',
        'original_filename',
        'mime_type',
        'file_size',
        'issued_by',
        'issued_at',
        'expires_at',
        'verification_status',
        'verified_by',
        'verified_at',
        'verification_remarks',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'issued_at' => 'date',
            'expires_at' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Élève auquel appartient le document.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Agent ayant vérifié le document.
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
