<?php

/*
 * Website Instan settings that come from the container's environment. On Flaz Cloud
 * these are set by the app template on Easypanel when a customer buys the app.
 */
return [

    // The first admin account, created on boot when the site has no users yet.
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // The template a new site starts with (korporat, modern, minimalis, spa, kue, sekolah, sma,
    // umroh, ac), with that template's sample pages. Only used on the first boot; afterwards the
    // owner picks templates in the admin.
    'theme' => env('SITE_THEME'),

    // A demo site (Flaz Cloud's demo.solv.id): visitors browse every template's sample
    // pages with ?tema=<template>, without signing in. Nothing is saved.
    'demo' => (bool) env('DEMO_MODE', false),

    // The key Flaz Cloud's client area uses to act for the owner (FlazController). Empty: off.
    'flaz_key' => env('FLAZ_KEY'),

    // Where the owner tops up their Flaz AI credit (the AI assistant runs on it).
    'ai_topup_url' => env('FLAZ_AI_URL', 'https://flaz.id/ai'),

    // Sites allowed to show this one in a frame, besides itself: Flaz Cloud's template previews
    // open demo.solv.id inside flaz.id. Space-separated origins.
    'frame_ancestors' => array_values(array_filter(explode(' ', (string) env('FRAME_ANCESTORS', 'https://flaz.id https://www.flaz.id')))),

    // The owner's time zone: blog post dates are shown and scheduled in it.
    'timezone' => env('SITE_TIMEZONE', 'Asia/Jakarta'),

];
