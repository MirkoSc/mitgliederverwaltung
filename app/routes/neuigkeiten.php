<?php

declare(strict_types=1);

use App\App\NeuigkeitenController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Routen;
use App\Http\Zugriff;
use App\View\Navigation;

/**
 * "Was ist neu" (issue #145, docs/spec/06-oberflaeche.md section 7): the
 * page in the user menu and the "seen" of the dialog after an update. Every
 * logged-in account, like the help - no member data, each account marks
 * only its own row.
 */
return static function (Routen $routen): void {
    $controller = static fn(): NeuigkeitenController => NeuigkeitenController::aus($routen->dienste());

    $routen->get(Navigation::NEUIGKEITEN, Zugriff::angemeldet(), static fn(Request $r): Response => $controller()->seite());
    $routen->post(NeuigkeitenController::GESEHEN, Zugriff::angemeldet(), static fn(Request $r): Response => $controller()->gesehen($r));
};
