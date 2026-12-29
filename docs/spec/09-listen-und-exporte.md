# 09 – Listen und Exporte

Quelle: `docs/fachlichkeit.md` §6–8. Alle Listen liegen auf **einer**
Seite „Listen" (06 §2) mit den Listen als Reitern oben, wenigen Filtern
und einem Export-Knopf. `/app/listen` zeigt sofort die Geburtstage (hat
das Konto diese Liste nicht, die erste, die es sehen darf); eine eigene
Übersichtsseite gibt es nicht. Ehemalige sind überall ausgeblendet, außer beim
Gesamtexport mit Häkchen „Ehemalige einschließen" und bei „Ein- und Austritte".

## 1. Gemeinsame Regeln

- Jede Liste: Tabelle am PC, Karten am Handy, Klick auf eine Zeile
  öffnet das Mitglied **in der Listenseite selbst** (Baustein aus 06 §5:
  links die Liste, rechts die Person mit allen Reitern und „Schließen";
  am Handy als eigene Ansicht, im Barrierefrei-Modus über die ganze Breite statt der Liste).
  Adresse: `/app/listen/<liste>?<Filter>&mitglied=<id>&reiter=<reiter>` –
  Filter, Zeitraum, Sortierung und Seite bleiben beim Öffnen, Sortieren,
  Blättern und nach dem Speichern erhalten; die Formulare der Person
  leiten mit `zurueck` auf diese Adresse zurück. Kein Wechsel auf die
  Mitglieder-Seite. Wer `mitglieder.sehen` nicht hat, sieht die Namen ohne
  Link.
- **Export** jeder Liste wahlweise als **xlsx**, **csv** oder **PDF**, mit
  genau den Spalten und Filtern der Ansicht. Ausnahme: Spalten „nur im Export"
  (`Spalte::fuerExport()`, z. B. Anschrift und Kontakt bei Geburtstagen und
  Ehrungen, §2) stehen nur in der Datei, damit die Tabelle lesbar bleibt;
  nach ihnen sortiert die Seite nicht.
  - csv: UTF-8 mit BOM, Trennzeichen `;`, Datum `TT.MM.JJJJ` (öffnet in
    deutschem Excel direkt richtig).
  - xlsx: ein Blatt, erste Zeile Spaltennamen fett und fixiert, Datum als
    echtes Excel-Datum, Beträge und Zahlen als Zahlen, Text als
    Inline-Strings (nie als Formel). Eigener kleiner Writer in reinem PHP
    (`App\Service\Export\XlsxWriter` + `ZipWriter`, wenige XML-Dateien)
    statt einer großen Bibliothek (05 §5). Das ZIP entsteht **im
    Arbeitsspeicher** statt per `ZipArchive`: das schreibt nur in Dateien,
    und ein Export liegt nie auf dem Webspace (CLAUDE.md §4).
  - PDF (#144) zum Ausdrucken und Weiterschicken, z. B. an einen Trainer.
    Eigener kleiner Schreiber in reinem PHP (`App\Service\Export\PdfWriter`,
    05 §5), im Arbeitsspeicher erzeugt: PDF 1.4, Standardschriften
    Helvetica und Helvetica-Bold (nicht eingebettet, `WinAnsiEncoding`; Text
    wird nach Windows-1252 umgesetzt, Zeichen ohne Entsprechung werden `?`),
    Zeichenbreiten aus der Helvetica-Metrik (`Helvetica`). A4, Hochformat,
    wenn die Tabelle passt, sonst Querformat; ist sie auch dafür zu breit,
    wird die Schrift kleiner (9 bis 5 pt), lange Zelltexte brechen in der
    Zelle um. Jede Seite: oben Vereinsname (11 §1; fehlt er, entfällt die
    Zeile), Titel der Liste und eine Zeile mit den Filtern und „Stand:
    TT.MM.JJJJ“; darunter die Tabelle mit fetter Kopfzeile auf jeder Seite
    und dünnen Linien zwischen den Zeilen; unten „Seite x von y“. Kein Logo.
    Darstellung wie in der Ansicht: Datum `TT.MM.JJJJ`, Geld `1.234,56 €`,
    Zahlen rechtsbündig. Die Filterzeile liefert die Liste
    (`ListenErgebnis::$filterbeschreibung`, z. B. „Monat Januar 2027 · nur
    runde“); ohne sie steht dort nur das Datum. Der Gesamtexport (§5) passt
    mit seinen rund 30 Spalten nur eng aufs Blatt; zum Weiterverarbeiten
    ist xlsx gedacht.
  - Dateiname ohne Personendaten, z. B. `geburtstage-2027-03.xlsx`.
- Exporte sind **unverschlüsselt** – darauf weist der Knopf hin
  („Die Datei enthält Mitgliederdaten im Klartext"). Jeder Export wird
  im Audit-Log vermerkt (wer, wann, welche Liste, wie viele Zeilen).
- Listen filtern und sortieren in SQL; nur Altersberechnungen
  (Geburtstage, Ehrungen) rechnet PHP.
- Die Seite sortiert zusätzlich per Klick auf die Spaltenüberschrift
  (in PHP über die gelieferten Zeilen, leere Zellen zuletzt) und blättert
  in Seiten zu 50, wählbar 100, 200 oder alle („Je Seite", 06 §3, #158). Der Export enthält immer **alle** Zeilen der Auswahl in
  der angezeigten Reihenfolge.
- Der Export ist ein `POST` (`/app/listen/<liste>/export`, CSRF-geschützt):
  er schreibt einen Audit-Eintrag und darf nicht durch einen vorgeladenen
  Link ausgelöst werden. Format (`xlsx` Standard, `csv`, `pdf`) und die Filter der
  Ansicht kommen aus dem Formular. Der Audit-Eintrag (`export.erzeugt`,
  Entität `liste`, ID = Schlüssel der Liste) trägt nur Format und
  Zeilenzahl.

### Eine Liste hinzufügen

Eine Liste ist eine Klasse `app/src/Listen/<Name>Liste.php`, die `Liste`
implementiert (05 §6) und nur sagt, **was** sie zeigt: `filter()`
(`ListenFilter::auswahl/haken/jahr/datum`, seit #146 auch `zahl` – ganze Zahl
in einem Bereich oder „nicht gesetzt“, zwei davon ergeben „von/bis“ – und
`mehrfach` – Häkchen, Wert = gewählte Schlüssel kommagetrennt in der
Reihenfolge der Optionen, nichts gewählt = Vorbelegung; Werte kommen immer
validiert an, ungültige gelten als nicht gesetzt),
`ergebnis($filter, $konto)` mit `Spalte`n (Text, Datum, Zahl, Geld in Cent),
`ListenZeile`n (Werte nach Spaltenschlüssel, Mitglied-ID für den Klick,
optional eine Marke wie „rund"), Hinweisen über der Tabelle (Warnungen in
`hinweise`, reine Information wie die Zahl der Treffer in `infos`), optional einer
`ListenNavigation` (Zurück/Vor durch Zeiträume) und optional einer
`filterbeschreibung` für den Kopf des PDF, sowie `dateiname()` (ohne
Personendaten). Seite, Sortierung, Blättern und Export sind für alle gleich
(`ListenController`, `ListenAnsicht`, `ListenExport`). Was eine Rolle nicht
sehen darf (Beitragsspalten, Bankspalten, Hinweistexte zur
Bankverbindung), lässt `ergebnis()` anhand des Kontos weg – Ansicht und
Export (csv, xlsx und PDF) zeigen genau das, was es liefert.

## 2. Die Listen

| Liste | Inhalt | Filter | Rolle |
|---|---|---|---|
| **Geburtstage** | Name, Geburtstag, neues Alter, Abteilungen; runde Geburtstage markiert; im Export zusätzlich Kontakt¹ | Zeitraum: Woche / Monat / Jahr (mit Vor/Zurück), „nur runde" | alle |
| **Ehrungen** | Name, Eintrittsdatum, Jahre, Stufe, Abteilungen, geehrt am; im Export zusätzlich Kontakt¹ | Jahr, „nur offene" | alle |
| **Funktionen** | Name, Funktion, Lizenznummer, Abteilungen, Kontakt | Funktion | alle |
| **Selbst kassieren** | offene Jahresbeiträge mit Zahlart `selbst` oder ohne gültige IBAN: Name, Jahr, Betrag, Kontakt | Jahr | alle (`beitraege.sehen`) |
| **Auffälligkeiten** | alle Hinweise aller Mitglieder (07 §6): Name, Hinweis | Art des Hinweises | alle (Hinweise zur Bankverbindung für Nur lesen nur als Kurzbezeichnung) |
| **BLSV-Meldung** | §4 | Stichtag | alle |
| **Alle Mitglieder** | Gesamtexport §5 | Ehemalige einschließen | alle (Beitragsspalten mit `beitraege.sehen`, Bankspalten nur mit `bankdaten.sehen` – nicht Nur lesen) |
| **Ein- und Austritte** | Name, Vorname, Datum und die angehakten Spalten (unten), auch Ehemalige | Zeigen (Eintritte, Austritte, beide), Jahr (mit Vor/Zurück), Abteilung, Spalten | alle (keine Bank- und Beitragsspalten) |
| **Eigene Auswahl** | Name, Vorname und die angehakten Spalten (unten) | Vorlage (Fußball, #147), Abteilung, Status, Geschlecht, Alter von/bis, Jahrgang von/bis, Spalten | alle (keine Bank- und Beitragsspalten) |

¹ Damit ein Brief geschrieben, ein Geschenk vorbeigebracht oder angerufen
werden kann: nach den Spalten der Ansicht `Straße` · `PLZ` · `Ort` ·
`Telefon` · `Handy` · `E-Mail` (Namen und Reihenfolge wie im Gesamtexport,
ohne Anrede und Titel), nur im Export, nicht in der Tabelle
(`App\Listen\KontaktSpalten`).

### Eigene Auswahl (#146)

Eine Mitgliederliste zum Zusammenklicken und Exportieren, z. B. „alle aus
Gymnastik, die aktiv und über 67 sind“ – vor allem als Liste für Trainer
zum Ankreuzen, wer noch dabei ist. Was danach passiert, macht man von Hand;
aus der Liste heraus wird nichts geändert. Nichts wird gespeichert, jedes
Mal neu zusammengeklickt (Mirko, 14.12.2026). Umsetzung
`EigeneAuswahlListe`, Schlüssel `eigene-auswahl`, Recht `listen.sehen`,
Reiter nach den übrigen Listen.

- **Filter** (alle UND, Ehemalige immer ausgeblendet; ein vermerkter
  Austritt in der Zukunft zählt noch nicht): **Abteilung** (alle oder eine,
  inaktive mit „(inaktiv)“), **Status** (nur aktive – Standard –, nur
  passive, aktive und passive; das Häkchen „aktiv“ am Mitglied),
  **Geschlecht** (alle, männlich, weiblich, divers, ohne Angabe), **Alter
  von/bis** in vollen Jahren am heutigen Tag (`Alter::am`, 0–130) und
  **Jahrgang von/bis** (Geburtsjahr, 1900–2200), alle Grenzen
  einschließlich. Ohne Geburtsdatum fällt man heraus, sobald Alter oder
  Jahrgang gesetzt ist; der Hinweis über der Tabelle sagt das.
- Gefiltert wird in SQL mit denselben Bedingungen wie die Mitgliederliste
  (`MitgliederListeRepository::auswahl()`, Alter über
  `Alter::spaetestesGeburtsdatum`, Jahrgang als `geburtsdatum` vom 1.1.
  bis 31.12.); sortiert nach Name, Vorname.
- **Spalten** als Häkchen (aufklappbar über dem Filter-Knopf): **Name und
  Vorname immer** vorne, danach in fester Reihenfolge die gewählten aus
  Mitgliedsnummer, Geburtsdatum, Alter, Geschlecht, Status, Abteilungen,
  Straße, PLZ, Ort, Telefon, Handy, E-Mail, Eintrittsdatum und der leeren
  Spalte **„noch dabei?“** zum Ankreuzen auf Papier. **Vorbelegt** (auch,
  wenn nichts gewählt ist): Geburtsdatum, Status, „noch dabei?“. Bank- und
  Beitragsspalten werden gar nicht angeboten – ein manipulierter Parameter
  fällt weg. Ansicht und Export zeigen genau die gewählten Spalten (keine
  Spalten „nur im Export“).
- Über der Tabelle steht die Zahl der Treffer („12 Mitglieder passen zu
  dieser Auswahl.“). Die Kopfzeile des PDF beschreibt die Filter, z. B.
  „Gymnastik · nur aktive · Alter ab 67“ oder „Fußball · nur aktive ·
  Jahrgang 2012 bis 2013“. Dateiname `eigene-auswahl-JJJJ-MM-TT` (mit
  Fußball-Vorlage siehe unten).
- Die Filterwerte (Abteilungs-ID, Status, Geschlecht, Zahlen, Spalten)
  sind **Auswahlkriterien, keine Personendaten** und stehen wie bei den
  anderen Listen in der Adresse, z. B.
  `/app/listen/eigene-auswahl?abteilung=3&jahrgang_von=2012&jahrgang_bis=2013`.
  Das weicht bewusst von der Erweiterten Suche ab (07 §8), die Alter und
  Daten nur im POST trägt: dort stehen sie neben Namen und Anschriften und
  zusammen mit dem Suchtext, hier gibt es keinen Freitext, und ein Link
  soll eine Auswahl vorbelegen können (Vorlagen, #147).

#### Fußball-Vorlagen (#147)

Für den Fußball gibt es fertige **Vorlagen** als erste Auswahl „Vorlage“
über den Filtern: „keine“ (Standard), **G-, F-, E-, D-, C-, B-, A-Jugend
und Herren** (Mirko, 14.12.2026). Es gibt kein Feld „Mannschaft“; die
Mannschaft ergibt sich **aus dem Jahrgang**. Nichts in den Einstellungen.

- **Regel** (DFB, an einer Stelle: `App\Listen\FussballVorlage`):
  Stichtag ist heute. Ab 1. Juli des Jahres J gilt die Saison J/J+1, davor
  (J−1)/J; **E** ist das zweite Jahr der Saison (2026/27 → E = 2027).
  Altersklassen G = U7, F = U9, E = U11, D = U13, C = U15, B = U17,
  A = U19; eine Jugend U*u* hat die **Jahrgänge E−u und E−u+1**. Die
  G-Jugend hat **E−7 und jünger** (ohne Untergrenze), die **Herren E−20
  und älter** (ohne Obergrenze), **Frauen eingeschlossen** – jede Vorlage
  nimmt alle Geschlechter. Keine Vorlage „Alte Herren“.
  Saison 2026/27: G ≥ 2020, F 2018/2019, E 2016/2017, D 2014/2015,
  C 2012/2013, B 2010/2011, A 2008/2009, Herren ≤ 2007.
- Die Vorlage ist ein **eigener Filter** (`vorlage=e-jugend`): sie wählt
  die Abteilung Fußball, solange unter „Abteilung“ „Alle“ steht, und die
  Jahrgänge der Mannschaft; eine Zahl in „Jahrgang von/bis“ ersetzt die
  jeweilige Grenze. Status, Geschlecht, Alter und Spalten bleiben wie
  gewählt – Standard nur aktive, mit „aktive und passive“ auch passive;
  Ehemalige nie.
- Die **Abteilung Fußball** ist die mit BLSV-Nummer `09` (Startbestand,
  07 §2), sonst die mit dem Namen „Fußball“ (Groß-/Kleinschreibung egal).
  Gibt es keine, steht ein Hinweis über dem Filter, und die Vorlage wählt
  nur nach Jahrgang aus.
- Über der Tabelle steht, welche Jahrgänge gelten: „E-Jugend, Saison
  2026/27: Jahrgänge 2016 und 2017.“ (G: „Jahrgang 2020 und jünger“,
  Herren: „Jahrgang 2007 und älter“). Die Filterzeile des PDF beginnt mit
  Vorlage und Saison: „E-Jugend, Saison 2026/27 · Fußball · nur aktive ·
  Jahrgang 2016 bis 2017“. Dateiname `<vorlage>-<saison>`, z. B.
  `e-jugend-2026-27.pdf`.

### Ein- und Austritte (#159)

Wer in einem Jahr eingetreten oder ausgetreten ist, zum Ansehen und
Exportieren (Mirko, 29.12.2026). Umsetzung `EinAustritteListe`, Schlüssel
`ein-austritte`, Recht `listen.sehen`, eigener Reiter vor „Eigene Auswahl“.

- **Filter:** **Zeigen** (Eintritte – Standard –, Austritte, Eintritte und
  Austritte), **Jahr** (Standard laufendes Jahr, dazu Zurück/Vor),
  **Abteilung** (alle oder eine), **Spalten** als Häkchen.
- **Eintritte**: Eintrittsdatum vom 1.1. bis 31.12. des Jahres, auch wer
  inzwischen ausgetreten ist. **Austritte**: Austrittsdatum in diesem Jahr,
  **auch vermerkte in der Zukunft** (z. B. gekündigt zum 31.12.); solche
  Zeilen tragen die Marke „vorgemerkt“. Das weicht bewusst von der Statistik
  ab (§7), die nur erreichte Austritte zählt. Gelöschte Mitglieder (07)
  fehlen, ebenso Eintritte ohne bekanntes Datum.
- Bei „Eintritte und Austritte“ sagt die Spalte „Art“, was es ist; wer im
  selben Jahr ein- und ausgetreten ist, steht zweimal in der Liste.
- **Spalten:** Name, Vorname und das Eintritts- bzw. Austrittsdatum (bei
  beiden „Art“ und „Datum“) immer; wählbar sind Austrittsgrund, Mitgliedsnummer,
  Geburtsdatum, Geschlecht, Status (aktiv/passiv/ehemalig), Abteilungen,
  Eintrittsdatum, Austrittsdatum, Straße, PLZ, Ort, Telefon, Handy, E-Mail.
  **Vorbelegt:** Austrittsgrund, Geburtsdatum, Abteilungen. Der
  Austrittsgrund erscheint nur, wenn Austritte gezeigt werden. Bank- und
  Beitragsspalten werden nicht angeboten.
- Sortiert nach Datum, dann Name. Über der Tabelle steht die Zahl
  („2026: 12 Eintritte und 7 Austritte (3 davon vorgemerkt).“). Kopfzeile
  des PDF z. B. „Austritte · Jahr 2026 · Gymnastik“, Dateiname
  `eintritte-2026`, `austritte-2026` bzw. `ein-austritte-2026`.

### Auffälligkeiten

- Eine Zeile je Hinweis, Filter nach Art (`HinweisArt`). Dazu gehören seit
  #108 „Anschrift auf der Karte nicht gefunden" und „Anschrift auf der Karte
  nur ungefähr gefunden" (07 §6): Mirko sieht hier, welche Anschriften er
  auf der Karte noch korrigieren muss.
- Seit #133 zusätzlich die Art **„Rücklastschrift"**: je aktuellem
  Mitglied mit Rücklastschrift eine Zeile „Rücklastschrift in 2025, 2027"
  (08 §2), nur mit `beitraege.sehen`. Sie ist kein Hinweis am Mitglied
  (07 §6), sondern kommt aus `JahresbeitragRepository::
  ruecklastschriftJahre()`; die Zeilen werden mit den Hinweisen nach Namen
  sortiert und öffnen den Reiter „Daten".
- Eine Zeile kann das Mitglied auf einem bestimmten Reiter öffnen
  (`ListenZeile::$reiter`): die beiden Karten-Hinweise öffnen es im Reiter
  „Daten", wo der Block „Wohnort auf der Karte" steht.

### Geburtstage

- Runde Geburtstage: Liste der Alter in den Einstellungen (Default
  18, 30, 40, 50, 60, 65, 70, 75, 80, 85, 90, 95, 100).
- Geburtstag am 29.02. zählt in Nicht-Schaltjahren am 28.02.

### Ehrungen

- Ehrungsstufen in den Einstellungen als Jahre (Default 25, 40, 50, 60,
  70).
- Ein Mitglied steht im Jahr J in der Liste, wenn
  `J − Eintrittsjahr` eine Stufe ist. Unterbrechungen zählen nicht;
  unbekanntes Eintrittsdatum ⇒ nicht in der Liste (Hinweis, 07 §6).
- Knopf **„geehrt"** je Zeile: vermerkt Stufe, Datum, wer. „Nur offene"
  blendet Geehrte aus. Vermerk zurücknehmbar.
- Das Datum des Vermerks ist der Tag des Klicks. Wer vor dem 1.1. des
  Jahres ausgetreten ist, steht nicht in der Liste. Mitglieder ohne
  Eintrittsdatum zählt ein Hinweis über der Tabelle (ohne Namen). Der Knopf
  ist eine `ListenAktion` an der Zeile (nur in der Ansicht, nicht im Export);
  er postet an `/app/listen/ehrungen/vermerk` (Admin und Vorstand; „Nur
  lesen“ sieht die Liste ohne Knöpfe).

## 3. Einstellungen dazu

Runde Geburtstage (Liste von Zahlen), Ehrungsstufen (Liste von Zahlen),
Funktionen (07 §4).

## 4. BLSV-Meldung

Export im Format der BLSV-Vorlage „Mitgliederimport" (BE2025), ein Blatt,
Spalten in dieser Reihenfolge:

`Titel` · `Name` · `Vorname` · `Namenszusatz` · `Geschlecht` ·
`Geburtsdatum` · `Spartenkennzeichen`

- **Eine Zeile je Mitglied.** `Spartenkennzeichen` = BLSV-Nummern aller
  Abteilungen des Mitglieds in einer Zelle, aufsteigend, jede einmal,
  getrennt durch Komma und Leerzeichen (`9, 34`), **ohne führende Null**
  (an der Abteilung bleibt `09` gespeichert, 07 §2). Die Nummern sind die
  BLSV-Spartennummern.
- Geschlecht `m`/`w`/`d`; Geburtsdatum als **Text** `TT.MM.JJJJ` (xlsx und
  csv gleich); Stichtag 1.1. des laufenden Jahres.
- Mitglieder ohne Geschlecht, Geburtsdatum oder Abteilung stehen trotzdem in
  der Datei (ohne Abteilung: leeres Spartenkennzeichen) und zusätzlich in
  den Hinweisen über dem Export. Das Format steckt an **einer** Stelle
  (`App\Service\Export\BlsvFormat`).
- Umsetzung `BlsvListe`: Stichtag-Filter (leer = 1.1. des laufenden Jahres);
  aufgenommen sind Mitglieder, die am Stichtag eingetreten (oder ohne
  Eintrittsdatum) und noch nicht ausgetreten sind. Die Hinweise über der
  Tabelle nennen die BLSV-Vereinsnummer (11 §3) und die Mitgliedsnummern ohne
  Geschlecht, Geburtsdatum bzw. Abteilung.

## 5. Gesamtexport „Alle Mitglieder"

Jederzeit, für einen späteren Umzug zu anderer Software: **eine Zeile je
Mitglied, alle Felder** aus 07 §1 in lesbarer Form – Abteilungen und
Funktionen als kommagetrennte Namen, Familie als Name + Rolle, Beitragsart
als Name. Admin bekommt zusätzlich je Mitglied den Status des laufenden
Jahresbeitrags. Nachweis-Dateien und Versionen sind nicht enthalten (dafür
gibt es das Backup).

Umsetzung `AlleMitgliederListe`. Die Zeile beginnt mit Mitgliedsnummer ·
Titel · **Nachname · Vorname** · Namenszusatz (Nachname zuerst wie in den
anderen Listen, #157). Als **Beitragsspalten** (nur mit dem Recht
`beitraege.sehen`, also alle vier Rollen) gelten Beitragsart, Zahlart sowie
Betrag und Status des Jahresbeitrags des laufenden Jahres. Die
**Bankspalten** IBAN, BIC, Kontoinhaber, Mandatsreferenz, Mandatsdatum
stehen dazwischen und brauchen zusätzlich `bankdaten.sehen` (Admin,
Verwaltung, Vorstand): Nur lesen exportiert ohne sie (02 §6).

## 6. Datenmodell

| Tabelle | Spalten |
|---|---|
| `ehrung` | id, mitglied_id, stufe_jahre, geehrt_am, vermerkt_von |
| `setting` | `runde_geburtstage`, `ehrungsstufen` (JSON-Listen) |

## 7. Statistik (#127)

Eigener Hauptmenüpunkt **Statistik** (`/app/statistik`, 06 §2) mit zwei
Reitern. Nur Zahlen, keine Namen, kein Export. Je Auswertung eine Tabelle
(`App\Service\Statistik\Auswertung`, ein Template
`app/views/statistik/auswertung.php`) und darüber ein Diagramm, das
`public/js/statistik.js` mit Chart.js (vendored, `public/js/vendor/README.md`)
**aus der Tabelle** zeichnet (`data-diagramm`, `th[data-reihe]`,
`td[data-wert]` mit Rohwerten – Cent bzw. Anzahl); danach klappt die Tabelle
zu („Zahlen als Tabelle"). Ohne JS und im Barrierefrei-Modus bleiben nur die
offenen Tabellen. Farben: vier Tokens `--diagramm-1…4` in
`public/css/teile/statistik.css` (hell/dunkel; 4 = Grau für „ohne Angabe",
„Sonstige"), beim Wechsel hell/dunkel neu gezeichnet. Chart.js und das Skript
lädt nur diese Seite.

**Reiter „Mitglieder"** (`listen.sehen`, alle vier Rollen;
`App\Service\Statistik\Mitgliederstatistik`). Stichtag ist heute; gezählt
werden die aktuellen Mitglieder – Ehemalige (`istEhemalig(heute)`) nirgends,
außer bei den Austritten.
- Kennzahlen: Mitglieder, aktiv, passiv, Durchschnittsalter (nur mit
  Geburtsdatum, eine Nachkommastelle), Kinder und Jugendliche unter 18,
  weiblich, männlich, divers, Geschlecht ohne Angabe.
- **Altersgruppen** (zentral in `App\Service\Statistik\Altersgruppen`):
  0–6, 7–14, 15–18, 19–26, 27–40, 41–60, 61–70, 71 und älter, ohne
  Geburtsdatum. Alter in vollen Jahren (`Alter::am`), **beide Grenzen
  gehören dazu** („15–18" = 15 bis einschließlich 18); „unter 18" ist eine
  eigene Kennzahl und folgt den Gruppen nicht. Je Gruppe gestapelt nach
  Geschlecht.
- **Kinder/Jugendliche/Erwachsene/Senioren**: 0–13, 14–17, 18–66, ab 67
  (Rentenalter wie die Hinweise, 07 §6).
- **Abteilungen**: je Abteilung nach Geschlecht und Ø Alter; wer in mehreren
  ist, zählt in jeder (keine Summenzeile), ohne Abteilung eigene Zeile.
  Aktive Abteilungen immer, inaktive nur mit Mitgliedern.
- **Wohnorte** und **Postleitzahlen**: die 10 häufigsten (gleich viele: nach
  Name), der Rest als „Sonstige (n Orte)", leere als „ohne Angabe"; Ort ohne
  Groß-/Kleinschreibung und Leerzeichen am Rand zusammengefasst.
- **Familien und Einzelmitglieder** (Ring) mit der Zahl der Familien.
- **Mitgliedsdauer** in vollen Jahren seit Eintritt: unter 5, 5 bis unter
  10, 10 bis unter 25, 25 bis unter 40, 40 bis unter 50, 50 und mehr,
  Eintritt unbekannt.
- **Eintritte und Austritte** der letzten 10 Jahre (laufendes
  eingeschlossen): Eintritte nach Eintrittsdatum (bis heute) aller, auch
  inzwischen ehemaliger Mitglieder; Austritte nur erreichte (ein vermerkter
  Austritt in der Zukunft zählt erst ab seinem Tag).

**Reiter „Beiträge"** (`beitraege.auswerten`: Admin, Verwaltung und
Vorstand, nicht Nur lesen – seit 17.11.2026, vorher nur Admin;
`App\Service\Statistik\Beitragsstatistik`), Jahr wählbar wie auf der Seite
„Beiträge". Der Knopf „Zu den Beiträgen <Jahr>" erscheint nur mit
`beitraege.verwalten` (nicht für den Vorstand). Grundlage wie 08 §2b: die erzeugten Jahresbeiträge des Jahres,
sonst die Hochrechnung. **Maßgeblich ist, ob für das Jahr ein Beitrag
besteht bzw. entstünde** – wer zum 1. Januar schon ausgetreten war, taucht
nicht auf; ein im Jahr ausgetretenes Mitglied mit erzeugtem Beitrag zählt
mit diesem Beitrag. Auswertungen: nach Beitragsart und nach Abteilung
(unverändert aus 08 §2b), nach Geschlecht, Altersgruppe (Alter am 1. Januar,
gleiche Gruppen), Wohnort (10 höchste Summen + Sonstige), aktiv/passiv,
Familie/Einzel und Zahlart. Für die Personen-Merkmale wird jeder Beitrag
zuerst gleichmäßig auf die Personen dahinter geteilt – das Mitglied und beim
Familien-Zahler die Familienmitglieder des Jahres ohne eigenen Beitrag
(`Beitragsverteilung::traeger()`) –, in Cent nach größtem Rest; jede
Auswertung ergibt so genau die Gesamtsumme. Die Zahlart ist die des Zahlers
und wird nicht geteilt. Merkmale sind die heutigen. Ein Beitrag zu einem
nicht mehr vorhandenen Mitglied (kommt praktisch nicht vor) steht als
„Mitglied unbekannt".

## Pflicht-Tests

Geburtstagsfenster Woche/Monat/Jahr über den Jahreswechsel, 29.02., runde
Alter; Ehrungsjahr-Berechnung inkl. unbekanntem Eintritt und „nur offene";
csv mit BOM, `;` und Feldern mit Semikolon/Anführungszeichen/Zeilenumbruch;
xlsx öffnet sich (gültiges ZIP, Inhalt per Rücklesen geprüft), Datum als
Datumszelle; PDF mit gültigem Aufbau (`%PDF-1.4`, xref-Offsets, `startxref`,
`%%EOF`, Rücklesen mit `tests/Support/PdfLeser`), Umlaute und `€` als
Windows-1252-Bytes, mehrere Seiten mit Kopfzeile und „Seite x von y“,
Querformat bei vielen Spalten (`PdfWriterTest`), Audit-Eintrag mit Format
`pdf`, ohne CSRF-Token abgewiesen (`ListenSeiteTest`); BLSV-Export hat exakt die Spalten der Vorlage in der
Reihenfolge; Export von Geburtstagen und Ehrungen mit den Kontaktspalten (auch im PDF),
die Ansicht ohne sie (`GeburtstageListeTest`, `EhrungenListeTest`,
`ListenAnsichtTest`); Vorstand und Nur lesen sehen „Selbst kassieren" und die
Beitragsspalten, aber keine Knöpfe; Nur lesen bekommt in Ansicht, csv, PDF und
xlsx keine Bankspalten und keine Bankdaten (`GesamtexportBlsvTest`,
`NurLesenTest`); jeder Export erzeugt einen Audit-Eintrag.
`/app/listen` liefert die Geburtstagsliste; Personen-Links zeigen auf die
Listenseite mit `mitglied=<id>`, Sortieren und Filter behalten die Person,
Speichern in der geöffneten Person bleibt auf der Liste, htmx tauscht nur
den Bereich `listen-bereich` – `ListenMitgliedTest`. Eigene Auswahl (#146): Standard nur aktive ohne
Ehemalige, „nur passive“ und „beide“; Abteilung + Status + Alter mit
Grenzen einschließlich, ohne Geburtsdatum heraus; Jahrgang von/bis;
Geschlecht inkl. „ohne Angabe“; Ansicht, csv, xlsx und PDF mit genau Name,
Vorname und den gewählten Spalten in derselben Reihenfolge, „noch dabei?“
leer, ohne Wahl die Vorbelegung; ungültige Werte ignoriert; alle vier
Rollen, keine Bank- oder Beitragsspalten auch per Parameter; Audit-Eintrag;
Zeile öffnet das Mitglied auf der Listenseite – `EigeneAuswahlTest`,
`ListenFilterZahlUndMehrfachTest`. Ein- und Austritte (#159): Jahresgrenzen
einschließlich, laufendes Jahr als Standard; Eintritte auch Ehemaliger,
Austritte auch künftige mit „vorgemerkt“; beide zusammen mit „Art“ und zwei
Zeilen je Person; Abteilung, Spaltenwahl, ungültige Werte; Ansicht, csv,
xlsx und PDF mit denselben Spalten; alle vier Rollen ohne Bank- und
Beitragsspalten; Audit-Eintrag; Zeile öffnet auch ein ehemaliges Mitglied –
`EinAustritteTest`. „Je Seite“ (#158) – `ListenSeiteTest`. Auffälligkeiten mit den
Karten-Hinweisen (#108): Filter je Art, Link öffnet den Reiter „Daten",
gefundene Anschriften erscheinen nicht – `KarteSeiteTest`.
Zu §7 (`MitgliederstatistikTest`, `BeitragsstatistikTest`,
`StatistikSeiteTest`, `tests/js/statistik.test.js`): Altersgrenzen
einschließlich (18 gehört zu 15–18, 17 ist unter 18), Alter am Stichtag;
Ehemalige zählen nicht, Austritte je Jahr nur erreichte, Eintritte auch
Ehemaliger; Top 10 + Sonstige; jede Beitragsauswertung ergibt die
Gesamtsumme auf den Cent, Familienbeitrag geteilt, Zahlart nicht geteilt;
alle Rollen sehen „Mitglieder", Admin, Verwaltung und Vorstand „Beiträge"
(der Vorstand ohne Link auf die Seite „Beiträge"), Nur lesen bekommt dort
403; die alte Adresse leitet weiter; keine Namen auf den Seiten.
