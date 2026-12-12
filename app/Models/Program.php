<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\EducationLevel;
use App\Models\Concerns\HasUniqueSlug;
use Database\Factories\ProgramFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title', 'slug', 'division', 'partner_id', 'education_levels', 'summary', 'description',
    'qualifications', 'custom_html', 'duration_months', 'quota', 'opens_at', 'closes_at', 'is_published',
])]
class Program extends Model
{
    /** @use HasFactory<ProgramFactory> */
    use HasFactory, HasUniqueSlug;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'education_levels' => AsEnumCollection::of(EducationLevel::class),
            'opens_at' => 'date',
            'closes_at' => 'date',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * The partner running this program with Jaya Intero, if any.
     *
     * @return BelongsTo<Partner, $this>
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /**
     * The fields public program cards and the detail page share.
     *
     * @return array{title: string, slug: string, division: string, education_levels: list<string>, summary: string, duration_months: int, quota: ?int, opens_at: ?string, closes_at: ?string, is_open: bool}
     */
    public function toCardArray(): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'division' => $this->division,
            'partner' => $this->partner?->is_published ? $this->partner->name : null,
            'education_levels' => $this->education_levels->map->label()->values()->all(),
            'summary' => $this->summary,
            'duration_months' => $this->duration_months,
            'quota' => $this->quota,
            'opens_at' => $this->opens_at?->translatedFormat('j F Y'),
            'closes_at' => $this->closes_at?->translatedFormat('j F Y'),
            'is_open' => $this->isAcceptingApplications(),
        ];
    }

    /**
     * Open for applicants: the program is open, its quota is not filled,
     * and registration is switched on site-wide.
     */
    public function isAcceptingApplications(): bool
    {
        return $this->isOpen() && ! $this->isFull() && Setting::value('registration_open') === '1';
    }

    /**
     * The quota counts accepted applicants. Uses `accepted_applications_count`
     * when the query loaded it with withAcceptedCount(), otherwise counts.
     */
    public function isFull(): bool
    {
        if ($this->quota === null) {
            return false;
        }

        $acceptedCount = $this->accepted_applications_count
            ?? $this->applications()->where('status', ApplicationStatus::Accepted)->count();

        return $acceptedCount >= $this->quota;
    }

    #[Scope]
    protected function withAcceptedCount(Builder $query): void
    {
        $query->withCount([
            'applications as accepted_applications_count' => fn (Builder $query) => $query->where('status', ApplicationStatus::Accepted),
        ]);
    }

    /**
     * Whether applications are accepted today: published and inside the open period.
     */
    public function isOpen(): bool
    {
        $today = now()->startOfDay();

        return $this->is_published
            && ($this->opens_at === null || $this->opens_at->lte($today))
            && ($this->closes_at === null || $this->closes_at->gte($today));
    }
}
