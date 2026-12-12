<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EducationLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProgramRequest;
use App\Models\Partner;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProgramController extends Controller
{
    public function index(): Response
    {
        $programs = Program::query()
            ->latest()
            ->paginate(20)
            ->through(fn (Program $program): array => [
                'id' => $program->id,
                'title' => $program->title,
                'slug' => $program->slug,
                'division' => $program->division,
                'education_levels' => $program->education_levels->map->label()->values(),
                'opens_at' => $program->opens_at?->translatedFormat('j M Y'),
                'closes_at' => $program->closes_at?->translatedFormat('j M Y'),
                'is_published' => $program->is_published,
                'is_open' => $program->isOpen(),
            ]);

        return Inertia::render('Admin/Programs/Index', [
            'programs' => $programs,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Programs/Form', [
            'program' => null,
            'educationLevels' => EducationLevel::options(),
            'partners' => $this->partnerOptions(),
        ]);
    }

    public function store(ProgramRequest $request): RedirectResponse
    {
        Program::create($this->attributesFrom($request));

        return to_route('admin.programs.index')->with('status', 'Program berhasil ditambahkan.');
    }

    public function edit(Program $program): Response
    {
        return Inertia::render('Admin/Programs/Form', [
            'program' => [
                ...$program->only('id', 'title', 'slug', 'division', 'partner_id', 'summary', 'description', 'qualifications', 'custom_html', 'duration_months', 'quota', 'is_published'),
                'education_levels' => $program->education_levels->map->value->values(),
                'opens_at' => $program->opens_at?->toDateString(),
                'closes_at' => $program->closes_at?->toDateString(),
                'has_deadline' => $program->closes_at !== null,
            ],
            'educationLevels' => EducationLevel::options(),
            'partners' => $this->partnerOptions(),
        ]);
    }

    public function update(ProgramRequest $request, Program $program): RedirectResponse
    {
        $program->update($this->attributesFrom($request));

        return to_route('admin.programs.index')->with('status', 'Program berhasil diperbarui.');
    }

    /**
     * @return list<array{value: int, label: string}>
     */
    private function partnerOptions(): array
    {
        return Partner::query()
            ->ordered()
            ->get()
            ->map(fn (Partner $partner): array => ['value' => $partner->id, 'label' => "{$partner->name} ({$partner->type->label()})"])
            ->all();
    }

    /**
     * Choosing "no deadline" clears the closing date, so registration stays open
     * until the program is unpublished or registration is switched off site-wide.
     *
     * @return array<string, mixed>
     */
    private function attributesFrom(ProgramRequest $request): array
    {
        $attributes = [
            ...$request->safe()->except('has_deadline'),
            'is_published' => $request->boolean('is_published'),
        ];

        if ($request->has('has_deadline') && ! $request->boolean('has_deadline')) {
            $attributes['closes_at'] = null;
        }

        return $attributes;
    }

    public function destroy(Program $program): RedirectResponse
    {
        if ($program->applications()->exists()) {
            return back()->with('status', 'Program ini sudah punya lamaran, jadi tidak bisa dihapus. Hapus centang "Tampilkan di website" untuk menyembunyikannya.');
        }

        $program->delete();

        return to_route('admin.programs.index')->with('status', 'Program dihapus.');
    }
}
