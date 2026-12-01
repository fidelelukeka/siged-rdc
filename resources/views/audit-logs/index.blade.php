
<x-layouts::app :title="__('Journal d’audit')">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-7">

        {{-- En-tête --}}
        <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <div class="mb-2 flex items-center gap-2 text-sm text-gray-500 dark:text-zinc-400">
                    <span>Administration</span>
                    <span>/</span>
                    <span class="font-medium text-gray-700 dark:text-zinc-200">Journal d'audit</span>
                </div>

                <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-3xl">
                    Journal d’audit
                </h1>

                <p class="mt-2 max-w-2xl text-sm leading-6 text-gray-500 dark:text-zinc-400">
                    Suivi, consultation et traçabilité des opérations réalisées sur la plateforme SIGED-RDC.
                </p>
            </div>

            <div class="flex items-center gap-2 self-start rounded-xl border border-gray-200 bg-white px-4 py-3 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 sm:self-center">
                <div class="flex size-9 items-center justify-center rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M12 8v4l2.5 2.5"/>
                        <circle cx="12" cy="12" r="9"/>
                    </svg>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-zinc-400">Événements enregistrés</p>
                    <p class="text-lg font-bold tabular-nums text-gray-900 dark:text-white">
                        {{ number_format($auditLogs->total(), 0, ',', ' ') }}
                    </p>
                </div>
            </div>
        </header>

        {{-- Indicateurs --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-gray-500 dark:text-zinc-400">Total affiché</p>
                    <span class="flex size-9 items-center justify-center rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold tabular-nums text-gray-900 dark:text-white">
                    {{ number_format($auditLogs->total(), 0, ',', ' ') }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-zinc-500">Résultats correspondant aux filtres</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-gray-500 dark:text-zinc-400">Opérations réussies</p>
                    <span class="flex size-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m5 12 4 4L19 6"/>
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold tabular-nums text-gray-900 dark:text-white">
                    {{ number_format((clone $auditLogs->getCollection())->where('result', 'success')->count(), 0, ',', ' ') }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-zinc-500">Sur la page actuelle</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-gray-500 dark:text-zinc-400">Accès refusés</p>
                    <span class="flex size-9 items-center justify-center rounded-lg bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="m9 9 6 6m0-6-6 6"/>
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold tabular-nums text-gray-900 dark:text-white">
                    {{ number_format((clone $auditLogs->getCollection())->where('result', 'denied')->count(), 0, ',', ' ') }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-zinc-500">Sur la page actuelle</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-gray-500 dark:text-zinc-400">Opérations en échec</p>
                    <span class="flex size-9 items-center justify-center rounded-lg bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M12 9v4m0 4h.01"/>
                            <path d="M10.3 3.9 1.8 18.2A2 2 0 0 0 3.5 21h17a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold tabular-nums text-gray-900 dark:text-white">
                    {{ number_format((clone $auditLogs->getCollection())->where('result', 'failed')->count(), 0, ',', ' ') }}
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-zinc-500">Sur la page actuelle</p>
            </div>

        </section>

        {{-- Filtres --}}
        
        {{-- Filtres --}}
        <section class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm dark:border-zinc-700/80 dark:bg-zinc-900">

            {{-- En-tête --}}
            <div class="flex flex-col gap-3 border-b border-gray-100 bg-gray-50/80 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800 dark:bg-zinc-900/80">
                <div class="flex items-center gap-3">
                    <div class="flex size-10 items-center justify-center rounded-xl bg-blue-100 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400">
                        <svg xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M4 6h16M7 12h10m-7 6h4"/>
                            <circle cx="19" cy="6" r="2"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">
                            Recherche et filtres
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-zinc-400">
                            Affinez les événements à consulter.
                        </p>
                    </div>
                </div>

                <span class="inline-flex w-fit items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 dark:border-blue-500/20 dark:bg-blue-500/10 dark:text-blue-400">
                    <svg xmlns="http://www.w3.org/2000/svg" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 6h16M7 12h10m-7 6h4"/>
                    </svg>
                    Filtres avancés
                </span>
            </div>

            <form method="GET" action="{{ route('audit-logs.index') }}" class="p-5">

                <div class="grid grid-cols-1 gap-x-5 gap-y-5 md:grid-cols-2 xl:grid-cols-3">

                    {{-- Recherche générale --}}
                    <div>
                        <label for="search" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-zinc-400">
                            Recherche générale
                        </label>
                        <div class="relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400 dark:text-zinc-500">
                                <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <circle cx="11" cy="11" r="7"/>
                                    <path d="m20 20-4-4"/>
                                </svg>
                            </div>
                            <input
                                type="search"
                                name="search"
                                id="search"
                                value="{{ $filters['search'] ?? '' }}"
                                placeholder="Acteur, action ou description..."
                                class="w-full rounded-xl border border-gray-200 bg-gray-50 py-2.5 pl-10 pr-3 text-sm text-gray-900 shadow-sm transition placeholder:text-gray-400 hover:border-gray-300 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 dark:border-zinc-700 dark:bg-zinc-800/70 dark:text-white dark:placeholder:text-zinc-500 dark:hover:border-zinc-600 dark:focus:border-blue-500 dark:focus:bg-zinc-800"
                            >
                        </div>
                    </div>

                    {{-- Catégorie --}}
                    <div>
                        <label for="category" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-zinc-400">
                            Catégorie
                        </label>
                        <select
                            name="category"
                            id="category"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-sm text-gray-900 shadow-sm transition hover:border-gray-300 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 dark:border-zinc-700 dark:bg-zinc-800/70 dark:text-white dark:hover:border-zinc-600 dark:focus:border-blue-500 dark:focus:bg-zinc-800"
                        >
                            <option value="">Toutes les catégories</option>
                            <option value="business" @selected(($filters['category'] ?? '') === 'business')>Métier</option>
                            <option value="security" @selected(($filters['category'] ?? '') === 'security')>Sécurité</option>
                            <option value="technical" @selected(($filters['category'] ?? '') === 'technical')>Technique</option>
                        </select>
                    </div>

                    {{-- Résultat --}}
                    <div>
                        <label for="result" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-zinc-400">
                            Résultat
                        </label>
                        <select
                            name="result"
                            id="result"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-sm text-gray-900 shadow-sm transition hover:border-gray-300 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 dark:border-zinc-700 dark:bg-zinc-800/70 dark:text-white dark:hover:border-zinc-600 dark:focus:border-blue-500 dark:focus:bg-zinc-800"
                        >
                            <option value="">Tous les résultats</option>
                            <option value="success" @selected(($filters['result'] ?? '') === 'success')>Réussi</option>
                            <option value="denied" @selected(($filters['result'] ?? '') === 'denied')>Refusé</option>
                            <option value="failed" @selected(($filters['result'] ?? '') === 'failed')>Échec</option>
                        </select>
                    </div>

                    {{-- Code action --}}
                    <div>
                        <label for="action" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-zinc-400">
                            Code de l'action
                        </label>
                        <input
                            type="text"
                            name="action"
                            id="action"
                            value="{{ $filters['action'] ?? '' }}"
                            placeholder="Ex. users.created"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-sm text-gray-900 shadow-sm transition placeholder:text-gray-400 hover:border-gray-300 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 dark:border-zinc-700 dark:bg-zinc-800/70 dark:text-white dark:placeholder:text-zinc-500 dark:hover:border-zinc-600 dark:focus:border-blue-500 dark:focus:bg-zinc-800"
                        >
                    </div>

                    {{-- Date début --}}
                    <div>
                        <label for="from" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-zinc-400">
                            Date de début
                        </label>
                        <input
                            type="date"
                            name="from"
                            id="from"
                            value="{{ $filters['from'] ?? '' }}"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-sm text-gray-900 shadow-sm transition hover:border-gray-300 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 dark:border-zinc-700 dark:bg-zinc-800/70 dark:text-white dark:hover:border-zinc-600 dark:focus:border-blue-500 dark:focus:bg-zinc-800"
                        >
                    </div>

                    {{-- Date fin --}}
                    <div>
                        <label for="to" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-zinc-400">
                            Date de fin
                        </label>
                        <input
                            type="date"
                            name="to"
                            id="to"
                            value="{{ $filters['to'] ?? '' }}"
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-sm text-gray-900 shadow-sm transition hover:border-gray-300 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/10 dark:border-zinc-700 dark:bg-zinc-800/70 dark:text-white dark:hover:border-zinc-600 dark:focus:border-blue-500 dark:focus:bg-zinc-800"
                        >
                    </div>

                </div>

                {{-- Actions --}}
                <div class="mt-6 flex flex-col gap-3 border-t border-gray-100 pt-5 sm:flex-row sm:items-center dark:border-zinc-800">

                    <div class="flex flex-wrap items-center gap-2.5">

                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 hover:shadow-md focus:outline-none focus:ring-4 focus:ring-blue-500/20 active:scale-[0.98]"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="7"/>
                                <path d="m20 20-4-4"/>
                            </svg>
                            Appliquer les filtres
                        </button>

                        <a
                            href="{{ route('audit-logs.index') }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-600 shadow-sm transition hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900 focus:outline-none focus:ring-4 focus:ring-gray-200/60 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:border-zinc-600 dark:hover:bg-zinc-700 dark:hover:text-white dark:focus:ring-zinc-700"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path d="M3 12a9 9 0 1 0 2.64-6.36L3 8"/>
                                <path d="M3 3v5h5"/>
                            </svg>
                            Réinitialiser
                        </a>

                    </div>

                    {{-- Indicateur de filtres actifs --}}
                    @if (collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty())
                        <div class="flex items-center gap-2 text-xs font-medium text-blue-700 sm:ml-auto dark:text-blue-400">
                            <span class="relative flex size-2">
                                <span class="absolute inline-flex size-full animate-ping rounded-full bg-blue-400 opacity-50"></span>
                                <span class="relative inline-flex size-2 rounded-full bg-blue-600 dark:bg-blue-400"></span>
                            </span>
                            Des filtres sont actifs.
                        </div>
                    @endif

                </div>
            </form>
        </section>

        {{-- Tableau des événements --}}
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900">

            <div class="flex flex-col justify-between gap-2 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center dark:border-zinc-700">
                <div>
                    <h2 class="font-semibold text-gray-900 dark:text-white">Historique des événements</h2>
                    <p class="mt-1 text-xs text-gray-500 dark:text-zinc-400">
                        Sélectionnez une ligne pour consulter son dossier détaillé.
                    </p>
                </div>

                <span class="inline-flex w-fit items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-zinc-800 dark:text-zinc-300">
                    {{ $auditLogs->firstItem() ?? 0 }}–{{ $auditLogs->lastItem() ?? 0 }}
                    sur {{ $auditLogs->total() }}
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-237.5 text-left text-sm">
                    <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500 dark:bg-zinc-800/80 dark:text-zinc-400">
                        <tr>
                            <th class="px-5 py-4 font-semibold">Date et heure</th>
                            <th class="px-5 py-4 font-semibold">Acteur</th>
                            <th class="px-5 py-4 font-semibold">Catégorie</th>
                            <th class="px-5 py-4 font-semibold">Opération</th>
                            <th class="px-5 py-4 font-semibold">Résultat</th>
                            <th class="px-5 py-4 font-semibold">Description</th>
                            <th class="px-5 py-4 text-right font-semibold"> </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 dark:divide-zinc-800">
                        @forelse ($auditLogs as $auditLog)
                            <tr
                                onclick="window.location.href=this.dataset.href"
                                onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();window.location.href=this.dataset.href}"
                                tabindex="0"
                                role="link"
                                aria-label="Consulter l'événement {{ $auditLog->action }}"
                                data-href="{{ route('audit-logs.show', $auditLog) }}"
                                class="group cursor-pointer transition-colors hover:bg-blue-50/60 focus:bg-blue-50/60 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500 dark:hover:bg-blue-500/5 dark:focus:bg-blue-500/5"
                            >
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="font-medium text-gray-800 dark:text-zinc-200">
                                        {{ $auditLog->created_at?->format('d/m/Y') ?? '—' }}
                                    </div>
                                    <div class="mt-1 text-xs tabular-nums text-gray-500 dark:text-zinc-500">
                                        {{ $auditLog->created_at?->format('H:i:s') ?? '—' }}
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-bold text-gray-600 dark:bg-zinc-800 dark:text-zinc-300">
                                            {{ strtoupper(substr($auditLog->actor_name ?? 'S', 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-gray-800 dark:text-zinc-200">
                                                {{ $auditLog->actor_name ?? 'Système' }}
                                            </p>
                                            <p class="mt-0.5 text-xs text-gray-500 dark:text-zinc-500">
                                                {{ $auditLog->actor_role ?? 'Non précisé' }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    @php
                                        $category = match($auditLog->category) {
                                            'business' => ['Métier', 'bg-blue-50 text-blue-700 ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-400'],
                                            'security' => ['Sécurité', 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-400'],
                                            'technical' => ['Technique', 'bg-purple-50 text-purple-700 ring-purple-600/20 dark:bg-purple-500/10 dark:text-purple-400'],
                                            default => [$auditLog->category ?? '—', 'bg-gray-100 text-gray-600 ring-gray-500/20 dark:bg-zinc-800 dark:text-zinc-300']
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $category[1] }}">
                                        {{ $category[0] }}
                                    </span>
                                </td>

                                <td class="px-5 py-4">
                                    <p class="font-semibold text-gray-800 dark:text-zinc-200">
                                        {{ str($auditLog->action)->replace('.', ' · ')->replace('_', ' ')->ucfirst() }}
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500 dark:text-zinc-500">
                                        {{ $auditLog->action }}
                                    </p>
                                </td>

                                <td class="px-5 py-4">
                                    @php
                                        $result = match($auditLog->result) {
                                            'success' => ['Réussi', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'],
                                            'denied' => ['Refusé', 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400'],
                                            'failed' => ['Échec', 'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-400'],
                                            default => [$auditLog->result ?? '—', 'bg-gray-100 text-gray-600 dark:bg-zinc-800 dark:text-zinc-300']
                                        };
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $result[1] }}">
                                        <span class="size-1.5 rounded-full bg-current"></span>
                                        {{ $result[0] }}
                                    </span>
                                </td>

                                <td class="max-w-xs px-5 py-4">
                                    <p class="line-clamp-2 text-sm leading-5 text-gray-600 dark:text-zinc-400">
                                        {{ $auditLog->description ?? 'Aucune description disponible.' }}
                                    </p>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <a
                                        href="{{ route('audit-logs.show', $auditLog) }}"
                                        onclick="event.stopPropagation()"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700 group-hover:border-blue-200 group-hover:text-blue-700 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-blue-500/10 dark:hover:text-blue-400 dark:group-hover:border-blue-500/30 dark:group-hover:text-blue-400"
                                    >
                                        Consulter
                                        <svg xmlns="http://www.w3.org/2000/svg" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="m9 18 6-6-6-6"/>
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-16 text-center">
                                    <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-zinc-800 dark:text-zinc-400">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                            <circle cx="11" cy="11" r="7"/>
                                            <path d="m20 20-4-4"/>
                                        </svg>
                                    </div>
                                    <p class="mt-4 font-semibold text-gray-800 dark:text-white">
                                        Aucun événement trouvé
                                    </p>
                                    <p class="mt-1 text-sm text-gray-500 dark:text-zinc-400">
                                        Essayez de modifier les critères de recherche.
                                    </p>
                                    <a href="{{ route('audit-logs.index') }}"
                                        class="mt-4 inline-flex text-sm font-semibold text-blue-700 hover:underline dark:text-blue-400">
                                        Effacer les filtres
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-gray-200 px-5 py-4 dark:border-zinc-700">
                {{ $auditLogs->links() }}
            </div>
        </section>

        <p class="text-center text-xs text-gray-400 dark:text-zinc-500">
            SIGED-RDC · Journal de traçabilité · Consultation en lecture seule
        </p>
    </div>
</x-layouts::app>
