<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/** One of the big slides at the top of the home page. */
class HeroSlide extends Model
{
    public const SHOP = 'shop';

    public const CATEGORY = 'category';

    public const PRODUCT = 'product';

    protected $fillable = ['image', 'name', 'tag', 'eyebrow', 'headline', 'text', 'link_type', 'link_slug', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (HeroSlide $slide): void {
            $slide->sort ??= (int) self::max('sort') + 1;
        });

        static::saving(function (HeroSlide $slide): void {
            $slide->headline = implode("\n", self::lines($slide->headline));

            if ($slide->link_type === self::SHOP) {
                $slide->link_slug = null;
            }
        });

        // Photos no slide uses any more
        static::updated(function (HeroSlide $slide): void {
            if ($slide->isDirty('image')) {
                Storage::disk('public')->delete($slide->getOriginal('image'));
            }
        });
        static::deleted(fn (HeroSlide $slide) => Storage::disk('public')->delete($slide->image));
    }

    /** @return array<string> */
    public static function lines(?string $headline): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/\R/u', (string) $headline)), filled(...)));
    }

    public static function shown(): Builder
    {
        return self::where('is_active', true)->orderBy('sort')->orderBy('id');
    }

    public function photoUrl(): string
    {
        return "/storage/{$this->image}";
    }

    /** @return Collection<int, array<string, mixed>> */
    public static function forWebsite(): Collection
    {
        return self::shown()->get()->toBase()->map(fn (HeroSlide $slide): array => [
            'image' => $slide->photoUrl(),
            ...$slide->only(['name', 'tag', 'eyebrow', 'text']),
            'headline' => self::lines($slide->headline),
            ...$slide->button(),
        ]);
    }

    /** Opens the whole shop when its category or product is no longer on the website. @return array{link: string, button: string} */
    private function button(): array
    {
        if ($this->link_type === self::CATEGORY && $category = Category::where('is_active', true)->firstWhere('slug', $this->link_slug)) {
            return ['link' => "/category/{$category->slug}", 'button' => "Shop {$category->name}"];
        }

        if ($this->link_type === self::PRODUCT && Product::where('is_active', true)->has('variants')->where('slug', $this->link_slug)->exists()) {
            return ['link' => "/products/{$this->link_slug}", 'button' => 'View product'];
        }

        return ['link' => '/shop', 'button' => 'Explore the collection'];
    }
}
