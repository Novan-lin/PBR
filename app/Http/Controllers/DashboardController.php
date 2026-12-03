<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Cached metrics based on organization cache version
        $version = Cache::get("org_{$user->organization_id}_cache_version", 1);
        $cacheKey = "dashboard_metrics_v{$version}_u{$user->id}";

        $metrics = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($user) {
            $baseQuery = Conversation::forUser($user);

            $openCount = (clone $baseQuery)->where('status', 'open')->count();
            $pendingCount = (clone $baseQuery)->where('status', 'pending')->count();
            $resolvedCount = (clone $baseQuery)->where('status', 'resolved')->count();
            $unassignedCount = (clone $baseQuery)->whereIn('status', ['open', 'pending'])->whereNull('assigned_to')->count();

            // Average first response time in minutes
            $respondedConversations = (clone $baseQuery)
                ->whereNotNull('first_response_at')
                ->whereNotNull('created_at')
                ->select(['created_at', 'first_response_at'])
                ->get();

            $avgResponseMinutes = null;
            if ($respondedConversations->isNotEmpty()) {
                $totalMinutes = $respondedConversations->reduce(function ($carry, $item) {
                    $created = Carbon::parse($item->created_at);
                    $responded = Carbon::parse($item->first_response_at);

                    return $carry + max(0, $responded->diffInMinutes($created));
                }, 0);
                $avgResponseMinutes = round($totalMinutes / $respondedConversations->count());
            }

            return [
                'openCount' => $openCount,
                'pendingCount' => $pendingCount,
                'resolvedCount' => $resolvedCount,
                'unassignedCount' => $unassignedCount,
                'avgResponseMinutes' => $avgResponseMinutes,
            ];
        });

        $openCount = $metrics['openCount'];
        $pendingCount = $metrics['pendingCount'];
        $resolvedCount = $metrics['resolvedCount'];
        $unassignedCount = $metrics['unassignedCount'];
        $avgResponseMinutes = $metrics['avgResponseMinutes'];

        // Branches overview (queried live as Eloquent Collection)
        $branchesQuery = Branch::where('organization_id', $user->organization_id)->where('is_active', true);
        if ($user->isBranchManager() || $user->isAgent()) {
            $branchesQuery->where('id', $user->branch_id);
        }
        $activeBranches = $branchesQuery->withCount([
            'conversations as active_conversations_count' => function ($q) {
                $q->whereIn('status', ['open', 'pending']);
            },
            'conversations as total_conversations_count',
        ])->get();

        // Recent active conversations needing attention (open or pending)
        $recentConversations = Conversation::forUser($user)
            ->whereIn('status', ['open', 'pending'])
            ->with(['contact', 'branch', 'channel', 'assignee', 'latestMessage'])
            ->orderByRaw('COALESCE(last_message_at, updated_at) DESC')
            ->limit(6)
            ->get();

        // Recent activities from Audit Log
        $activitiesQuery = AuditLog::where('organization_id', $user->organization_id)
            ->with('actor')
            ->latest('id')
            ->limit(5);

        $recentActivities = $activitiesQuery->get();

        return view('dashboard.index', compact(
            'user',
            'openCount',
            'pendingCount',
            'resolvedCount',
            'unassignedCount',
            'activeBranches',
            'avgResponseMinutes',
            'recentConversations',
            'recentActivities'
        ));
    }
}
