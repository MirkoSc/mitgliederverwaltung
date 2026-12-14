---
description: Ein GitHub-Issue nach dem Projekt-Workflow umsetzen
argument-hint: <issue-nummer>
---
Setze GitHub-Issue #$ARGUMENTS um. Halte dich strikt an diesen Ablauf:

1. Issue lesen (`gh issue view $ARGUMENTS` oder die GitHub-MCP-Tools). Lies
   danach NUR die im Issue verlinkten Abschnitte aus `docs/spec/`
   (CLAUDE.md kennst du bereits) sowie `docs/spec/05-entwicklung.md` §6
   (parallele Arbeit). Andere Specs nur, wenn zwingend nötig.
   Code zum Übernehmen: die Schwesterprojekte daneben
   (`../vereinsbelege`, `../vereinskalender`).
2. Prüfe, dass alle Issues unter „Abhängig von" geschlossen sind. Wenn
   nicht: abbrechen und das sagen.
3. Kurzer Plan (betroffene Dateien, Migrationen im zugewiesenen Bereich,
   Tests). Interaktiv: bei fachlicher Unklarheit fragen. Automatisch: die
   einfachste spec-konforme Lösung wählen und im PR begründen.
4. Branch `issue-$ARGUMENTS` von aktuellem `main` (interaktiv:
   `git switch main && git pull && git switch -c issue-$ARGUMENTS`).
5. Implementieren inkl. der Pflicht-Tests aus der Spec. Nur eigene Dateien
   und Erweiterungspunkte (05 §6). Skills nutzen, wo sie helfen –
   `frontend-design` bei jeder UI-Arbeit.
6. Prüfen: `docker compose -p issue-$ARGUMENTS run --rm app vendor/bin/phpunit`
   und – falls JS betroffen – `node --test tests/js`. Alles grün, ohne
   Deprecations. (Bis #1 fertig ist, gibt es noch keine Docker-Umgebung.)
6a. Für Benutzer sichtbare Neuerung: einen Punkt in
   `app/data/neuigkeiten.php` eintragen (06 §7, 05 §6 „Neuigkeiten") –
   unter der Version, die das Issue bzw. sein Sammel-Issue nennt, sonst
   unter der nächsten Minor-Version nach dem letzten Tag. Einfache Sprache
   für die Vereinsleute, nur Klartext; reine Technik bekommt keinen Eintrag.
7. Architektur/Datenmodell betroffen: Spec bzw. CLAUDE.md im selben
   Branch aktualisieren. Neue Folge-Issues nur vorschlagen (im PR), nicht
   selbst anlegen.
8. Commits auf Englisch. PR mit: Zusammenfassung, `Closes #$ARGUMENTS`,
   „Entscheidungen" (was du ohne Rückfrage festgelegt hast), Prüfliste für
   manuelle Tests (360 px, PC, PC im Barrierefrei-Modus), geprüfte
   Fremdbibliotheken.
9. Kurze Liste am Ende: was gemacht, was manuell zu testen ist, offene
   Punkte.
