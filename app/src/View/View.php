<?php

declare(strict_types=1);

namespace App\View;

use App\Domain\Konto;
use App\Http\HttpMethod;
use App\Service\Neuigkeiten\VersionNeuigkeiten;

/**
 * Minimal template renderer: plain PHP templates inside the one layout.
 * Taken over from Vereinsbelege. Data keys become local variables in the
 * template (EXTR_SKIP: the reserved names $file and $data cannot be
 * overridden).
 *
 * There is exactly one layout file (app/views/layout.php). What differs
 * between the public pages, the user area and the admin area is chrome, and
 * all of that hangs off App\View\Area.
 */
final class View
{
    /**
     * The neutral crest in the header until the club uploads its logo
     * (docs/spec/11-vereinsdaten.md section 2).
     */
    public const string LOGO_PLATZHALTER = '/img/vereinslogo-platzhalter.svg';

    /** URL of the club logo in the header; the placeholder until one is uploaded. */
    private string $logoUrl = self::LOGO_PLATZHALTER;

    /** Whether setLogo() chose the URL - then the logo source is not asked. */
    private bool $logoGesetzt = false;

    /** @var (\Closure(): ?int)|null upload time of the club logo, null without one */
    private ?\Closure $logoQuelle = null;

    /** Set once per request by the Kernel, for aria-current in the navigation. */
    private string $currentPath = '/';

    /**
     * Who is logged in, and the token their forms need. Set once per
     * request by App\Http\LoginGuard: it belongs to the chrome, not to a
     * page, and no controller should have to remember to pass it.
     */
    private ?Konto $konto = null;

    private ?string $csrfToken = null;

    /** @var (\Closure(HttpMethod, string): bool)|null */
    private ?\Closure $routeVorhanden = null;

    /** @var (\Closure(): ?Flash)|null */
    private ?\Closure $flashQuelle = null;

    /** @var (\Closure(): ?array{seit: string, grund: string})|null */
    private ?\Closure $wartungQuelle = null;

    /** @var (\Closure(): string)|null short name of the club (11 section 3) */
    private ?\Closure $nameQuelle = null;

    /** @var (\Closure(Konto): list<VersionNeuigkeiten>)|null news an account has not seen (issue #145) */
    private ?\Closure $neuigkeitenQuelle = null;

    /**
     * Whether this request asks for a full page: a GET that is not htmx
     * swapping part of a page - set by the Kernel.
     */
    private bool $vollseite = true;

    /**
     * @param list<string> $stylesheets URLs below the docroot, in order:
     *        the design system first, then the parts in public/css/teile/
     *        (App\View\Stylesheets)
     */
    public function __construct(
        private readonly string $viewsDir,
        private readonly string $version,
        private readonly array $stylesheets = ['/css/app.css'],
        private readonly string $appName = 'Mitgliederverwaltung',
    ) {
    }

    public function setCurrentPath(string $path): void
    {
        $this->currentPath = $path;
    }

    /**
     * Whether the request is a plain GET (no htmx, App\Http\Request::
     * istHtmx()). Only such a page shows the news dialog (issue #145): an
     * htmx answer may still come with the layout, and a page rendered for a
     * POST (a form with an error) has no address the dialog could return to.
     */
    public function setVollseite(bool $vollseite): void
    {
        $this->vollseite = $vollseite;
    }

    public function setLogo(string $url): void
    {
        $this->logoUrl = $url;
        $this->logoGesetzt = true;
    }

    /**
     * Where the uploaded logo's version comes from (App\Service\Verein\
     * LogoService). Asked when a page is rendered, not before: a request
     * that renders nothing never touches the database for it, and a page
     * without a database (tests, the installer) just shows the placeholder.
     *
     * @param \Closure(): ?int $logoQuelle
     */
    public function setLogoQuelle(\Closure $logoQuelle): void
    {
        $this->logoQuelle = $logoQuelle;
    }

    /**
     * URLs of the logo in its sizes. With a logo: the routes /logo/<size>
     * with ?v=<upload time>; without: the placeholder for all of them.
     *
     * @return array{kopf: string, anmeldung: string, favicon: string, favicon_typ: string, apple: ?string}
     */
    private function logoUrls(): array
    {
        $version = null;
        if (!$this->logoGesetzt && $this->logoQuelle !== null) {
            try {
                $version = ($this->logoQuelle)();
            } catch (\Throwable) {
                $version = null; // never let the logo break a page
            }
        }
        if ($version !== null) {
            return [
                'kopf' => '/logo/kopf?v=' . $version,
                'anmeldung' => '/logo/anmeldung?v=' . $version,
                'favicon' => '/logo/favicon?v=' . $version,
                'favicon_typ' => 'image/png',
                'apple' => '/logo/apple?v=' . $version,
            ];
        }
        $platzhalter = $this->logoUrl === self::LOGO_PLATZHALTER ? self::LOGO_PLATZHALTER . '?v=' . $this->version : $this->logoUrl;

        return [
            'kopf' => $platzhalter,
            'anmeldung' => $platzhalter,
            'favicon' => $platzhalter,
            'favicon_typ' => str_contains($platzhalter, '.svg') ? 'image/svg+xml' : 'image/png',
            'apple' => null,
        ];
    }

    public function setAnmeldung(?Konto $konto, ?string $csrfToken): void
    {
        $this->konto = $konto;
        $this->csrfToken = $csrfToken;
    }

    /** The logged-in account of this request, as the guard set it. */
    public function konto(): ?Konto
    {
        return $this->konto;
    }

    /**
     * Tells the navigation which entries have a route already - the router
     * of this request, set once in the bootstrap.
     *
     * @param \Closure(HttpMethod, string): bool $routeVorhanden
     */
    public function setRouteVorhanden(\Closure $routeVorhanden): void
    {
        $this->routeVorhanden = $routeVorhanden;
    }

    /**
     * Where full pages behind the login take the flash message of the
     * previous request from (the session) - pulled only when such a page is
     * rendered, so an htmx fragment or a JSON answer never swallows it.
     *
     * @param \Closure(): ?Flash $flashQuelle
     */
    public function setFlashQuelle(\Closure $flashQuelle): void
    {
        $this->flashQuelle = $flashQuelle;
    }

    /**
     * Where full pages behind the login learn whether the maintenance flag
     * is set (App\Service\MaintenanceMode::state()): the banner with the
     * release button shows on every one of them (04 section 4).
     *
     * @param \Closure(): ?array{seit: string, grund: string} $wartungQuelle
     */
    public function setWartungQuelle(\Closure $wartungQuelle): void
    {
        $this->wartungQuelle = $wartungQuelle;
    }

    /**
     * Where the club's name for the header and the page title comes from
     * (docs/spec/11-vereinsdaten.md section 3: Kurzname, else Vereinsname).
     * Asked when a page is rendered, like the logo; empty or failing, the
     * header shows the application name.
     *
     * @param \Closure(): string $nameQuelle
     */
    public function setNameQuelle(\Closure $nameQuelle): void
    {
        $this->nameQuelle = $nameQuelle;
    }

    /**
     * Where full pages behind the login learn which news the account has
     * not seen yet ("Was ist neu", issue #145). Asked when such a page is
     * rendered for a plain GET, never for an htmx request or a POST, and
     * not while the account still has to set up its second factor.
     *
     * @param \Closure(Konto): list<VersionNeuigkeiten> $neuigkeitenQuelle
     */
    public function setNeuigkeitenQuelle(\Closure $neuigkeitenQuelle): void
    {
        $this->neuigkeitenQuelle = $neuigkeitenQuelle;
    }

    /**
     * @return list<VersionNeuigkeiten>
     */
    private function neuigkeiten(Area $bereich): array
    {
        if (!$bereich->mitNavigation() || !$this->vollseite || $this->neuigkeitenQuelle === null) {
            return [];
        }
        // Without a second factor App\Http\LoginGuard sends "Verstanden"
        // to the setup page, so the dialog would come back on every page.
        if ($this->konto === null || !$this->konto->zweiterFaktor) {
            return [];
        }
        try {
            return ($this->neuigkeitenQuelle)($this->konto);
        } catch (\Throwable) {
            return []; // never let the news break a page
        }
    }

    private function anzeigename(): string
    {
        if ($this->nameQuelle !== null) {
            try {
                $name = trim(($this->nameQuelle)());
                if ($name !== '') {
                    return $name;
                }
            } catch (\Throwable) {
                // never let the name break a page
            }
        }

        return $this->appName;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $template, array $data = [], Area $bereich = Area::Oeffentlich): string
    {
        // A page that renders nothing but static markup still gets the token
        // of the session it runs in - the logout button lives in the chrome,
        // and it is a form like any other.
        $data['csrf'] ??= $this->csrfToken;
        if ($bereich !== Area::Oeffentlich && !array_key_exists('flash', $data) && $this->flashQuelle !== null) {
            $data['flash'] = ($this->flashQuelle)();
        }

        $logo = $this->logoUrls();
        $data['logoAnmeldungUrl'] ??= $logo['anmeldung'];
        $content = $this->renderFile($this->viewsDir . '/' . $template . '.php', $data);

        return $this->renderFile(
            $this->viewsDir . '/layout.php',
            [
                ...$data,
                // After the spread, so a template cannot shadow the frame
                // it renders into.
                'konto' => $this->konto,
                // Only asked for pages with a navigation - the public pages
                // have no account that could release it.
                'wartung' => $bereich->mitNavigation() && $this->wartungQuelle !== null ? ($this->wartungQuelle)() : null,
                'neuigkeiten' => $this->neuigkeiten($bereich),
                'content' => $content,
                'bereich' => $bereich,
                'pfad' => $this->currentPath,
                'version' => $this->version,
                'appName' => $this->anzeigename(),
                'logoUrl' => $logo['kopf'],
                'faviconUrl' => $logo['favicon'],
                'faviconTyp' => $logo['favicon_typ'],
                'appleIconUrl' => $logo['apple'],
                'stylesheets' => $this->stylesheets,
                'routeVorhanden' => $this->routeVorhanden ?? static fn(HttpMethod $methode, string $pfad): bool => false,
                'partialsDir' => $this->viewsDir . '/partials',
            ],
        );
    }

    /**
     * A template without the layout - the answer to an htmx request that
     * swaps one part of a page. Gets the CSRF token like a full page.
     *
     * @param array<string, mixed> $data
     */
    public function fragment(string $template, array $data = []): string
    {
        $data['csrf'] ??= $this->csrfToken;

        return $this->renderFile($this->viewsDir . '/' . $template . '.php', $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderFile(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            ob_end_clean();

            throw $e;
        }

        return (string) ob_get_clean();
    }
}
