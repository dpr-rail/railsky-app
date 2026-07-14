# Railsky

[![License: AGPL v3](https://img.shields.io/badge/License-AGPL%20v3-blue.svg)](LICENSE)
![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20)
![Filament 4](https://img.shields.io/badge/Filament-4-F59E0B)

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

Details zu jedem Modul: [`docs/modules/`](docs/modules/).

## Quickstart

```bash
cd src
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate
```

Für Datenbank- und weitere Konfiguration siehe [`docs/installation.md`](docs/installation.md).

> Docker-Unterstützung (Dockerfile/docker-compose.yml) ist derzeit noch nicht Teil des
> Repos — geplantes Folgethema, siehe [`docs/administration/updating.md`](docs/administration/updating.md).

## Voraussetzungen

- PHP 8.2+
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
cd src && composer licenses
```

## Contributing

Siehe [`docs/CONTRIBUTING.md`](docs/CONTRIBUTING.md).
