<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Supported UI / result languages
    |--------------------------------------------------------------------------
    |
    | English is the source language. Every other language falls back to
    | English when a translation key is missing, so the app never breaks.
    |
    */

    'default' => env('APP_LOCALE', 'en'),

    'fallback' => env('APP_FALLBACK_LOCALE', 'en'),

    'supported' => [
        'en', // English
        'hi', // Hindi
        'bn', // Bengali
        'mr', // Marathi
        'te', // Telugu
        'ta', // Tamil
        'gu', // Gujarati
        'kn', // Kannada
        'ml', // Malayalam
        'pa', // Punjabi
        'or', // Odia
        'as', // Assamese
        'ur', // Urdu
    ],

    'names' => [
        'en' => 'English',
        'hi' => 'हिन्दी',
        'bn' => 'বাংলা',
        'mr' => 'मराठी',
        'te' => 'తెలుగు',
        'ta' => 'தமிழ்',
        'gu' => 'ગુજરાતી',
        'kn' => 'ಕನ್ನಡ',
        'ml' => 'മലയാളം',
        'pa' => 'ਪੰਜਾਬੀ',
        'or' => 'ଓଡ଼ିଆ',
        'as' => 'অসমীয়া',
        'ur' => 'اردو',
    ],

    'rtl' => ['ur'],

];
