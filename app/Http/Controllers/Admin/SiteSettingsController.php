<?php

namespace App\Http\Controllers\Admin;

use App\Ai\AiCatalog;
use App\Ai\AiClient;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SiteSettingsRequest;
use App\Support\Media;
use App\Support\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SiteSettingsController extends Controller
{
    public function edit(Site $site): Response
    {
        return Inertia::render('site/Settings', [
            'settings' => [
                // The AI key never goes back to the browser, only whether one is saved.
                ...collect($site->all())->except('ai_api_key')->all(),
                'ai_key_set' => $site->aiApiKey() !== null,
                'logo_url' => $site->url('logo'),
                'logo_dark_url' => $site->url('logo_dark'),
                'favicon_url' => $site->url('favicon'),
            ],
            'sitemapUrl' => route('sitemap'),
            // Three simple choices instead of the whole gateway list.
            'aiTiers' => app(AiCatalog::class)->tiers(),
            'aiDefaultModel' => AiClient::DEFAULT_MODEL,
        ]);
    }

    public function update(SiteSettingsRequest $request, Site $site, Media $media): RedirectResponse
    {
        $values = collect($request->validated())
            ->except(['logo', 'logo_dark', 'favicon', 'logo_path', 'remove_logo', 'remove_logo_dark', 'remove_favicon', 'ai_api_key', 'remove_ai_key'])
            ->map(fn ($value) => $value ?? '')
            ->all();

        foreach (['logo', 'logo_dark', 'favicon'] as $file) {
            $old = $site->get($file);
            $picked = $file === 'logo' ? (string) $request->input('logo_path') : '';

            if ($request->hasFile($file)) {
                // A logo is shown at most a few hundred pixels wide; a favicon as a small icon.
                $values[$file] = $media->store($request->file($file), 'site', $file === 'favicon' ? 512 : 1024, $file, webp: false);
            } elseif ($picked !== '' && $media->isLibraryPath($picked)) {
                $values[$file] = $picked;
            } elseif ($request->boolean("remove_{$file}")) {
                $values[$file] = null;
            } else {
                continue;
            }

            // Only an uploaded logo goes; one picked from the library stays there.
            if (is_string($old) && str_starts_with($old, 'site/') && $old !== ($values[$file] ?? null)) {
                Storage::disk('public')->delete($old);
            }
        }

        // A blank key field keeps the saved key; a new one is stored encrypted.
        if ($request->boolean('remove_ai_key')) {
            $values['ai_api_key'] = '';
        } elseif (filled($request->input('ai_api_key'))) {
            $values['ai_api_key'] = Crypt::encryptString((string) $request->input('ai_api_key'));
        }

        $site->put($values);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengaturan situs disimpan.']);

        return to_route('site.edit');
    }
}
