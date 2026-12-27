<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BorrowOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\borrow_order_item;
use App\Models\Notification;
use App\Models\User;

class BorrowOrderController extends Controller
{
    // إنشاء طلب استعارة
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'location' => 'required|string',
            'payment_details' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.book_id' => 'required|distinct|exists:books,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.return_date' => 'required|date|after:today',
        ]);

        $borrowing = DB::transaction(function () use ($validated, $request) {
            $borrowing = BorrowOrder::create([
                'user_id' => $request->user()->id,
                'location' => $validated['location'],
                'payment_details' => $validated['payment_details'],
            ]);

            foreach ($validated['items'] as $item) {
                $borrowing->items()->create($item);
            }

                $owners = User::where('role', 'owner')->get();
                //ارسال اشعار للمالك بوجود طلب استعارة جديد
            foreach ($owners as $owner) {
                Notification::create([
                    'user_id' => $owner->id,
                    'title' => 'طلب استعارة جديد',
                    'message' => "وصل طلب استعارة جديد رقم {$borrowing->id} من {$request->user()->name}",
                ]);
            }

            return $borrowing;
        });

        return response()->json([
            'success' => true,
            'message' => 'Borrowing order created successfully',
            'order' => $borrowing->refresh()->load('items.book'),
        ], 201);
    }
        // عرض طلبات المستعير الحالي
    public function myOrders(Request $request): JsonResponse
    {
        $orders = BorrowOrder::with('items.book')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'orders' => $orders,
        ], 200);
    }
        // عرض كل الطلبات (للمالك)
    public function index(): JsonResponse
    {
        $orders = BorrowOrder::with(['user:id,name,phone', 'items.book'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'orders' => $orders,
        ], 200);
    }
        // تغيير حالة الدفع (للمالك)
    public function updatePaymentStatus(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'payment_status' => 'required|in:unpaid,paid',
        ]);

        $order = BorrowOrder::findOrFail($id);
                if ($order->status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تغيير دفع طلب ملغى',
            ], 422);
        }
        $order->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Payment status updated successfully',
            'order' => $order,
        ], 200);
    }
        // تغيير حالة الطلب (للمالك)
    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:preparing,sent,received',
        ]);

        $order = DB::transaction(function () use ($validated, $id) {
            $order = BorrowOrder::with('items.book')
                ->lockForUpdate()
                ->findOrFail($id);
             $flow = ['pending' => 0, 'preparing' => 1, 'sent' => 2, 'received' => 3];

             if (! isset($flow[$order->status]) || $flow[$validated['status']] !== $flow[$order->status] + 1) {
                    throw ValidationException::withMessages([
                    'status' => 'يجب الانتقال للحالة التالية مباشرة',
                                                           ]);
                                                                         }
            // ننقص الكمية فقط عند الانتقال من preparing إلى sent
           if ($validated['status'] === 'sent') { 
                // التحقق والتنقيص بخطوة وحدة حتى ما تصير الكمية بالسالب
                foreach ($order->items as $item) {
                    $updated = Book::where('id', $item->book_id)
                        ->where('quantity', '>=', $item->quantity)
                        ->decrement('quantity', $item->quantity);

                    if (! $updated) {
                        throw ValidationException::withMessages([
                            'status' => "الكمية غير كافية للكتاب: {$item->book->name}",
                        ]);
                    }
                }
            }

            $order->update(['status' => $validated['status']]);

            return $order;
        });

        return response()->json([
            'success' => true,
            'message' => 'Order status updated successfully',
            'order' => $order->fresh('items.book'),
        ], 200);
    }
        // المستعير يؤكد استلام طلبو
    public function markReceived(Request $request, string $id): JsonResponse
    {
        $order = BorrowOrder::where('user_id', $request->user()->id)
            ->findOrFail($id);

        if ($order->status !== 'sent') {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تأكيد الاستلام قبل إرسال الطلب',
            ], 422);
        }

        $order->update(['status' => 'received']);

        return response()->json([
            'success' => true,
            'message' => 'Order marked as received',
            'order' => $order->fresh('items.book'),
        ], 200);
    }
        // تقرير الطلبات خلال فترة
    public function ordersReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => 'required|date',
            'to' => 'required|date|after_or_equal:from',
        ]);

        $user = $request->user();

        $query = BorrowOrder::whereBetween('created_at', [
            $validated['from'] . ' 00:00:00',
            $validated['to'] . ' 23:59:59',
        ]);

        if ($user->role !== 'owner') {
            $query->where('user_id', $user->id);
        }

        $byStatus = (clone $query)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'success' => true,
            'from' => $validated['from'],
            'to' => $validated['to'],
            'total_orders' => (clone $query)->count(),
            'by_status' => $byStatus,
        ], 200);
    }

    // تقرير الكتب المستعارة خلال فترة
    public function booksReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => 'required|date',
            'to' => 'required|date|after_or_equal:from',
        ]);

        $user = $request->user();

        $query = borrow_order_item::whereHas('borrowing', function ($q) use ($validated, $user) {
            $q->whereBetween('created_at', [
                $validated['from'] . ' 00:00:00',
                $validated['to'] . ' 23:59:59',
            ]);

            // بس الطلبات المرسلة أو المستلمة
            $q->whereIn('status', ['sent', 'received']);

            if ($user->role !== 'owner') {
                $q->where('user_id', $user->id);
            }
        });

        $topBooks = (clone $query)
            ->with('book:id,name,author')
            ->selectRaw('book_id, SUM(quantity) as total_borrowed')
            ->groupBy('book_id')
            ->orderByDesc('total_borrowed')
            ->limit(5)
            ->get();

        return response()->json([
            'success' => true,
            'from' => $validated['from'],
            'to' => $validated['to'],
            'total_books_borrowed' => (clone $query)->sum('quantity'),
            'top_books' => $topBooks,
        ], 200);
    }
        // المستعير يلغي طلبو قبل الإرسال
    public function cancel(Request $request, string $id): JsonResponse
    {
        $order = DB::transaction(function () use ($request, $id) {
            $order = BorrowOrder::where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->findOrFail($id);

            if (! in_array($order->status, ['pending', 'preparing']) || $order->payment_status === 'paid') {
                throw ValidationException::withMessages([
                    'status' => 'لا يمكن إلغاء طلب تم إرساله أو دفعه',
                ]);
            }

            $order->update(['status' => 'cancelled']);

            foreach (User::where('role', 'owner')->get() as $owner) {
                Notification::create([
                    'user_id' => $owner->id,
                    'title' => 'إلغاء طلب استعارة',
                    'message' => "تم إلغاء الطلب رقم {$order->id} من {$request->user()->name}",
                ]);
            }

            return $order;
        });

        return response()->json([
            'success' => true,
            'message' => 'Order cancelled successfully',
            'order' => $order->fresh('items.book'),
        ], 200);
    }
}