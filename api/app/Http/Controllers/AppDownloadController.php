<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Encurtador dos links de download do aplicativo: redireciona para a loja
 * (Play Store ou App Store) sem expor o endereço real dela ao cliente final.
 */
class AppDownloadController
{
    public function __invoke(Request $request, ?string $platform = null): RedirectResponse
    {
        $platform ??= $this->detectPlatform((string) $request->userAgent());

        $url = $platform === 'ios'
            ? (config('app_links.ios') ?: config('app_links.android'))
            : config('app_links.android');

        abort_if(blank($url), 404);

        return redirect()->away((string) $url, 302)
            ->header('Cache-Control', 'no-store');
    }

    private function detectPlatform(string $userAgent): string
    {
        return preg_match('/iPhone|iPad|iPod/i', $userAgent) === 1 ? 'ios' : 'android';
    }
}
