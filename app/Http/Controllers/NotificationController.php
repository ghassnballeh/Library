<?php

namespace App\Http\Controllers;

use App\Models\borrow_order_item;
use App\Models\BorrowingItem;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'owner') {
            $this->createReturnReminders($user->id);
        }

        $notifications = Notification::where('user_id', $user->id)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'notifications' => $notifications,
        ], 200);
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = Notification::where('user_id', $request->user()->id)
            ->findOrFail($id);

        $notification->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read',
        ], 200);
    }
        // تحديد كل الإشعارات كمقروءة
    public function markAllAsRead(Request $request): JsonResponse
    {
        Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read',
        ], 200);
    }
    private function createReturnReminders(int $userId): void
    {
        $today = Carbon::today();

        $items = borrow_order_item::with(['book'])
            ->whereNull('returned_at')
            ->whereBetween('return_date', [
                $today->toDateString(),
                $today->copy()->addDays(3)->toDateString(),
            ])
            ->whereHas('borrowing', function ($q) use ($userId) {
                $q->where('user_id', $userId)
                  ->whereIn('status', ['sent', 'received']);
            })
            ->get();

        foreach ($items as $item) {
            $remaining = (int) $today->diffInDays(Carbon::parse($item->return_date));

            $message = $remaining === 0
                ? "اليوم هو آخر موعد لإرجاع الكتاب: {$item->book->name}"
                : "باقي {$remaining} يوم لإرجاع الكتاب: {$item->book->name}";

            $alreadySent = Notification::where('user_id', $userId)
                ->where('message', $message)
                ->whereDate('created_at', $today)
                ->exists();

            if (!$alreadySent) {
                Notification::create([
                    'user_id' => $userId,
                    'title' => 'تذكير بإرجاع كتاب',
                    'message' => $message,
                ]);
            }
        }
    }
}