<?php

declare(strict_types=1);

namespace App\App;

use App\Dienste;
use App\Http\Request;
use App\Http\Response;
use App\PublicPages\AnmeldungController;
use App\Repository\BenutzerRepository;
use App\Service\Neuigkeiten\Neuigkeiten;
use App\View\Area;
use App\View\Navigation;

/**
 * "Was ist neu" (issue #145, docs/spec/06-oberflaeche.md section 7): the
 * page with every version up to the running one, and the "seen" of the
 * dialog that the layout shows after an update (App\View\View).
 *
 * No member data; every account marks only its own row.
 */
final readonly class NeuigkeitenController
{
    public const string GESEHEN = Navigation::NEUIGKEITEN . '/gesehen';

    public function __construct(private Dienste $dienste)
    {
    }

    public static function aus(Dienste $dienste): self
    {
        return new self($dienste);
    }

    public function seite(): Response
    {
        return Response::html($this->dienste->view->render('neuigkeiten/seite', [
            'title' => 'Was ist neu',
            'versionen' => Neuigkeiten::aus($this->dienste)->alle(),
        ], Area::App));
    }

    /**
     * "Verstanden" (a form) or closing the dialog (the script, same POST):
     * the account has seen the news up to the running version - on every
     * device, since it is stored with the account. Back to the page the
     * dialog was on, if that is a plain path of this installation;
     * otherwise to the start page.
     */
    public function gesehen(Request $request): Response
    {
        $konto = $this->dienste->view->konto();
        if ($konto === null) {
            return Response::redirect('/anmelden'); // the guard let it through, so this cannot happen
        }

        new BenutzerRepository($this->dienste->pdo())->updateNeuigkeitenGesehen($konto->id, $this->dienste->version->value);

        $zurueck = AnmeldungController::weiter($request->feld('zurueck'));

        return Response::redirect($zurueck ?? Navigation::startseiteFuer($konto), 303);
    }
}
