<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Channel;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $baseQuery = Conversation::forUser($user);

        // Status counts
        $statusCounts = [
            'open' => (clone $baseQuery)->where('status', 'open')->count(),
            'pending' => (clone $baseQuery)->where('status', 'pending')->count(),
            'resolved' => (clone $baseQuery)->where('status', 'resolved')->count(),
        ];
        $totalConversations = array_sum($statusCounts);

        // Priority counts
        $priorityCounts = [
            'urgent' => (clone $baseQuery)->where('priority', 'urgent')->count(),
            'high' => (clone $baseQuery)->where('priority', 'high')->count(),
            'normal' => (clone $baseQuery)->where('priority', 'normal')->count(),
            'low' => (clone $baseQuery)->where('priority', 'low')->count(),
        ];

        // Channel breakdown
        $channels = Channel::where('organization_id', $user->organization_id)->get();
        $channelStats = [];
        foreach ($channels as $channel) {
            $count = (clone $baseQuery)->where('channel_id', $channel->id)->count();
            $channelStats[] = [
                'name' => $channel->name,
                'type' => $channel->type,
                'count' => $count,
                'percent' => $totalConversations > 0 ? round(($count / $totalConversations) * 100, 1) : 0,
            ];
        }

        // Branch breakdown
        $branchesQuery = Branch::where('organization_id', $user->organization_id);
        if ($user->isBranchManager() || $user->isAgent()) {
            $branchesQuery->where('id', $user->branch_id);
        }
        $branches = $branchesQuery->get();

        $branchStats = [];
        foreach ($branches as $branch) {
            $branchConvQuery = Conversation::forUser($user)->where('branch_id', $branch->id);
            $total = (clone $branchConvQuery)->count();
            $resolved = (clone $branchConvQuery)->where('status', 'resolved')->count();
            $open = (clone $branchConvQuery)->where('status', 'open')->count();

            // Avg response time in minutes
            $responded = (clone $branchConvQuery)
                ->whereNotNull('first_response_at')
                ->whereNotNull('created_at')
                ->select(['created_at', 'first_response_at'])
                ->get();

            $avgMinutes = null;
            if ($responded->isNotEmpty()) {
                $totalDiff = $responded->reduce(fn ($c, $i) => $c + max(0, Carbon::parse($i->first_response_at)->diffInMinutes(Carbon::parse($i->created_at))), 0);
                $avgMinutes = round($totalDiff / $responded->count());
            }

            $branchStats[] = [
                'name' => $branch->name,
                'code' => $branch->code,
                'total' => $total,
                'resolved' => $resolved,
                'open' => $open,
                'rate' => $total > 0 ? round(($resolved / $total) * 100, 1) : 0,
                'avg_minutes' => $avgMinutes,
            ];
        }

        return view('reports.index', compact('statusCounts', 'priorityCounts', 'totalConversations', 'channelStats', 'branchStats'));
    }
}
