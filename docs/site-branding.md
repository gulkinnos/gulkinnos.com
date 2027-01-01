# Favicon and browser colors

The approved artwork is `public/assets/favicons/favicon.svg`. Its paths, colors,
64×64 intrinsic dimensions, and `viewBox="0 0 64 64"` are unchanged. The tile is
centered and fills the viewBox; there is no oversized SVG canvas to trim.

The old PNGs had large opaque white canvases with the artwork in the top-left:
only 42×42 pixels of the 192×192 icon, 110×110 of the 512×512 icon, and 39×39 of
the 180×180 Apple icon contained non-white pixels. This establishes a raster
scaling/canvas problem, consistent with the Android symptom. The previous
rendering command is not present in this repository, so its exact cause cannot
be established. The replacement generator explicitly scales the SVG to the
output dimensions before resizing; it never enlarges just the canvas.

A read-only check of production on January 1, 2027 confirmed that `/` still
returned `<link rel="icon" href="data:,">` and a CSP with `img-src data:`.
The checkout already contained real icon links and `img-src 'self' data:`.
Production is therefore serving older landing markup/headers. The empty icon
suppresses the fallback favicon; production's CSP also blocks same-origin icons.
The local manifest was separately blocked by `default-src 'none'` without an
explicit `manifest-src`. Package layouts omitted branding metadata entirely.

## Sources and regeneration

Run `python3 scripts/generate-favicons.py` with CairoSVG, Pillow, and the system
Cairo library installed. These are development tools, not application runtime
requirements. For example, install them in a temporary virtual environment.
On Homebrew macOS, Cairo may require `DYLD_FALLBACK_LIBRARY_PATH=/opt/homebrew/lib`.

The script generates:

- PNG icons at 16, 32, 48, 192, and 512 pixels.
- A multi-resolution ICO with 16, 32, 48, and 64 pixel bitmap entries.
- An opaque 180 pixel Apple Touch icon using the original cyan at the corners.
- An opaque 512 pixel maskable icon with the entire original tile inside the
  central safe circle. Extra padding uses the original cyan.
- The manifest, with Muted Slate `#DCE4EB` for theme and launch background colors,
  root scope/start URL, and versioned icon URLs.
- `resources/views/partials/site-branding.blade.php`, the shared branding header.
- The marked branding block in `resources/landing.html`, copied from that header.

The landing page remains a static file served without sessions or Blade.
The generator and regression test keep its header synchronized with the shared
partial. Only that block changes; landing styles, illustrations, animations,
and body markup are unchanged.

The site layout and host-owned overrides under `resources/views/vendor/` include
the same partial for résumé administration, public résumés, file management, and
file previews. Package source and lockfiles are untouched. When updating package
layouts, compare the overrides with the upstream templates to retain new changes.

All declared asset URLs have a content hash query version, including the manifest
and its icons. Regeneration updates versions when content changes. The conventional
`/favicon.ico` and `/apple-touch-icon.png` endpoints remain available. Existing
installed shortcuts may retain icons until the OS refreshes them or they are added
again. Custom CDN cache rules must include query strings in their cache keys.

## Verification

- `npm run build`: passed; existing file-manager dependency and chunk-size warnings.
- `vendor/bin/pint --test`: passed.
- `vendor/bin/phpunit`: passed, 11 tests / 133 assertions. Covers landing, login,
  administration, résumé administration/public résumé, file manager, and preview
  branding; validates asset versions, dimensions, ICO sizes, and manifest values.
- Local Chromium 159: desktop at 2× and Android-emulated at 3×, in light and dark
  modes, loaded landing/login with `#DCE4EB` and no console/CSP errors.
- Unauthenticated HTTP requests to every declared icon and manifest icon: 200.
  Observed MIME types: SVG `image/svg+xml`, PNG `image/png`, ICO
  `image/vnd.microsoft.icon`, manifest `application/manifest+json`. Browser image
  decoding succeeded. Static assets do not require a session or authentication.
- PNG alpha bounds fill each canvas at all generated sizes. Apple and maskable
  PNGs are opaque. The maskable tile is centered with a 113 pixel margin.
- SVG source and landing content from `<style>` onward are byte-for-byte unchanged.
- Muted Slate has 16.34:1 contrast with black. One unconditional theme meta applies
  to both light and dark preferences; the browser chooses its control foreground
  and may adjust or ignore the suggested color. No document color scheme is forced.

## Deployment and manual browser checks

These changes have not been deployed. The production virtual-host/CDN configuration
that serves the old landing page is not in this repository. Update that serving
path to use this checkout's `resources/landing.html` and replace its stale CSP.
For the static landing response, the intended CSP is:

```text
default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data:; manifest-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'
```

A second restrictive CSP added by Nginx or the CDN still applies even if Laravel
sends the correct header. Confirm the actual HTTP response after deployment.
Ensure the server supplies the MIME types above, especially `.webmanifest`, and
purge stale HTML if an intermediary caches it. Rebuild Blade caches during the
normal deployment; generated assets/header are committed and need no Python there.

After deployment, check `/`, `/login`, `/admin`, `/admin/resumes`, `/admin/files`,
a published résumé, and a file preview:

1. In macOS Chrome, verify the Dove in tabs/bookmarks at standard and Retina scale,
   both with a fresh profile and a previously cached visit. Normal desktop Chrome
   tab/toolbar colors are controlled by the user's browser theme.
2. On an actual Android Chrome device, check the centered icon and browser toolbar
   in light and dark modes. Add to the Home Screen and check circular/squircle
   launcher masks. Chromium mobile emulation does not test Android browser chrome.
3. In actual macOS/iOS Safari, check the tab/bookmark fallback, supported toolbar
   tint, and the Apple Touch icon after adding to the Home Screen. Safari/OS
   versions and browser settings control which tint surfaces are available.
4. Confirm all asset requests remain public HTTP 200 with the correct MIME types,
   no redirects to login, and no CSP violations. The declared theme should be
   Muted Slate, while the Dove keeps its original cyan/navy/white colors.

Native Safari, physical Android, installed icons, and visible browser chrome have
not been tested by the automated checks. Browser/OS settings can override website
color suggestions, especially in dark mode.

Compatibility references: [theme-color](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/meta/name/theme-color),
[manifest-src](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Headers/Content-Security-Policy/manifest-src),
[Chrome Android theme support](https://developer.chrome.com/blog/support-for-theme-color-in-chrome-39-for-android),
and [manifest icons](https://developer.mozilla.org/en-US/docs/Web/Progressive_web_apps/Manifest/Reference/icons).
