# Spec UI V1

Spec UI V1 is a dark Pterodactyl theme by Spec Development for game server hosts. It styles the server dashboard, console, file manager, account, sign-in and administration screens. The server cards show the allocation and CPU, memory and disk usage at a glance.

## Download

Get the Spec UI V1 ZIP from the [latest GitHub release](https://github.com/Specialst2/specdevpaneltheme/releases/latest).

## Panel compatibility

| Panel version | Spec UI availability |
| --- | --- |
| [1.15.2](https://github.com/pterodactyl/panel/releases/tag/v1.15.2) | Verified with Spec UI V1 |
| [1.15.1](https://github.com/pterodactyl/panel/releases/tag/v1.15.1) | Verified with Spec UI V1 |
| [1.15.0](https://github.com/pterodactyl/panel/releases/tag/v1.15.0) | Verified with Spec UI V1 |
| [1.14.1](https://github.com/pterodactyl/panel/releases/tag/v1.14.1) | Verified with Spec UI V1 |

On the listed Panel 1.x releases, the V1 installer passed install, update, and uninstall checks. Browser tests used each release’s shipped frontend and covered sign-in, the dashboard, and saving and restoring Appearance colors and logos. Console and file manager checks used simulated Wings.

## Requirements for Panel 1.x

- A Panel 1.x release listed above with its shipped frontend.
- The Panel's PHP CLI with `proc_open` and access to write its application files, routes, views, and public assets.
- A current browser with support for CSS nesting and `:has()`.

The theme uses CSS and bundled assets with the Panel's existing frontend. Blueprint and a frontend rebuild are unnecessary.

## Install

Extract the download and run the installer from the extracted folder as the owner of the Panel files. Replace `/var/www/pterodactyl` with the path to your Panel if it differs.

```sh
php spec-ui.php install /var/www/pterodactyl
```

The installer publishes versioned theme files under `public/themes/spec-ui/`, adds the panel's Appearance settings, and clears Laravel's route and view caches. If you're switching from a manual Spec UI install, remove the old stylesheet link and move the old theme directory aside before installing.

## Appearance

Panel administrators can go to **Admin → Settings → Appearance** to set the accent, page tint, and card tint. Start from the Slate or Graphite preset or pick your own colors. The live preview shows the adjusted palette before you save. **Save panel colors** applies it across the Panel, including the sign-in page. **Restore defaults** brings back the installed palette, including any colors provided through `branding.css`.

Under **Panel logo**, choose a PNG, JPEG, or WebP file up to 2 MB and 2048 × 2048 pixels. Select **Save logo** to use it in the panel header, on sign-in screens, and in the admin header. **Restore default logo** brings back the installed logo.

## Mobile console

Choose **Hide charts** in the console header to make more room for logs. **Show charts** brings the CPU, memory, and network graphs back. The command field moves above the on-screen keyboard while you type.

## Add your hosting brand

Set the site name in your Panel settings. To set the installed logo, place a square PNG with a transparent background named `brand-mark.png` next to `spec-ui.php`.

Copy [branding.example.css](branding.example.css) to `branding.css` in the same folder. Set `--spec-accent` to your brand color and `--spec-accent-ink` to a contrasting color for text on accent buttons. Change `--spec-radius` to adjust corners. The full palette is at the top of [spec-ui.css](theme/spec-ui.css) if you want to override more colors in `branding.css`.

Place both files before your first install or run `update` to apply them to an existing installation.

## Update or uninstall

To update, extract the new release, copy your `branding.css` and `brand-mark.png` into its folder if you use them, and run the update command. Reapply the theme after a Panel update if it replaces the Blade include.

```sh
php spec-ui.php update /var/www/pterodactyl
```

Run `uninstall` to restore the stock appearance. The command removes the theme assets and Appearance page from the Panel. The Panel keeps saved colors in its database and the uploaded logo in private storage for a future reinstall.

```sh
php spec-ui.php uninstall /var/www/pterodactyl
```

## Offline previews

Open the [dashboard preview](preview.html) in your browser and select Survival SMP to see the [console](console-preview.html). You can also view [server tools](pages-preview.html#files), [account settings](pages-preview.html#account), [sign-in](auth-preview.html), and [administration](admin-preview.html). The previews use read-only sample data and show the default branding.

Inter is distributed under the [SIL Open Font License](theme/assets/Inter-OFL.txt).
