
<x-layouts::app :title="__('Détail du journal d’audit')">
    @php
        $category = match($auditLog->category) {
            'business' => ['Métier', 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400'],
            'security' => ['Sécurité', 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400'],
            'technical' => ['Technique', 'bg-purple-50 text-purple-700 dark:bg-purple-500/10 dark:text-purple-400'],
            default => [$auditLog->category ?? 'Non précisée', 'bg-gray-100 text-gray-700 dark:bg-zinc-800 dark:text-zinc-300']
        };

        $result = match($auditLog->result) {
            'success' => ['Réussi', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400', ''],
            'denied' => ['Accès refusé', 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400', ''],
            'failed' => ['Échec', 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400', ''],
            default => [$auditLog->result ?? 'Non précisé', 'bg-gray-100 text-gray-700 dark:bg-zinc-800 dark:text-zinc-300', '']
        };

        $jsonOptions = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    @endphp

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-7">

        {{-- Navigation et en-tête --}}
        <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
            <div>
                <a href="{{ route('audit-logs.index') }}"
                    class="mb-4 inline-flex items-center gap-2 text-sm font-medium text-gray-500 transition hover:text-blue-700 dark:text-zinc-400 dark:hover:text-blue-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="m15 18-6-6 6-6"/>
                    </svg>
                    Retour au journal d'audit
                </a>

                <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-3xl">
                    Détail de l'événement
                </h1>
                <p class="mt-2 text-sm text-gray-500 dark:text-zinc-400">
                    Consultation détaillée d'une opération enregistrée dans SIGED-RDC.
                </p>
            </div>

            <span class="inline-flex items-center gap-2 self-start rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-medium text-gray-600 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="size-4 text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M12 3 4 6v5c0 5 3.4 8.5 8 10 4.6-1.5 8-5 8-10V6l-8-3Z"/>
                    <path d="m9 12 2 2 4-4"/>
                </svg>
                Enregistrement en lecture seule
            </span>
        </header>

        {{-- Résumé principal --}}
        <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="border-b border-gray-200 p-5 sm:p-6 dark:border-zinc-700">
                <div class="flex flex-col justify-between gap-5 lg:flex-row lg:items-start">
                    <div class="flex items-start gap-4">
                        <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                <path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>
                            </svg>
                        </div>

                        <div class="min-w-0">
                            <div class="mb-2 flex flex-wrap items-center gap-2">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $category[1] }}">
                                    {{ $category[0] }}
                                </span>
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $result[1] }}">
                                    {{ $result[0] }}
                                </span>
                            </div>

                            <h2 class="wrap-break-words text-xl font-bold text-gray-900 dark:text-white">
                                {{ str($auditLog->action)->replace('.', ' · ')->replace('_', ' ')->ucfirst() }}
                            </h2>

                            <p class="mt-2 max-w-3xl text-sm leading-6 text-gray-500 dark:text-zinc-400">
                                {{ $auditLog->description ?? 'Aucune description disponible pour cet événement.' }}
                            </p>
                        </div>
                    </div>

                    <div class="shrink-0 rounded-xl bg-gray-50 px-4 py-3 dark:bg-zinc-800">
                        <p class="text-xs font-medium text-gray-500 dark:text-zinc-400">
                            Date et heure
                        </p>
                        <p class="mt-1 font-semibold tabular-nums text-gray-900 dark:text-white">
                            {{ $auditLog->created_at?->format('d/m/Y') ?? '—' }}
                        </p>
                        <p class="text-sm tabular-nums text-gray-500 dark:text-zinc-400">
                            {{ $auditLog->created_at?->format('H:i:s') ?? '—' }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 divide-y divide-gray-100 sm:grid-cols-3 sm:divide-x sm:divide-y-0 dark:divide-zinc-800">
                <div class="px-5 py-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-400 dark:text-zinc-500">
                        Identifiant interne
                    </p>
                    <p class="mt-1 font-semibold text-gray-800 dark:text-zinc-200">
                        #{{ $auditLog->id }}
                    </p>
                </div>

                <div class="px-5 py-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-400 dark:text-zinc-500">
                        Référence UUID
                    </p>
                    <p class="mt-1 break-all font-mono text-xs font-medium text-gray-700 dark:text-zinc-300">
                        {{ $auditLog->uuid ?? 'Non disponible' }}
                    </p>
                </div>

                <div class="px-5 py-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-400 dark:text-zinc-500">
                        Code de l'opération
                    </p>
                    <p class="mt-1 break-all font-mono text-xs font-medium text-gray-700 dark:text-zinc-300">
                        {{ $auditLog->action ?? '—' }}
                    </p>
                </div>
            </div>
        </section>

        {{-- Identité historique --}}
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center gap-3 border-b border-gray-200 px-5 py-4 dark:border-zinc-700">
                <div class="flex size-9 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M5 21v-2a7 7 0 0 1 14 0v2"/>
                    </svg>
                </div>
                <div>
                    <h2 class="font-semibold text-gray-900 dark:text-white">Identité historique de l'acteur</h2>
                    <p class="text-xs text-gray-500 dark:text-zinc-400">Informations conservées au moment de l'opération.</p>
                </div>
            </div>

            <dl class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-zinc-400">Nom enregistré</dt>
                    <dd class="mt-1.5 font-semibold text-gray-900 dark:text-white">
                        {{ $auditLog->actor_name ?? 'Système' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-zinc-400">Identifiant utilisateur</dt>
                    <dd class="mt-1.5 font-medium text-gray-800 dark:text-zinc-200">
                        {{ $auditLog->actor_id ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-zinc-400">Rôle au moment de l'événement</dt>
                    <dd class="mt-1.5 font-medium text-gray-800 dark:text-zinc-200">
                        {{ $auditLog->actor_role ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-zinc-400">Affectation historique</dt>
                    <dd class="mt-1.5 font-medium text-gray-800 dark:text-zinc-200">
                        {{ $auditLog->actor_role_assignment_id ?? '—' }}
                    </dd>
                </div>
            </dl>
        </section>

        {{-- Périmètre administratif --}}
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center gap-3 border-b border-gray-200 px-5 py-4 dark:border-zinc-700">
                <div class="flex size-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/>
                        <path d="M9 9v.01M9 13v.01M9 17v.01M16 13v.01M16 17v.01"/>
                    </svg>
                </div>
                <div>
                    <h2 class="font-semibold text-gray-900 dark:text-white">Périmètre administratif</h2>
                    <p class="text-xs text-gray-500 dark:text-zinc-400">Contexte territorial enregistré pour l'événement.</p>
                </div>
            </div>

            <dl class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-zinc-400">Province</dt>
                    <dd class="mt-1.5 font-semibold text-gray-900 dark:text-white">
                        {{ $auditLog->province_name ?? 'Non précisée' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-zinc-400">Sous-division</dt>
                    <dd class="mt-1.5 font-semibold text-gray-900 dark:text-white">
                        {{ $auditLog->subdivision_name ?? 'Non précisée' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-zinc-400">Établissement</dt>
                    <dd class="mt-1.5 font-semibold text-gray-900 dark:text-white">
                        {{ $auditLog->establishment_name ?? 'Non précisé' }}
                    </dd>
                </div>
            </dl>
        </section>

        {{-- Objet concerné --}}
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center gap-3 border-b border-gray-200 px-5 py-4 dark:border-zinc-700">
                <div class="flex size-9 items-center justify-center rounded-lg bg-cyan-50 text-cyan-700 dark:bg-cyan-500/10 dark:text-cyan-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M4 4h16v16H4z"/>
                        <path d="M8 8h8M8 12h8M8 16h5"/>
                    </svg>
                </div>
                <div>
                    <h2 class="font-semibold text-gray-900 dark:text-white">Objet concerné</h2>
                    <p class="text-xs text-gray-500 dark:text-zinc-400">Ressource associée à l'opération, lorsqu'elle existe.</p>
                </div>
            </div>

            <dl class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-zinc-400">Type d'objet</dt>
                    <dd class="mt-1.5 break-all font-mono text-sm text-gray-800 dark:text-zinc-200">
                        {{ $auditLog->auditable_type ? class_basename($auditLog->auditable_type) : 'Aucun objet associé' }}
                    </dd>
                    @if ($auditLog->auditable_type)
                        <p class="mt-1 break-all text-xs text-gray-400 dark:text-zinc-500">
                            {{ $auditLog->auditable_type }}
                        </p>
                    @endif
                </div>

                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-zinc-400">Identifiant de l'objet</dt>
                    <dd class="mt-1.5 font-semibold text-gray-900 dark:text-white">
                        {{ $auditLog->auditable_id ?? '—' }}
                    </dd>
                </div>
            </dl>
        </section>

        {{-- Comparaison des valeurs --}}
        <section>
            <div class="mb-4">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">Données de l'opération</h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-zinc-400">
                    Comparaison des valeurs avant et après l'opération.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">

                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4 dark:border-zinc-700">
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white">Anciennes valeurs</h3>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-zinc-400">État avant l'opération</p>
                        </div>
                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-zinc-800 dark:text-zinc-300">
                            Avant
                        </span>
                    </div>

                    <div class="p-5">
                        @if (!empty($auditLog->old_values))
                            <pre class="max-h-96 overflow-auto rounded-lg border border-gray-200 bg-gray-50 p-4 font-mono text-xs leading-6 text-gray-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ json_encode($auditLog->old_values, $jsonOptions) }}</pre>
                        @else
                            <div class="rounded-lg border border-dashed border-gray-300 px-4 py-8 text-center dark:border-zinc-700">
                                <p class="text-sm text-gray-500 dark:text-zinc-400">Aucune ancienne valeur enregistrée.</p>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4 dark:border-zinc-700">
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white">Nouvelles valeurs</h3>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-zinc-400">État après l'opération</p>
                        </div>
                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                            Après
                        </span>
                    </div>

                    <div class="p-5">
                        @if (!empty($auditLog->new_values))
                            <pre class="max-h-96 overflow-auto rounded-lg border border-gray-200 bg-gray-50 p-4 font-mono text-xs leading-6 text-gray-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ json_encode($auditLog->new_values, $jsonOptions) }}</pre>
                        @else
                            <div class="rounded-lg border border-dashed border-gray-300 px-4 py-8 text-center dark:border-zinc-700">
                                <p class="text-sm text-gray-500 dark:text-zinc-400">Aucune nouvelle valeur enregistrée.</p>
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </section>

        {{-- Traçabilité technique --}}
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="flex items-center gap-3 border-b border-gray-200 px-5 py-4 dark:border-zinc-700">
                <div class="flex size-9 items-center justify-center rounded-lg bg-gray-100 text-gray-700 dark:bg-zinc-800 dark:text-zinc-300">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="3" y="4" width="18" height="13" rx="2"/>
                        <path d="M8 21h8m-4-4v4M7 9h10M7 13h6"/>
                    </svg>
                </div>
                <div>
                    <h2 class="font-semibold text-gray-900 dark:text-white">Traçabilité technique</h2>
                    <p class="text-xs text-gray-500 dark:text-zinc-400">Informations relatives à la requête et à son origine.</p>
                </div>
            </div>

            <dl class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-zinc-400">Adresse IP</dt>
                    <dd class="mt-1.5 font-mono text-sm text-gray-800 dark:text-zinc-200">
                        {{ $auditLog->ip_address ?? '—' }}
                    </dd>
                </div>

                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-zinc-400">Identifiant de requête</dt>
                    <dd class="mt-1.5 break-all font-mono text-xs text-gray-800 dark:text-zinc-200">
                        {{ $auditLog->request_id ?? '—' }}
                    </dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-gray-500 dark:text-zinc-400">Navigateur / User-Agent</dt>
                    <dd class="mt-1.5 break-all text-sm leading-6 text-gray-700 dark:text-zinc-300">
                        {{ $auditLog->user_agent ?? '—' }}
                    </dd>
                </div>
            </dl>
        </section>

        {{-- Métadonnées complémentaires --}}
        <details class="group overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 transition hover:bg-gray-50 dark:hover:bg-zinc-800/50">
                <div>
                    <h2 class="font-semibold text-gray-900 dark:text-white">Métadonnées complémentaires</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-zinc-400">
                        Informations techniques additionnelles associées à cet événement.
                    </p>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" class="size-5 shrink-0 text-gray-400 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="m6 9 6 6 6-6"/>
                </svg>
            </summary>

            <div class="border-t border-gray-200 p-5 dark:border-zinc-700">
                @if (!empty($auditLog->metadata))
                    <pre class="max-h-96 overflow-auto rounded-lg border border-gray-200 bg-gray-50 p-4 font-mono text-xs leading-6 text-gray-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ json_encode($auditLog->metadata, $jsonOptions) }}</pre>
                @else
                    <p class="text-sm text-gray-500 dark:text-zinc-400">
                        Aucune métadonnée complémentaire enregistrée.
                    </p>
                @endif
            </div>
        </details>

        {{-- Pied de page --}}
        <div class="flex flex-col justify-between gap-3 border-t border-gray-200 pt-5 sm:flex-row sm:items-center dark:border-zinc-700">
            <p class="text-xs text-gray-400 dark:text-zinc-500">
                SIGED-RDC · Journal de traçabilité · Événement immuable
            </p>

            <a href="{{ route('audit-logs.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700">
                <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="m15 18-6-6 6-6"/>
                </svg>
                Retour au journal
            </a>
        </div>

    </div>
</x-layouts::app>
