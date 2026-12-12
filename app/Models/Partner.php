<?php

namespace App\Models;

use App\Enums\PartnerType;
use Database\Factories\PartnerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Organisations the internship works with: collaborators that co-run programs,
 * and the schools, universities and companies that send or host interns.
 */
#[Fillable(['name', 'type', 'description', 'logo', 'website_url', 'sort_order', 'is_published'])]
class Partner extends Model
{
    /** @use HasFactory<PartnerFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PartnerType::class,
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Program, $this>
     */
    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? Storage::disk('public')->url($this->logo) : null;
    }

    /**
     * Published collaborators for the "Berafiliasi dengan" block in the footer.
     *
     * @return list<array{id: int, name: string, logo_url: ?string, website_url: ?string}>
     */
    public static function affiliates(): array
    {
        return static::query()
            ->published()
            ->where('type', PartnerType::Collaborator)
            ->ordered()
            ->get()
            ->map(fn (self $partner): array => [
                'id' => $partner->id,
                'name' => $partner->name,
                'logo_url' => $partner->logoUrl(),
                'website_url' => $partner->website_url,
            ])
            ->all();
    }

    /**
     * Published partners in display order, shaped for the public pages.
     *
     * @return list<array{id: int, name: string, type: string, type_label: string, description_html: ?string, logo_url: ?string, website_url: ?string}>
     */
    public static function forPublic(): array
    {
        return static::query()
            ->published()
            ->ordered()
            ->get()
            ->map(fn (self $partner): array => [
                'id' => $partner->id,
                'name' => $partner->name,
                'type' => $partner->type->value,
                'type_label' => $partner->type->label(),
                'description_html' => filled($partner->description) ? Str::safeMarkdown($partner->description) : null,
                'logo_url' => $partner->logoUrl(),
                'website_url' => $partner->website_url,
            ])
            ->all();
    }
}
