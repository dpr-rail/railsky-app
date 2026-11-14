# Plan: Gelbdruck (Kommentierungsrunden) und Konsolidierung

Erweiterung des versteckten Moduls `regulation_management` (Paket `../railsky-regulations`).
Fachliche Vorlage: `railsky-kursbuch/typescript/docs/Entwicklungsplan.md`, Abschnitt „Kommentierungsphase (Gelbdruck)
und Konsolidierung“. Das Kursbuch hat diesen Teil nur beschrieben, nicht gebaut; es gibt also nichts zu portieren,
wir entwerfen auf Basis des vorhandenen Modells (Ausgaben, Anträge, Rechte je Regelwerk).

## Ziel

Der Redakteur gibt einen Entwurf (ganze Vorschrift, Kapitel oder einzelne Absätze) mit Frist und Zielgruppe zur
Kommentierung frei. Die Zielgruppe kommentiert und schlägt Textänderungen vor. Nach Fristende werden ähnliche
Rückmeldungen zu **konsolidierten Punkten** zusammengeführt und entschieden (Antrag, direkt einarbeiten, ablehnen,
zurückstellen). Alle Kommentierenden bekommen einen Rückmeldebericht. Keine Rückmeldung geht verloren.

## Entscheidungen (Empfehlung)

1. **Gelbdruck = eingefrorener Snapshot.** Eine Runde verweist auf eine Ausgabe vom neuen Typ `comment`
   (Bezeichnung z. B. „Gelbdruck 2/2026“): gleiche Snapshot-Tabellen wie freigegebene Ausgaben
   (`reg_edition_nodes`, `reg_edition_paragraphs`), gleiche Unveränderlichkeit, aber **nicht in Kraft**, löst die
   gültige Ausgabe nicht ab und vergibt keine eingefrorenen Nummern. Kommentare hängen an genau diesem Stand.
2. **Zielgruppe = Benutzer und Betriebsteile**, nicht Tags. Im Kursbuch war „Mandant/Rolle/Funktion per Tag“ gemeint;
   in Railsky gibt es kein Mapping Tag → Benutzer. Teilnehmer: einzelne Benutzer und/oder Betriebsteile
   (`reg_round_participants`). Betriebsteil ersetzt „Mandant“ für Sichtbarkeit und Rückmeldebericht.
3. **Textvorschläge zuerst ganz, dann je Änderung.** Ein Vorschlag ist wie ein Antragsposten ein vollständiger neuer
   Text gegen die eingefrorene Fassung (Wortdiff zur Anzeige). Annehmen/Ablehnen zuerst je Vorschlag; Annehmen
   einzelner Änderungen innerhalb eines Vorschlags (Hunk-Merge) und Word-Export mit echten Überarbeitungen
   (`w:ins`/`w:del`) folgen in einem späteren Schritt.
4. **Ähnlichkeit mit vorhandenem Dice-Maß** (`ImportMatcher::similarity`), gleicher Absatz als Voraussetzung. Keine
   Embeddings im ersten Schritt; das System schlägt Gruppen vor, der Redakteur bestätigt.
5. **Konsolidierter Punkt → Antrag** über die vorhandene `ChangeRequestService::file` (Level wie gewohnt); „direkt
   einarbeiten“ nur bei Level `formal` und nur durch Rolle `editor`/`regulation_owner`.

> **Stand Schritt 1:** Der Gelbdruck-Snapshot ist eine Ausgabe mit Status `comment`. Er wird aufgebaut, solange
> `released_at` leer ist, und durch Setzen von `released_at` eingefroren (Model-Wächter und PostgreSQL-Trigger). Alle
> Leser von „freigegeben“ nutzen `Edition::released()` (in Kraft oder abgelöst). Der Snapshot wird von
> `SnapshotWriter` geschrieben (auch für die Freigabe). Rundentabellen, Models und der Feature-Schalter
> `reg_comment_rounds` sind angelegt; Dienste und Oberfläche folgen mit Schritt 2.

## Datenmodell (Migration `2026_…_create_comment_round_tables.php`, Präfix `reg_`, Kommentar „Area: Regulations“)

| Tabelle | Inhalt |
|---|---|
| `reg_comment_rounds` | `regulation_id`, `edition_id` (Snapshot, Typ `comment`), `label`, `scope` (jsonb: `whole`\|Knoten-IDs\|Absatz-IDs), `deadline`, `status` (`draft`, `open`, `consolidation`, `closed`), `cover_letter`, `questions`, `visibility` (`all`\|`own_division`), `anonymize`, `opened_by`, `closed_at` |
| `reg_round_participants` | `round_id`, `user_id` NULL oder `operational_division_id` NULL (genau eines) |
| `reg_round_comments` | `round_id`, `paragraph_id`, `author_id`, `operational_division_id` (Snapshot der Zuordnung), `category`, `body`, `anchor` (optional Textstelle), `consolidated_item_id` NULL, `created_at`; unveränderlich (Trait `Immutable`) |
| `reg_round_suggestions` | `round_id`, `paragraph_id`, `author_id`, `operational_division_id`, `base_version_id`, `proposed_content`, `proposed_margin_note`, `decision` (`open`\|`accepted`\|`rejected`), `decided_by`, `decision_note`, `consolidated_item_id` |
| `reg_consolidated_items` | `round_id`, `paragraph_id`, `summary`, `decision` (`open`\|`to_request`\|`incorporated`\|`rejected`\|`deferred`), `reason`, `decided_by`, `change_request_id` NULL |
| `reg_round_events` | Verlauf der Runde (einfügen-nur), Muster wie `reg_change_request_events` |

Anpassungen: `reg_editions.status` um `comment` erweitern (CHECK, Trigger `reg_edition_guard`,
`Edition`-Model, Index „ein Entwurf je Regelwerk“ bleibt). **Risiko:** überall, wo „freigegeben“ als
`status <> 'draft'` gelesen wird (`EditionService::latestReleased`, `OutlineService::load`, `DocumentBuilder`,
Änderungsmarkierungen), muss `comment` ausgeschlossen werden — dafür ein Scope `Edition::released()`
(`in_force`, `superseded`) einführen und alle Stellen darauf umstellen, mit Test je Stelle.

## Dienste (Paket `src/Rounds/`)

- `RoundService`: `create` (Umfang prüfen, Snapshot aus dem Arbeitsstand erzeugen — wiederverwendet die
  Snapshot-Logik aus `EditionService::release`, herausgelöst in `SnapshotWriter`), `open` (Frist, Teilnehmer,
  Benachrichtigung), `extend`, `closeComments` (manuell oder per Scheduler nach Fristende → `consolidation`),
  `close` (nur wenn alle konsolidierten Punkte entschieden oder zurückgestellt sind, Konsolidierungsgrad 100 %).
- `RoundAccess`: erweitert `RegulationAccess` um das Recht `round_comment` — Teilnehmer dürfen **kommentieren und
  vorschlagen, auch ohne Rolle am Regelwerk**, solange die Runde offen ist; danach nur lesen. Redakteur, Vorprüfer
  und Eigner sehen immer alles; Sichtbarkeit `own_division` und Anonymisierung („Betriebsteil B“) in einer
  zentralen Abfrage, die auch der Rückmeldebericht nutzt.
- `CommentService`: Kommentare anlegen (unveränderlich), Vorschläge anlegen/zurückziehen.
- `ConsolidationService`: `suggestGroups(round)` (je Absatz: Kommentare/Vorschläge mit Ähnlichkeit ≥ Schwelle bzw.
  gleiche Textstelle), `merge(items, summary)` (Originale bleiben, `consolidated_item_id` verweist), `decide(item,
  decision, reason)`; Entscheidung `to_request` ruft `ChangeRequestService::file` auf und speichert die Verknüpfung;
  `incorporated` schreibt über `VersionService::write` (nur `formal`); konkurrierende Vorschläge am selben Absatz
  werden nebeneinander gezeigt und zu einem Gegenvorschlag zusammengeführt.
- `FeedbackReport`: je Betriebsteil/Teilnehmer eine Liste „Ihre Rückmeldung → Entscheidung → Begründung“; HTML/PDF
  über den vorhandenen `PdfRenderer`.
- Gelbdruck-Dokument: `DocumentBuilder` kennt den Typ `comment`: Banner „Gelbdruck, nicht gültig“ + Frist, Markierung
  der Änderungen gegenüber der gültigen Ausgabe (vorhandene `change`-Logik), Wasserzeichen im PDF.
- Fristen: Artisan-Befehl `regulations:rounds` (Erinnerung X Tage vor Fristende, automatisches Ende), im Scheduler
  eingetragen (`reports:send-scheduled` zeigt das Muster); Benachrichtigungen über das vorhandene
  Notification-System (E-Mail + In-App).

## Oberfläche (Filament, im Muster der bestehenden Seiten)

- Tab **„Runden“** am Regelwerk (`RoundsRelationManager`): Liste, „Gelbdruck freigeben“ (Assistent: Umfang,
  Frist, Teilnehmer, Begleitschreiben, Fragen, Sichtbarkeit).
- Seite **Runde** (`ViewRound`): Status/Frist, Fortschritt (Kommentare je Absatz, Konsolidierungsgrad), Aktionen je
  Rolle (Frist verlängern, Kommentierung beenden, Runde abschließen).
- Seite **Kommentieren** für Teilnehmer: Gelbdruck-Ansicht des eingefrorenen Stands (Rendering wie
  Vorschau), je Absatz Kommentar und „Änderung vorschlagen“ (Editor wie `EditParagraph`, vorbelegt).
- Seite **Konsolidierung**: je Absatz die vorgeschlagenen Gruppen, Zusammenführen per Auswahl, Entscheidung mit
  Begründung, Gegenüberstellung konkurrierender Vorschläge.
- Navigation: keine neuen Menüpunkte (Vorgabe: nur Kernfeatures im Menü); alles unter dem Regelwerk.
- Feature-Schalter: als Feature `reg_comment_rounds` unter dem Modul (`installed_modules`, per Migration des Pakets,
  standardmäßig aus), `HasModuleAccess`-Gating wie beim Modul.

## Umsetzung in Schritten (jeder Schritt einzeln lauffähig und getestet)

1. **Grundlage (erledigt):** Migration, Models, `Edition::released()`-Umbau mit Regressionstests, `SnapshotWriter` herauslösen
   (bestehende Edition-Tests müssen unverändert grün bleiben), Feature-Schalter.
2. **Runde und Kommentare:** `RoundService`, `RoundAccess`, `CommentService`, Fristen-Befehl, Gelbdruck-Dokument,
   Tab „Runden“, Seite „Kommentieren“.
3. **Textvorschläge:** Vorschläge, Annehmen/Ablehnen je Vorschlag, „Basis geändert“, Anzeige als Wortdiff.
4. **Konsolidierung:** Gruppenvorschläge, Zusammenführen, Entscheidungen, Überführung in Anträge,
   Konsolidierungsgrad als Bedingung für das Rundenende.
5. **Rückmeldebericht** (HTML/PDF) und Benachrichtigungen/Erinnerungen.
6. **Später (eigene Planung):** Annehmen einzelner Änderungen im Vorschlag, Word-Export mit Überarbeitungen,
   semantische Ähnlichkeit (Embeddings), Sitzungsverwaltung mit Tagesordnung und Protokoll für das Gremium.

## Tests (Pest, SQLite und PostgreSQL wie bisher)

- Dienste: Snapshot ist unveränderlich und beeinflusst weder gültige Ausgabe noch Nummern; Umfang
  (ganz/Kapitel/Absätze); Teilnehmer ohne Regelwerksrolle dürfen nur in offener Runde schreiben; Sichtbarkeit
  `own_division` und Anonymisierung; Kommentare unveränderlich; Vorschlag gegen geänderte Basis;
  Konsolidierung erhält alle Originale; Rundenende nur bei 100 % Entscheidungsgrad; Überführung in Antrag
  und direkte Einarbeitung nur bei `formal`; Fristen-Befehl (Erinnerung, automatisches Ende) mit gefälschter Zeit.
- Regression: alle bestehenden Tests zu Ausgaben, Gliederung, Auszügen und Import bleiben grün.
- Oberfläche: Livewire-Tests je Seite (Rechte, Aktionen), wie in `tests/Feature/Regulations/UiTest.php`.

## Verifikation

`php artisan test tests/Feature/Regulations tests/Unit/Regulations` auf SQLite, dasselbe gegen eine Wegwerf-
PostgreSQL-Datenbank (Trigger, Check-Constraints); danach manuell im Admin-Panel: Gelbdruck freigeben, als zweiter
Benutzer ohne Rolle kommentieren, Frist ablaufen lassen (`regulations:rounds`), konsolidieren, Antrag erzeugen,
Rückmeldebericht öffnen.

## Offene Fragen an die Fachseite (vor Schritt 2 klären)

- Zielgruppe: reichen Benutzer und Betriebsteile, oder braucht es Gruppen/Rollen aus der Rechteverwaltung?
- Dürfen Teilnehmer Kommentare anderer sehen (Voreinstellung `all`), und ist Anonymisierung im Pilot nötig?
- Sind Vorschläge ganzer Texte pro Absatz ausreichend, oder müssen Änderungen innerhalb eines Vorschlags
  einzeln angenommen werden können (dann Schritt 6 vorziehen)?
- Wer entscheidet über Kommentare ohne Textvorschlag: nur der Redakteur, oder braucht es Vier-Augen wie bei Anträgen?
- Schwelle und Verfahren der Ähnlichkeitserkennung an echten Rückmeldungen prüfen (wie beim Import-Abgleich).
