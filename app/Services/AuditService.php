<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Illuminate\Http\Request;

class AuditService
{
    /**
     * Enregistre un événement d'audit.
     *
     * À appeler dans la transaction métier pour les opérations réussies :
     * si l'écriture de l'audit échoue, l'opération métier doit échouer aussi.
     */
    public function record(array $data, ?User $actor = null): AuditLog
    {
        $category = $data['category'] ?? null;
        $action = $data['action'] ?? null;
        $result = $data['result'] ?? 'success';

        if (! in_array($category, ['business', 'security', 'technical'], true)) {
            throw new InvalidArgumentException('Catégorie d’audit invalide.');
        }

        if (! is_string($action) || trim($action) === '' || mb_strlen($action) > 100) {
            throw new InvalidArgumentException('L’action d’audit est obligatoire et limitée à 100 caractères.');
        }

        if (! in_array($result, ['success', 'denied', 'failed'], true)) {
            throw new InvalidArgumentException('Résultat d’audit invalide.');
        }

        foreach (['old_values', 'new_values', 'metadata'] as $field) {
            if (isset($data[$field]) && ! is_array($data[$field])) {
                throw new InvalidArgumentException("Le champ {$field} doit être un tableau ou null.");
            }
        }

        $actor ??= Auth::user();

        $assignment = $actor
            ? $this->resolveActorAssignment($actor)
            : null;

        $scope = $this->resolveHistoricalScope($assignment);
        $request = app()->bound('request') ? app('request') : null;

        $auditable = $data['auditable'] ?? null;

        if ($auditable !== null && ! $auditable instanceof Model) {
            throw new InvalidArgumentException('La ressource auditée doit être un modèle Eloquent.');
        }

        return AuditLog::create([
            // Identité historique de l'acteur.
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name,
            'actor_role' => $assignment?->role?->name,
            'actor_role_assignment_id' => $assignment?->id,

            // Événement.
            'category' => $category,
            'action' => trim($action),
            'description' => isset($data['description'])
                ? Str::limit((string) $data['description'], 500, '')
                : null,

            // Ressource concernée.
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),

            // Valeurs avant et après, sans données sensibles.
            'old_values' => $this->sanitize($data['old_values'] ?? null),
            'new_values' => $this->sanitize($data['new_values'] ?? null),

            // Périmètre historique.
            'province_id' => $scope['province_id'],
            'province_name' => $scope['province_name'],
            'education_subdivision_id' => $scope['education_subdivision_id'],
            'subdivision_name' => $scope['subdivision_name'],
            'establishment_id' => $scope['establishment_id'],
            'establishment_name' => $scope['establishment_name'],

            // Résultat.
            'result' => $result,

            // Contexte technique.
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'request_id' => $this->resolveRequestId($request),

            // Métadonnées.
            'metadata' => $this->sanitize($data['metadata'] ?? null),
        ]);
    }

    /**
     * Enregistre un refus d'accès ou une opération non autorisée.
     *
     * À appeler après le rollback éventuel de la transaction métier.
     */
    public function recordDenied(array $data, ?User $actor = null): AuditLog
    {
        return $this->record(
            array_merge($data, [
                'category' => 'security',
                'result' => 'denied',
            ]),
            $actor
        );
    }

    /**
     * Enregistre une opération échouée.
     *
     * La catégorie peut être précisée dans $data.
     * À appeler après le rollback éventuel de la transaction métier.
     */
    public function recordFailed(array $data, ?User $actor = null): AuditLog
    {
        return $this->record(
            array_merge([
                'category' => 'security',
            ], $data, [
                'result' => 'failed',
            ]),
            $actor
        );
    }

    /**
     * Retrouve l'affectation métier active et valide de l'acteur.
     * L'affectation principale est prioritaire.
     */
    private function resolveActorAssignment(User $actor): ?Model
    {
        return $actor->roleAssignments()
            ->with([
                'role',
                'province',
                'educationSubdivision.educationProvince.province',
                'establishment.educationSubdivision.educationProvince.province',
            ])
            ->where('is_active', true)
            ->where(function ($query): void {
                $query->whereNull('starts_at')
                    ->orWhereDate('starts_at', '<=', today());
            })
            ->where(function ($query): void {
                $query->whereNull('ends_at')
                    ->orWhereDate('ends_at', '>=', today());
            })
            ->orderByDesc('is_primary')
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Construit une photographie du périmètre de l'affectation.
     */
    private function resolveHistoricalScope(?Model $assignment): array
    {
        $subdivision = $assignment?->educationSubdivision
            ?? $assignment?->establishment?->educationSubdivision;

        $province = $assignment?->province
            ?? $subdivision?->educationProvince?->province;

        return [
            'province_id' => $assignment?->province_id ?? $province?->id,
            'province_name' => $province?->name,

            'education_subdivision_id' => $assignment?->education_subdivision_id
                ?? $assignment?->establishment?->education_subdivision_id
                ?? $subdivision?->id,

            'subdivision_name' => $subdivision?->name,

            'establishment_id' => $assignment?->establishment_id,
            'establishment_name' => $assignment?->establishment?->name,
        ];
    }

    /**
     * Garantit un identifiant UUID cohérent pour la requête courante.
     */
    private function resolveRequestId(?Request $request): string
    {
        if (! $request) {
            return (string) Str::uuid();
        }

        $requestId = $request->attributes->get('audit_request_id');

        if (is_string($requestId) && Str::isUuid($requestId)) {
            return $requestId;
        }

        $headerId = $request->header('X-Request-ID');

        $requestId = is_string($headerId) && Str::isUuid($headerId)
            ? $headerId
            : (string) Str::uuid();

        $request->attributes->set('audit_request_id', $requestId);

        return $requestId;
    }

    /**
     * Retire récursivement les champs susceptibles de contenir des secrets.
     */
    private function sanitize(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $clean = [];

        foreach ($values as $key => $value) {
            if (preg_match(
                '/password|token|secret|authorization|cookie|recovery|private.?key/i',
                (string) $key
            )) {
                continue;
            }

            if (is_array($value)) {
                $value = $this->sanitize($value);
            }

            $clean[$key] = $value;
        }

        return $clean;
    }
}
