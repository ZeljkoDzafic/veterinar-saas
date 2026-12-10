<?php

use Illuminate\Support\Facades\Route;

// Web dio (javni sajt i panel) jos nije napravljen; aplikacija je za sada API za mobilni
// klijent (routes/api.php). Pocetna je privremena stranica umjesto Laravelovog `welcome`
// prikaza, koji u repou ne postoji (bio je uzrok greske 500 na `/`).
Route::get('/', fn () => response(
    '<!doctype html><html lang="sr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
    .'<title>MojVeterinar</title></head><body style="font-family:system-ui,sans-serif;max-width:40rem;margin:20vh auto;padding:0 1.5rem;color:#1f2937">'
    .'<h1>MojVeterinar</h1><p>Uskoro: pronađite veterinara, zakažite pregled i vodite karton ljubimca na jednom mjestu.</p>'
    .'<p style="color:#6b7280">Kontakt: office@technetis.net</p></body></html>'
))->name('home');
