<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Wygasła sesja przy wysyłaniu zwykłego formularza: zamiast strony "419 Page Expired"
        // wróć do logowania (albo do formularza z danymi, jeśli użytkownik nadal jest zalogowany).
        // Laravel zamienia TokenMismatchException na HttpException(419) przed callbackami.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || ! $e->getPrevious() instanceof TokenMismatchException || $request->expectsJson()) {
                return null;
            }

            if ($request->user()) {
                return back()
                    ->withInput($request->except(['_token', 'password', 'password_confirmation', 'current_password']))
                    ->with('session_notice', 'Strona była otwarta zbyt długo i formularz wygasł. Sprawdź dane i wyślij go jeszcze raz.');
            }

            // Po zalogowaniu wróć na stronę, z której wysłano formularz (nie na adres POST-a).
            redirect()->setIntendedUrl(url()->previous());

            return redirect()->route('login')->with('status', 'Sesja wygasła. Zaloguj się ponownie, żeby kontynuować.');
        });
    })->create();
