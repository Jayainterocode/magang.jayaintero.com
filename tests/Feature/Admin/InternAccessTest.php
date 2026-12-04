<?php

use App\Models\User;

test('interns cannot open content or recruitment screens', function (string $routeName) {
    $this->actingAs(User::factory()->intern()->create())
        ->get(route($routeName))
        ->assertForbidden();
})->with([
    'admin.faqs.index',
    'admin.gallery.index',
    'admin.pages.index',
    'admin.applications.index',
    'admin.programs.index',
    'admin.settings.edit',
]);

test('editors can still manage content screens', function (string $routeName) {
    $this->actingAs(User::factory()->create())
        ->get(route($routeName))
        ->assertOk();
})->with([
    'admin.faqs.index',
    'admin.gallery.index',
    'admin.pages.index',
]);

test('interns can open the dashboard and their articles', function (string $routeName) {
    $this->actingAs(User::factory()->intern()->create())
        ->get(route($routeName))
        ->assertOk();
})->with([
    'admin.dashboard',
    'admin.posts.index',
]);

test('an intern belongs to a program', function () {
    $intern = User::factory()->intern()->create();

    expect($intern->isIntern())->toBeTrue()
        ->and($intern->isContentManager())->toBeFalse()
        ->and($intern->program)->not->toBeNull();
});
