{{-- Spec UI managed file --}}
@extends('layouts.admin')
@include('partials/admin.settings.nav', ['activeTab' => 'appearance'])

@section('title', 'Appearance')

@section('content-header')
    <h1>Appearance</h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.settings') }}">Settings</a></li>
        <li class="active">Appearance</li>
    </ol>
@endsection

@section('content')
    @yield('settings::nav')

    <form class="box spec-appearance" action="{{ route('admin.settings.spec-ui-appearance') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PATCH')

        <div class="box-header with-border">
            <h2 class="box-title">Panel logo</h2>
        </div>
        <div class="box-body">
            <p>The logo appears in the panel header, on sign-in screens, and in the admin header.</p>
            <div class="spec-logo-upload">
                <div id="spec-logo-preview" class="spec-logo-preview" role="img" aria-label="Panel logo preview"></div>
                <div class="spec-logo-field">
                    <label for="spec-logo">Logo image</label>
                    <input type="file" id="spec-logo" name="logo" accept="{{ implode(',', $logoTypes) }}" aria-describedby="spec-logo-help" required>
                    <p id="spec-logo-help" class="help-block">PNG, JPEG, or WebP, up to 2 MB and 2048 × 2048 pixels.</p>
                </div>
            </div>
        </div>
        <div class="box-footer">
            <button type="submit" class="btn btn-primary" name="intent" value="upload-logo">Save logo</button>
            <button type="submit" class="btn btn-default" name="intent" value="reset-logo"
                formenctype="application/x-www-form-urlencoded" formnovalidate @disabled(!$hasLogo)>Restore default logo</button>
        </div>
    </form>

    <form id="spec-ui-appearance" class="box spec-appearance" action="{{ route('admin.settings.spec-ui-appearance') }}" method="POST">
        @csrf
        @method('PATCH')

        <div class="box-header with-border">
            <h2 class="box-title">Panel colors</h2>
        </div>
        <div class="box-body">
            <p>These colors apply to everyone, including on the sign-in page.</p>
            <div class="spec-palette-preset">
                <label for="spec-palette-preset">Palette preset</label>
                <select id="spec-palette-preset" class="form-control" disabled>
                    <option value="">Custom</option>
                    @foreach ($presets as $name => $preset)
                        <option data-colors="{{ json_encode($preset, JSON_THROW_ON_ERROR) }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="spec-appearance-fields">
                @foreach ($fields as $name => $field)
                    @php($value = $colors[$name] ?? $field['default'])
                    <label for="spec-color-{{ $name }}">
                        <span>{{ $field['label'] }}</span>
                        <output for="spec-color-{{ $name }}" aria-hidden="true">{{ strtoupper($value) }}</output>
                        <input type="color" id="spec-color-{{ $name }}" name="{{ $name }}" value="{{ $value }}"
                            @if (!isset($colors[$name])) data-spec-default="{{ $field['token'] }}" @endif>
                    </label>
                @endforeach
            </div>
            <section id="spec-palette-preview" class="spec-palette-preview" aria-labelledby="spec-palette-preview-title">
                <h3 id="spec-palette-preview-title">Live color preview</h3>
                <div class="spec-palette-samples">
                    <div>
                        <strong>Survival SMP</strong>
                        <span class="spec-palette-status">Online</span>
                    </div>
                    <div>
                        <strong>Sign-in screen</strong>
                        <span class="spec-palette-button">Sign in</span>
                    </div>
                </div>
                <p class="help-block" role="status"></p>
            </section>
            <p class="help-block">Spec UI adjusts bright background tints and low-contrast accents to keep the panel readable.</p>
        </div>
        <div class="box-footer">
            <button type="submit" class="btn btn-primary">Save panel colors</button>
            <button type="submit" class="btn btn-default" name="intent" value="reset" @disabled(!$colors)>Restore defaults</button>
        </div>
    </form>
@endsection
