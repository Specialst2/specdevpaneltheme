<?php
/* Spec UI managed file */

declare(strict_types=1);

namespace Pterodactyl\Http\Controllers\Admin\Settings;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\SpecUiAppearance;

final class SpecUiAppearanceController extends Controller
{
    public function __construct(private SpecUiAppearance $appearance, private AlertsMessageBag $alerts)
    {
    }

    public function index(): View
    {
        return view('admin.settings.spec-ui-appearance', [
            'colors' => $this->appearance->colors(),
            'fields' => SpecUiAppearance::FIELDS,
            'presets' => SpecUiAppearance::PRESETS,
            'hasLogo' => $this->appearance->hasLogo(),
            'logoTypes' => SpecUiAppearance::LOGO_TYPES,
        ]);
    }

    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $intent = $request->input('intent');
        if ($intent === 'reset') {
            $this->appearance->reset();
            $this->alerts->success('Default panel colors restored.')->flash();
        } elseif ($intent === 'upload-logo') {
            $validated = $request->validate([
                'logo' => ['bail', 'required', 'file', 'max:2048', 'mimetypes:' . implode(',', SpecUiAppearance::LOGO_TYPES),
                    'dimensions:max_width=2048,max_height=2048'],
            ], [
                'logo.required' => 'Choose a logo image to upload.',
                'logo.max' => 'The logo must be 2 MB or smaller.',
                'logo.mimetypes' => 'The logo must be a PNG, JPEG, or WebP image.',
                'logo.dimensions' => 'The logo must be a valid image up to 2048 × 2048 pixels.',
            ]);
            if (!$this->appearance->saveLogo($validated['logo'])) {
                throw ValidationException::withMessages(['logo' => 'The panel could not save the logo.']);
            }
            $this->alerts->success('Panel logo saved.')->flash();
        } elseif ($intent === 'reset-logo') {
            if (!$this->appearance->resetLogo()) {
                throw ValidationException::withMessages(['logo' => 'The panel could not restore the default logo.']);
            }
            $this->alerts->success('Default panel logo restored.')->flash();
        } else {
            $rules = array_fill_keys(array_keys(SpecUiAppearance::FIELDS), [
                'required', 'string', 'regex:' . SpecUiAppearance::COLOR_PATTERN,
            ]);
            $colors = $request->validate($rules, [
                'regex' => 'The :attribute must be a six-digit hex color.',
            ]);
            if ($intent === 'preview-colors') {
                return response()->json($this->appearance->tokens($colors));
            }
            $this->appearance->save($colors);
            $this->alerts->success('Panel colors saved.')->flash();
        }

        return redirect()->route('admin.settings.spec-ui-appearance');
    }
}
