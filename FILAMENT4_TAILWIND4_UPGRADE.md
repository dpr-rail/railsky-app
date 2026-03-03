# Filament 4 + Tailwind v4 Migration — Lösungsweg

## Problem

Nach Änderungen am ZLB Book Page war das CSS aller Seiten unter `/admin` komplett verschwunden
(„Seite komplett unstyled").

## Root Cause

**Filament 4 setzt Tailwind CSS v4 voraus** — das Projekt hatte aber noch Tailwind v3 (`^3.4.18`).

Filament 4 verwendet in seinen CSS-Dateien Tailwind v4-spezifische Syntax:

```css
/* vendor/filament/filament/resources/css/theme.css */
@import 'tailwindcss' source(none);   /* Tailwind v4-Syntax */

/* vendor/filament/support/resources/css/components/badge.css */
@apply bg-color-50 ring-color-600/10; /* Tailwind v4 dynamische Color-Utilities */
```

Diese Klassen existieren in Tailwind v3 nicht.

### Was war vorher kaputt?

1. `resources/css/filament/admin/theme.css` versuchte, Filament-Vendor-CSS zu importieren → **Build-Fehler** (Tailwind v4-Syntax inkompatibel mit v3)
2. Als „Fix" wurde die Theme-CSS-Kompilierung aus `vite.config.js` entfernt
3. Folge: Nur `app.css` (Tailwind v3) wurde kompiliert
4. Filament fiel auf den vorcompilierten `dist/theme.css` zurück (Tailwind v4-CSS, korrekte `.fi-*` Klassen)
5. **ABER**: Das Tailwind v3 `app.css` (außerhalb von `@layer`) hatte **höhere CSS-Kaskaden-Priorität** als alle Tailwind v4 Styles (die ausschließlich in `@layer` definiert sind)
6. → Komplett unstyled

## Lösung: Upgrade auf Tailwind CSS v4

### Schritt 1: Pakete installieren

```bash
cd src
npm install tailwindcss@^4.0.0 @tailwindcss/vite
```

### Schritt 2: `vite.config.js` aktualisieren

```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/filament/admin/theme.css',
                'resources/css/filament/super-admin/theme.css',
            ],
            refresh: true,
        }),
        tailwindcss(),  // Tailwind v4 als Vite-Plugin (kein PostCSS nötig)
    ],
});
```

### Schritt 3: `postcss.config.cjs` vereinfachen

Mit `@tailwindcss/vite` übernimmt das Vite-Plugin die Tailwind-Verarbeitung.
`postcss-import`, `tailwindcss/nesting`, `tailwindcss` als PostCSS-Plugins entfernen:

```js
module.exports = {
  plugins: {
    autoprefixer: {},
  },
}
```

### Schritt 4: Filament Theme CSS-Dateien wiederherstellen

**`resources/css/filament/admin/theme.css`**:
```css
@import '../../../../vendor/filament/filament/resources/css/theme.css';
```

**`resources/css/filament/super-admin/theme.css`**:
```css
@import '../../../../vendor/filament/filament/resources/css/theme.css';
```

### Schritt 5: `resources/css/app.css` auf Tailwind v4 migrieren

Tailwind v3-Syntax (`@tailwind base/components/utilities`) ersetzen:

```css
@import "tailwindcss";

/* Content-Scanning konfigurieren (ersetzt tailwind.config.js content-Array) */
@source "../../app/Filament/**/*.php";
@source "../../resources/views/**/*.blade.php";
@source "../../vendor/filament/**/*.blade.php";
@source "../../resources/js/**/*.js";

/* Custom Colors (ersetzt tailwind.config.js theme.extend.colors) */
@theme {
    --color-danger-50: #fef2f2;
    /* ... weitere Farben ... */
}

/* Forms Plugin (ersetzt require('@tailwindcss/forms') in tailwind.config.js) */
@plugin "@tailwindcss/forms";
```

### Schritt 6: `->viteTheme()` zu den Panel Providern hinzufügen

**`app/Providers/Filament/AdminPanelProvider.php`**:
```php
->viteTheme('resources/css/filament/admin/theme.css')
```

**`app/Providers/Filament/SuperAdminPanelProvider.php`**:
```php
->viteTheme('resources/css/filament/super-admin/theme.css')
```

### Schritt 7: Build ausführen

```bash
cd src && npm run build
```

Erwartetes Output:
```
✓ built in ~13s
public/build/assets/app-XXXX.css      ~99 kB  (Tailwind v4 Utilities)
public/build/assets/theme-XXXX.css   ~512 kB  (Filament Theme + Utilities)
public/build/assets/app-XXXX.js       ~36 kB
```

## Warum funktioniert das jetzt?

1. **`->viteTheme()`** weist Filament an, das Vite-kompilierte CSS zu verwenden (statt dem vorcompilierten `dist/theme.css`)
2. Filament's `theme.css` wird mit **Tailwind v4** kompiliert → alle `.fi-*` Klassen korrekt
3. `app.css` ebenfalls mit **Tailwind v4** → konsistente CSS-Kaskaden-Layer
4. Kein Konflikt mehr zwischen unlayered (v3) und layered (v4) CSS

## Wichtige Hinweise für die Zukunft

### `tailwind.config.js` ist veraltet
In Tailwind v4 wird die Konfiguration in CSS gemacht, nicht in einer JS-Datei.
Die Datei `tailwind.config.js` kann ignoriert oder gelöscht werden.

### Custom Tailwind-Klassen in Blade-Templates
Wenn neue Custom-Klassen in Blade-Templates verwendet werden, muss der Pfad
ggf. in den `@source`-Direktiven in `app.css` ergänzt werden.

### Neue CSS-Features in Tailwind v4
- `@import "tailwindcss"` statt `@tailwind base/components/utilities`
- `@theme { ... }` statt `theme.extend` in tailwind.config.js
- `@plugin "..."` statt `plugins: [require(...)]`
- `@source "..."` statt `content: [...]`
- `bg-color-50` etc. sind dynamische Color-Utilities basierend auf CSS-Variablen

## Diagnose-Tricks

```bash
# Prüfen ob .fi-* Klassen in kompiliertem CSS vorhanden sind
grep -c "\.fi-" src/public/build/assets/theme-*.css

# Prüfen ob CSS aus richtiger Tailwind-Version kommt
head -c 200 src/public/build/assets/app-*.css
# Tailwind v4: beginnt mit "@layer properties{..."
# Tailwind v3: beginnt mit "*,:before,:after{--tw-border-spacing-x:..."

# Prüfen welche CSS-Dateien geladen werden
curl -s "http://TENANT.localhost:8000/admin/login" | grep "\.css"
```
