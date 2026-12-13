<?php

namespace Modules\Restaurant\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Modules\Restaurant\Models\ContactMessage;

/** Messages guests sent from the website's Contact page. */
class MessageController extends Controller
{
    public function index(): View
    {
        return view('restaurant::admin.theme_one.message.index', [
            'messages' => ContactMessage::latest('id')->paginate(20),
            'unread'   => ContactMessage::whereNull('read_at')->count(),
        ]);
    }

    public function read(ContactMessage $message): JsonResponse
    {
        $message->update(['read_at' => $message->read_at ?? now()]);

        return response()->json(['success' => true]);
    }

    public function destroy(ContactMessage $message): JsonResponse
    {
        $message->delete();

        return response()->json(['success' => true]);
    }
}
