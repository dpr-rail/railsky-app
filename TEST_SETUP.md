# 🧪 Test-Datenbank Setup für RailSky App

## Problem gelöst

Die Tests verwenden jetzt eine **separate PostgreSQL-Datenbank** (`railsky_test`), sodass die Produktions-Datenbank (`railsky`) mit allen Demo-Daten unberührt bleibt.

## Schnellstart

### 1. Test-Datenbank einrichten

```bash
cd /home/daniel/railsky-app/src
sudo ./setup-test-db.sh
```

Das Script:
- ✅ Erstellt die `railsky_test` Datenbank
- ✅ Führt alle Migrationen aus
- ✅ Bereitet die Test-Umgebung vor

### 2. Tests ausführen

```bash
composer test:unit         # Alle Unit-Tests
composer test:feature      # Feature-Tests
composer test              # Alle Tests
composer test:coverage     # Mit Coverage-Report
```

### 3. Produktions-Datenbank wiederherstellen (falls nötig)

```bash
./restore-production-db.sh
```

## Konfiguration

Die Test-Konfiguration ist in `phpunit.xml`:

```xml
<env name="DB_DATABASE" value="railsky_test"/>
```

Die Produktions-DB `railsky` wird nie von Tests berührt!

## Automatische Tests via Git Hooks

### Pre-Commit Hook
Läuft automatisch bei `git commit` und führt Unit + Feature Tests aus.

### Pre-Push Hook
Läuft automatisch bei `git push` und führt die komplette Test-Suite mit Coverage-Check aus.

## Datenbank-Strategie für Tests

Jeder Test läuft in einer Transaktion die automatisch zurückgerollt wird (`RefreshDatabase` Trait). Das bedeutet:

1. ✅ Jeder Test startet mit einer sauberen Datenbank
2. ✅ Keine Test-Daten bleiben zurück
3. ✅ Tests können parallel laufen ohne sich zu beeinflussen
4. ✅ Schnelle Ausführung

## Tenant-Datenbanken für Multi-Tenancy

Wenn Sie in Zukunft echte Tenant-Datenbanken erstellen möchten (nicht nur für Tests), können Sie dem `railsky` User CREATEDB-Rechte geben:

```bash
sudo -u postgres psql -c "ALTER USER railsky CREATEDB;"
```

Dann kann die App auch in der Produktion neue Tenant-Datenbanken erstellen.

## Troubleshooting

### Problem: "Permission denied to create database"

**Lösung:** Die Scripts mit `sudo` ausführen:
```bash
sudo ./setup-test-db.sh
```

### Problem: "Migrations failed"

**Lösung:** Prüfen Sie die Datenbank-Verbindung:
```bash
PGPASSWORD=railsky psql -h localhost -U railsky -d railsky_test -c "\dt"
```

### Problem: Tests löschen Produktions-Daten

**Lösung:** Prüfen Sie `phpunit.xml` - muss `railsky_test` sein:
```xml
<env name="DB_DATABASE" value="railsky_test"/>
```

### Problem: Demo-Daten wurden gelöscht

**Lösung:** Produktions-DB wiederherstellen:
```bash
./restore-production-db.sh
```

## Status

✅ **32 Unit-Tests** - Alle bestehen (100%)
✅ **Separate Test-DB** - Produktions-Daten sicher
✅ **Git Hooks** - Automatische Tests
✅ **Coverage** - Mindestens 70% erforderlich

## Nächste Schritte

1. ☑️ Feature-Tests schreiben (`tests/Feature/`)
2. ☑️ Integration-Tests schreiben (`tests/Integration/`)
3. ☑️ CI/CD Pipeline einrichten (GitHub Actions)
4. ☑️ Coverage auf 80%+ erhöhen
