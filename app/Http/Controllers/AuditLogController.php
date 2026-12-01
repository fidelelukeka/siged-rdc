<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Policies\AuditLogPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Affiche les événements accessibles à l'utilisateur connecté.
     */
    public function index(Request $request, AuditLogPolicy $policy): View
    {
        Gate::authorize("viewAny", AuditLog::class);

        $filters = $request->validate([
            "category" => ["nullable", "in:business,security,technical"],
            "result" => ["nullable", "in:success,denied,failed"],
            "action" => ["nullable", "string", "max:100"],
            "search" => ["nullable", "string", "max:100"],
            "from" => ["nullable", "date"],
            "to" => ["nullable", "date", "after_or_equal:from"],
        ]);

        $query = $policy->scopeVisibleTo(
            AuditLog::query(),
            $request->user()
        );

        if (! empty($filters["category"])) {
            $query->where("category", $filters["category"]);
        }

        if (! empty($filters["result"])) {
            $query->where("result", $filters["result"]);
        }

        if (! empty($filters["action"])) {
            $query->where("action", "like", "%{$filters["action"]}%");
        }

        if (! empty($filters["search"])) {
            $search = $filters["search"];

            $query->where(function ($subquery) use ($search): void {
                $subquery->where("actor_name", "like", "%{$search}%")
                    ->orWhere("description", "like", "%{$search}%")
                    ->orWhere("action", "like", "%{$search}%");
            });
        }

        if (! empty($filters["from"])) {
            $query->whereDate("created_at", ">=", $filters["from"]);
        }

        if (! empty($filters["to"])) {
            $query->whereDate("created_at", "<=", $filters["to"]);
        }

        $auditLogs = $query
            ->orderByDesc("created_at")
            ->orderByDesc("id")
            ->paginate(25)
            ->withQueryString();

        return view("audit-logs.index", compact("auditLogs", "filters"));
    }

    /**
     * Affiche le détail d'un événement après vérification du périmètre.
     */
    public function show(AuditLog $auditLog): View
    {
        Gate::authorize("view", $auditLog);

        return view("audit-logs.show", compact("auditLog"));
    }
}
