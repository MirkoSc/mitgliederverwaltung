# 06 – Oberfläche

Entscheidung E-05: **server-gerenderte PHP-Seiten + htmx**, wie
Vereinsbelege. Login, 2FA, Installer, Updater, Backup, Systemcheck und
Benutzerverwaltung werden samt Oberfläche übernommen; das Aussehen wird
eigenständig nach dem Skill `frontend-design` gestaltet.

## 1. Grundsätze

- **Einfach vor allem anderen.** Wenige Seiten, wenige Knöpfe, klare
  Wörter. Lieber eine Liste mit Filter als eine eigene Seite je Zweck.
- **Mobil und PC.** Jede Seite funktioniert auf dem Handy (ab 360 px) und
  am PC. Auf dem Handy reicht das Wichtigste: suchen, ansehen, anlegen,
  ändern. Einzug, Import und Einstellungen dürfen am Handy schlicht
  aussehen.
- **Barrierearmut im Normalbetrieb nur als solide Grundlage**:
  semantisches HTML (echte Überschriften, Beschriftungen an jedem Feld,
  Buttons mit Text), sichtbarer Tastaturfokus, ausreichender Kontrast.
  Kein vollständiger Standard (WCAG) als Pflicht.
- **Barrierefrei-Modus** für Benutzer, die ihn brauchen (§4).
- Technik: htmx vendored, über `<meta name="htmx-config">` konfiguriert
  (`includeIndicatorStyles: false`), kein `hx-on`, kein Inline-JS; ein
  handgeschriebenes Stylesheet mit Farbtokens (hell/dunkel), kein
  CSS-Build. Vorlage: `public/css/app.css` und `public/js/vendor/` aus
  Vereinsbelege.

## 2. Seitenaufbau (Vorschlag)

Sieben Bereiche in der Hauptnavigation (Punkte 1–7), dazu das Benutzermenü (Punkt 8), mehr nicht („Karte" kam mit #91,
„Familien" mit #92, „Statistik" mit #127 dazu). Was zusammengehört, liegt auf **einer** Seite und wird dort
umgeschaltet statt verlinkt.

```
┌──────────────────────────────────────────────────────────────────────┐
│ Mitglieder Familien Listen Karte Statistik Beiträge* Einstellungen*  │
└──────────────────────────────────────────────────────────────────────┘
* nur Admin und Verwaltung (02 §6)
```

1. **Mitglieder** (Startseite)
   - Suchfeld (Name, Anschrift, Kontakt, IBAN, Geburtsdatum …, 07 §8;
     IBAN und Kontoinhaber nicht für Nur lesen)
     mit Live-Ergebnis und einer Beschreibung, wonach gesucht wird
     (`aria-describedby`), darunter die Liste; einfache Filter
     (Abteilung, aktiv/passiv, Beitragsart, Ehemalige anzeigen) und der
     aufklappbaren **Erweiterten Suche** (ein Feld je Spalte, alle UND,
     07 §8; Handy: Felder untereinander, PC: Raster; von–bis als
     `fieldset/legend`). „Je
     Seite" (50, 100, 200, Alle) steht in der Blätterleiste unter der Liste.
   - Klick auf ein Mitglied öffnet es **auf derselben Seite** (am PC
     rechts neben der Liste, am Handy als eigene Ansicht mit „Zurück").
     Das geöffnete Mitglied ist ein Baustein, den andere Seiten (Listen,
     Familien) genauso einbetten können (§5).
     Ohne geöffnetes Mitglied hat die Liste am PC die ganze Breite; am PC
     schließen „Schließen" im Kopf des Mitglieds oder ein zweiter Klick
     auf seinen Namen in der Liste es wieder.
   - Mitglied mit Reitern in dieser Reihenfolge: **Daten** (alle Felder,
     ein Formular), **Familie**, **Beiträge** (Jahresbeiträge, Status –
     Admin), **Nachweise**, **Verlauf** (Versionen, zurückholen).
     Hinweise („Rentner unter 67") stehen oben im Mitglied, über den
     Reitern; beim Hinweis „Andere Anschrift" steht die Anschrift des
     Zahlers daneben, und ein Knopf trägt sie ins Formular „Daten" ein
     (gespeichert erst mit dem Formular).
   - „Neues Mitglied" öffnet dasselbe Formular leer.
   - Familien werden im Mitglied gepflegt (Familie wählen/anlegen, Rolle);
     der Reiter „Familie" verlinkt „In Familien öffnen".
2. **Familien** (#92, alle Rollen sehen, `mitglieder.bearbeiten` ändert) –
   links die Liste aller Familien (Name, Zahler, Personen, Etikett
   „Anschriften weichen ab"), Suche nach dem Namen der Familie oder einer
   Person (nur im POST-Body), darunter „Neue Familie". Klick öffnet rechts
   die Familie: Personen mit Rolle und Anschrift (abweichende mit
   „weicht ab"), Hinweise (zu klein, kein/mehrere Zahler, Anschriften), je
   Person Rolle ändern und „Aus der Familie nehmen", „Zahler wechseln",
   „Anschriften vereinheitlichen", „Person hinzufügen" (Suche), umbenennen,
   eine leere Familie löschen. Eine Person öffnet sich **an Stelle der
   Familie** als Baustein (§5) mit „Zurück zur Familie". URL:
   `/app/familien?familie=…&mitglied=…&reiter=…`. Am Handy nacheinander
   Liste → Familie → Mitglied, je mit Zurück-Link.
3. **Listen** – eine Seite, die sofort mit den Geburtstagen öffnet; oben
   die Listen als Reiter (echte Links, `aria-current`):
   Geburtstage · Ehrungen · Funktionen · Selbst kassieren ·
   Auffälligkeiten · BLSV-Meldung · Alle Mitglieder (Gesamtexport), je
   nach Recht. Jede Liste hat ihre wenigen Filter (z. B.
   Woche/Monat/Jahr, nur runde) und **einen** Export-Knopf (xlsx oder csv).
   Klick auf eine Person öffnet sie **in der Listenseite selbst** (Baustein
   aus §5, am PC rechts neben der Liste); Filter und Zeitraum bleiben in
   der URL, es gibt keinen Wechsel auf die Mitglieder-Seite.
4. **Karte** (#91, beide Rollen, `mitglieder.sehen`) – die Wohnorte der
   aktuellen Mitglieder auf einer OpenStreetMap-Karte (Leaflet, vendored).
   Oben der Stand („x von y Anschriften gefunden"), für den Admin der Knopf
   „Jetzt Koordinaten ermitteln", ein einfacher Filter (Abteilung,
   aktiv/passiv, per GET). Ein Marker je Punkt mit der Zahl der
   Mitglieder dort; Anschriften am selben Punkt (vor allem ungefähre, die
   alle auf der Ortsmitte liegen) teilen sich einen Marker, sonst wäre nur
   der oberste zu sehen. Klick bzw. Enter zeigt jede Anschrift mit Namen
   und Nummern und Link zum Mitglied. Darunter dieselben Anschriften als Tabelle (die Marker
   entstehen aus deren Zeilen), dazu „Nicht gefundene Anschriften",
   „Noch nicht ermittelt" und „Ohne Anschrift" mit Links – damit ist die
   Seite ohne Karte und im Barrierefrei-Modus vollständig nutzbar.
   Hinweis „© OpenStreetMap-Mitwirkende" auf der Karte. Keine Änderung an
   der Datenschutzerklärung (mit Mirko abgestimmt).
   Gruppierung nach Zoomstufe (#127, eigene Umsetzung in `karte.js`, keine
   Cluster-Bibliothek): Anschriften, die auf dem Bildschirm näher als etwa
   40 px beieinander liegen, sind ein größerer Gruppen-Marker mit der Summe
   der Mitglieder; Klick zoomt auf deren Ausdehnung, bis die Gruppe zerfällt.
   Ab Zoom 17 wird nicht mehr gruppiert; Anschriften mit denselben
   Koordinaten (fünf Nachkommastellen, z. B. Straßenmitte) werden in einem
   Kreis bzw. einer Spirale um den echten Punkt **aufgefächert**, mit dünner
   Linie zum Punkt, jeder einzeln anklickbar mit eigenem Popup. Neu
   gezeichnet wird bei jedem `zoomend`. Die kleine Karte am Mitglied
   (ein Marker) bleibt unverändert.
   Mit `?mitglied=<id>` (Link „Auf der großen Karte zeigen" am Mitglied,
   #106) zentriert die Karte dessen Anschrift und öffnet ihren Marker; die
   Links unter „Nicht gefundene Anschriften" führen direkt in den Reiter
   „Daten" des Mitglieds, zum Block „Wohnort auf der Karte".
   Seit #108: Der Stand zählt „ungefähr" und „von Hand gesetzt" eigens
   („x von y Anschriften gefunden, z ungefähr, w von Hand gesetzt"). Auf der
   Karte stehen auch ungefähre Punkte (hohler, gestrichelter Marker, Name
   „… (ungefähr)") und Punkte von Hand; in der Tabelle tragen sie das
   Etikett „ungefähr" bzw. „von Hand". Eigene Liste „Ungefähr gefundene
   Anschriften" mit Links in den Reiter „Daten" wie bei „nicht gefunden".
   Seit #135 zusätzlich „ungefähr (Straße)" (01 §8): hohler Marker wie
   „ungefähr", Name „… (ungefähr, Straße)", Etikett in der Tabelle und am
   Mitglied, im Stand „z ungefähr (Straße)"; keine eigene Liste (es wären
   fast alle). Die Kartenfläche ist ein eigener Stapelkontext
   (`isolation: isolate`), damit Leaflets Ebenen nie über der festen
   Speichern-Leiste liegen.
   Für den Admin unter dem Knopf der Satz „Am schnellsten: Knopf drücken und
   den Tab offen lassen (etwa eine Anschrift pro Sekunde)." und, hinter
   einem aufklappbaren „Alle neu ermitteln", die Rückfrage in ganzen Sätzen
   (was vergessen wird, was bleibt, wie lange es bei offenem Tab dauert) mit
   Häkchen; danach läuft dieselbe Schrittkette wie beim Knopf
   (`POST /app/karte/neu-ermitteln`, `admin.system`, ohne Skript zurück auf
   die Seite mit Meldung, der Cron sucht weiter).
5. **Statistik** (#127, alle Rollen, `listen.sehen`) – Reiter
   „Mitglieder" (Anzahlen: Kennzahlen, Altersgruppen, Wohnorte, Abteilungen,
   Familien, Mitgliedsdauer, Ein- und Austritte) und, für Admin, Verwaltung
   und Vorstand (`beitraege.auswerten`, nicht Nur lesen), „Beiträge" (Geld je Jahr; die frühere
   „Verteilung der Beiträge"). Je Auswertung ein Diagramm (Chart.js,
   vendored) über der aufklappbaren Tabelle mit denselben Zahlen; ohne JS
   und im Barrierefrei-Modus nur die Tabellen. Details 09 §7.
6. **Beiträge** (Admin, Verwaltung) – eine Seite mit dem Ablauf des Jahres:
   Jahresbeiträge erzeugen → Einzug zusammenstellen → Lastschriftdatei
   herunterladen → Einzug bestätigen. Darunter die offenen Beiträge mit
   „bezahlt setzen".
7. **Einstellungen** (Admin; Verwaltung nur die fachlichen Abschnitte,
   02 §6) – eine Seite mit Abschnitten: Verein
   (Vereinsdaten, Bank, Gläubiger-ID, Verbände, Logo – 11), Abteilungen, Beitragsarten, Funktionen, runde
   Geburtstage, Ehrungsstufen, Benutzer, Import, System (Update, Backup,
   Systemcheck – übernommen). Jeder Abschnitt erscheint nur mit seinem
   Recht; die Verwaltung sieht Verein bis Ehrungsstufen, nicht Mail,
   Rechtstexte, Benutzer, Import, System, Update, Backups, Audit-Log. Links (PC) bzw. oben (Handy, waagerecht
   wischbar) klebt ein **Inhaltsverzeichnis** (`verzeichnis`, aus den
   sichtbaren Abschnitten erzeugt, normale Anker-Links; Abschnittsüberschriften
   haben `tabindex="-1"` und bekommen nach dem Klick den Fokus).
   `public/js/inhaltsverzeichnis.js` markiert den aktuellen Abschnitt mit
   `aria-current="true"`.
8. **Benutzermenü** (Name oben rechts): eigenes Passwort, zweiter Faktor,
   **Barrierefrei-Modus an/aus**, **Was ist neu** (§7, #145), **Hilfe**
   (bebilderte Anleitungen, 12; kein eigener Bereich der Hauptnavigation),
   Abmelden.

Was die Rolle nicht darf, wird nicht angezeigt **und** serverseitig
abgelehnt (02 §6).

**Kopfleiste beim Scrollen:** Der Kopf (Logo, Benutzermenü,
Hauptnavigation) klebt oben (`position: sticky`). Am PC (ab 48rem) ist er
immer sichtbar. Am Handy (unter 48rem) gleitet er beim Runterscrollen weg,
sobald die Seite um mehr als seine Höhe gescrollt ist, und kommt beim
kleinsten Hochscrollen sofort zurück; nie weg, solange das Benutzermenü
offen ist oder der Fokus im Kopf liegt. Im Barrierefrei-Modus und bei
`prefers-reduced-motion` bleibt er immer stehen, ohne Animation (das CSS
sichert das auch ohne Skript). `public/js/kopfleiste.js` setzt dafür die
Klasse `kopf-versteckt` am `<html>` (Entscheidung in `sollVerstecken()`,
getestet in `tests/js/kopfleiste.test.js`) und misst die Kopfhöhe per
`ResizeObserver` in die CSS-Variable `--kopf-hoehe` (CSSOM). Alles, was
oben klebt (`geteilt-detail`, `verzeichnis`) oder angesprungen wird
(`scroll-margin-top` für Anker, Abschnitte, fokussierte Felder), rechnet
mit `--kopf-versatz` (Kopfhöhe, 0 solange er weg ist). Beim Drucken klebt
der Kopf nicht.

## 3. Muster

- Listen: Tabelle am PC, Karten untereinander am Handy; Sortierung durch
  Klick auf die Spaltenüberschrift; bei 700 Mitgliedern genügt Blättern
  in Seiten zu 50; Mitglieder, Listen und Beiträge bieten dazu „Je Seite":
  50, 100, 200 oder „Alle" (`App\Support\Seitengroesse`, Parameter `anzahl`,
  `alle` = eine Seite, 50 steht nicht in der Adresse). Das Auswahlfeld sitzt
  in der Blätterleiste zwischen „Vorherige Seite" und „Nächste Seite", neben
  „Seite x von y". Bei den Mitgliedern gehört es per `form`-Attribut zum
  Suchformular, bei Listen und Beiträgen ist es ein eigenes kleines Formular
  (`partials/blaettern.php`, #158): mit htmx wirkt die Änderung sofort, ohne
  Skript mit dem Knopf „Suchen" bzw. „Übernehmen". Eine neue Anzahl beginnt
  auf Seite 1. Nach „Vorherige/Nächste Seite" steht die Tabelle oben unter
  der Kopfzeile (`blaettern-ziel`, #163), nicht die alte Scrollposition. Die Leiste
  erscheint auch bei nur einer Seite, sobald eine größere Anzahl gewählt ist
  (sonst käme man von „Alle" nicht zurück).
- Formulare: einspaltig am Handy, zweispaltig am PC; das lange Formular
  des Mitglieds in Gruppen (Kästen, Zusammengehöriges nebeneinander, 07 §1),
  auch im Barrierefrei-Modus; Speichern-Knopf
  immer sichtbar; Hinweise erscheinen nach dem Speichern oben, blockieren
  nie.
- Texte nach dem Skill `frontend-design` (Abschnitt „Writing"): Knöpfe
  sagen, was passiert („Mitglied speichern", nicht „Absenden"), Fehler
  sagen, was zu tun ist.
- **Musterseite `/admin/designsystem`** (nur Admin, #9) zeigt jeden
  Baustein aus `public/css/app.css` mit erfundenen Beispieldaten; neue
  Seiten kopieren ihr Markup von dort statt eigene Klassen zu erfinden.
  `?barrierefrei=1` zeigt sie im Barrierefrei-Modus, ohne die Einstellung
  des Benutzers zu ändern. Die Bausteine: Knöpfe (`knopf`, `knopf-haupt`,
  `knopf-gefahr`, `knopf-still`), Meldungen (`hinweis-*`), Etiketten
  (`etikett-*`), Formular (`formular`, auf langen Formularen
  `formular-zweispaltig`, `feld`, `feld-hinweis`, `feld-fehler`,
  `feld-haken`, `formular-aktionen` = Speichern-Leiste, die am unteren
  Rand klebt), Formular in Gruppen (`abschnitt formular-gruppe` je Gruppe,
  `feldreihe` mit `feld-kurz`/`feld`/`feld-breit` nebeneinander,
  `haken-spalten`; `public/css/teile/formular-gruppen.css`), Suche und Filter (`suche`, `filter`), Liste (`liste` –
  Tabelle am PC, Karten am Handy über `data-label` je Zelle;
  `nebenspalte` entfällt neben dem Detail und im Barrierefrei-Modus),
  Blättern (`blaettern`), Leerzustand (`leer`), Reiter (`reiter`, Links mit
  `aria-current="page"`; eine Zeile, seitlich scrollbar – im Barrierefrei-Modus
  bricht die Leiste um statt zu scrollen, #153; `reiter-dicht` rückt viele
  Reiter enger zusammen, z. B. bei den Listen, #159), Liste neben Detail (`geteilt`, vom Server mit
  `geteilt-mit-detail` markiert, ohne Skript), Angaben (`angaben`),
  Ladeanzeige (`htmx-indicator`, `laedt`), Aufklappen (`aufklapper`).
- **Aufklappen:** Was erst auf Wunsch erscheint, ist ein
  `<details class="aufklapper">` (ohne Skript, per Tastatur). Die Klasse
  blendet den Marker des Browsers aus und setzt davor einen Pfeil in
  Textfarbe – rechts = zu, unten = offen, im Barrierefrei-Modus dicker; die
  Klickfläche ist mindestens `--tippflaeche` hoch
  (`public/css/teile/aufklapper.css`). Das übrige Aussehen der Zeile
  (Kasten, Listenzeile, Link, Knopf) bestimmt die Seite. Ausnahmen: das
  Benutzermenü in der Kopfzeile und ein schlichtes `<details>` mit dem
  Marker des Browsers (Statistik-Tabelle, Import-Vorschau).
- Schrift: **Atkinson Hyperlegible Next** (Braille Institute, OFL),
  selbst ausgeliefert unter `public/css/schrift/`; Logo in der Kopfzeile
  über `App\View\View::setLogo()`, ohne Upload ein neutrales Wappen
  (11 §2).

## 4. Barrierefrei-Modus

Einstellung **je Benutzer** (Benutzermenü), gespeichert am Benutzer, wirkt
sofort auf allen Seiten. Der Admin kann sie beim Einladen voreinstellen
(das Konto ist dann ab dem ersten Login im Modus) und bei bestehenden
Konten in der Benutzerverwaltung ein- oder ausschalten (02 §5, #87). Ausgelegt auf den **PC**; am Handy ändert er
nichts Wesentliches.

| Bereich | Im Modus |
|---|---|
| Schrift | deutlich größer (Grundschrift ~150 %), größere Zeilenabstände |
| Kontrast | sehr hoher Kontrast, kein grauer Text, deutliche Rahmen um Felder und Knöpfe; heller Hintergrund unabhängig vom Dunkelmodus |
| Bedienflächen | große Knöpfe und Klickflächen, Knöpfe immer mit Text, keine reinen Symbole |
| Aufbau | Mitglied öffnet sich über die ganze Breite statt neben der Liste („Zurück zur Liste“), seine Überschrift bekommt den Fokus (§5); Formulare einspaltig (das Formular des Mitglieds behält seine Gruppen und Reihen, die Felder wachsen mit der Schrift); Listen mit weniger Spalten und größeren Zeilen; Reiterleisten brechen um statt seitlich zu scrollen, jeder Reiter ein eigener Kasten (#153) |
| Bewegung | keine Animationen, nichts erscheint nur beim Darüberfahren mit der Maus |
| Tastatur | vollständig mit Tastatur bedienbar, sehr deutlicher Fokusrahmen |
| Zeit | Leerlaufzeit der Sitzung 60 statt 30 Minuten, Warnung mit „Weiterarbeiten" vor dem Abmelden |
| Rückfragen | vor folgenreichen Aktionen eine klare Rückfrage in ganzen Sätzen |

Umsetzung einfach gehalten: eine Klasse am `<html>`-Element
(`modus-barrierefrei`), die die Farb-, Größen- und Abstands-Tokens
überschreibt, plus wenige Layout-Regeln. Kein zweites Layout, keine
zweiten Templates. Die große Schrift greift ab PC-Breite (48rem); am Handy
wächst sie nur leicht, Kontrast und Rahmen gelten überall. Die Punkte
Zeit (Leerlauf, Warnung) und Rückfragen setzt #10 um.

## 5. Mitglied als Baustein (#86)

Ein geöffnetes Mitglied (Kopf mit Name, Nummer, Status und „Schließen",
Hinweise, Reiter) ist **ein** Baustein: `App\App\Mitglied\MitgliedAnsicht`
mit dem Template `app/views/mitglied/ansicht.php`. Eine Seite mit einer
Personenliste bettet ihn rechts neben ihrer Liste ein (Muster „Liste neben
Mitglied", `geteilt`). Heute tun das die Mitglieder-Seite, die Familien
(#92) und die Listen (#93, `ListenController`, Template
`app/views/listen/bereich.php`). Was im Mitglied auf eine eigene
Seite führt (Familie wählen, Löschen-Rückfrage, ein Jahresbeitrag), führt
von dort auf die einbettende Seite zurück, nie auf die Mitglieder-Seite.

**Einbetten** – drei Schritte im Controller, einer im Template:

```php
// 1. Wo das Mitglied steht: eigene Adresse + eigener Zustand (Filter,
//    Sortierung – nie ein Suchtext), mit htmx: id des getauschten Bereichs.
$einbettung = new Einbettung('/app/listen/geburtstage', ['zeitraum' => 'monat'])
    ->mitHtmx('listen-bereich');            // ohne: gewöhnliche Links
// 2. Das Mitglied aus der Anfrage (mitglied, reiter, fokus aus Query/Body).
$ansicht = MitgliedAnsicht::aus($dienste)->oeffnen($request, $einbettung);
// 3. Antwort: bei HX-Target = 'listen-bereich' nur diesen Bereich rendern.
```

```php
<div class="geteilt<?= $ansicht->klasse() ?>" id="listen-bereich">
    <div class="geteilt-liste">
        … <a <?= $einbettung->link($einbettung->adresse($zeile->id), 'mitglied') ?>>Name</a> …
    </div>
    <?= $ansicht->html ?>
</div>
```

- **Adressen:** `$einbettung->adresse($id, $reiter)` =
  `/app/listen/geburtstage?zeitraum=monat&mitglied=12&reiter=daten`;
  `rueckweg()` = dieselbe Seite ohne Mitglied („Schließen"). Ein zweiter
  Klick auf das geöffnete Mitglied verlinkt `rueckweg()` (schließt).
  `$ansicht->unbekannt` meldet eine gelöschte Person (Hinweis über der
  Liste, kein Fehler).
- **htmx:** `link()` tauscht den Bereich `ziel` (outerHTML) und schreibt
  die Adresse in den Verlauf; mit `mitHtmx($ziel, '#formular')` per POST
  samt diesem Formular (die Mitglieder-Seite, weil ihr Suchtext nur im
  Body reist), sonst per GET. Ohne Skript sind es normale Links.
- **Formulare und Weiterleitungen:** Die Formulare des Mitglieds posten an
  ihre eigenen Routen (`/app/mitglieder/{id}/…`) und tragen die Seite im
  versteckten Feld `zurueck` (`$einbettung->feld()`), eigene Seiten
  (Familie wählen, Löschen-Rückfrage) im Query (`mitRueckweg()`). Nach dem
  Speichern leitet die Route dorthin zurück, auf den Reiter, von dem das
  Formular kam (`Einbettung::ausAnfrage()`); nach dem Löschen auf die
  Seite ohne Mitglied. `zurueck` wird nur als Pfad unter `/app` mit
  einfachem Query angenommen (`Einbettung::istSicher()`, kein Open
  Redirect), sonst gilt die Mitglieder-Seite.
- **Reiter und Abschnitte** bekommen zu ihren eigenen Daten
  `$einbettung`, `$mitgliedId` und `$offenerReiter`; wer einen neuen
  schreibt, baut Links und Formulare damit statt mit festen Adressen.
- **Fokus:** Öffnet ein Link das Mitglied (`link(…, 'mitglied')`) oder
  lädt die ganze Seite mit Mitglied ohne Meldung oben (nach dem Speichern
  bleibt die Meldung im Blick, der Fokus am Seitenanfang), bekommt
  seine Überschrift den Fokus (`autofocus` an `h2 tabindex="-1"`, htmx
  fokussiert nach dem Tausch); ein Reiterwechsel (`'reiter'`) fokussiert
  den gewählten Reiter; andere Links (Sortieren) lassen den Fokus, wo er
  ist.
- **Rechte** bleiben serverseitig je Aktion: Reiter und Abschnitte
  erscheinen nur mit ihrem Recht, jede Route prüft ihr eigenes. Die
  einbettende Seite braucht selbst mindestens `MitgliederSehen`.
- **An Stelle statt daneben:** Steht das Mitglied nicht neben der Liste,
  sondern ersetzt es etwas (die Familien: die geöffnete Familie), setzt die
  Seite `->mitZurueck('Zurück zur Familie')`. Dann führt ein eigener
  Zurück-Link mit diesem Text auch am PC zurück (statt „Schließen"); er
  fragt mit `fokus=zurueck` nach dem Fokus, den die Seite auf ihre eigene
  Überschrift legt.
- **Skripte:** Eine einbettende Seite lädt `MitgliedAnsicht::SKRIPTE`
  und `::STILE` (Anschrift übernehmen, Leaflet + `karte.js` für die kleine
  Karte im Reiter „Daten", #106); was das Mitglied per htmx neu bringt,
  bauen die Skripte nach `htmx:afterSettle` auf.
- **Barrierefrei-Modus (PC):** Wie am Handy ersetzt das geöffnete
  Mitglied die Liste und nutzt die ganze Breite; „Zurück zur Liste" führt
  zurück (mit Suche, Filter und Seite). Das gilt überall, wo der Baustein
  eingebettet ist (Mitglieder, Listen, Familien).

## 6. Installierbare App (PWA)

Die Anwendung lässt sich am Handy und PC als App installieren („Zum
Startbildschirm hinzufügen"), sonst ändert sich nichts:

- **Manifest** `GET /manifest.webmanifest` (öffentlich, `no-cache`,
  `App\PublicPages\ManifestController`): `name` immer
  „Mitgliederverwaltung", `short_name` immer „Mitglieder" (Beschriftung
  unter dem Icon; Startbildschirme kürzen ab etwa 12 Zeichen) – nicht der
  Vereinsname; `id` und `start_url` `/app`,
  `scope` `/`, `display` `standalone`, Farben des Designsystems (hell).
  Icons aus dem Vereinslogo (`/logo/icon192`, `/logo/icon512`,
  `/logo/maskable`, 11 §2), ohne Logo `public/icon.svg`. Jede Seite
  (auch die Anmeldung) verlinkt es und setzt `<meta name="theme-color">`
  sowie dieselben Namen als `application-name` und
  `apple-mobile-web-app-title` (iOS).
- **Service Worker** `public/sw.js` (Scope `/`, `Cache-Control: no-cache`),
  registriert von `public/js/pwa.js` nur im sicheren Kontext (HTTPS,
  localhost). Er speichert **nichts** und beantwortet keine Anfrage
  selbst (02 §7) – kein Offline-Betrieb.
- Wartungsmodus: Manifest und Service Worker sind nicht freigeschaltet und
  bekommen während eines Updates die 503-Seite; der Browser behält dann
  den bisherigen Worker. Shim und `index.php` bleiben unverändert.

## 7. Was ist neu (#145)

Benutzer sehen, was eine neue Version gebracht hat – auf einer Seite und
einmal als Dialog nach dem Update. Mit Mirko abgestimmt (14.12.2026).

- **Texte** in `app/data/neuigkeiten.php` (im Release, keine Anfrage an
  GitHub): je Minor-Version ein Eintrag
  `'0.9.0' => ['datum' => 'JJJJ-MM-TT', 'punkte' => [['titel' => …, 'text' => …], …]]`,
  neueste zuerst, Patch-Versionen darin zusammengefasst. Nur Klartext,
  ausgegeben escaped. Einfache Sprache für die Vereinsleute (was man jetzt
  tun kann, nicht wie es gebaut ist; Schreibregeln 12 §4); reine Technik
  bekommt keinen Eintrag. Gezeigt werden nur Versionen **≤ der laufenden**
  (`VERSION`); eine Entwicklungsversion (`…-dev`) zeigt alles. Ein Eintrag
  für ein kommendes Release bleibt so bis dahin unsichtbar
  (`App\Service\Neuigkeiten\Neuigkeiten`). Wer einen Punkt einträgt:
  05 §6 „Neuigkeiten".
- **Seite** `GET /app/neuigkeiten` (alle angemeldeten Konten, wie die
  Hilfe), im Benutzermenü direkt vor „Hilfe": je Version die Überschrift
  „Version 0.9.0 · TT.MM.JJJJ" und die Punkte (Titel fett, Text). Die
  Versionen hängen an einer senkrechten Linie mit Punkt, der neueste
  gefüllt (`public/css/teile/neuigkeiten.css`).
- **Dialog nach dem Update:** `user.neuigkeiten_gesehen` (03 §2) merkt die
  zuletzt gesehene Version. Gibt es Versionen > gesehen und ≤ laufend,
  zeigt die nächste **volle** Seite unter `/app` oder `/admin` (nur auf
  ein GET, nie eine htmx-Antwort oder eine per POST gezeigte Seite, und
  nicht vor der erzwungenen Einrichtung des zweiten Faktors) ein
  `<dialog>` „Was ist neu" mit diesen Versionen, neueste oben
  (`App\View\View`, `partials/neuigkeiten-dialog.php`).
  - Gerendert offen und nicht modal: **ohne JS** ein Kasten oben auf der
    Seite. `public/js/neuigkeiten.js` macht ihn modal (`showModal`, Fokus
    auf der Überschrift; `aria-labelledby`).
  - „Verstanden" ist ein Formular-`POST /app/neuigkeiten/gesehen` (CSRF,
    Feld `zurueck` = aktuelle Seite, nur interne Pfade wie beim `weiter`
    der Anmeldung, sonst die Startseite der Rolle). Es setzt die gesehene
    Version auf die laufende – damit auch auf allen anderen Geräten.
  - **Jedes Schließen zählt:** „Schließen" (ohne JS ein zweiter
    Absende-Knopf desselben Formulars) und Escape schließen den Dialog, das
    Skript schickt denselben POST mit dem CSRF-Token im Hintergrund.
  - Bestehende Konten bekamen beim Update `0.8.0` (Migration 304) und
    sehen genau die Neuerungen von 0.9.0. **Neue Konten** (Einladung,
    Installer, `tools/benutzer-anlegen.php`) bekommen die laufende Version
    und sehen keinen Dialog; `NULL` (von einem älteren Release angelegt)
    und eine Entwicklungsversion ebenso nicht.
  - Für alle vier Rollen gleich, keine Mitgliederdaten, kein Audit.

## Pflicht-Tests

`CspComplianceTest` (kein Inline-JS, kein `hx-on`), Routen-Zugriffsmatrix
inkl. „Vorstand und Nur lesen sehen die Seite Beiträge nicht" und „die Verwaltung erreicht
unter `/admin` nur die fachlichen Einstellungen", Barrierefrei-Modus wird aus der
Benutzereinstellung gesetzt und überlebt das Neuladen; Mitglied als
Baustein mit einer zweiten einbettenden Seite (Reiter, Speichern-
Weiterleitung, Schließen, Löschen zeigen auf diese Seite; die Listenseite
öffnet Personen selbst – `ListenMitgliedTest`; unsicheres
`zurueck` fällt auf die Mitglieder-Seite zurück; Fokus) –
`MitgliedAnsichtTest`, `EinbettungTest`; Familien-Seite (#92) mit dem
Mitglied an Stelle der Familie, „Zurück zur Familie", Fokus –
`FamilienSeiteTest`; installierbare App (Manifest öffentlich mit
festem Namen und Logo-Icons, `sw.js` mit `no-cache`, ohne Cache) –
`PwaTest`, `tests/js/pwa.test.js`; Kopfleiste – `tests/js/kopfleiste.test.js`;
jedes gestaltete `<details>` trägt `aufklapper` – `DesignsystemTest`;
Was ist neu (§7): Versionsvergleich, Sortierung, gültige Datei,
Release-Notizen – `Service\Neuigkeiten\NeuigkeitenTest`; Dialog nur auf
voller Seite (GET, nicht ohne zweiten Faktor), je Konto, neue Konten ohne, CSRF, Rücksprung nur intern,
Seite für alle Rollen – `Feature\NeuigkeitenTest`; Escape schickt den POST –
`tests/js/neuigkeiten.test.js`;
manuelle Prüfliste
je UI-PR: 360 px Handy, PC, PC im Barrierefrei-Modus (nur Tastatur).
