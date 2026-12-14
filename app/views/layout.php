<?php

/**
 * The one shell around every page (docs/spec/06-oberflaeche.md section 1).
 * What differs per area comes from $bereich (App\View\Area): navigation, and
 * whether a CSRF token travels with htmx requests.
 *
 * @var \App\View\Area $bereich
 * @var string $content
 * @var string $partialsDir
 * @var string $appName
 * @var string $version
 * @var string $faviconUrl
 * @var string $faviconTyp
 * @var string|null $appleIconUrl
 * @var list<string> $stylesheets
 * @var \App\Domain\Konto|null $konto
 * @var array{seit: string, grund: string}|null $wartung maintenance flag, set by App\View\View
 * @var list<string>|null $styles stylesheets of one page (a vendored
 *      library's, e.g. Leaflet on the map), loaded BEFORE the design system
 *      so its rules win where both style the same element
 * @var bool|null $barrierefreiVorschau set by the pattern page only: shows
 *      the page in the Barrierefrei-Modus without changing the setting
 * @var list<\App\Service\Neuigkeiten\VersionNeuigkeiten> $neuigkeiten news the
 *      account has not seen yet (issue #145), set by App\View\View - empty
 *      for htmx requests and public pages
 */
$seitentitel = ($title ?? '') !== '' ? $title . ' – ' . $appName : $appName;
// The public pages may have no session, so they have no token - and then
// the body carries no hx-headers at all.
$csrfToken = ($bereich !== \App\View\Area::Oeffentlich && ($csrf ?? '') !== '') ? (string) $csrf : null;
// Barrierefrei-Modus: one class on <html> that overrides the tokens of the
// design system (06 section 4) - no second layout.
$barrierefrei = ($konto ?? null)?->barrierefrei === true || ($barrierefreiVorschau ?? false) === true;
$htmlKlasse = $barrierefrei ? ' class="modus-barrierefrei"' : '';
?>
<!DOCTYPE html>
<html lang="de"<?= $htmlKlasse ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($seitentitel) ?></title>
    <?php /* htmx is configured through this meta element and NOT through a
             script: script-src 'self' without 'unsafe-inline' rules inline
             scripts out (CLAUDE.md section 4). includeIndicatorStyles off:
             htmx would otherwise inject a style element, which style-src
             'self' drops silently. selfRequestsOnly: an htmx attribute must
             never send member data to a foreign host. historyCacheSize 0:
             htmx would otherwise keep snapshots of whole pages - member data
             - in sessionStorage (02 section 7). allowEval off: the CSP has
             no 'unsafe-eval' anyway, and nothing here may need it.
             attributesToSettle without "style": htmx would otherwise
             write the style attribute of a swapped element back and
             forth, which style-src 'self' blocks with a console error on
             every swap (issue #36). */ ?>
    <meta name="htmx-config" content='{"includeIndicatorStyles":false,"selfRequestsOnly":true,"historyCacheSize":0,"allowEval":false,"attributesToSettle":["class","width","height"]}'>
    <?php foreach ([...($styles ?? []), ...$stylesheets] as $stylesheet): ?>
    <link rel="stylesheet" href="<?= e($stylesheet) ?>?v=<?= e($version) ?>">
    <?php endforeach; ?>
    <link rel="icon" href="<?= e($faviconUrl) ?>" type="<?= e($faviconTyp) ?>">
    <?php if ($appleIconUrl !== null): ?>
    <link rel="apple-touch-icon" href="<?= e($appleIconUrl) ?>">
    <?php endif; ?>
    <?php /* Installable app (06 section 6): on every page, the login
             included, so it can be installed from there. */ ?>
    <link rel="manifest" href="<?= e(\App\PublicPages\ManifestController::PFAD) ?>">
    <meta name="theme-color" content="<?= e(\App\PublicPages\ManifestController::THEME_FARBE) ?>">
    <?php /* The same names as the manifest: Safari on iOS prefers
             apple-mobile-web-app-title for the label under the icon and
             would otherwise take the page title. */ ?>
    <meta name="application-name" content="<?= e(\App\PublicPages\ManifestController::NAME) ?>">
    <meta name="apple-mobile-web-app-title" content="<?= e(\App\PublicPages\ManifestController::KURZNAME) ?>">
    <?php /* Only external files (CLAUDE.md section 4); values a script needs
             travel as data-* attributes. */ ?>
    <script src="/js/vendor/htmx.min.js?v=<?= e($version) ?>" defer></script>
    <script src="/js/kopfleiste.js?v=<?= e($version) ?>" defer></script>
    <script src="/js/pwa.js?v=<?= e($version) ?>" defer></script>
    <?php if ($bereich->mitNavigation() && ($konto ?? null) !== null): ?>
    <script src="/js/benutzermenue.js?v=<?= e($version) ?>" defer></script>
    <?php endif; ?>
    <?php if ($bereich !== \App\View\Area::Oeffentlich && ($konto ?? null) !== null): ?>
    <script src="/js/leerlauf.js?v=<?= e($version) ?>" defer></script>
    <?php endif; ?>
    <?php if ($neuigkeiten !== []): ?>
    <script src="/js/neuigkeiten.js?v=<?= e($version) ?>" defer></script>
    <?php endif; ?>
    <?php foreach (($scripts ?? []) as $skript): ?>
    <script src="<?= e($skript) ?>?v=<?= e($version) ?>" defer></script>
    <?php endforeach; ?>
</head>
<?php /* hx-headers is plain JSON read by htmx, not code - App\Http\Session
         accepts exactly this header, so every htmx POST on a page with a
         session carries the token without a line of JavaScript. */ ?>
<body class="bereich-<?= e($bereich->value) ?>"<?php
    if ($csrfToken !== null) {
        echo ' hx-headers=\'{"X-CSRF-Token":"' . e($csrfToken) . '"}\'';
    }

    if ($bereich !== \App\View\Area::Oeffentlich && ($konto ?? null) !== null) {
        echo ' data-leerlauf="' . \App\Http\LoginGuard::leerlaufSekunden($konto)
            . '" data-weiter="' . e(\App\View\Navigation::WEITERARBEITEN) . '"';
    }
?>>
<a class="sprungmarke" href="#inhalt">Zum Inhalt springen</a>

<?php require $partialsDir . '/kopf.php'; ?>

<main id="inhalt" class="inhalt">
    <?php if ($neuigkeiten !== []) {
        require $partialsDir . '/neuigkeiten-dialog.php';
    } ?>
    <?php require $partialsDir . '/wartung.php'; ?>
    <?php require $partialsDir . '/flash.php'; ?>
    <?= $content ?>
</main>

<?php require $partialsDir . '/fuss.php'; ?>
<?php if ($bereich !== \App\View\Area::Oeffentlich && ($konto ?? null) !== null): ?>
<dialog id="leerlauf-warnung" class="leerlauf-warnung" aria-labelledby="leerlauf-titel">
    <h2 id="leerlauf-titel">Sind Sie noch da?</h2>
    <p>Sie waren eine Weile nicht aktiv. In etwa <span data-rest>5</span> Minuten werden Sie aus Sicherheitsgründen abgemeldet.</p>
    <button type="button" class="knopf knopf-haupt" data-weiterarbeiten>Weiterarbeiten</button>
</dialog>
<?php endif; ?>
</body>
</html>
