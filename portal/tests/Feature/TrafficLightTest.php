<?php

use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-16 10:30', 'Europe/Amsterdam'));
});

test('users can set and clear their stoplicht', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('light.update'), ['light' => 'rood'])->assertRedirect();
    expect($user->fresh()->lightToday())->toBe('rood');

    $this->actingAs($user)->put(route('light.update'), ['light' => null])->assertRedirect();
    expect($user->fresh()->lightToday())->toBeNull();
});

test('only the three colours are accepted', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('light.update'), ['light' => 'paars'])->assertSessionHasErrors('light');
    expect($user->fresh()->light)->toBeNull();
});

test('guests cannot set a stoplicht', function () {
    $this->put(route('light.update'), ['light' => 'groen'])->assertRedirect(route('login'));
});

test('colleagues see the stoplicht on the start page and under wie is er', function () {
    $anna = User::factory()->create(['name' => 'Anna']);
    $bram = User::factory()->create(['name' => 'Bram']);
    $me = User::factory()->create(['name' => 'Zoë']);
    $this->actingAs($anna)->put(route('light.update'), ['light' => 'groen']);
    $this->actingAs($bram)->put(route('light.update'), ['light' => 'rood']);

    $this->actingAs($me)->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('myLight', null)
            ->has('lights', 2)
            ->where('lights.0.name', 'Bram') // rood first
            ->where('lights.0.light', 'rood')
            ->where('lights.1.light', 'groen'));

    $this->actingAs($me)->get(route('presence.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('people.0.name', 'Anna')
            ->where('people.0.light', 'groen')
            ->where('people.2.light', null));
});

test('the stoplicht goes out at the end of the day', function () {
    $anna = User::factory()->create();
    $this->actingAs($anna)->put(route('light.update'), ['light' => 'oranje']);

    $this->travelTo(CarbonImmutable::parse('2026-12-17 08:00', 'Europe/Amsterdam'));

    expect($anna->fresh()->lightToday())->toBeNull();
    $this->actingAs(User::factory()->create())->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->has('lights', 0));
});

test('deactivated colleagues are not shown', function () {
    $anna = User::factory()->create();
    $this->actingAs($anna)->put(route('light.update'), ['light' => 'groen']);
    $anna->forceFill(['deactivated_at' => now()])->save();

    $this->actingAs(User::factory()->create())->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->has('lights', 0));
});
