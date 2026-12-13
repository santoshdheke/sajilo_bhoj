<?php

namespace Modules\Restaurant\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Restaurant\Models\ContactMessage;
use Modules\Restaurant\Support\Bookings;
use Modules\Restaurant\Support\Tenancy;

/** The Contact page: "Book a Table" (any free table) and "Quick Message". Each form has its own error bag. */
class ContactController extends Controller
{
    public function index()
    {
        return view('restaurant::frontend.theme_one.contact.index');
    }

    public function book(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), ['phone' => 'required|string|max:20'] + Bookings::rules());

        if ($validator->fails()) {
            return $this->back('booking')->withErrors($validator, 'booking')->withInput();
        }
        try {
            Bookings::createAnyTable($validator->validated(), 'booking');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->back('booking')->withErrors($e->errors(), 'booking')->withInput();
        }

        return $this->back('booking')->with('booking_sent', 'Your booking request was sent! We\'ll confirm it shortly.');
    }

    public function message(Request $request): RedirectResponse
    {
        $company   = Tenancy::company() ?? abort(404);
        $validator = Validator::make($request->all(), [
            'name'    => 'required|string|max:100',
            'email'   => 'required|email|max:100',
            'subject' => 'required|string|max:150',
            'message' => 'required|string|max:3000',
        ]);

        if ($validator->fails()) {
            return $this->back('message')->withErrors($validator, 'message')->withInput();
        }

        ContactMessage::create($validator->validated() + ['company_id' => $company->id]);

        return $this->back('message')->with('message_sent', 'Thank you! Your message was sent. We\'ll get back to you soon.');
    }

    /** Back to the Contact page, scrolled to the form that was sent. */
    private function back(string $form): RedirectResponse
    {
        return redirect()->to(route('frontend.contact.index') . '#' . $form);
    }
}
