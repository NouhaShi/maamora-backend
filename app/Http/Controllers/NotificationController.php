<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    // GET /api/notifications?page=1&tab=all&search=...
    
public function index(Request $request)
{
    $user = $request->user();

    // 1. Aggregate stats for the authenticated admin only
    $stats = DB::table('notifications')
        ->where('notifiable_type', get_class($user))
        ->where('notifiable_id', $user->getKey())
        ->selectRaw("
            COUNT(*) as total,
            COUNT(CASE WHEN (data::jsonb->>'alert_type') = 'FULL_ALERT' OR COALESCE((data::jsonb->>'percentage')::numeric, 0) >= 100 THEN 1 END) as completed,
            COUNT(CASE WHEN COALESCE((data::jsonb->>'alert_type'), '') != 'FULL_ALERT' AND COALESCE((data::jsonb->>'percentage')::numeric, 0) < 100 THEN 1 END) as warning
        ")
        ->first();

    // 2. Filtered notifications for the authenticated admin
    $query = DB::table('notifications')
        ->where('notifiable_type', get_class($user))
        ->where('notifiable_id', $user->getKey())
        ->select(['id', 'type', 'data', 'read_at', 'created_at'])
        ->orderByDesc('created_at');

    $tab = $request->input('tab', 'all');

    if ($tab === 'completed') {
        $query->whereRaw("(data::jsonb->>'alert_type') = 'FULL_ALERT' OR COALESCE((data::jsonb->>'percentage')::numeric, 0) >= 100");
    } elseif ($tab === 'warning') {
        $query->whereRaw("COALESCE((data::jsonb->>'alert_type'), '') != 'FULL_ALERT' AND COALESCE((data::jsonb->>'percentage')::numeric, 0) < 100");
    }

    if ($request->filled('search')) {
        $search = $request->input('search');
        $query->whereRaw("(data::jsonb->>'group_name') ILIKE ?", ["%{$search}%"]);
    }

    $perPage = max(1, min((int) $request->input('per_page', 5), 100));

   // 3. Mark all unread notifications as read when admin opens the page
$user->unreadNotifications()
    ->update(['read_at' => now()]);

// 4. Paginate notifications
$paginated = $query->paginate($perPage);

    return response()->json([
        'stats' => [
            'total' => (int) ($stats->total ?? 0),
            'warning' => (int) ($stats->warning ?? 0),
            'completed' => (int) ($stats->completed ?? 0),
        ],
        'notifications' => $paginated,
    ]);
}

    // GET /api/dashboard/notifications
    public function latest()
    {
        $notifications = DB::table('notifications')
            ->select(['id', 'type', 'data', 'read_at', 'created_at'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return response()->json($notifications);
    }
    // GET /api/notifications/unread-count
public function unreadCount(Request $request)
{
    $unreadCount = $request->user()
        ->unreadNotifications()
        ->count();

    return response()->json([
        'unread_count' => $unreadCount,
    ]);
}
}