<?php

/**
 * What is new in each version (docs/spec/06-oberflaeche.md section 7, issue
 * #145): the page "Was ist neu" in the user menu, the dialog after an update
 * and the notes of the GitHub release (tools/neuigkeiten.php).
 *
 * One entry per minor version, newest first; patch versions are folded into
 * their minor version. Plain text only - the page escapes it. Written in
 * plain language for the people of the club: what they can do now, not how
 * it is built (writing rules of the help, 12 section 4). A purely technical
 * change gets no entry.
 *
 * The application shows only versions up to the running one, so an entry
 * for a release still to come stays invisible until then.
 *
 * @return array<string, array{datum: string, punkte: list<array{titel: string, text: string}>}>
 */
return [
    '0.10.0' => [
        'datum' => '2026-12-29',
        'punkte' => [
            [
                'titel' => 'Nachname zuerst',
                'text' => 'In der Liste „Alle Mitglieder“ steht jetzt der Nachname vor dem Vornamen, auf der Seite und in der exportierten Datei.',
            ],
            [
                'titel' => 'Ein- und Austritte',
                'text' => 'Unter „Listen“ gibt es die neue Liste „Ein- und Austritte“. Sie zeigt, wer in einem Jahr eingetreten oder ausgetreten ist, für das laufende Jahr oder jedes andere. Sie wählen die Spalten aus und exportieren die Liste als PDF, Excel- oder CSV-Datei. Schon vermerkte Austritte, die erst noch kommen, sind mit „vorgemerkt“ gekennzeichnet.',
            ],
            [
                'titel' => 'Einträge je Seite wählen',
                'text' => 'Unter jeder Liste und auf der Seite „Beiträge“ wählen Sie jetzt bei „Je Seite“, wie viele Einträge Sie auf einmal sehen: 50, 100, 200 oder alle. Das kennen Sie schon von der Seite „Mitglieder“.',
            ],
        ],
    ],
    '0.9.0' => [
        'datum' => '2026-12-14',
        'punkte' => [
            [
                'titel' => 'Was ist neu',
                'text' => 'Im Benutzermenü oben rechts steht jetzt „Was ist neu“. Dort sehen Sie, was in jeder Version dazugekommen ist. Nach einem Update zeigt die Mitgliederverwaltung die Neuerungen einmal von selbst an.',
            ],
            [
                'titel' => 'Listen als PDF',
                'text' => 'Alle Listen lassen sich jetzt auch als PDF exportieren, fertig zum Ausdrucken oder Weiterschicken. Oben auf jeder Seite stehen der Vereinsname, die Liste, die gewählten Filter und das Datum.',
            ],
            [
                'titel' => 'Eigene Auswahl',
                'text' => 'Unter „Listen“ gibt es die neue Liste „Eigene Auswahl“. Dort klicken Sie sich eine Mitgliederliste zusammen, zum Beispiel alle aktiven Mitglieder der Gymnastik ab 67 Jahren, und wählen die Spalten aus. Mit der leeren Spalte „noch dabei?“ eignet sich die Liste als PDF für die Trainer zum Ankreuzen. Gespeichert wird nichts, und aus der Liste heraus wird nichts geändert.',
            ],
            [
                'titel' => 'Fußball-Vorlagen',
                'text' => 'In der Liste „Eigene Auswahl“ gibt es für den Fußball fertige Vorlagen: G-, F-, E-, D-, C-, B- und A-Jugend sowie Herren. Ein Klick wählt die Abteilung Fußball und die passenden Jahrgänge der laufenden Saison. Über der Liste steht, welche Jahrgänge gelten, und das PDF für den Trainer trägt den Namen der Vorlage und die Saison.',
            ],
            [
                'titel' => 'Neue Anleitung in der Hilfe',
                'text' => 'Die Hilfe im Benutzermenü hat eine neue Anleitung „Liste für Trainer erstellen“. Sie zeigt Schritt für Schritt, wie Sie einem Trainer die Liste seiner Mannschaft als PDF schicken.',
            ],
        ],
    ],
    '0.8.0' => [
        'datum' => '2026-11-19',
        'punkte' => [
            [
                'titel' => 'BLSV-Meldung',
                'text' => 'Die BLSV-Meldung hat jetzt genau das Format, das der BLSV erwartet.',
            ],
            [
                'titel' => 'Vereinsdaten sichern und übertragen',
                'text' => 'Der Admin kann die Vereinsdaten mit Bankverbindung, Verbänden und Logo als Datei herunterladen und in einer anderen Installation wieder einspielen. Bei einer Neuinstallation muss er sie dann nicht neu eintippen.',
            ],
        ],
    ],
    '0.7.0' => [
        'datum' => '2026-11-18',
        'punkte' => [
            [
                'titel' => 'Neue Rolle „Verwaltung“',
                'text' => 'Die Verwaltung kümmert sich um Beiträge, Einzug und Lastschriftdatei und pflegt die Vereinsdaten, Abteilungen, Beitragsarten und Funktionen. Benutzer, Import und Technik bleiben beim Admin.',
            ],
            [
                'titel' => 'Nur lesen ohne Bankdaten',
                'text' => 'Die Rolle „Nur lesen“ sieht keine Bankverbindungen der Mitglieder mehr, auch nicht in der Suche, im Verlauf und in den Exporten.',
            ],
            [
                'titel' => 'Übersichtlicheres Mitglied-Formular',
                'text' => 'Die Daten eines Mitglieds stehen in Gruppen: Person, Anschrift, Kontakt, Mitgliedschaft, Beitrag und Bank, Funktionen und Bemerkung. Was zusammengehört, steht nebeneinander.',
            ],
            [
                'titel' => 'Mehr in den Exporten',
                'text' => 'Die Exporte der Geburtstage und Ehrungen enthalten jetzt auch Anschrift, Telefon, Handy und E-Mail.',
            ],
            [
                'titel' => 'Beitragsstatistik für den Vorstand',
                'text' => 'Die Statistik der Beiträge sehen jetzt auch Vorstand und Verwaltung.',
            ],
            [
                'titel' => 'Familien heißen nach dem Nachnamen',
                'text' => 'Eine neue Familie heißt nur nach dem Nachnamen, auch beim Import.',
            ],
            [
                'titel' => 'Neue Anleitungen',
                'text' => 'Die Hilfe erklärt jetzt auch, wie Sie Beiträge per Lastschrift einziehen und eine Rücklastschrift vermerken.',
            ],
        ],
    ],
    '0.6.0' => [
        'datum' => '2026-11-07',
        'punkte' => [
            [
                'titel' => 'Nachweise bearbeiten',
                'text' => 'Einen Nachweis am Mitglied können Sie jetzt nachträglich ändern: die Art, „gültig bis“ und die Bemerkung. Die Datei bleibt, wie sie ist.',
            ],
        ],
    ],
    '0.5.0' => [
        'datum' => '2026-11-06',
        'punkte' => [
            [
                'titel' => 'Einzug: Auswahl durchsuchen',
                'text' => 'Beim Zusammenstellen eines Einzugs können Sie nach Name und Mitgliedsnummer suchen, alle angezeigten auswählen und nur die nicht ausgewählten zeigen. Anzahl und Summe stehen immer dabei.',
            ],
            [
                'titel' => 'Mehrere Rücklastschriften auf einmal',
                'text' => 'Rücklastschriften eines Einzugs tragen Sie jetzt gesammelt ein. Ein Beitrag mit Rücklastschrift ist beim nächsten Einzug nicht vorausgewählt, und die Liste „Auffälligkeiten“ zeigt ihn.',
            ],
            [
                'titel' => 'Karte: Haus oder Straße',
                'text' => 'Die Karte unterscheidet, ob sie das Haus gefunden hat oder nur die Straße. Für eine Straße zeigt sie einen hohlen Punkt, wie bei ungefähr gefundenen Anschriften.',
            ],
        ],
    ],
    '0.4.0' => [
        'datum' => '2026-11-05',
        'punkte' => [
            [
                'titel' => 'Statistik',
                'text' => 'Der neue Bereich „Statistik“ zeigt Zahlen zu den Mitgliedern als Diagramm und Tabelle: Altersgruppen, Wohnorte, Abteilungen, Ein- und Austritte und mehr.',
            ],
            [
                'titel' => 'Erweiterte Suche',
                'text' => 'In der Mitgliederliste können Sie über „Erweiterte Suche“ in jedem Feld einzeln suchen, auch mit Zeiträumen von–bis.',
            ],
            [
                'titel' => 'Anschrift und Bank schneller eintragen',
                'text' => 'Beim Tippen der Anschrift erscheinen Vorschläge. Das Land wählen Sie aus einer Liste. Eine IBAN wird sofort geprüft, BIC und Bank füllt die Mitgliederverwaltung selbst aus.',
            ],
            [
                'titel' => 'Austritt statt Löschen',
                'text' => 'Mitglieder treten aus, statt gelöscht zu werden. Von ehemaligen Mitgliedern wird kein Beitrag mehr eingezogen. Die Mitgliedsnummer vergibt die Mitgliederverwaltung selbst.',
            ],
            [
                'titel' => 'Als App aufs Handy',
                'text' => 'Die Mitgliederverwaltung lässt sich auf dem Handy wie eine App installieren. Am Handy gleitet die Kopfleiste beim Scrollen weg und kommt beim Hochscrollen zurück.',
            ],
            [
                'titel' => 'Karte fasst Punkte zusammen',
                'text' => 'Liegen auf der Karte viele Punkte dicht beieinander, zeigt sie einen Punkt mit der Anzahl. Beim Hineinzoomen teilt er sich auf.',
            ],
            [
                'titel' => 'Verwendungszweck wie gewohnt',
                'text' => 'Der Verwendungszweck der Lastschrift nennt Mitgliedsnummer, Name, Abteilung und Betrag, wie in der alten Software.',
            ],
        ],
    ],
    '0.3.0' => [
        'datum' => '2026-11-05',
        'punkte' => [
            [
                'titel' => 'Hilfe',
                'text' => 'Im Benutzermenü oben rechts steht jetzt „Hilfe“. Dort erklären bebilderte Anleitungen Schritt für Schritt die häufigsten Aufgaben.',
            ],
            [
                'titel' => 'Anleitungen für den Alltag',
                'text' => 'Zum Beispiel: Mitglied suchen, neues Mitglied anlegen, Anschrift oder Beitragsart ändern, Abteilung zuordnen, Austritt eintragen und die Geburtstagsliste.',
            ],
            [
                'titel' => 'Passend zum Barrierefrei-Modus',
                'text' => 'Die Bilder der Anleitungen zeigen die Seiten so, wie Sie sie sehen, mit oder ohne Barrierefrei-Modus.',
            ],
            [
                'titel' => 'Nur mit der Tastatur',
                'text' => 'Die Hilfe erklärt auch, wie Sie die Mitgliederverwaltung ganz ohne Maus bedienen.',
            ],
        ],
    ],
    '0.2.0' => [
        'datum' => '2026-10-30',
        'punkte' => [
            [
                'titel' => 'Familien',
                'text' => 'Der neue Bereich „Familien“ zeigt alle Familien mit Zahler und Personen. Dort ändern Sie Rollen, wechseln den Zahler und vereinheitlichen abweichende Anschriften.',
            ],
            [
                'titel' => 'Karte',
                'text' => 'Der neue Bereich „Karte“ zeigt, wo die Mitglieder wohnen. Am Mitglied zeigt eine kleine Karte die Anschrift. Liegt ein Punkt falsch, setzen Sie ihn von Hand.',
            ],
            [
                'titel' => 'Listen neben der Person',
                'text' => 'Die Listen öffnen mit den Geburtstagen. Ein Klick auf eine Person öffnet sie direkt neben der Liste.',
            ],
            [
                'titel' => 'Bessere Suche',
                'text' => 'Die Mitgliedersuche findet mehr, und unter der Liste wählen Sie, wie viele Mitglieder je Seite erscheinen.',
            ],
            [
                'titel' => 'Rolle „Nur lesen“',
                'text' => 'Wer nur nachschauen soll, bekommt die Rolle „Nur lesen“. Eine Einladung kann den Barrierefrei-Modus gleich einschalten.',
            ],
            [
                'titel' => 'Beiträge',
                'text' => 'Mehrere Beiträge setzen Sie auf einmal auf bezahlt. Der Vorstand sieht, ob ein Mitglied bezahlt hat.',
            ],
            [
                'titel' => 'Einstellungen mit Inhaltsverzeichnis',
                'text' => 'Auf der Seite „Einstellungen“ springen Sie über ein Inhaltsverzeichnis direkt zum gesuchten Abschnitt.',
            ],
        ],
    ],
    '0.1.0' => [
        'datum' => '2026-10-29',
        'punkte' => [
            [
                'titel' => 'Die erste Version',
                'text' => 'Die Mitgliederverwaltung ist in Betrieb. Die Mitglieder lassen sich aus der alten Software übernehmen.',
            ],
            [
                'titel' => 'Mitglieder',
                'text' => 'Mitglieder suchen, anlegen und ändern, mit Abteilungen, Funktionen, Familie und Nachweisen. Hinweise wie „Rentner unter 67“ stehen oben am Mitglied. Im Verlauf sehen Sie jede Änderung und können eine frühere Fassung zurückholen.',
            ],
            [
                'titel' => 'Beiträge',
                'text' => 'Jahresbeiträge erzeugen, als bezahlt setzen und per Lastschrift einziehen. Die Datei für die Bank erstellt die Mitgliederverwaltung selbst.',
            ],
            [
                'titel' => 'Listen',
                'text' => 'Geburtstage, Ehrungen, Funktionen, Selbst kassieren, Auffälligkeiten, BLSV-Meldung und alle Mitglieder, jeweils auch als Excel- oder CSV-Datei.',
            ],
            [
                'titel' => 'Sichere Anmeldung',
                'text' => 'Zur Anmeldung gehört neben dem Passwort ein zweiter Faktor: ein Code per E-Mail oder aus einer App auf dem Handy.',
            ],
            [
                'titel' => 'Barrierefrei-Modus',
                'text' => 'Im Benutzermenü schalten Sie den Barrierefrei-Modus ein: große Schrift, hoher Kontrast, große Knöpfe, alles mit der Tastatur bedienbar.',
            ],
            [
                'titel' => 'Am Mitglied mehr auf einen Blick',
                'text' => 'Familie und Nachweise haben eigene Reiter. Zahlt jemand anderes, steht seine Anschrift dabei.',
            ],
        ],
    ],
];
