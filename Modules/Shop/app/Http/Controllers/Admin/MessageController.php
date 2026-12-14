<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Shop\Models\ContactMessage;

/** Messages sent from the storefront's Contact page. */
class MessageController extends Controller
{
    public function index(): View
    {
        return view('shop::admin.theme_one.message.index', ['messages' => ContactMessage::latest('id')->paginate(20)]);
    }

    public function read(ContactMessage $message): RedirectResponse
    {
        $message->update(['read_at' => $message->read_at ? null : now()]);

        return back()->with('success', $message->read_at ? 'Marked as read.' : 'Marked as unread.');
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return back()->with('success', 'Message deleted.');
    }
}
