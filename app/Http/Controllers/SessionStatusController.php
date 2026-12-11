<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Stan sesji dla paska "sesja wygasła" (resources/js/session-watch.js).
 *
 * Uwaga: samo zapytanie odświeża sesję, więc front woła je tylko na żądanie
 * ("Przedłuż sesję"), gdy licznik dobiegnie końca albo serwer odrzuci zapytanie (401/419).
 */
class SessionStatusController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        return response()
            ->json([
                'authenticated' => $request->user() !== null,
                // Nowy token, gdy sesja została odtworzona (np. przez "zapamiętaj mnie" lub logowanie w innej karcie).
                'csrf_token' => csrf_token(),
                'lifetime' => (int) config('session.lifetime') * 60,
            ])
            ->header('Cache-Control', 'no-store');
    }
}
