<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value site settings edited from the admin "Pengaturan" screen.
 * Missing keys fall back to config('jayaintero.settings').
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    private const CacheKey = 'site-settings';

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * @return array<string, string|null>
     */
    public static function values(): array
    {
        $stored = Cache::rememberForever(
            self::CacheKey,
            fn (): array => static::query()->pluck('value', 'key')->all(),
        );

        return array_merge(config('jayaintero.settings'), $stored);
    }

    public static function value(string $key): ?string
    {
        return static::values()[$key] ?? null;
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public static function store(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CacheKey);
    }

    /**
     * Navbar and footer content for the public layout.
     *
     * @return array{nav_items: list<array{label: string, url: string}>, nav_cta_label: ?string, nav_cta_url: ?string, footer_tagline: ?string, footer_links: list<array{label: string, url: string}>, footer_affiliation_title: ?string, footer_copyright: ?string}
     */
    public static function layout(): array
    {
        $values = static::values();

        return [
            'nav_items' => self::decodeLinks($values['nav_items']),
            'nav_cta_label' => $values['nav_cta_label'],
            'nav_cta_url' => $values['nav_cta_url'],
            'footer_tagline' => $values['footer_tagline'],
            'footer_links' => self::decodeLinks($values['footer_links']),
            'footer_affiliation_title' => $values['footer_affiliation_title'],
            'footer_copyright' => $values['footer_copyright'],
        ];
    }

    /**
     * @return list<array{label: string, url: string}>
     */
    private static function decodeLinks(?string $json): array
    {
        $links = json_decode((string) $json, true);

        if (! is_array($links)) {
            return [];
        }

        return array_values(array_filter(
            array_map(fn (mixed $link): ?array => is_array($link) && isset($link['label'], $link['url'])
                ? ['label' => (string) $link['label'], 'url' => (string) $link['url']]
                : null, $links),
        ));
    }

    /**
     * Public contact details shared with every page.
     *
     * @return array{instagram: ?string, whatsapp: ?string, whatsapp_link: ?string, youtube: ?string, address: ?string}
     */
    public static function contact(): array
    {
        $values = static::values();
        $whatsappDigits = preg_replace('/\D+/', '', (string) $values['contact_whatsapp']);

        return [
            'instagram' => $values['contact_instagram'],
            'whatsapp' => $values['contact_whatsapp'],
            'whatsapp_link' => $whatsappDigits ? 'https://wa.me/62'.ltrim($whatsappDigits, '0') : null,
            'youtube' => $values['contact_youtube'],
            'address' => $values['contact_address'],
        ];
    }
}
