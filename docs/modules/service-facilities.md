# Serviceeinrichtungen

> Auf Deutsch, passend zur Oberfläche. Modul: `infrastructure_module`, Feature: `inf_timetable_management`.
> Das Preissystem steht in [Preissystem (Entgelte)](pricing.md).

Serviceeinrichtungen sind Abstellgleise, Elektranten, Wasserstände, Entsorgungs-, Betankungs- und Reinigungsanlagen.
EVU bestellen sie in **Reservail** wie Trassen; Railsky pflegt die Stammdaten und bearbeitet die Bestellungen.

## 1. Stammdaten: Serviceeinrichtungen kennzeichnen

Es gibt keine eigene Tabelle. Serviceeinrichtungen sind normale **Elemente** mit der Eigenschaft *Serviceeinrichtung*:

- **Elementtyp** (Infrastrukturmanagement → Elementtypen): Schalter *Serviceeinrichtung* und *Art* – gilt als Standard für alle
  Elemente dieses Typs. Mitgeliefert wird die Gruppe **Serviceeinrichtungen** mit *Abstellgleis*, *Elektrant*, *Wasserstand*,
  *Entsorgungsanlage*, *Tankstelle* und *Reinigungsplatz*. Jeder andere Typ (z. B. *Gleis*) kann ebenfalls gekennzeichnet werden.
- **Element**: Auswahl *Serviceeinrichtung* (Ja/Nein/leer = Wert des Typs) und *Art* überschreiben den Typ für ein einzelnes Element.

**Arten:** Abstellung, Stromversorgung, Wasserversorgung, Entsorgung, Betankung, Reinigung, Sonstiges.

**Attribute** (am Element, je Typ):

| Typ | Attribute |
|---|---|
| Abstellgleis | Nutzbare Länge (m), Elektrifiziert, **Kapazität (Fahrzeuge)** |
| Elektrant | Spannung (V), Anzahl Anschlüsse |
| Wasserstand | Anzahl Zapfstellen |

Die **Kapazität** (Standard: 1) bestimmt die Konfliktprüfung (Abschnitt 3). Die **nutzbare Länge** dient der Umrechnung von
Belegungsmeldungen (Abschnitt 5); fehlt sie, wird die Länge aus *km von/bis* des Elements berechnet.

Eine Einrichtung wird in Reservail der **Betriebsstelle** zugeordnet: dem nächsten übergeordneten Element vom Typ
*Betriebsstelle*, sonst der Betriebsstelle auf der Strecke mit dem geringsten km-Abstand.

## 2. Synchronisation mit Reservail

*Einstellungen → Reservail → Stammdaten nach Reservail synchronisieren* überträgt Strecken, Betriebsstellen, EVU, **Serviceeinrichtungen**
(Name, Art, Attribute, Belegung) und alle Preisregeln. Danach sind die Einrichtungen in Reservail unter
*Services → Service bestellen* wählbar. Die Aktualisierung der Belegung wird bei neuen Meldungen automatisch weitergegeben
(höchstens einmal pro Minute und Einrichtung).

Eingehende Bestellungen holt Railsky alle fünf Minuten (`reservail:pull-service-orders`) oder per Webhook
(`service_order.placed|modified|cancelled`). Manuell: *Service-Bestellungen → Aus Reservail abholen*.

## 3. Bestellung und Bearbeitung

**Besteller (Reservail):** Einrichtung, Zeitraum, Menge, Gleislänge, Achsen, Wagen, Fahrzeuge, Fahrzeug/Zugnummer,
Gutscheincode, Bemerkung; optional einer **eigenen Trassenbestellung** zuordenbar. Eigenständig bestellbar. Die Preisschätzung
erscheint live; Stornierung und Änderung zeigen vorab die Gebühr.

**Bearbeitung (Railsky):** Infrastrukturmanagement → *Service-Bestellungen*.

| Aktion | Wirkung |
|---|---|
| *Angebot senden* | Status *Angeboten*; Positionen gehen an Reservail |
| *Bestätigen* | Prüft Konflikte, berechnet neu, Status *Bestätigt* |
| *Ablehnen* | Status *Abgelehnt* |
| *Stornieren* | Verursacher wählen (Besteller / Infrastrukturbetreiber / Höhere Gewalt); Gebühr wird gebucht |
| *Preis neu berechnen*, *Manuelle Position* | siehe [Preissystem](pricing.md#12-preise-an-bestellungen) |

**Status-Zuordnung**

| Railsky | Reservail |
|---|---|
| In Bearbeitung | In Bearbeitung (der Besteller kann nicht mehr eigenmächtig ändern, solange nichts angeboten ist) |
| Angeboten | Angebot liegt vor |
| Bestätigt | Angenommen |
| Abgelehnt | Abgelehnt (Planer) |
| Storniert | Storniert (Planer) |

Lehnt der Besteller ein Angebot ab oder ändert die Bestellung, wird sie in Railsky wieder geöffnet und neu berechnet.

**Konfliktprüfung:** Beim Import, Anlegen, Ändern und Bestätigen werden überschneidende *angebotene* und *bestätigte* Bestellungen
derselben Einrichtung gezählt (Fahrzeuge je Bestellung, mindestens 1). Übersteigt die Summe die **Kapazität**, wird die
Bestellung als *Konflikt* markiert (Hinweis im Formular und Liste). Bestätigen ist dann gesperrt. Zusätzlich weist das System darauf hin,
wenn die Einrichtung laut Belegungsmeldung gerade **belegt** ist und die Bestellung in den nächsten zwei Stunden beginnt.

## 4. Externe Systeme einrichten (Gleissensoren u. a.)

Unter *Entgelte → Externe Systeme (Belegung)* legen Sie je System einen **Token** an (Name, Berechtigungen
*Belegung melden* / *Belegung lesen*). Der Token wird **nur einmal** angezeigt; gespeichert wird nur sein Hash.
Einrichtungen, die ein System anspricht, bekommen am Element die **externe Referenz** (Feld *external_ref*).

## 5. Schnittstelle: Belegung melden

`POST /api/v1/service-facilities/occupancy` — Header `Authorization: Bearer <Token>`, JSON, höchstens **500 Meldungen** je Aufruf,
Rate-Limit 600 Anfragen/Minute.

| Feld | Bedeutung |
|---|---|
| `element_id` **oder** `external_ref` **oder** `code` (+ optional `line_id`) | Welche Einrichtung/welches Gleis? Muss eindeutig sein. |
| `state` | `free` (frei), `partial` (teilbelegt), `occupied` (belegt) |
| `occupied_length_m` | Belegte Länge in Metern |
| `occupied_percent` | Belegung in Prozent (0–100) |
| `measured_at` | Zeitpunkt der Messung (ISO 8601, nicht in der Zukunft). Fehlt er: jetzt. |
| `source` | Name des meldenden Systems (Standard: Name des Tokens) |

Regeln: `free` setzt Länge und Prozent auf 0; `occupied` ohne Wert = 100 %; bei `partial` ist Länge **oder** Prozent Pflicht.
Länge und Prozent werden über die nutzbare Länge ineinander umgerechnet; eine Länge über der nutzbaren Länge wird abgelehnt.
**Ältere Meldungen überschreiben keine neueren** (sie landen nur in der Historie).

```bash
curl -X POST https://railsky.example/api/v1/service-facilities/occupancy \
  -H "Authorization: Bearer rsk_…" -H "Content-Type: application/json" \
  -d '{"reports":[
        {"external_ref":"sensor-gleis-3","state":"partial","occupied_percent":40,"measured_at":"2026-12-01T10:15:00Z"},
        {"external_ref":"sensor-gleis-4","state":"free"}
      ]}'
```

Antwort: `{"accepted":2,"failed":0,"results":[{"index":0,"status":"accepted",…}]}`. Fehler je Meldung stehen in `results`
(`status: error`, `errors`); sind **alle** Meldungen fehlerhaft, ist der HTTP-Status 422.

`GET /api/v1/service-facilities/occupancy` (Token mit *Belegung lesen*) liefert den aktuellen Stand aller Serviceeinrichtungen
(`?element_id=` oder `?external_ref=` zum Filtern).

Die Historie bleibt 90 Tage (`php artisan occupancy:prune --days=90`, täglich geplant), der aktuelle Stand am Element bleibt.
Die Belegung wird in Reservail als **Hinweis** angezeigt (keine Zusage) und fließt in die Konfliktprüfung ein.
