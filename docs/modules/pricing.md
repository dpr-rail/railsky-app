# Preissystem (Entgelte) einrichten

> Diese Anleitung ist auf Deutsch geschrieben, weil die Begriffe der Entgeltordnung und die
> Oberfläche deutsch sind. Modul: `infrastructure_module`, Feature: `inf_timetable_management`.

Das Preissystem berechnet Entgelte für **Trassen** und für **Serviceeinrichtungen**
(Abstellgleis, Elektrant, Wasserstand, Entsorgung, …). Alle Preisregeln werden in Railsky gepflegt,
an Reservail übertragen (Preisschätzung beim Besteller) und bei jeder Bestellung als
nachvollziehbare Positionsliste festgehalten. Dazu kommen Änderungs- und Stornogebühren, ein
Preisblatt für die Netznutzungsbedingungen (mit Änderungsdarstellung zur Vorversion) sowie
Entfernungstabellen und Entfernungspreise.

Alle Seiten finden Sie in der Seitenleiste unter **Infrastrukturmanagement → Entgelte**.

## Inhalt

1. [Überblick: Bausteine und Berechnungsreihenfolge](#1-überblick)
2. [Schnellstart in 10 Minuten](#2-schnellstart)
3. [Tarife und Preisbestandteile](#3-tarife-und-preisbestandteile)
4. [Bemessungsgrundlagen](#4-bemessungsgrundlagen)
5. [Zeitbasierte Preise: Einheiten, Rundung, Zeitfenster](#5-zeitbasierte-preise)
6. [Freimengen, Staffelpreise, Mindest- und Höchstbeträge](#6-freimengen-staffeln-mindest--und-höchstbeträge)
7. [Bedingungen an Preisbestandteilen](#7-bedingungen)
8. [Welcher Tarif gilt? Auswahlregeln](#8-welcher-tarif-gilt)
9. [Rabatte, Zuschläge und Gutscheine](#9-rabatte-zuschläge-und-gutscheine)
10. [Steuer und Rundung](#10-steuer-und-rundung)
11. [Änderungs- und Stornogebühren](#11-änderungs--und-stornogebühren)
12. [Preise an Bestellungen: Positionen, Versionen, manuelle Anpassung](#12-preise-an-bestellungen)
13. [Entfernungstabellen und Entfernungspreise](#13-entfernungstabellen-und-entfernungspreise)
14. [Preisblatt für die Netznutzungsbedingungen](#14-preisblatt-für-die-netznutzungsbedingungen)
15. [Trassenpreise mit dem Preissystem](#15-trassenpreise-mit-dem-preissystem)
16. [Reservail: Synchronisation und Preisschätzung](#16-reservail)
17. [Rechte, Prüfung, häufige Fragen](#17-rechte-und-häufige-fragen)

---

## 1. Überblick

| Baustein | Zweck | Seite |
|---|---|---|
| **Tarif** mit **Preisbestandteilen** | Was kostet eine Leistung, womit wird gemessen? | Entgelte → Tarife |
| **Rabatt / Zuschlag** | Prozentual oder als Festbetrag, optional mit Gutscheincode | Entgelte → Rabatte und Zuschläge |
| **Änderungs-/Stornoregel** | Gebühr je nach Vorlaufzeit und Anlass | Entgelte → Änderungs- und Stornogebühren |
| **Entfernungstabelle / -preise** | Entfernungen zwischen Betriebsstellen, Preise je Entfernungsstufe | Entgelte → Entfernungstabellen / Entfernungspreise |
| **Preisblatt** | Veröffentlichte, unveränderliche Fassung für die NNB | Entgelte → Preisblatt |

**Berechnungsreihenfolge** (für jede Bestellung):

1. Passenden **Tarif** auswählen (spezifischster Treffer, dann Priorität, dann Gültigkeit – siehe Abschnitt 8).
2. Jeden **Preisbestandteil** des Tarifs berechnen: Menge ermitteln → Freimenge abziehen → Staffelpreise
   anwenden → Mindest-/Höchstbetrag.
3. **Rabatte und Zuschläge** anwenden (Bedingungen prüfen, Stapelregeln beachten, nie unter 0 €).
4. **Steuer** je Steuersatz auf den Betrag nach Rabatten berechnen.
5. Das Ergebnis als **Positionen** an der Bestellung speichern (Version, Verlauf).

Die Berechnung ist vollständig deterministisch: gleiche Eingaben und gleiche Regeln ergeben immer
dasselbe Ergebnis. Reservail rechnet die Schätzung mit demselben Regelwerk; verbindlich ist
immer die Berechnung in Railsky.

---

## 2. Schnellstart

Beispiel: Abstellgleis mit Tagesentgelt, Nachtzuschlag und Frühbucherrabatt.

1. **Serviceeinrichtung anlegen** (siehe [Serviceeinrichtungen](service-facilities.md)).
2. **Tarif anlegen:** Entgelte → Tarife → *Neu*.
   - Gegenstand: *Serviceeinrichtung*, Bezeichnung „Abstellung“, Art: *Abstellung*, gültig ab 01.01., Steuersatz 19 %.
   - Preisbestandteil 1: „Tagesentgelt“, Bemessung *Je Zeiteinheit*, Zeiteinheit *Tag (24 h)*, Rundung *Aufrunden*, Einzelpreis 18,00 €.
   - Preisbestandteil 2: „Nachtzuschlag“, *Je Zeiteinheit*, Zeiteinheit *Stunde*, Einzelpreis 0,80 €,
     Zeitfenster 22:00–06:00.
   - Preisbestandteil 3: „Gleislänge“, *Je Meter Gleislänge*, 0,02 €, Mindestbetrag 5,00 €.
3. **Rabatt anlegen:** „Frühbucher“, Rabatt, Prozent, 5, gesamte Bestellung, Mindestauftragswert 50 €, nicht kombinierbar.
4. **Stornoregeln anlegen** (Abschnitt 11).
5. **Preis simulieren:** Service-Bestellung manuell anlegen (Infrastrukturmanagement → Service-Bestellungen → *Neu*),
   die Preisaufstellung erscheint im Abschnitt „Preis“. Sie lässt sich mit *Preis neu berechnen* wiederholen.
6. **Preisblatt veröffentlichen** (Abschnitt 14) und **an Reservail senden** (Einstellungen → Reservail → *Stammdaten nach Reservail synchronisieren*).

**Rechenbeispiel** (Abstellgleis 90 m, 01.12. 18:00 bis 03.12. 09:00 = 39 Stunden):

| Position | Rechnung | Betrag |
|---|---|---|
| Tagesentgelt | 39 h ÷ 24 = 1,625 → aufgerundet **2 Tage** × 18,00 € | 36,00 € |
| Nachtzuschlag | Stunden im Fenster 22–06 Uhr: 2 h + 6 h + 2 h + 6 h = **16 h** × 0,80 € | 12,80 € |
| Gleislänge | 90 m × 0,02 € = 1,80 € → Mindestbetrag | 5,00 € |
| Frühbucher (5 %) | 5 % von 53,80 € | −2,69 € |
| **Netto** | | **51,11 €** |
| Umsatzsteuer 19 % | 19 % von 51,11 € | 9,71 € |
| **Brutto** | | **60,82 €** |

---

## 3. Tarife und Preisbestandteile

Ein **Tarif** beschreibt, *für wen und wann* Preise gelten. Er enthält einen oder mehrere
**Preisbestandteile**, die zusammen den Preis ergeben (z. B. Grundentgelt + Tagesentgelt + Nachtzuschlag).

### Felder des Tarifs

| Feld | Bedeutung |
|---|---|
| **Gegenstand** | *Trasse* oder *Serviceeinrichtung*. Bestimmt, für welche Bestellungen der Tarif gilt. |
| **Code / Bezeichnung** | Interne Kennung und Anzeigename (erscheint im Preisblatt). |
| **Art der Serviceeinrichtung** | Nur Services: Abstellung, Strom, Wasser, Entsorgung, Betankung, Reinigung, Sonstiges. Leer = alle Arten. |
| **Elementtyp / Element** | Nur Services: Tarif nur für einen Elementtyp (z. B. alle Elektranten) oder genau eine Einrichtung. |
| **Strecke / Zugart** | Nur Trassen: Tarif nur für eine Strecke bzw. Zugart. |
| **EVU (kundenspezifisch)** | Tarif nur für ein bestimmtes EVU (Rahmenvertragspreise). |
| **Gültig ab / bis** | Gültigkeitszeitraum. Maßgeblich ist der Stichtag der Leistung (Beginn). |
| **Währung / Steuersatz** | Standard EUR und 19 %. |
| **Priorität** | Entscheidet bei gleichwertigen Treffern (höher gewinnt). |
| **Aktiv** | Inaktive Tarife werden ignoriert. |

Ein Tarif kann dupliziert werden (*Duplizieren* in der Tabelle) – praktisch für das neue Preisjahr:
duplizieren, Gültigkeit anpassen, Preise ändern, alten Tarif mit „Gültig bis“ abschließen.

### Felder eines Preisbestandteils

| Feld | Bedeutung |
|---|---|
| **Bezeichnung** | Text der Position auf Angebot und Preisblatt. |
| **Bemessungsgrundlage** | Womit wird gemessen? (Abschnitt 4) |
| **Einzelpreis** | Preis je Einheit. Wird bei Staffelpreisen ignoriert. |
| **Zeiteinheit, Rundung** | Nur bei zeitbasierten Preisen (Abschnitt 5). |
| **Freimenge / Freizeit** | Menge, die nicht berechnet wird (Abschnitt 6). |
| **Mindest-/Höchstbetrag** | Untergrenze/Obergrenze der Position. |
| **Staffelpreise** | Preis je Mengenband. |
| **Zeitfenster, Zugarten, Mindest-/Höchstmenge** | Bedingungen (Abschnitt 7). |

---

## 4. Bemessungsgrundlagen

| Bemessung | Gemessen wird … | Typische Verwendung |
|---|---|---|
| Pauschal je Bestellung (`per_order`) | 1 je Bestellung | Grundentgelt, Anschlussgebühr |
| Je Zeiteinheit (`per_time_unit`) | Dauer zwischen *Von* und *Bis* | Abstellung je Tag, Nachtzuschlag je Stunde |
| Je Menge (`per_quantity`) | Eingegebene *Menge* | kWh, m³ Wasser, Anzahl Anschlüsse |
| Je Achse (`per_axle`) | Achsen des Fahrzeugs/Zuges | Reinigung, Entsorgung |
| Je Wagen (`per_wagon`) | Anzahl Wagen | Entsorgung |
| Je Fahrzeug (`per_vehicle`) | Anzahl Fahrzeuge | Stellplatz je Fahrzeug |
| Je Meter Gleislänge (`per_meter`) | Benötigte Gleislänge in m | Abstellung nach Länge |
| Je Tonne (`per_weight_t`) | Gewicht in t | Entsorgung nach Gewicht |
| Je km (`per_km`) | Trassenlänge in km | Trassenpreis |
| Je Zugkilometer (`per_train_km`) | Zug-km (Standard: wie km) | Trassenpreis |
| Je Halt (`per_stop`) | Anzahl Halte | Haltentgelt |
| Je Brutto-Tonnenkilometer (`per_gross_tonne_km`) | Gewicht × km | Lastabhängige Trassenpreise |

Fehlt die gemessene Größe (z. B. keine Achsen angegeben), ergibt der Bestandteil keine Position –
er wird nicht mit 0 € ausgewiesen. Ausnahme: *Pauschal je Bestellung* wird immer berechnet.

---

## 5. Zeitbasierte Preise

Bemessung **Je Zeiteinheit** misst die Dauer zwischen *Von* und *Bis* der Bestellung.

### Zeiteinheiten

| Einheit | Definition |
|---|---|
| Minute | 1 Minute |
| Stunde | 60 Minuten |
| Tag (24 h) | 1 440 Minuten ab Beginn – ein „Tag“ sind 24 Stunden, *nicht* ein Kalendertag |
| Nacht (Kalendernacht) | Anzahl der überschrittenen Mitternächte (01.12. 18:00 → 03.12. 09:00 = 2 Nächte) |
| Woche | 7 × 24 Stunden |
| Monat (30 Tage) | 30 × 24 Stunden |

### Rundung

| Rundung | Wirkung bei 39 h und Einheit „Tag“ (1,625) |
|---|---|
| Keine | 1,625 Tage × Preis |
| Aufrunden | **2 Tage** (angefangene Einheit zählt voll) |
| Abrunden | 1 Tag |
| Kaufmännisch runden | 2 Tage (ab 0,5 auf) |

Die Rundung wirkt auf die Anzahl der Einheiten, nicht auf den Betrag. Für „angefangene Tage zählen
voll“ wählen Sie *Aufrunden*.

### Zeitfenster (Nacht, Wochenende, Feiertag)

Mit einem **Zeitfenster** am Preisbestandteil werden *nur die Minuten innerhalb des Fensters* gezählt.
So bilden Sie Zuschläge ab, die anteilig auf die betroffene Dauer wirken:

- **Von / Bis** (hh:mm). Ein Fenster über Mitternacht ist erlaubt: 22:00 bis 06:00.
- **Wochentage** (Mo–So): Das Fenster gilt nur an den angekreuzten Tagen. Der Wochentag richtet sich nach dem
  Kalendertag der jeweiligen Minute. *Wochenende*: Von 00:00, Bis 00:00 (= ganzer Tag) mit Sa und So.
- Typisches Muster: ein normaler Bestandteil für den Grundpreis plus ein zweiter Bestandteil mit Zeitfenster
  für den Zuschlag.

Feiertage kennt das System nicht automatisch; sie lassen sich über zusätzliche Tarife mit
Gültigkeitszeitraum (ein Tag) abbilden.

---

## 6. Freimengen, Staffeln, Mindest- und Höchstbeträge

### Freimenge / Freizeit

Die ersten *n* Einheiten werden nicht berechnet. Beispiel Wasser: Freimenge 1 m³, Menge 12 m³ →
berechnet werden 11 m³. Bei Zeitpreisen ist die Freimenge in der Zeiteinheit angegeben („1“ bei Einheit Tag =
erster Tag frei). Sind alle Einheiten frei, entsteht keine Position.

### Staffelpreise

Mit **Staffelpreisen** gilt je Mengenband ein eigener Preis (gestaffelt, nicht „alles zum Bandpreis“):

| Ab | Bis | Preis je Einheit |
|---|---|---|
| 0 | 100 | 0,32 € |
| 100 | *(leer = unbegrenzt)* | 0,27 € |

140 kWh = 100 × 0,32 € + 40 × 0,27 € = 42,80 €. Sind Staffeln angegeben, wird der Einzelpreis ignoriert.
Bei einer Freimenge verschieben sich die Bänder entsprechend (die Freimenge wird zuerst abgezogen).

### Mindest- und Höchstbetrag

- **Mindestbetrag:** Ergibt die Position weniger, wird der Mindestbetrag berechnet (nur wenn die Position
  überhaupt entsteht).
- **Höchstbetrag:** Deckelt die Position („Abstellung maximal 120 € je Bestellung“).

---

## 7. Bedingungen

Am Preisbestandteil können Bedingungen festgelegt werden. Ist eine Bedingung nicht erfüllt, entfällt der
Bestandteil:

| Bedingung | Wirkung |
|---|---|
| **Nur für Zugarten** | Bestandteil gilt nur für die angegebenen Zugarten (z. B. `freight`). Bei Trassen. |
| **Mindestmenge / Höchstmenge** | Bestandteil gilt nur, wenn die bestellte *Menge* im Bereich liegt (z. B. Mengenzuschlag unter 10 kWh). |
| **Zeitfenster** | Siehe Abschnitt 5. |

Für „Preis nur für bestimmte Einrichtungen/Kunden“ nutzen Sie nicht Bedingungen, sondern den **Geltungsbereich des Tarifs**
(Abschnitt 8).

---

## 8. Welcher Tarif gilt?

Ein Tarif kommt in Frage, wenn

1. er **aktiv** ist und zum **Gegenstand** passt (Trasse/Service),
2. jede **Einschränkung**, die er setzt, mit der Bestellung übereinstimmt (leere Einschränkung = gilt für alles):
   Art der Serviceeinrichtung, Elementtyp, Element, Strecke, Zugart, EVU,
3. der **Stichtag** (Beginn der Leistung bzw. Betriebstag der Trasse) im Zeitraum *Gültig ab/bis* liegt.

Gibt es mehrere Treffer, gewinnt der **spezifischste**:

| Merkmal | Gewicht |
|---|---|
| Kundenspezifisch (EVU gesetzt) | 5 000 |
| Element gesetzt | 1 000 |
| Elementtyp gesetzt | 100 |
| Art / Strecke / Zugart gesetzt | je 10 |

Danach entscheidet die **Priorität** (höher gewinnt), danach das spätere **Gültig ab**. Es gilt **genau
ein Tarif** pro Bestellung; Tarife werden nicht addiert. Wollen Sie einen allgemeinen Tarif mit einer
Ausnahme für ein Gleis, legen Sie beide an – der Gleis-Tarif muss dann alle gewünschten Bestandteile enthalten.

Findet sich kein Tarif, wird kein Preis berechnet; die Bestellung zeigt dann keine Positionen. Das ist
ein Hinweis, einen Tarif zu ergänzen.

---

## 9. Rabatte, Zuschläge und Gutscheine

Eine Rabatt-/Zuschlagsregel wirkt nach den Preisbestandteilen.

### Felder

| Feld | Bedeutung |
|---|---|
| **Art** | *Rabatt* (verringert) oder *Zuschlag* (erhöht). |
| **Typ / Wert** | *Prozent* oder *Festbetrag* (in €). |
| **Gutscheincode** | Leer = wird automatisch angewendet, sobald die Bedingungen erfüllt sind. Mit Code = nur, wenn der Besteller den Code eingibt (Groß-/Kleinschreibung egal). |
| **Wirkungsbereich** | *Gesamte Bestellung*, *Bestimmte Tarife* oder *Bestimmte Preisbestandteile* (IDs in der Liste angeben). Prozente beziehen sich auf die Summe der betroffenen Positionen. |
| **EVU** | Rabatt nur für ein EVU (z. B. Rahmenvertrag). |
| **Mindestauftragswert** | Nur wenn die Summe der Positionen mindestens so hoch ist. |
| **Mindestmenge / Mindestdauer** | Nur ab dieser Menge bzw. Dauer (in Minuten, 5 Tage = 7 200). |
| **Gültig ab / bis** | Zeitraum. |
| **Kombinierbar** | Siehe unten. |
| **Priorität** | Reihenfolge der Positionen. |

### Stapelregeln

- **Kombinierbare** Rabatte (Haken gesetzt) und **Zuschläge** wirken immer alle.
- Von den **nicht kombinierbaren** Rabatten wirkt nur der **höchste Betrag**. Beispiel: Rahmenvertrag 5 %
  und Frühbucher 7 %, beide nicht kombinierbar → es gilt der größere Rabatt.
- Prozentrabatte beziehen sich jeweils auf die Summe der Preisbestandteile (nicht auf bereits rabattierte
  Beträge); sie „potenzieren“ sich nicht.
- Ein **Festbetrag** wirkt höchstens bis zum Wert der betroffenen Positionen.
- Rabatte können die Summe nie unter **0 €** drücken.

### Beispiele

| Ziel | Einstellung |
|---|---|
| Rahmenvertrag 5 % für ein EVU | Rabatt, Prozent, 5, gesamte Bestellung, EVU = …, nicht kombinierbar |
| Gutschein „SOMMER“ −10 € | Rabatt, Festbetrag, 10, Code `SOMMER`, kombinierbar |
| Mengenrabatt ab 5 Tagen Abstellung | Rabatt, Prozent, 4, Mindestdauer 7 200 Minuten |
| Zuschlag 15 % auf Elektranten | Zuschlag, Prozent, 15, Wirkungsbereich *Bestimmte Tarife* mit der Tarif-ID |
| Frühbucher ab 50 € Auftragswert | Rabatt, Prozent, 5, Mindestauftragswert 50 |

---

## 10. Steuer und Rundung

- Jeder Tarif hat einen Steuersatz. Positionen werden **netto** ausgewiesen.
- Die Steuer wird **je Steuersatz** auf die Summe nach Rabatten gerechnet; Rabatte werden anteilig auf die
  Steuersätze verteilt (relevant bei Bestellungen mit gemischten Sätzen).
- Beträge werden auf **Cent kaufmännisch gerundet** (ab 0,5 Cent auf). Gerundet wird je Position und bei der
  Steuer je Steuersatz.
- Für Trassen, die aus der alten Preisliste übernommen wurden, ist der Steuersatz **0 %** (die alte Preisliste kannte keine Steuer).

---

## 11. Änderungs- und Stornogebühren

Unter **Entgelte → Änderungs- und Stornogebühren** legen Sie fest, was eine Änderung oder Stornierung kostet.

### Felder

| Feld | Bedeutung |
|---|---|
| **Anlass** | Stornierung, Änderung (allgemein), Änderung Zeitraum, Änderung Menge, Änderung Laufweg, Nichtinanspruchnahme. Eine Regel „Änderung (allgemein)“ gilt auch für die speziellen Änderungsanlässe. |
| **Vorlaufzeit ab / bis (Stunden)** | Zeit zwischen *Änderung* und *Beginn der Leistung*. Das Band gilt für „ab ≤ Vorlauf < bis“; leer = offen. |
| **Gebührenart** | Prozent des Auftragswerts, Prozent einer Position, Festbetrag, je Einheit oder keine Gebühr. |
| **Wert / Mindest- / Höchstgebühr** | Höhe der Gebühr. |
| **Kostenlose Änderungen** | Anzahl der Änderungen je Auftrag ohne Gebühr (bereits berechnete Gebühren werden gezählt). |
| **Erstattung** | Vollständig / Teilweise / Keine – Information für Rechnungswesen und Besteller. |
| **Gebührenfrei bei Verursacher** | Standard: *Infrastrukturbetreiber* und *Höhere Gewalt*. Bei diesen Ursachen fällt keine Gebühr an. |
| **Geltungsbereich** | Wie bei Tarifen: Art, Elementtyp, Element, Zugart, EVU, Gültigkeit, Priorität. |

### Typische Staffel (Stornierung)

| Vorlaufzeit | Gebühr |
|---|---|
| ab 168 h (7 Tage) | 0 % |
| 24 h bis unter 168 h | 30 % des Auftragswerts |
| unter 24 h | 100 % des Auftragswerts |

Bei einem Auftragswert von 51,11 € und 100 Stunden Vorlauf beträgt die Gebühr 15,33 € (30 %);
bei 10 Stunden 51,11 € (100 %); bei 200 Stunden 0 €.

### Wie die Gebühr entsteht

- **Vorschau:** Reservail zeigt dem Besteller die voraussichtliche Gebühr, bevor er storniert oder ändert; er bestätigt sie
  ausdrücklich. In Railsky zeigt der Dialog *Stornieren* die Gebühr in Abhängigkeit vom gewählten Verursacher.
- **Buchung:** Beim Stornieren wird die Gebühr als Position „Stornogebühr“ am Auftrag gebucht; die vorherigen
  Positionen bleiben als Verlauf erhalten.
- **Kulanz:** Über *Manuelle Position* (Abschnitt 12) kann eine Gebühr korrigiert oder erlassen werden.

---

## 12. Preise an Bestellungen

Jede Service-Bestellung speichert ihre Preise als **Positionen** (Snapshot). Dadurch bleibt ein
Angebot nachvollziehbar, auch wenn sich Tarife später ändern.

- **Automatische Berechnung:** beim Import aus Reservail, beim Anlegen und beim Ändern von Einrichtung, Zeitraum,
  Mengen, Gutschein oder EVU – solange die Bestellung nicht bestätigt ist.
- **Version:** Jede Neuberechnung erzeugt eine neue Version; ältere Versionen bleiben gespeichert.
- **Angebot:** Beim Senden eines Angebots gehen die aktuellen Positionen an Reservail.
- **Bestätigte Bestellungen** werden nicht mehr automatisch neu berechnet.
- **Manuelle Position** (Aktion in der Bestellung): Beschreibung, Betrag (auch negativ), **Begründung ist Pflicht**.
  Manuelle Positionen werden bei späteren Neuberechnungen übernommen.
- **Preis neu berechnen:** erzeugt eine neue Version aus den aktuellen Tarifen.

---

## 13. Entfernungstabellen und Entfernungspreise

### Entfernungstabelle

Entgelte → Entfernungstabellen. Eine Tabelle enthält Entfernungen (km) zwischen Betriebsstellen.

- **Aus Strecke berechnen:** Auf der Bearbeiten-Seite erzeugt diese Aktion alle Entfernungen zwischen den Betriebsstellen
  der gewählten Strecke aus den km-Positionen. Entfernungen sind symmetrisch und werden einmal gespeichert.
  Der Vorgang ist wiederholbar; vorhandene Zeilen werden aktualisiert.
- Zeilen lassen sich manuell ändern oder ergänzen (z. B. Tarifkilometer abweichend von der Streckenlänge).

### Entfernungspreise (Entfernungsstaffel)

Entgelte → Entfernungspreise. Je Staffel: von km, bis km (leer = unbegrenzt), *Preis je km* oder *Festpreis*,
Strecke, Zugart, Gültigkeit. Die Staffeln erscheinen im Preisblatt und können in Tarifen verwendet werden (siehe unten).

Beispiel: 0–15 km → 3,60 €/km, ab 15 km → 3,10 €/km.

> **Entfernungsstaffeln im Preis:** Am Preisbestandteil *Je km* (oder *Je Zugkilometer*) wählen Sie *Entfernungsstaffel verwenden*.
> Dann gelten alle gültigen Staffeln mit Preis je km derselben Strecke und Zugart der gewählten Staffel als Staffelpreise
> (z. B. 0–15 km zu 3,60 €, ab 15 km zu 3,10 €; je Band berechnet, 20 km = 15 × 3,60 € + 5 × 3,10 €). Eigene Staffelpreise am
> Bestandteil haben Vorrang. Staffeln mit Festpreis werden im Preisblatt gezeigt, aber nicht eingerechnet.

---

## 14. Preisblatt für die Netznutzungsbedingungen

Entgelte → **Preisblatt** erzeugt aus den eingestellten Preisen einen formatierten Text, der in die
Netznutzungsbedingungen kopiert werden kann.

### Aufbau des Preisblatts

1. Entgelte für Trassen
2. Entfernungstabelle
3. Entfernungspreise
4. Entgelte für Serviceeinrichtungen
5. Rabatte und Zuschläge
6. Entgelte für Änderung und Stornierung

Leere Abschnitte entfallen. Zahlen und Währung folgen der gewählten Sprache (Deutsch `1.234,50 €`,
Englisch `€1,234.50`).

### Entwurf und Versionen

- **Entwurf:** Zeigt die *aktuell eingestellten Preise* zum gewählten Stichtag („Gültig ab“). Der Entwurf ändert sich mit den Tarifen.
- **Veröffentlichen:** Aktion *Preisblatt veröffentlichen* erzeugt eine **unveränderliche Version** mit Titel und Gültig-ab-Datum.
  Eine veröffentlichte Version kann nicht mehr geändert werden. Für Korrekturen veröffentlichen Sie eine neue Version.
- **An Reservail senden:** überträgt eine veröffentlichte Version; Besteller können sie dort einsehen.

### Änderungsdarstellung zur Vorversion

Unter *Änderungen gegenüber* wählen Sie die Vergleichsversion (vorbelegt: die zuletzt veröffentlichte).
Der Vergleich arbeitet auf den strukturierten Daten, nicht auf dem Text:

| Fall | Darstellung |
|---|---|
| Neue Position | grün, unterstrichen (`<ins>`); im Markdown **fett** |
| Entfallene Position | rot, durchgestrichen (`<del>`); im Markdown ~~durchgestrichen~~ |
| Geänderter Wert | ~~alt~~ → **neu** in der Zelle |
| Unverändert | normal |

Zusätzlich steht oben eine Liste „Änderungen gegenüber Version …“ (je Position: neu, entfallen, geändert mit alt → neu).
Positionen werden über feste Schlüssel zugeordnet (Tarif + Preisbestandteil, Von/Nach bei Entfernungen,
Staffel, Regel) – eine Umbenennung wird deshalb als Änderung der Bezeichnung erkannt, nicht als „entfallen und neu“.

### Kopieren

- **Formatiert kopieren:** Zwischenablage mit HTML *und* Text – beim Einfügen in Word/LibreOffice bleiben Tabellen und
  Änderungsmarkierungen erhalten.
- **Quelltext kopieren:** das HTML bzw. Markdown als Text.
- Format *HTML* oder *Markdown/Text*, Sprache *Deutsch* oder *Englisch*.

---

## 15. Trassenpreise mit dem Preissystem

Bisher kennt Railsky pro Strecke und Zugart einen Preis je km (Einstellungen → Fahrplan-Trassenpreise).
Das Preissystem kann diese Preise ablösen und erweitern (Halte, Zugkilometer, Tonnage, Staffeln, Rabatte).

- Bei der Aktualisierung werden vorhandene km-Preise **automatisch als Tarife** (`KM-<Nr>`, Gegenstand *Trasse*, ein Bestandteil „Je km“)
  übernommen; die alte Tabelle bleibt unverändert bestehen. Der Steuersatz ist 0 %, damit sich die Preise nicht ändern.
- Die Berechnung über Tarife wird mit `RAILSKY_TARIFF_ENGINE_TRAIN_PATHS=true` in der `.env` aktiviert
  (Standard: aus). Ist sie aktiv, setzt *Bestätigen* einer Trasse den Gesamtpreis aus dem Tarif.
  Für Bestandsdaten ist das Ergebnis identisch mit dem alten km-Preis.
- Empfehlung: erst Tarife und Preisblatt prüfen, dann den Schalter aktivieren.
- **Verkehrstage:** Der Trassenpreis gilt je Fahrt und wird für **jeden Verkehrstag** der Trasse berechnet
  (3 Verkehrstage = dreifacher Preis; Mindest-/Höchstbeträge gelten je Fahrt). Das gilt mit dem Preissystem und für den
  alten km-Preis. Eine Trasse ohne eingetragene Verkehrstage wird einmal berechnet. Die Positionsmenge (km, Halte) ist
  bereits mit der Anzahl der Fahrten multipliziert.

---

## 16. Reservail

- **Stammdaten senden:** Einstellungen → Reservail → *Stammdaten nach Reservail synchronisieren* überträgt Betriebsstellen, **Serviceeinrichtungen**
  (inkl. Attribute und aktueller Belegung) sowie **alle Tarife, Rabatte und Änderungsregeln** (Reservail erhält exakt den
  Stand von Railsky; entfernte Regeln werden dort gelöscht).
- **Preisschätzung:** Das Bestellformular in Reservail zeigt eine unverbindliche Preisschätzung (mit denselben Regeln).
  Eingaben: Zeitraum, Menge, Gleislänge, Achsen, Wagen, Fahrzeuge, Gutscheincode.
- **Verbindlich:** Das Angebot kommt aus Railsky (Status *Angeboten*, mit Positionen). Der Besteller nimmt es an oder lehnt es ab.
- **Gebührenvorschau:** Beim Stornieren/Ändern zeigt Reservail die Gebühr, der Besteller bestätigt sie; die Bestätigung steht im Statusverlauf.
- **Preisblatt:** Veröffentlichte Versionen können nach Reservail übertragen werden.

Nach jeder Änderung an Tarifen, Rabatten oder Gebührenregeln einmal *Stammdaten nach Reservail synchronisieren* ausführen,
damit Reservail dieselben Regeln verwendet. Die Zeitabgleich-Aufgabe holt neue Bestellungen alle 5 Minuten
(`reservail:pull-service-orders`).

---

## 17. Rechte und häufige Fragen

### Rechte

Jede Seite hat die üblichen Rechte `view/create/update/delete` (z. B. `inf_tariff`, `inf_discount`, `inf_change_fee_rule`,
`inf_distance_table`, `inf_distance_price_band`, `inf_service_order`, `inf_integration_client`, `price_sheet`).
Sie werden unter Einstellungen → Rollen vergeben. Die Seiten erscheinen nur, wenn das Feature *Fahrplanmanagement*
aktiv ist.

### Häufige Fragen

**Ein Bestandteil erscheint nicht in der Preisaufstellung.**
Die gemessene Größe fehlt (z. B. keine Achsen angegeben), die Freimenge deckt alles ab, oder eine Bedingung
(Zugart, Mengenbereich) ist nicht erfüllt.

**Es wird gar kein Preis berechnet.**
Kein Tarif passt: Gegenstand, Art, Gültigkeit oder EVU prüfen. Der Stichtag ist der *Beginn* der Leistung.

**Zwei Tarife passen – welcher gilt?**
Der spezifischere (Abschnitt 8). Tarife werden nie addiert.

**Der Nachtzuschlag ist zu hoch/niedrig.**
Das Zeitfenster zählt nur Minuten innerhalb des Fensters. Bei Zeiteinheit *Stunde* wird anteilig gerechnet; mit Rundung
*Aufrunden* zählt jede angefangene Stunde voll.

**Kann ich einen Preis für einen einzelnen Kunden festlegen?**
Ja: Tarif mit *EVU (kundenspezifisch)*. Kundenspezifische Tarife haben Vorrang vor allgemeinen.

**Wie führe ich ein neues Preisjahr ein?**
Tarife duplizieren und anpassen (*Gültig ab* = 01.01.), alten Tarif mit *Gültig bis* = 31.12. beenden, im
Preisblatt mit der Vorversion vergleichen, veröffentlichen, *Stammdaten nach Reservail synchronisieren*.

**Kann ein veröffentlichtes Preisblatt korrigiert werden?**
Nein, nur eine neue Version veröffentlichen. Die alte bleibt als Nachweis erhalten.

**Warum weicht die Schätzung in Reservail vom Angebot ab?**
Die Schätzung nutzt den Stand der letzten Übertragung. Nach Preisänderungen *Stammdaten nach Reservail synchronisieren* ausführen. Das Angebot aus
Railsky ist verbindlich; manuelle Positionen sind in der Schätzung nicht enthalten.
