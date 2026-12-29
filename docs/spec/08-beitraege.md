# 08 – Beiträge und Einzug

Quelle: `docs/fachlichkeit.md` §5. Alles in dieser Datei ist **nur für
den Admin** (serverseitig geprüft). Einzige Ausnahme: Vorstand und „Nur
lesen“ sehen mit `beitraege.sehen` den Reiter „Beiträge“ und die
Beitragsspalten der Listen, ändern aber nichts daran (#87, 02 §6).

## 1. Beitragsarten

Einstellungen: Name, Betrag (Cent), **Regel** (für Hinweise, 07 §6),
**Aktiv-Art** (passt zu aktiv / passiv / egal), Sortierung, aktiv.
Startbestand (Migration-Seed, danach frei änderbar):

| Name | Betrag | Regel | Aktiv-Art |
|---|---:|---|---|
| Aktiv | 85 € | – | aktiv |
| Passiv | 50 € | – | passiv |
| Jugend/Schüler/Studenten/Azubis | 45 € | `jugend` | egal |
| Familie | 130 € | `familie` | egal |
| Rentner aktiv | 50 € | `rentner` | aktiv |
| Rentner passiv | 30 € | `rentner` | passiv |
| Mindestbeitrag | 25 € | – | egal |
| Beitragsfrei | 0 € | `beitragsfrei` | egal |

- Jedes Mitglied hat **höchstens eine** Beitragsart, unabhängig von der
  Zahl seiner Abteilungen. Familienmitglieder außer dem Zahler haben
  keine.
- Ein geänderter Betrag wirkt nur auf Jahresbeiträge, die **danach**
  erzeugt werden; erzeugte Jahresbeiträge behalten ihren Betrag. Damit
  gilt „ab dem nächsten Beitragsjahr" ohne Gültigkeitsdaten.
- Löschen nur ohne zugeordnete Mitglieder, sonst deaktivieren.

## 2. Jahresbeiträge

Ein **Jahresbeitrag** je Mitglied und Jahr: Betrag, Status, Vermerke.

- **Erzeugen**: Knopf „Beiträge für <Jahr> erzeugen" (Seite Beiträge).
  Legt für jedes nicht ehemalige Mitglied mit Beitragsart und Betrag > 0
  den fehlenden Jahresbeitrag an. **Mehrfach drückbar** – es kommen nur
  fehlende dazu (eindeutig je Mitglied und Jahr). So werden Neueintritte
  im Laufe des Jahres einfach durch erneutes Drücken nachgezogen.
  „Ehemalig" gilt zum Stichtag 1.1. des Beitragsjahres: Austritt bis
  einschließlich 1.1. ⇒ kein Beitrag, Austritt im Laufe des Jahres ⇒
  voller Beitrag. Wer erst in einem späteren Jahr eintritt, bekommt
  keinen. Jeder erzeugte Beitrag trägt einen Vermerk, aus welcher
  Beitragsart (und ggf. welchem Anteil) er stammt.
- **Betrag**: Betrag der Beitragsart. Eintritt im selben Jahr ⇒
  **anteiliger Vorschlag** nach angefangenen Monaten:
  `betrag × (13 − Eintrittsmonat) / 12`, kaufmännisch auf Cent gerundet
  (Eintritt im Mai → 8/12). Eintritt vor dem Jahr oder unbekannt ⇒ voller
  Betrag – auch wenn der Einzug erst im März läuft.
- Solange der Status `offen` ist, ist der Betrag **von Hand änderbar**
  (Vermerk wer/wann, Grund optional); er muss größer als 0 € sein – ein
  Erlass ist „bezahlt" mit Zahlweise `sonstiges` und Vermerk.
- Status: `offen` → `im_einzug` (in einem Einzug) → `bezahlt`.
  - **Bezahlt von Hand**: Zahlweise (`bar`/`ueberweisung`/`sonstiges`),
    Datum, Vermerk.
    Nur aus `offen`; ein Beitrag `im_einzug` wird über seinen Einzug
    bestätigt oder verworfen.
  - **Rücklastschrift**: `bezahlt` → `offen`, Pflicht-Vermerk; der
    Beitrag kann erneut eingezogen oder von Hand bezahlt werden. Derselbe
    Weg nimmt eine irrtümlich vermerkte Barzahlung zurück.
    War der Beitrag **per Lastschrift** bezahlt
    (`Jahresbeitrag::perLastschriftBezahlt()`: Einzug, keine Zahlweise),
    merkt er sich den Tag (`ruecklastschrift_am`, #133) – auch wenn er
    später doch bezahlt wird; eine zurückgenommene Barzahlung zählt nicht.
    Folgen: Im nächsten Einzug ist er **nicht vorausgewählt** (§3); am
    Mitglied stehen die Jahre neben der Bemerkung (07 §1); die Liste
    „Auffälligkeiten" hat die Art „Rücklastschrift" (09 §2). Gebühren der
    Bank bildet die Anwendung nicht ab – das klärt der Vorstand persönlich.
  - Die Übergänge stehen an einer Stelle (`App\Domain\Jahresbeitrag`:
    `inEinzug`, `bezahltPerEinzug`, `ausEinzugZurueck`, `bezahltVonHand`,
    `ruecklastschrift`, `mitBetrag`); ein unzulässiger wirft
    `BeitragNichtAenderbar` mit einer Meldung für den Benutzer.
- Vermerke bilden eine Liste (wer, wann, was).
- Reiter „Beiträge" am Mitglied: alle Jahre mit Status und Vermerken
  (`beitraege.sehen`; die Links auf die Beitragsseiten nur mit
  `beitraege.verwalten`).
- Seite **Beiträge** (`/app/beitraege?jahr=`): Jahr wählen, Stand des
  Jahres (offen / im Einzug / bezahlt mit Anzahl und Summe), Knopf
  „Beiträge für <Jahr> erzeugen", darunter die Beiträge des Jahres
  (Vorgabe: offene, je mit „Heute bezahlt" samt Zahlweise; „Je Seite" 50,
  100, 200 oder alle wie bei den Listen, 06 §3). Jeder Beitrag
  hat eine eigene Seite (`/app/beitraege/<id>`) für Betrag, bezahlt,
  Rücklastschrift und Vermerke; Reiter und Liste verlinken dorthin.

## 2a. Mehrere bezahlt, Jahr löschen (#90)

- **Ausgewählte als bezahlt markieren**: In der Liste des Jahres hat jede
  offene Zeile links ein Häkchen; darüber stehen dieselben Angaben wie
  beim einzelnen Beitrag (Zahlweise, Datum mit heute vorbelegt, Vermerk)
  und der Knopf. Ohne JS ein normales Formular – die Häkchen gehören über
  `form="mehrfach-bezahlt"` dazu, weil die Zeilen eigene Formulare
  („Heute bezahlt") haben. Mit JS (`public/js/beitraege-auswahl.js`)
  kommen „Alle auswählen" (die Zeilen der Seite), der Zähler „n
  ausgewählt" (`role="status"`) und der **Shift-Bereich** dazu: Klick oder
  Leertaste mit gedrückter Umschalttaste gibt allen Häkchen zwischen dem
  zuletzt angeklickten und diesem dessen Zustand, die übrigen bleiben;
  Bereichslogik als reine Funktion `bereich()`.
  `POST /app/beitraege/bezahlt` (`App\App\BeitragsjahrController`,
  Routen `app/routes/beitraege-jahr.php`) → `Jahresbeitraege::
  mehrereBezahltVonHand()`: eine Transaktion, jede ID gesperrt und
  geprüft – fehlt eine oder ist sie nicht mehr offen, ändert sich nichts.
  Vermerk je Beitrag wie beim einzelnen, Audit `beitraege.bezahlt` mit
  Anzahl, Summe, Zahlweise und Beitrags-IDs. Wie beim Einzug folgt den
  Häkchen das Feld `auswahl_vollstaendig`.
- **Beiträge <Jahr> löschen**: Link im Abschnitt „Jahresbeiträge", sobald
  das Jahr Beiträge hat. Geht in **jedem** Zustand (festgesetzt, bezahlt,
  Einzug erzeugt oder bestätigt). Die Rückfrage
  (`GET /app/beitraege/jahr-loeschen?jahr=`) nennt Anzahl, davon bezahlt,
  Summe und die Einzüge mit Nummer, Fälligkeit und Status; gibt es eine
  Lastschriftdatei, zusätzlich „Die Bank hat die Datei eventuell schon
  erhalten." Gelöscht wird erst, wenn im Feld „LÖSCHEN" steht (serverseitig,
  Groß-/Kleinschreibung und Leerzeichen außen egal).
  `App\Service\Beitraege\BeitragsjahrLoeschen::loeschen()` löscht in einer
  Transaktion alle Jahresbeiträge des Jahres (mit Status und Vermerken),
  die Einzüge des Jahres mit Posten (`daten`) und die Zeilen ihrer
  Dateien; die verschlüsselten Dateien im Dateisystem gehen nach dem
  Commit. Danach lässt sich das Jahr neu erzeugen; ist kein Jahresbeitrag
  mehr übrig, ist „Bestand leeren" wieder möglich (10 §1).
  **Einzug des Jahres** = alle Beiträge, die er nennt (seine Kopie in
  `daten` und die Beiträge, die auf ihn zeigen), sind aus diesem Jahr. Ein
  Einzug, der auch Beiträge eines anderen Jahres enthält, bleibt im Archiv
  (die Rückfrage sagt das); die gelöschten Beiträge stehen dort als
  „gelöscht". Audit `beitraege.jahr_geloescht` mit Jahr, Anzahlen, Summe,
  Einzug-IDs und Zahl der Dateien.

## 2b. Verteilung der Beiträge

Seit #127 der Reiter „Beiträge" der Seite **Statistik**
(`/app/statistik/beitraege?jahr=`, `beitraege.auswerten`: Admin,
Verwaltung, Vorstand, 09 §7), verlinkt
im Abschnitt „Jahresbeiträge" („Verteilung <Jahr> ansehen"); die alte
Adresse `/app/beitraege/verteilung?jahr=` leitet dorthin weiter (302). Was
das Jahr an Beiträgen bringt – Summe, **nach Beitragsart** (Anzahl, Summe,
Anteil) und **nach Abteilung** (Personen, Summe, Anteil), dazu nach
Personen-Merkmalen (09 §7). Nur Zahlen, keine Namen.
`App\Service\Beitraege\Beitragsverteilung`, rein berechnet aus
Mitgliedern, Beitragsarten, Abteilungen und den Jahresbeiträgen;
`App\Service\Statistik\Beitragsstatistik` ergänzt die Merkmale.

- **Grundlage**: Hat das Jahr Jahresbeiträge, zählen deren Beträge in
  jedem Status (offen, im Einzug, bezahlt). Hat es keine, wird
  **hochgerechnet**, so wie „Erzeugen" sie anlegen würde
  (`Jahresbeitraege::vorschlag()`, gleiche Regeln inkl. anteilig); die Seite
  sagt, welcher Fall vorliegt.
- **Beitragsart**: die heutige des Mitglieds (ein Jahresbeitrag speichert
  sie nicht); ohne eine die Zeile „ohne Beitragsart".
- **Abteilung**: Ein Beitrag wird gleichmäßig auf die Abteilungen des
  Mitglieds geteilt. Der Beitrag eines **Familien-Zahlers** wird zuerst
  gleichmäßig auf ihn und die Familienmitglieder des Jahres **ohne eigenen
  Beitrag** geteilt, dann je Person auf ihre Abteilungen. Ohne Abteilung:
  Zeile „ohne Abteilung". Geteilt wird in Cent nach größtem Rest – die
  Abteilungen ergeben zusammen genau die Gesamtsumme. „Mitglieder" zählt
  jede Person, die zur Abteilung beiträgt. Aktive Abteilungen stehen immer
  da (auch mit 0 €), inaktive nur mit Betrag.

## 3. Einzug

Ablauf auf **einer** Seite (06 §2), von oben nach unten:

1. **Zusammenstellen**: Liste der offenen Jahresbeiträge mit Zahlart
   `lastschrift` und gültiger IBAN, alle vorausgewählt (außer nach einer
   Rücklastschrift, §2), abwählbar. Abgewählte bleiben `offen` und sind
   beim nächsten Einzug wieder dabei – auch im selben Jahr.
   Daneben, nicht auswählbar: offene Beiträge ohne gültige IBAN bzw. mit
   Zahlart `selbst` (Verweis auf Liste „Selbst kassieren", 09) und
   offene Beiträge ausgetretener Mitglieder.
   Fälligkeitsdatum wählen (Vorschlag: nächster Bankarbeitstag + 1).
2. **Erzeugen**: legt den Einzug an, alle gewählten Beiträge gehen auf
   `im_einzug`. Die Lastschriftdatei wird **in diesem Moment einmal
   erzeugt und verschlüsselt gespeichert** (Blob, 03 §3) – sie ist das
   Archiv dessen, was wirklich an die Bank ging, und wird nie neu
   erzeugt oder verändert.
3. **Datei herunterladen** (beliebig oft, immer dieselbe Datei) und im
   Online-Banking der Sparkasse hochladen.
4. **Bestätigen**, wenn die Bank eingezogen hat ⇒ alle Beiträge des
   Einzugs `bezahlt` (Datum = Fälligkeitsdatum).
   Oder **Verwerfen** (Datei wurde nicht eingereicht) ⇒ alle zurück auf
   `offen`.

Ein Einzug hat den Status `erzeugt`, `bestaetigt` oder `verworfen`; ein
bestätigter Einzug ist abgeschlossen (Rücklastschriften laufen je Beitrag,
§2).

**Archiv der Einzüge** unten auf der Seite: alle bisherigen Einzüge –
auch verworfene – mit Datum, Fälligkeit, Status, Anzahl, Summe, wer
erzeugt/bestätigt hat; je Einzug die gespeicherte Datei zum Herunterladen
und die Liste der enthaltenen Beiträge. Einzüge und ihre Dateien werden
nie einzeln gelöscht, auch nicht beim Löschen eines Mitglieds – nur
zusammen mit den Beiträgen ihres Jahres (§2a).

Umsetzung (#30): Abschnitt **„Einzug per Lastschrift"** auf
`/app/beitraege` zwischen „Jahresbeiträge" und der Liste des Jahres, das
Archiv ganz unten (`App\App\EinzugController::seitenDaten()`, Templates
`beitraege/einzug*.php`, Routen `app/routes/einzug.php`, alle mit
`beitraege.verwalten` – Admin und Verwaltung, 02 §6).

- **Zusammenstellen** (`App\Service\Beitraege\Einzuege::zusammenstellen()`):
  alle offenen Beiträge aller Jahre, nach Namen. **Nie einziehbar** ist
  ein Beitrag eines Mitglieds, dessen Austrittsdatum am Einzugstag
  erreicht ist (`istEhemalig(heute)`; geprüft als Erstes, Grund
  „ausgetreten am TT.MM.JJJJ"; Austritt morgen = heute noch einziehbar).
  Das gilt beim Zusammenstellen und noch einmal beim Erzeugen; ein
  Rücklastschrift- oder verworfener Beitrag kommt nur über dasselbe
  Erzeugen wieder in einen Einzug. Die Erzeugung der Jahresbeiträge bleibt
  davon unberührt (Stichtag 1.1., §2). Auswählbar ist sonst ein
  Beitrag mit Zahlart `lastschrift`, gültiger IBAN und brauchbarem Mandat
  (Mandatsreferenz im SEPA-Zeichensatz, höchstens 35 Zeichen – sie wird
  nie umgeschrieben, weil die Bank sie mit dem unterschriebenen Mandat
  abgleicht; ein Mandatsdatum, das nicht in der Zukunft liegt). Die
  übrigen stehen aufklappbar daneben, je mit Grund; bei Zahlart `selbst`
  und fehlender/falscher IBAN verweist der Text auf die Liste „Selbst
  kassieren" (09). Die Häkchen gehen als `beitrag[]`, danach ein
  verstecktes Feld `auswahl_vollstaendig` – fehlt es (der Server schneidet
  über `max_input_vars` stillschweigend ab), wird nichts erzeugt.
- **Auswahl** (#133): Ein Beitrag mit `ruecklastschrift_am` ist nicht
  vorausgewählt und trägt das Etikett „Rücklastschrift am TT.MM.JJJJ"
  (`EinzugKandidat::vorausgewaehlt()`); der Text darüber nennt ihre Zahl.
  Mit JS (`public/js/beitraege-auswahl.js`, Gruppe `einzug`) steht über
  der Liste: Suchfeld wie in der Mitgliederliste ohne erweiterte Suche
  (Name und Mitgliedsnummer, jedes Wort muss passen, ohne Rücksicht auf
  Groß-/Kleinschreibung und Akzente; gefiltert wird im Browser, nichts
  gespeichert, ausgeblendete Zeilen behalten ihr Häkchen), „Alle
  angezeigten auswählen", „Nur nicht ausgewählte zeigen", Shift-Bereich
  und der Zähler „n von m ausgewählt, Summe". Ohne JS bleibt es die
  einfache Liste.
- **Fälligkeit**: Vorschlag = nächster Bankarbeitstag + 1 Bankarbeitstag
  im TARGET-Kalender (Sa/So, 1.1., Karfreitag, Ostermontag, 1.5., 25./26.12.;
  `App\Service\Beitraege\Bankarbeitstage`). Ein früheres Datum als der
  nächste Bankarbeitstag oder ein Tag ohne Bankbetrieb ergibt einen
  Hinweis nach dem Erzeugen, keine Sperre.
- **Erzeugen** (`POST /app/beitraege/einzug`) läuft in einer Transaktion:
  gewählte Beiträge sperren, danach ihre Mitglieder (`SELECT … FOR UPDATE`,
  nach ID sortiert – feste Reihenfolge Beiträge → Mitglieder) und auf
  diesen frisch gelesenen Daten erneut prüfen; ein gleichzeitig
  gespeicherter Austritt wartet bis zum Ende der Transaktion oder ist
  schon gesehen – ist einer nicht mehr offen
  oder einziehbar (auch: sein Mitglied ist inzwischen ausgetreten), entsteht
  nichts –, Einzug anlegen, Datei erzeugen und
  als Blob speichern, `datei_blob_id`/`msg_id`/`daten` setzen, Beiträge auf
  `im_einzug` mit Vermerk „In Einzug Nr. X aufgenommen, fällig am …".
  Danach die Seite des Einzugs.
- **Seite eines Einzugs** `/app/beitraege/einzuege/<id>`: Angaben, Datei
  (`…/datei`, immer dieselben Bytes, `Cache-Control: no-store`), solange
  `erzeugt` die Knöpfe „Einzug bestätigen" und „Einzug verwerfen" – je
  hinter einem Pflicht-Häkchen in ganzen Sätzen (06 §4 „Rückfragen") –,
  darunter die Beiträge aus `daten` mit Referenz (`EndToEndId`, für
  Rücklastschriften) und ihrem heutigen Stand. Dieselben Knöpfe stehen auf
  `/app/beitraege` bei jedem erzeugten Einzug.
- **Bestätigen**/**Verwerfen** (`POST …/bestaetigen`, `…/verwerfen`): genau
  einmal (bedingtes Update auf `status = 'erzeugt'`); Vermerke „Bezahlt per
  Einzug Nr. X am …" bzw. „Einzug Nr. X verworfen, wieder offen".
  Audit-Log `einzug.erzeugt`/`einzug.bestaetigt`/`einzug.verworfen` mit
  Anzahl und Summe.
- **Rücklastschriften vermerken** (#133, `POST …/ruecklastschrift`): Auf
  der Seite eines **bestätigten** Einzugs hat jede Zeile, deren Beitrag
  noch per Lastschrift aus diesem Einzug bezahlt ist, ein Häkchen
  (`form="einzug-ruecklastschrift"`); darüber dieselbe Suche (auch nach
  der Referenz), „Alle angezeigten auswählen", Zähler, ein
  Pflicht-Vermerk und „Ausgewählte als Rücklastschrift zurücksetzen".
  `Jahresbeitraege::mehrereRuecklastschriften()`: eine Transaktion, jede
  ID gesperrt und geprüft (gehört zu diesem Einzug, per Lastschrift
  bezahlt) – sonst ändert sich nichts. Vermerk je Beitrag
  „Rücklastschrift aus Einzug Nr. X: <Vermerk>", Audit
  `beitraege.ruecklastschrift` mit Anzahl, Summe und Beitrags-IDs. Der
  einzelne Weg über die Seite des Beitrags bleibt.

## 4. Lastschriftdatei

**SEPA-Basislastschrift pain.008.001.08** nach DFÜ-Abkommen Anlage 3,
Version 3.7 (Sparkasse Aschaffenburg Miltenberg). Vorlage für den Code:
pain.001 in Vereinsbelege (`App\Service\Bank\Sepa`).

- Eine Datei = ein Einzug = eine `PmtInf` (Lokalinstrument `CORE`,
  Sequenz `RCUR` für alle – seit 2016 ist `FRST` nicht mehr nötig;
  Sammelbuchung `BtchBookg=true`), je Beitrag eine Transaktion.
- Gläubiger: Kontoinhaber bzw. Vereinsname, Vereins-IBAN, BIC optional
  (sonst `NOTPROVIDED`), **Gläubiger-ID** – alles aus den Vereinsdaten
  (11).
- Je Transaktion: `EndToEndId` (Einzug + Mitgliedsnummer + Jahr),
  Betrag, Mandatsreferenz, Mandatsdatum, Name des Kontoinhabers (falls
  abweichend, sonst des Mitglieds), IBAN, BIC optional, Verwendungszweck
  aus einer Vorlage in den Einstellungen (Default „Mitgliedsbeitrag
  {jahr} Nr. {mitgliedsnummer} {name} {abteilung} {betrag}", max. 140
  Zeichen, darüber wird hinten gekürzt) – nach dem Muster der alten
  Software (E6).
- Zeichensatz: Umlaute und ß werden umschrieben (ä → ae …), andere
  Zeichen außerhalb des SEPA-Zeichensatzes ersetzt – so nimmt jede Bank
  die Datei an.
- Fehlen Gläubiger-ID oder Vereins-IBAN, ist „Erzeugen" gesperrt – die
  einzige echte Sperre, weil die Datei sonst wertlos ist; der Hinweis
  sagt, wo es einzutragen ist.
- Dateiname: `lastschrift-<jahr>-<einzug-id>.xml` (keine Namen); `<jahr>`
  ist das Jahr der Fälligkeit (ein Einzug kann Beiträge mehrerer Jahre
  enthalten).

Umsetzung (#30): `App\Service\Beitraege\Sepa\Pain008` (rein, prüft jede
Regel selbst; `SepaText` unverändert aus Vereinsbelege), aufgerufen von
`App\Service\Beitraege\Einzuege::erzeugen()`.

- Kennungen: `MsgId` `E<einzug-id>-<JJJJMMTTHHMMSS>`, `PmtInfId`
  `E<einzug-id>`, `EndToEndId` `E<einzug-id>-<mitgliedsnummer>-<jahr>`;
  `CdtrSchmeId/Id/PrvtId/Othr` mit `SchmeNm/Prtry` = `SEPA`.
- Sperre „Erzeugen": IBAN des Vereins fehlt oder hat eine falsche
  Prüfziffer, Gläubiger-ID fehlt oder hat nicht die Form `DE98ZZZ…`, kein
  Kontoinhaber und kein Vereinsname – in allen Fällen wäre die Datei
  wertlos. Die Seite nennt, was fehlt, und verlinkt die Vereinsdaten.
- Eine BIC (Verein wie Mitglied) wird nur mit gültiger Form verwendet,
  sonst `NOTPROVIDED`. Namen und Verwendungszweck werden in den
  SEPA-Zeichensatz umgeschrieben, die Mandatsreferenz nicht (siehe §3);
  `{name}` in der Vorlage ist „Nachname Vorname" des Mitglieds (ohne
  Komma), `{abteilung}` die Namen seiner Abteilungen in der Reihenfolge
  der Einstellungen mit „, " (auch deaktivierte; keine → leer, doppelte
  Leerzeichen fallen weg), `{betrag}` der Betrag wie „30,00" (ohne €);
  der Name in
  `Dbtr` der Kontoinhaber (falls abweichend, sonst Vor- und Nachname);
  Gläubiger ist der Kontoinhaber des Vereins, ergibt er umgeschrieben
  nichts, der Vereinsname.

## 5. Einstellungen

Vereinsname, Bankverbindung, Gläubiger-ID, Default-Mandatsdatum und
Verwendungszweck-Vorlage stehen in den Vereinsdaten (11).

## 6. Datenmodell

| Tabelle | Spalten |
|---|---|
| `beitragsart` | id, name, betrag_cent, regel, aktiv_art, sortierung, aktiv |
| `jahresbeitrag` | id, mitglied_id, jahr, betrag_cent, status, einzug_id NULL, zahlweise NULL, bezahlt_am NULL, ruecklastschrift_am NULL (Migration 302, #133), vermerke (JSON-Liste) – UNIQUE(mitglied_id, jahr) |
| `einzug` | id, status, faellig_am, erstellt_von, erstellt_am, bestaetigt_am NULL, bestaetigt_von NULL, anzahl, summe_cent, msg_id, datei_blob_id (verschlüsselte XML-Datei), daten (JSON: Transaktionsangaben für die Anzeige im Archiv) |

- `jahresbeitrag.vermerke`: JSON-Liste `{von: user_id|null, am, text}`
  (`App\Domain\Vermerk`), älteste zuerst.
- `einzug.bestaetigt_am`/`bestaetigt_von` halten auch, wer wann
  **verworfen** hat (Abschluss des Einzugs, einmalig).
- `einzug.datei_blob_id` ist nur zwischen Anlegen (die ID steht in der
  `EndToEndId`) und Ablegen der Datei leer; einmal gesetzt, wird sie nie
  ersetzt.
- `einzug.daten`: JSON-Liste je Transaktion `{beitrag_id, mitglied_id,
  mitgliedsnummer, name, jahr, betrag_cent, mandatsreferenz,
  end_to_end_id}` (`App\Domain\EinzugPosten`, `Einzug::posten()`), in der
  Reihenfolge der Datei; zusammen mit der Datei gesetzt
  (`EinzugRepository::dateiSetzen()`), danach nie geändert. Benutzer-IDs und Blob-IDs tragen keinen Fremdschlüssel (andere
  Migrationsbereiche; die Historie überlebt gelöschte Konten).

## Pflicht-Tests

Anteilsberechnung (Januar = voll, Mai = 8/12, Dezember = 1/12, Rundung);
Erzeugen ist idempotent und zieht Neueintritte nach; ehemalige und
beitragsfreie Mitglieder bekommen keinen Beitrag; Statusübergänge inkl.
Verwerfen und Rücklastschrift; Betrag nur im Status `offen` änderbar;
Lastschriftdatei gegen das XSD `pain.008.001.08` (als Fixture
eingecheckt) mit und ohne BIC, mit abweichendem Kontoinhaber, mit
Umlauten; Kontrollsumme und Anzahl stimmen; die Datei wird beim Erzeugen
verschlüsselt gespeichert, jeder Download liefert byte-gleich dieselbe
Datei, auch nachdem sich Mitgliedsdaten geändert haben; Archiv zeigt
verworfene Einzüge; ein Mitglied mit erreichtem Austrittsdatum (gestern,
heute) ist beim Zusammenstellen und beim Erzeugen nie einziehbar – auch
wenn es zwischen Auswahl und Erzeugen austritt und nach Rücklastschrift
oder Verwerfen –, mit Austritt morgen noch einziehbar (`EinzuegeTest`); Vorstand und Nur lesen bekommen auf jeder Route der
Seite „Beiträge“ 403, sehen aber den Reiter „Beiträge“ ohne Links; die Verwaltung erreicht sie
wie der Admin (`RoutenZugriffTest`).
Zu §2a: Löschen mit falschem Bestätigungswort scheitert; Löschen eines
bezahlten Jahres mit Einzug entfernt alles des Jahres (Beiträge, Einzüge,
Dateien) und nichts anderer Jahre, ein Einzug mit mehreren Jahren bleibt;
Audit-Eintrag; danach ist „Bestand leeren" wieder möglich. Mehrfach-bezahlt
setzt genau die gewählten, ein nicht mehr offener ändert nichts;
Bereichslogik in `tests/js/beitraege-auswahl.test.js`.
Zu #133: nur eine Rücklastschrift nach Lastschrift merkt sich den Tag,
auch nach späterer Zahlung (`JahresbeitragTest`); mehrere Rücklastschriften
nur bei bestätigtem Einzug, Pflicht-Vermerk, vollständige Auswahl, ein
fremder Beitrag ändert nichts, Audit; danach nicht vorausgewählt, Jahr am
Mitglied neben der Bemerkung, Zeile in „Auffälligkeiten"; Vorstand 403
(`EinzugSeiteTest`); Suche, Geld und Zähler in
`tests/js/beitraege-auswahl.test.js`.
Zu §2b: Hochrechnung wie Erzeugen (ehemalig, späterer Eintritt, anteilig,
beitragsfrei); erzeugte Beiträge zählen mit ihrem Betrag; Teilung über
mehrere Abteilungen und über die Familie (ohne Mitglieder mit eigenem
Beitrag); Abteilungen und Beitragsarten ergeben je die Gesamtsumme;
Nur lesen bekommt 403, Admin, Verwaltung und Vorstand sehen sie (die alte
Adresse gehört zur Seite „Beiträge“: Vorstand 403); weitere
Pflicht-Tests der Statistik in 09.
