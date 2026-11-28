<?php
/* Spec UI managed file */

declare(strict_types=1);

namespace Pterodactyl\Services;

use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FilesystemException;
use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;

final class SpecUiAppearance
{
    public const FIELDS = [
        'accent' => ['label' => 'Accent', 'token' => '--spec-accent', 'default' => '#86c4ff'],
        'page' => ['label' => 'Page tint', 'token' => '--spec-page', 'default' => '#0b111a'],
        'card' => ['label' => 'Card tint', 'token' => '--spec-surface', 'default' => '#111a26'],
    ];

    public const PRESETS = [
        'Slate' => ['accent' => '#86c4ff', 'page' => '#0b111a', 'card' => '#111a26'],
        'Graphite' => ['accent' => '#93e1c4', 'page' => '#101012', 'card' => '#1a1a1e'],
    ];

    public const COLOR_PATTERN = '/\A#[0-9a-f]{6}\z/i';
    public const LOGO_TYPES = ['image/png', 'image/jpeg', 'image/webp'];

    private const KEY = 'settings::spec-ui:palette';
    private const LOGO_PATH = 'spec-ui/logo';

    public function __construct(private SettingsRepositoryInterface $settings)
    {
    }

    public function colors(): array
    {
        try {
            $stored = $this->settings->get(self::KEY, '');
        } catch (QueryException) {
            // Keep the panel on its default palette if the settings table is unavailable.
            return [];
        }

        $colors = json_decode((string) $stored, true);
        foreach (array_keys(self::FIELDS) as $key) {
            if (!is_string($colors[$key] ?? null) || !preg_match(self::COLOR_PATTERN, $colors[$key])) {
                return [];
            }
        }

        return array_intersect_key($colors, self::FIELDS);
    }

    public function save(array $colors): void
    {
        $this->settings->set(self::KEY, json_encode(array_map('strtolower', $colors), JSON_THROW_ON_ERROR));
    }

    public function reset(): void
    {
        $this->settings->forget(self::KEY);
    }

    public function hasLogo(): bool
    {
        try {
            return Storage::disk('local')->fileExists(self::LOGO_PATH);
        } catch (FilesystemException) {
            return false;
        }
    }

    public function logo(): ?string
    {
        return Storage::disk('local')->get(self::LOGO_PATH);
    }

    public function saveLogo(UploadedFile $logo): bool
    {
        $storage = Storage::disk('local');
        $temporary = 'spec-ui/' . $logo->hashName();

        try {
            // Move the complete upload into place so readers always get a complete image.
            return $storage->putFileAs('', $logo, $temporary, 'private') !== false
                && $storage->move($temporary, self::LOGO_PATH);
        } finally {
            $storage->delete($temporary);
        }
    }

    public function resetLogo(): bool
    {
        return Storage::disk('local')->delete(self::LOGO_PATH);
    }

    public function tokens(?array $colors = null): array
    {
        $colors ??= $this->colors();
        if ($colors === []) {
            return [];
        }

        $page = self::darkTint($colors['page'], self::FIELDS['page']['default']);
        $card = self::darkTint($colors['card'], self::FIELDS['card']['default']);
        $hover = self::mix($card, '#ffffff', 0.05);
        $minimum = (max(self::luminance($page), self::luminance($card), self::luminance($hover)) + 0.05) * 4.5 - 0.05;
        $accent = $colors['accent'];
        for ($step = 1; $step <= 10 && self::luminance($accent) < $minimum; ++$step) {
            $accent = self::mix($colors['accent'], '#ffffff', $step / 10);
        }

        return [
            '--spec-accent' => $accent,
            '--spec-accent-ink' => self::luminance($accent) >= 0.179 ? '#000000' : '#ffffff',
            '--spec-page' => $page,
            '--spec-inset' => self::mix($page, '#000000', 0.22),
            '--spec-surface' => $card,
            '--spec-hover' => $hover,
            '--spec-border' => self::mix($card, '#ffffff', 0.12),
            '--spec-border-hover' => self::mix($card, '#ffffff', 0.21),
        ];
    }

    private static function rgb(string $color): array
    {
        return array_map('hexdec', str_split(substr($color, 1), 2));
    }

    private static function mix(string $from, string $to, float $amount): string
    {
        $rgb = array_map(
            static fn (int $start, int $end): int => (int) round($start + ($end - $start) * $amount),
            self::rgb($from),
            self::rgb($to),
        );

        return sprintf('#%02x%02x%02x', ...$rgb);
    }

    private static function luminance(string $color): float
    {
        [$red, $green, $blue] = array_map(static function (int $channel): float {
            $value = $channel / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, self::rgb($color));

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }

    private static function darkTint(string $color, string $base): string
    {
        return self::luminance($color) <= 0.055 ? $color : self::mix($base, $color, 0.18);
    }
}
