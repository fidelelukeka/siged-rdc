<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

#[Fillable([
    'actor_id',
    'actor_name',
    'actor_role',
    'actor_role_assignment_id',
    'category',
    'action',
    'description',
    'auditable_type',
    'auditable_id',
    'old_values',
    'new_values',
    'province_id',
    'province_name',
    'education_subdivision_id',
    'subdivision_name',
    'establishment_id',
    'establishment_name',
    'result',
    'ip_address',
    'user_agent',
    'request_id',
    'metadata',
])]
class AuditLog extends Model
{
    /**
     * Le journal ne possède pas de colonne updated_at.
     */
    public const UPDATED_AT = null;

    /**
     * Conversion des données lors de la lecture et de l'écriture.
     */
    protected function casts(): array
    {
        return [
            'actor_id' => 'integer',
            'actor_role_assignment_id' => 'integer',
            'auditable_id' => 'integer',
            'province_id' => 'integer',
            'education_subdivision_id' => 'integer',
            'establishment_id' => 'integer',
            'old_values' => 'array',
            'new_values' => 'array',
            'metadata' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
    * Utiliser l'UUID pour identifier les événements dans les URLs.
    */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Relation polymorphique avec la ressource concernée.
     */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Empêche la modification d'un événement existant.
     */
    protected static function booted(): void
    {
        static::updating(function (AuditLog $auditLog): never {
            throw new LogicException(
                'Les événements du journal d’audit sont immuables.'
            );
        });

        static::creating(function (AuditLog $auditLog): void {
            $auditLog->uuid ??= (string) \Illuminate\Support\Str::uuid();
        });

        /**
         * Empêche la suppression d'un événement existant.
         */
        static::deleting(function (AuditLog $auditLog): never {
            throw new LogicException(
                'La suppression des événements du journal d’audit est interdite.'
            );
        });
    }
}
