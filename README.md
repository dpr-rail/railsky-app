# Railsky

[![License: AGPL v3](https://img.shields.io/badge/License-AGPL%20v3-blue.svg)](LICENSE)
![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20)
![Filament 4](https://img.shields.io/badge/Filament-4-F59E0B)
![PHP 8.4 (Docker-Image)](https://img.shields.io/badge/PHP-8.4-777BB4)

Railsky ist eine selbst gehostete Verwaltungssoftware für Eisenbahninfrastruktur- und
Eisenbahnverkehrsunternehmen (EIU/EVU): Personalmanagement, Streckenverwaltung,
Ausbildungs- und Prüfungsorganisation, Zugleitbetrieb (ZLB) und Bahnübergangsverwaltung
(BÜV Ne) in einer Anwendung.

<!-- Screenshot folgt, sobald die im Zuge dieser Doku-Arbeit gebauten Seiten
     (z.B. Dashboard, About-Seite) real gerendert und abfotografiert wurden. -->

## Was ist Railsky?

Railsky ist **self-hosted** und **single-tenant** — eine Installation entspricht genau
einer Organisation. Es gibt zwei unabhängig aktivierbare Module (Personalmanagement,
Infrastrukturmanagement), innerhalb derer Zusatzfeatures granular freigeschaltet werden
können. Es gibt keine Preise, kein Abo, keine Mandantentrennung — der Admin schaltet
per Toggle frei, was gebraucht wird.

## Module

- **Personalmanagement** — Mitarbeiterverwaltung, Qualifikationen, medizinische/psychologische
  Untersuchungen, Überwachungszyklen, Sperrungen, Triebfahrzeugführer-Funktionen.
  Zusatzfeatures: Ausbildungsmanagement (Einarbeitungspläne, Strecken-/Ortskenntnis),
  Prüfungsorganisation.
- **Infrastrukturmanagement** — Streckennetz, Elemente, Inspektionsmanagement, Trassen-/
  Fahrplanverwaltung, Gleisgeometrie (RailML-Import). Zusatzfeatures: Zugleitbetrieb (ZLB),
  Bahnübergangsverwaltung (BÜV Ne).
- **API-Zugriff** — globales Feature, REST-API mit Swagger-Dokumentation für beide Bereiche.

Weitere optionale Features (siehe [`docs/CHANGELOG.md`](docs/CHANGELOG.md)):

- **Serviceeinrichtungen und Preissystem** — Abstellgleise, Stromsäulen, Wasserstellen usw. mit
  Bestellungen aus Reservail, flexible Tarife und versionierte Preisliste
  ([`service-facilities.md`](docs/modules/service-facilities.md), [`pricing.md`](docs/modules/pricing.md)).
- **Berichte (Report-Builder)** — Drag-and-drop-Designer mit Diagrammen und Export
  ([`report-builder.md`](docs/modules/report-builder.md)).
- **Single Sign-On (OIDC)** — Anmeldung über einen OpenID-Connect-Anbieter
  ([`docs/administration/sso.md`](docs/administration/sso.md)).
- **Zwei-Faktor-Anmeldung** — Authenticator-App (mit Wiederherstellungscodes) oder E-Mail-Code,
  beim Web-Login erzwungen.

Details zu jedem Modul: [`docs/modules/`](docs/modules/).

## Quickstart (Docker Compose)

```bash
cp .env.docker.example .env
# .env bearbeiten: POSTGRES_PASSWORD, SITE_ADDRESS/APP_URL setzen
docker compose pull
docker compose up -d
```

Das Image liegt in der GitHub Container Registry: `ghcr.io/dpr-rail/railsky-app`.
Mit `RAILSKY_TAG` in der `.env` wählst du die Version: `latest` (neuestes Release),
eine feste Version wie `0.3.0` oder `0.3`, oder `edge` (aktueller Entwicklungsstand).
Das Image läuft auf PHP 8.4. Aktuelle Releases und Änderungen:
[Releases](https://github.com/dpr-rail/railsky-app/releases) und [`docs/CHANGELOG.md`](docs/CHANGELOG.md).

Details, inkl. manueller Installation ohne Docker: [`docs/installation.md`](docs/installation.md).

## Voraussetzungen

- PHP 8.2+ (das Docker-Image enthält PHP 8.4)
- PostgreSQL
- Redis (Session-Management, Caching)
- Node.js/npm (Asset-Build)

## Dokumentation

Vollständige Doku: [`docs/README.md`](docs/README.md) (Installation, Administration,
Modul-Details, Sicherheit).

## Sicherheit

Meldungen zu Sicherheitslücken bitte gemäß [`SECURITY.md`](SECURITY.md) melden.

## Lizenz

Railsky steht unter der **[GNU Affero General Public License v3.0](LICENSE)**. Diese
Network-Copyleft-Lizenz stellt sicher, dass auch Änderungen an Railsky, die als
Netzwerkdienst angeboten werden, wieder quelloffen zur Verfügung gestellt werden müssen —
das schützt das Projekt vor proprietären SaaS-Forks durch Dritte.

## Third-Party Components

Eine Übersicht der verwendeten Drittkomponenten und deren Lizenzen findet sich unter
[`docs/legal/THIRD_PARTY_COMPONENTS.md`](docs/legal/THIRD_PARTY_COMPONENTS.md). Für eine
tagesaktuelle Liste aller Composer-Abhängigkeiten samt Lizenz:

```bash
composer licenses
```

## Contributing

Siehe [`docs/CONTRIBUTING.md`](docs/CONTRIBUTING.md).
