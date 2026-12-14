<?php

declare(strict_types=1);

use App\Domain\Permission;

return [
    'titel' => 'Liste für Trainer erstellen',
    'kurz' => 'So schicken Sie einem Trainer die Liste seiner Mannschaft.',
    'recht' => Permission::ListenSehen,
    'schritte' => [
        [
            'text' => 'Wählen Sie oben in der Leiste **Listen**.',
        ],
        [
            'text' => 'Wählen Sie den Reiter **Eigene Auswahl**.',
            'bild' => 'Die Seite Listen. Markiert ist der Reiter Eigene Auswahl.',
            'tipp' => 'Mit **Eigene Auswahl** stellen Sie auch andere Listen zusammen. Zum Beispiel alle aktiven Mitglieder der Gymnastik ab 67 Jahren.',
        ],
        [
            'text' => 'Wählen Sie im Feld **Vorlage** den Eintrag **E-Jugend**. Wählen Sie dann **Anzeigen**.',
            'bild' => 'Die Liste Eigene Auswahl mit der Vorlage E-Jugend. Markiert ist das Feld Vorlage. Darunter steht, welche Jahrgänge gelten.',
            'tipp' => 'Über der Liste steht, welche Jahrgänge zur E-Jugend gehören.',
        ],
        [
            'text' => 'Lassen Sie im Feld **Status** den Eintrag **Nur aktive** stehen.',
            'tipp' => 'Sollen auch passive Mitglieder auf die Liste? Wählen Sie dann **Aktive und passive** und danach **Anzeigen**.',
        ],
        [
            'text' => 'Prüfen Sie die Spalten. Wählen Sie dazu **Spalten**. Setzen oder entfernen Sie Haken. Wählen Sie dann **Anzeigen**.',
            'bild' => 'Die geöffnete Auswahl der Spalten mit ihren Haken. Markiert ist der Haken bei noch dabei?.',
            'tipp' => 'Die Spalte **noch dabei?** bleibt leer. Dort kreuzt der Trainer an, wer noch mitmacht.',
        ],
        [
            'text' => 'Wählen Sie unter der Liste im Feld **Dateiformat** den Eintrag **PDF-Datei (pdf)**.',
            'bild' => 'Der Bereich Liste exportieren unter der Liste. Markiert ist das Feld Dateiformat mit PDF-Datei.',
        ],
        [
            'text' => 'Wählen Sie **Liste exportieren**. Die PDF-Datei wird auf Ihr Gerät geladen.',
            'tipp' => 'Die Datei enthält Mitgliederdaten. Löschen Sie sie, sobald Sie sie nicht mehr brauchen.',
        ],
        [
            'text' => 'Schicken Sie die Datei an den Trainer, zum Beispiel per E-Mail.',
            'tipp' => 'Was der Trainer zurückmeldet, tragen Sie von Hand am Mitglied ein. Öffnen Sie das Mitglied. Wählen Sie im Reiter **Daten** unter **Status** **aktiv** oder **passiv**. Wählen Sie dann **Mitglied speichern**.',
        ],
    ],
];
