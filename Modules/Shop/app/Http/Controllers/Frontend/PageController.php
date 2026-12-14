<?php

namespace Modules\Shop\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Shop\Models\Blog;
use Modules\Shop\Models\Category;
use Modules\Shop\Models\ContactMessage;
use Modules\Shop\Models\Product;
use Modules\Shop\Models\ShopSetting;
use Modules\Shop\Models\SpecialOffer;
use Modules\Shop\Support\ShopTenancy;
use Modules\Shop\Support\Storefront;

/** Storefront information pages: offers, blogs, about us and contact us. */
class PageController extends Controller
{
    public function offers(): View
    {
        return view(Storefront::view('home.offers'), [
            'offers'   => SpecialOffer::active()->get(),
            'products' => Product::with('productImage', 'category')->latest()->take(12)->get(),
        ]);
    }

    public function blogs(): View
    {
        return view(Storefront::view('home.blogs'), ['blogs' => Blog::published()->paginate(9)]);
    }

    public function blog(string $slug): View
    {
        $blog = Blog::published()->where('slug', $slug)->firstOrFail();

        return view(Storefront::view('home.blog'), [
            'blog'  => $blog,
            'other' => Blog::published()->whereKeyNot($blog->id)->take(4)->get(),
        ]);
    }

    public function about(): View
    {
        return view(Storefront::view('home.about'), [
            'aboutText'    => ShopSetting::current()->about(ShopTenancy::company()->name),
            'categories'   => Category::where('parent_id', 0)->orderBy('title')->get(),
            'productCount' => Product::count(),
        ]);
    }

    public function contact(): View
    {
        return view(Storefront::view('home.contact'), ['customer' => Auth::guard('shop_customer')->user()]);
    }

    public function sendMessage(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'    => 'required|string|max:100',
            'phone'   => 'required_without:email|nullable|string|max:20',
            'email'   => 'nullable|email|max:100',
            'subject' => 'nullable|string|max:150',
            'message' => 'required|string|max:3000',
        ], ['phone.required_without' => 'Enter your phone number or email so we can reply.']);

        ContactMessage::create($data);

        return redirect()->route('shop.front.contact')->with('success', 'Thank you! Your message was sent. We\'ll get back to you soon.');
    }
}
