<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

class NotificationController extends Controller
{
    /**
     * Display a listing of notifications with simple filters:
     * - all
     * - unread
     * - read
     *
     * @return \Inertia\Response
     */
    public function index(Request $request)
    {
        $user   = $request->user();
        $filter = $request->input('filter', 'all');

        // Build base query depending on filter
        switch ($filter) {
            case 'unread':
                $query = $user->unreadNotifications()->latest();
                break;
            case 'read':
                $query = $user->notifications()->whereNotNull('read_at')->latest();
                break;
            case 'all':
            default:
                $filter = 'all';
                $query  = $user->notifications()->latest();
                break;
        }

        $notifications = $query->paginate(10)->withQueryString();

        return Inertia::render('Dashboard/Notifications/Index', [
            'notifications' => $notifications,
            'filter'        => $filter,
        ]);
    }

    /**
     * Get recent notifications (for dropdown).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function list()
    {
        // For the dropdown we only need the most recent UNREAD notifications
        $notifications  = auth()->user()->unreadNotifications()->latest()->limit(5)->get();
        $unreadCount    = auth()->user()->unreadNotifications()->count();

        return response()->json([
            'notifications' => $notifications,
            'unreadCount'   => $unreadCount
        ]);
    }

    /**
     * Mark a notification as read.
     *
     * @param  string  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAsRead($id)
    {
        $notification = auth()->user()->notifications()->where('id', $id)->first();

        if ($notification) {
            $notification->markAsRead();
        }

        return response()->json(['success' => true]);
    }

    /**
     * Mark all notifications as read.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function markAllAsRead()
    {
        auth()->user()->unreadNotifications->markAsRead();

        return response()->json(['success' => true]);
    }

    /**
     * Delete a single notification.
     *
     * @param  string  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        $notification = auth()->user()->notifications()->where('id', $id)->first();

        if ($notification) {
            $notification->delete();
        }

        return response()->json(['success' => true]);
    }
}
