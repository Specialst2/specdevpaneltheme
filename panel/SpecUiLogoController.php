<?php
/* Spec UI managed file */

declare(strict_types=1);

namespace Pterodactyl\Http\Controllers\Base;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\SpecUiAppearance;

final class SpecUiLogoController extends Controller
{
    public function __invoke(Request $request, SpecUiAppearance $appearance): Response
    {
        $logo = $appearance->logo();
        $type = $logo === null ? null : (@getimagesizefromstring($logo)['mime'] ?? null);
        abort_unless(in_array($type, SpecUiAppearance::LOGO_TYPES, true), 404);

        $response = response($logo, 200, [
            'Content-Type' => $type,
            'Cache-Control' => 'public, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setEtag(hash('sha256', $logo));
        $response->isNotModified($request);

        return $response;
    }
}
