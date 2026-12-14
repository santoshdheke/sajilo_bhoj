<?php

namespace Modules\Shop\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Shop\Models\Concerns\BelongsToShop;

/** A blog post on the storefront. The body is plain text; line breaks are kept. */
class Blog extends Model
{
    use BelongsToShop;

    protected $connection = 'shop';

    protected $fillable = ['company_id', 'title', 'slug', 'excerpt', 'body', 'image', 'status', 'published_at'];

    protected $casts = ['status' => 'boolean', 'published_at' => 'datetime'];

    /** Posts shown on the storefront, newest first. */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', true)->orderByDesc('published_at')->orderByDesc('id');
    }

    public function getImagePathAttribute(): string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : '';
    }

    /** Short text for the post cards: the excerpt, or the start of the body. */
    public function getSummaryAttribute(): string
    {
        return $this->excerpt ?: Str::limit(Str::squish($this->body), 140);
    }
}
