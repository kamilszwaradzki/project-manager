<?php

use App\Models\User;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->withoutVite();

    // W testach Laravel nie sprawdza CSRF – symulujemy wygasły token wprost.
    Route::middleware('web')->post('/_test/stale-form', fn () => throw new TokenMismatchException('CSRF token mismatch.'));
});

test('session status reports a logged in user with a fresh csrf token', function () {
    $this->actingAs(User::factory()->create())
        ->getJson(route('session.status'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJson(['authenticated' => true, 'lifetime' => config('session.lifetime') * 60])
        ->assertJsonStructure(['csrf_token']);
});

test('session status reports an expired session to guests', function () {
    $this->getJson(route('session.status'))
        ->assertOk()
        ->assertJson(['authenticated' => false]);
});

test('app layout renders the session banner with the configured lifetime', function () {
    config(['session.lifetime' => 45]);

    $this->actingAs(User::factory()->create())
        ->get(route('projects.index'))
        ->assertOk()
        ->assertSee('sessionWatch(', false)
        ->assertSee('\\u0022lifetime\\u0022:2700', false) // @js koduje cudzysłowy jako \u0022
        ->assertSee('Twoja sesja wygasła.');
});

test('expired form as guest redirects to login with a message and returns to the page afterwards', function () {
    $response = $this->from('/projects/7')->post('/_test/stale-form', ['title' => 'x']);

    $response->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Sesja wygasła. Zaloguj się ponownie, żeby kontynuować.');
    expect(session('url.intended'))->toBe(url('/projects/7'));

    $this->followRedirects($response)->assertSee('Sesja wygasła. Zaloguj się ponownie');
});

test('expired form while still logged in goes back with input and a notice', function () {
    $this->actingAs(User::factory()->create())
        ->from('/projects/7/tasks/create')
        ->post('/_test/stale-form', ['title' => 'Moje zadanie', 'password' => 'tajne'])
        ->assertRedirect('/projects/7/tasks/create')
        ->assertSessionHas('session_notice')
        ->assertSessionHasInput('title', 'Moje zadanie')
        ->assertSessionMissing('_old_input.password');
});

test('notice from the server is shown in the banner', function () {
    $this->actingAs(User::factory()->create())
        ->withSession(['session_notice' => 'Formularz wygasl - testowy komunikat'])
        ->get(route('projects.index'))
        ->assertSee('\\u0022notice\\u0022:\\u0022Formularz wygasl - testowy komunikat\\u0022', false);
});

test('ajax requests with a stale token still get a plain 419 json for the banner', function () {
    $this->postJson('/_test/stale-form')->assertStatus(419);
});
