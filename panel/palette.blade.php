{{-- Spec UI managed file --}}
@php
    $specUiAppearance = app(\Pterodactyl\Services\SpecUiAppearance::class);
    $specUiTokens = $specUiAppearance->tokens();
@endphp
@if ($specUiTokens)
    <style id="spec-ui-palette">
        :root {
            @foreach ($specUiTokens as $property => $color)
                {{ $property }}: {{ $color }};
            @endforeach
        }
    </style>
@endif
@if (Route::has('spec-ui.logo') && $specUiAppearance->hasLogo())
    <style id="spec-ui-logo">
        :root { --spec-mark: url("{{ route('spec-ui.logo', [], false) }}"); }
    </style>
@endif
