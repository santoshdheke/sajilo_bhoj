<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Shop\Models\Blog;
use Modules\Shop\Support\ShopTenancy;

/** Blog posts shown on the storefront's Blogs page. */
class BlogController extends Controller
{
    public function index(): View
    {
        return view('shop::admin.theme_one.blog.index', ['blogs' => Blog::latest('id')->paginate(20)]);
    }

    public function create(): View
    {
        return view('shop::admin.theme_one.blog.form', ['blog' => new Blog(['status' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->save($request, new Blog);

        return redirect()->route('shop.admin.blog.index')->with('success', 'Blog post added.');
    }

    public function edit(Blog $blog): View
    {
        return view('shop::admin.theme_one.blog.form', compact('blog'));
    }

    public function update(Request $request, Blog $blog): RedirectResponse
    {
        $this->save($request, $blog);

        return redirect()->route('shop.admin.blog.index')->with('success', 'Blog post updated.');
    }

    public function destroy(Blog $blog): RedirectResponse
    {
        if ($blog->image) {
            Storage::disk('public')->delete($blog->image);
        }
        $blog->delete();

        return back()->with('success', 'Blog post deleted.');
    }

    private function save(Request $request, Blog $blog): void
    {
        $data = $request->validate([
            'title'        => 'required|string|max:255',
            'slug'         => ['required', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/',
                Rule::unique('shop.blogs', 'slug')->where('company_id', ShopTenancy::id())->ignore($blog->id)],
            'excerpt'      => 'nullable|string|max:500',
            'body'         => 'required|string|max:20000',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
            'remove_image' => 'nullable|boolean',
            'status'       => 'nullable|boolean',
        ], ['slug.regex' => 'The URL may only have small letters, numbers and dashes.', 'slug.unique' => 'Another post already uses this URL.'],
            ['slug' => 'URL', 'body' => 'text']);

        unset($data['image'], $data['remove_image']);
        $data['status'] = $request->boolean('status');
        if ($data['status'] && ! $blog->published_at) {
            $data['published_at'] = now();
        }

        if ($request->hasFile('image') || $request->boolean('remove_image')) {
            if ($blog->image) {
                Storage::disk('public')->delete($blog->image);
            }
            $data['image'] = $request->hasFile('image') ? $request->file('image')->store('shop/'.ShopTenancy::id().'/blogs', 'public') : null;
        }

        $blog->fill($data)->save();
    }
}
