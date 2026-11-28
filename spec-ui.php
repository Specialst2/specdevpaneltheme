<?php

declare(strict_types=1);

const THEME_FILES = [
    'spec-ui.css',
    'appearance.js',
    'console.js',
    'assets/spec-mark.png',
    'assets/Inter-Variable.woff2',
    'assets/Inter-OFL.txt',
];

const PANEL_FILES = [
    'app/Services/SpecUiAppearance.php' => 'SpecUiAppearance.php',
    'app/Http/Controllers/Admin/Settings/SpecUiAppearanceController.php' => 'SpecUiAppearanceController.php',
    'app/Http/Controllers/Base/SpecUiLogoController.php' => 'SpecUiLogoController.php',
    'resources/views/admin/settings/spec-ui-appearance.blade.php' => 'appearance.blade.php',
    'resources/views/admin/settings/spec-ui-palette.blade.php' => 'palette.blade.php',
];

const OWNER_FILE = '.spec-ui-managed';
const OWNER_CONTENT = "Spec UI managed assets\n";
const HOOK_START = '{{-- Spec UI begin --}}';
const HOOK_END = '{{-- Spec UI end --}}';
const LINK_START = '<link rel="stylesheet" href="{{ asset(\'themes/spec-ui/';
const LINK_END = '/spec-ui.css\') }}">';
const PALETTE_INCLUDE = "@includeIf('admin.settings.spec-ui-palette')";
const APPEARANCE_GUARD = "@if (request()->routeIs('admin.settings.spec-ui-appearance'))";
const CONSOLE_GUARD = "@if (auth()->check() && !request()->is('admin', 'admin/*'))";
const SCRIPT_START = '<script src="{{ asset(\'themes/spec-ui/';
const SCRIPT_END = '/appearance.js\') }}" defer></script>';
const CONSOLE_SCRIPT_END = '/console.js\') }}" defer></script>';
const LOGO_ROUTE = <<<'PHP'
\Illuminate\Support\Facades\Route::get('/spec-ui/logo', \Pterodactyl\Http\Controllers\Base\SpecUiLogoController::class)
    ->withoutMiddleware(['web', 'auth.session', \Pterodactyl\Http\Middleware\RequireTwoFactorAuthentication::class])
    ->name('spec-ui.logo');
PHP;
const ADMIN_ROUTES = <<<'PHP'
\Illuminate\Support\Facades\Route::get('/settings/appearance', [\Pterodactyl\Http\Controllers\Admin\Settings\SpecUiAppearanceController::class, 'index'])
    ->name('admin.settings.spec-ui-appearance');
\Illuminate\Support\Facades\Route::patch('/settings/appearance', [\Pterodactyl\Http\Controllers\Admin\Settings\SpecUiAppearanceController::class, 'update']);
PHP;
const ADMIN_NAV = <<<'BLADE'
                    @if (Route::has('admin.settings.spec-ui-appearance'))
                        <li @if($activeTab === 'appearance')class="active"@endif><a href="{{ route('admin.settings.spec-ui-appearance') }}" @if($activeTab === 'appearance')aria-current="page"@endif>Appearance</a></li>
                    @endif
BLADE;

function readFileContents(string $path): string
{
    if (is_link($path) || !is_file($path) || ($contents = @file_get_contents($path)) === false) {
        throw new RuntimeException("Expected a readable regular file at $path");
    }

    return $contents;
}

function writeFileContents(string $path, string $contents): void
{
    if (@file_put_contents($path, $contents) !== strlen($contents)) {
        throw new RuntimeException("Could not write $path");
    }
}

function makePublicDirectory(string $path): void
{
    if (!@mkdir($path, 0755) || !@chmod($path, 0755)) {
        throw new RuntimeException("Could not create the public directory $path");
    }
}

function hasMarker(string $dir, string $value): bool
{
    $marker = "$dir/" . OWNER_FILE;

    return !is_link($dir) && is_dir($dir) && !is_link($marker) && is_file($marker)
        && @file_get_contents($marker) === $value;
}

function removeIfEmpty(string $dir): void
{
    if (is_link($dir) || !is_dir($dir)) {
        return;
    }

    $entries = @scandir($dir);
    if ($entries === false) {
        throw new RuntimeException("Could not read $dir");
    }

    if ($entries === ['.', '..', OWNER_FILE] && !@unlink("$dir/" . OWNER_FILE)) {
        throw new RuntimeException("Could not remove the ownership marker in $dir");
    }

    // rmdir leaves any extra files and directories in place.
    if (($entries === ['.', '..'] || $entries === ['.', '..', OWNER_FILE]) && !@rmdir($dir)) {
        throw new RuntimeException("Could not remove $dir");
    }
}

function removeReleaseFiles(string $dir): void
{
    // Earlier published revisions bundled Inter in TrueType format.
    foreach ([...THEME_FILES, 'assets/Inter-Variable.ttf'] as $name) {
        $path = "$dir/$name";
        if (str_starts_with($name, 'assets/') && is_link("$dir/assets")) {
            continue;
        }
        if (!is_link($path) && is_file($path) && !@unlink($path)) {
            throw new RuntimeException("Could not remove $path");
        }
    }

    // Only the release directory itself can contain an ownership marker.
    if (!is_link("$dir/assets") && is_dir("$dir/assets") && @scandir("$dir/assets") === ['.', '..']) {
        if (!@rmdir("$dir/assets")) {
            throw new RuntimeException("Could not remove $dir/assets");
        }
    }
    removeIfEmpty($dir);
}

function publishRelease(string $root): string
{
    $files = [];
    foreach (THEME_FILES as $name) {
        $files[$name] = readFileContents(__DIR__ . "/theme/$name");
    }

    $brandStyle = __DIR__ . '/branding.css';
    if (file_exists($brandStyle) || is_link($brandStyle)) {
        $files['spec-ui.css'] .= "\n/* Host branding */\n" . readFileContents($brandStyle) . "\n";
    }

    $brandMark = __DIR__ . '/brand-mark.png';
    if (file_exists($brandMark) || is_link($brandMark)) {
        $mark = readFileContents($brandMark);
        $image = @getimagesizefromstring($mark);
        if (($image[2] ?? null) !== IMAGETYPE_PNG) {
            throw new RuntimeException('brand-mark.png must be a PNG image.');
        }
        $files['assets/spec-mark.png'] = $mark;
    }

    $hash = hash_init('sha256');
    foreach ($files as $name => $contents) {
        hash_update($hash, $name . "\0" . hash('sha256', $contents));
    }
    $revision = hash_final($hash);

    $parent = dirname($root);
    if (is_link($parent)) {
        throw new RuntimeException("Expected a regular directory at $parent");
    }
    if (!is_dir($parent)) {
        makePublicDirectory($parent);
    }

    if (!file_exists($root) && !is_link($root)) {
        makePublicDirectory($root);
        writeFileContents("$root/" . OWNER_FILE, OWNER_CONTENT);
    }
    if (!hasMarker($root, OWNER_CONTENT)) {
        throw new RuntimeException("A directory or file at $root belongs to another installation. Move it aside first.");
    }

    $destination = "$root/$revision";
    if (file_exists($destination) || is_link($destination)) {
        if (!hasMarker($destination, "$revision\n") || is_link("$destination/assets")) {
            throw new RuntimeException("Expected a Spec UI release at $destination");
        }
        foreach ($files as $name => $contents) {
            if (readFileContents("$destination/$name") !== $contents) {
                throw new RuntimeException("Published file $destination/$name differs from this release.");
            }
        }

        return $revision;
    }

    // Publish a complete, immutable copy before switching the Blade link.
    $stage = "$root/.stage-" . bin2hex(random_bytes(8));
    makePublicDirectory($stage);
    try {
        makePublicDirectory("$stage/assets");
        foreach ($files as $name => $contents) {
            $path = "$stage/$name";
            writeFileContents($path, $contents);
            if (!@chmod($path, 0644)) {
                throw new RuntimeException("Could not make $path readable by the web server.");
            }
        }
        writeFileContents("$stage/" . OWNER_FILE, "$revision\n");
        if (!@rename($stage, $destination)) {
            throw new RuntimeException("Could not publish the release to $destination");
        }
    } finally {
        if (is_dir($stage)) {
            removeReleaseFiles($stage);
        }
    }

    return $revision;
}

function managedHook(string $view): ?array
{
    // Recognize the CSS-only hook and the earlier local Appearance editor.
    $script = preg_quote(SCRIPT_START, '~') . '\2';
    $legacy = $script . preg_quote('/appearance.js\') }}"></script>', '~');
    $legacyScript = '\1(?:' . preg_quote('@if (auth()->user()?->root_admin === true)', '~') . '\1' . $legacy . '\1@endif'
        . '|@auth\1' . $legacy . '\1@endauth)';
    $sharedPalette = '\1' . preg_quote(PALETTE_INCLUDE, '~') . '\1' . preg_quote(APPEARANCE_GUARD, '~')
        . '\1' . $script . preg_quote(SCRIPT_END, '~') . '\1@endif';
    $consoleScript = '\1' . preg_quote(CONSOLE_GUARD, '~') . '\1' . $script . preg_quote(CONSOLE_SCRIPT_END, '~') . '\1@endif';
    $body = preg_quote(LINK_START, '~') . '([0-9a-f]{64})' . preg_quote(LINK_END, '~')
        . '(?:' . $legacyScript . '|' . $sharedPalette . '(?:' . $consoleScript . ')?)?';

    return managedBlock($view, HOOK_START, HOOK_END, $body, 'layouts/scripts.blade.php');
}

function managedBlock(string $content, string $start, string $end, string $body, string $name): ?array
{
    $startCount = substr_count($content, $start);
    $endCount = substr_count($content, $end);
    if ($startCount === 0 && $endCount === 0) {
        return null;
    }

    $pattern = '~(\r?\n)' . preg_quote($start, '~') . '\1' . $body . '\1' . preg_quote($end, '~') . '\1~';

    if ($startCount !== 1 || $endCount !== 1 || !preg_match($pattern, $content, $match, PREG_OFFSET_CAPTURE)) {
        throw new RuntimeException("The Spec UI block in $name has been edited or duplicated.");
    }

    return [$match[0][1], strlen($match[0][0]), $match[1][0]];
}

function removeHook(string $view, ?array $hook): string
{
    if ($hook === null) {
        return $view;
    }

    [$offset, $length, $newline] = $hook;
    $before = substr($view, 0, $offset);
    $after = substr($view, $offset + $length);

    // Keep the boundary between third-party edits made before and after the block.
    if ($before !== '' && $after !== '' && !str_ends_with($before, "\n") && !str_starts_with($after, "\n")) {
        return $before . $newline . $after;
    }

    return $before . $after;
}

function writeBlock(string $content, ?array $block, string $start, string $end, string $body, ?string $anchor = null, string $name = 'layouts/scripts.blade.php'): string
{
    $newline = str_contains($content, "\r\n") ? "\r\n" : "\n";
    if ($block === null) {
        $offset = strlen($content);
        if ($anchor !== null) {
            $needle = $newline . $anchor;
            if (substr_count($content, $needle) !== 1) {
                throw new RuntimeException("Could not locate the Spec UI insertion point in $name.");
            }
            $offset = strpos($content, $needle);
        }
        $block = [$offset, 0, $newline];
    }

    [$offset, $length, $newline] = $block;
    $replacement = implode($newline, ['', $start, str_replace("\n", $newline, $body), $end, '']);

    return substr_replace($content, $replacement, $offset, $length);
}

function updateBlock(string $content, string $start, string $end, string $body, string $name, bool $uninstall, ?string $anchor = null): string
{
    $block = managedBlock($content, $start, $end, str_replace("\n", '\1', preg_quote($body, '~')), $name);

    return $uninstall ? removeHook($content, $block) : writeBlock($content, $block, $start, $end, $body, $anchor, $name);
}

function existingFile(string $path): ?string
{
    return file_exists($path) || is_link($path) ? readFileContents($path) : null;
}

function panelFiles(string $panel, bool $uninstall): array
{
    $files = [];
    foreach (PANEL_FILES as $name => $source) {
        $path = "$panel/$name";
        if (realpath(dirname($path)) !== dirname($path)) {
            throw new RuntimeException("Expected a local Panel directory for $name");
        }
        $existing = existingFile($path);
        $marker = str_ends_with($name, '.blade.php') ? '{{-- Spec UI managed file --}}' : "<?php\n/* Spec UI managed file */";
        if ($existing !== null && !str_starts_with($existing, $marker)) {
            if ($uninstall) {
                continue;
            }
            throw new RuntimeException("An unmanaged file exists at $path. Move it aside first.");
        }
        $files[$path] = [$existing, $uninstall ? null : readFileContents(__DIR__ . "/panel/$source")];
    }

    return $files;
}

function replaceFile(string $path, ?string $expected, ?string $contents): void
{
    $directory = dirname($path);
    if (realpath($directory) !== $directory) {
        throw new RuntimeException("Expected a local Panel directory at $directory");
    }
    if (existingFile($path) !== $expected) {
        throw new RuntimeException("Other edits were made to $path. Review them and rerun the command.");
    }
    if ($contents === null) {
        if (!@unlink($path)) {
            throw new RuntimeException("Could not remove $path");
        }
        return;
    }

    $original = $expected === null ? null : @stat($path);
    $temporary = @tempnam($directory, '.spec-ui-');
    if ($temporary === false) {
        throw new RuntimeException("Could not stage a change to $path");
    }

    try {
        if ($original === false || dirname($temporary) !== $directory) {
            throw new RuntimeException("Could not stage a change beside $path");
        }

        writeFileContents($temporary, $contents);
        if ($original !== null && ((fileowner($temporary) !== $original['uid'] && !@chown($temporary, $original['uid']))
            || (filegroup($temporary) !== $original['gid'] && !@chgrp($temporary, $original['gid'])))) {
            throw new RuntimeException("Could not preserve the owner and permissions of $path");
        }
        if (!@chmod($temporary, ($original['mode'] ?? 0644) & 07777)) {
            throw new RuntimeException("Could not set the permissions of $path");
        }

        if (existingFile($path) !== $expected || !@rename($temporary, $path)) {
            throw new RuntimeException("Could not replace $path. Check for other edits and rerun the command.");
        }
    } finally {
        if (is_file($temporary)) {
            @unlink($temporary);
        }
    }
}

function clearCache(string $panel, string $command): void
{
    if (!function_exists('proc_open')) {
        throw new RuntimeException('The Panel PHP CLI needs proc_open to refresh its caches.');
    }

    $environment = getenv();
    $environment['APP_BASE_PATH'] = $panel;
    $process = @proc_open(
        [PHP_BINARY, 'artisan', $command, '--no-interaction', '--no-ansi'],
        [STDIN, STDOUT, STDERR],
        $pipes,
        $panel,
        $environment,
    );
    if (!is_resource($process) || proc_close($process) !== 0) {
        throw new RuntimeException("Artisan $command failed. Fix the reported error, then rerun Spec UI.");
    }
}

function applyPanelChanges(string $panel, array $changes, bool $refreshRoutes): void
{
    $applied = [];
    try {
        foreach ($changes as $path => [$old, $new]) {
            if ($old !== $new) {
                replaceFile($path, $old, $new);
                $applied[$path] = [$old, $new];
            }
        }
        if ($refreshRoutes) {
            clearCache($panel, 'route:clear');
        }
        clearCache($panel, 'view:clear');
    } catch (Throwable $error) {
        foreach (array_reverse($applied, true) as $path => [$old, $new]) {
            replaceFile($path, $new, $old);
        }
        throw $error;
    }
}

if (PHP_SAPI !== 'cli') {
    exit(2);
}

$usage = "Usage: php spec-ui.php {install|update|uninstall} /path/to/pterodactyl\n";
if ($argc === 2 && $argv[1] === '--help') {
    echo $usage;
    exit(0);
}
if ($argc !== 3 || !in_array($argv[1], ['install', 'update', 'uninstall'], true)) {
    fwrite(STDERR, $usage);
    exit(2);
}

try {
    [$command, $target] = array_slice($argv, 1);
    $panel = realpath($target);
    if ($panel === false || !is_dir($panel)
        || (json_decode(readFileContents("$panel/composer.json"), true)['name'] ?? null) !== 'pterodactyl/panel') {
        throw new RuntimeException('Pass the root directory of a Pterodactyl Panel installation.');
    }

    $layouts = "$panel/resources/views/layouts";
    $public = "$panel/public";
    if (realpath($layouts) !== $layouts || realpath($public) !== $public) {
        throw new RuntimeException('Expected local Panel views and public directories.');
    }
    $lock = @fopen($layouts, 'rb');
    if ($lock === false || !@flock($lock, LOCK_EX | LOCK_NB)) {
        throw new RuntimeException('Could not lock the Panel views. Wait for other theme operations to finish and retry.');
    }

    $path = "$layouts/scripts.blade.php";
    $view = readFileContents($path);
    $hook = managedHook($view);
    $root = "$public/themes/spec-ui";
    $ownsAssets = !is_link("$public/themes") && hasMarker($root, OWNER_CONTENT);
    $uninstall = $command === 'uninstall';
    $routesPath = "$panel/routes/admin.php";
    $baseRoutesPath = "$panel/routes/base.php";
    $navPath = "$panel/resources/views/partials/admin/settings/nav.blade.php";
    $routes = readFileContents($routesPath);
    $baseRoutes = readFileContents($baseRoutesPath);
    $nav = readFileContents($navPath);
    $nextRoutes = updateBlock($routes, '// Spec UI begin', '// Spec UI end', ADMIN_ROUTES, 'routes/admin.php', $uninstall);
    $nextBaseRoutes = updateBlock($baseRoutes, '// Spec UI begin', '// Spec UI end', LOGO_ROUTE, 'routes/base.php', $uninstall, "Route::get('/{react}',");
    $nextNav = updateBlock($nav, '                    ' . HOOK_START, '                    ' . HOOK_END,
        ADMIN_NAV, 'partials/admin/settings/nav.blade.php', $uninstall, '                </ul>');
    $files = panelFiles($panel, $uninstall);

    $withoutHook = removeHook($view, $hook);
    $core = readFileContents("$panel/resources/views/templates/base/core.blade.php");
    $wrapper = readFileContents("$panel/resources/views/templates/wrapper.blade.php");
    if (str_contains($withoutHook . $core . $wrapper, 'themes/spec-ui/')) {
        throw new RuntimeException('A manual Spec UI link is present in a Panel template. Remove that link first.');
    }
    if (!is_file("$panel/artisan") || !is_file("$panel/vendor/autoload.php")) {
        throw new RuntimeException('Expected a configured Panel with its PHP dependencies installed.');
    }

    if ($uninstall) {
        if ($hook === null && !$ownsAssets && $routes === $nextRoutes && $baseRoutes === $nextBaseRoutes && $nav === $nextNav
            && !array_filter($files, static fn (array $change): bool => $change[0] !== null)) {
            echo "There is no script-managed Spec UI installation here.\n";
            exit(0);
        }

        applyPanelChanges($panel, [
            $path => [$view, $withoutHook],
            $navPath => [$nav, $nextNav],
            $routesPath => [$routes, $nextRoutes],
            $baseRoutesPath => [$baseRoutes, $nextBaseRoutes],
        ], $routes !== $nextRoutes || $baseRoutes !== $nextBaseRoutes);

        foreach (array_reverse($files, true) as $file => [$old, $new]) {
            if ($old !== $new) {
                replaceFile($file, $old, $new);
            }
        }

        if ($ownsAssets) {
            foreach (new DirectoryIterator($root) as $entry) {
                $revision = $entry->getFilename();
                if (preg_match('/^[0-9a-f]{64}$/D', $revision) && hasMarker($entry->getPathname(), "$revision\n")) {
                    removeReleaseFiles($entry->getPathname());
                }
            }
            removeIfEmpty($root);
        }
        echo "Spec UI uninstalled.\n";
    } else {
        if (!str_contains($core, "@extends('templates/wrapper'")
            || !str_contains($wrapper, "@include('layouts.scripts')")
            || !is_file("$public/assets/manifest.json")) {
            throw new RuntimeException('Expected the Pterodactyl 1.x Blade include and shipped frontend assets.');
        }

        $revision = publishRelease($root);
        $body = implode("\n", [
            LINK_START . $revision . LINK_END, PALETTE_INCLUDE, APPEARANCE_GUARD,
            SCRIPT_START . $revision . SCRIPT_END, '@endif',
            CONSOLE_GUARD, SCRIPT_START . $revision . CONSOLE_SCRIPT_END, '@endif',
        ]);
        $nextView = writeBlock($view, $hook, HOOK_START, HOOK_END, $body);
        applyPanelChanges($panel, [
            ...$files,
            $routesPath => [$routes, $nextRoutes],
            $baseRoutesPath => [$baseRoutes, $nextBaseRoutes],
            $navPath => [$nav, $nextNav],
            $path => [$view, $nextView],
        ], true);
        echo $command === 'install' ? "Spec UI installed.\n" : "Spec UI updated.\n";
    }
} catch (Throwable $error) {
    fwrite(STDERR, "Spec UI: " . $error->getMessage() . "\n");
    exit(1);
} finally {
    if (isset($lock) && is_resource($lock)) {
        fclose($lock);
    }
}
