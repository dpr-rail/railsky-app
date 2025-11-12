# Subdomain Setup für lokale Entwicklung

## Übersicht

Das RailSky Multi-Tenancy-System verwendet Subdomain-basierte Tenant-Identifikation:

- **SuperAdmin Panel**: `http://127.0.0.1:8000/super-admin`
- **Tenant Admin Panel**: `http://{slug}.localhost:8000/admin`

Beispiel: Tenant "EVU Lisi" mit Slug "evu-lisi" → `http://evu-lisi.localhost:8000/admin`

## Lokale Konfiguration

### Option 1: Wildcard DNS mit dnsmasq (Empfohlen für Linux)

Installiere und konfiguriere dnsmasq für automatische `*.localhost` Auflösung:

```bash
# Installation
sudo apt-get install dnsmasq

# Konfiguration
sudo nano /etc/dnsmasq.conf

# Füge hinzu:
address=/.localhost/127.0.0.1

# DNS-Resolver aktualisieren
sudo nano /etc/resolv.conf

# Füge an erster Stelle hinzu:
nameserver 127.0.0.1

# dnsmasq neu starten
sudo systemctl restart dnsmasq
```

### Option 2: Manuelle /etc/hosts Einträge

Für jeden Tenant muss ein Eintrag in `/etc/hosts` hinzugefügt werden:

```bash
sudo nano /etc/hosts
```

Füge Einträge hinzu:
```
127.0.0.1   evu-lisi.localhost
127.0.0.1   evu-lummerland.localhost
127.0.0.1   test-tenant.localhost
```

**Nachteil**: Muss für jeden neuen Tenant manuell aktualisiert werden.

### Option 3: Browser-Erweiterung (Entwicklung nur)

Für Chrome/Firefox gibt es Erweiterungen wie "HostAdmin" oder "LiveHosts", die lokale Host-Einträge nur für den Browser setzen.

## Testen der Konfiguration

Nach dem Setup:

```bash
# Ping testen
ping evu-lisi.localhost

# Sollte antworten mit: 127.0.0.1
```

## Laravel Server starten

```bash
cd /home/daniel/railsky-app/src
php artisan serve --host=0.0.0.0 --port=8000
```

Der Server muss auf `0.0.0.0` lauschen, damit Subdomains funktionieren.

## Workflow: Neuen Tenant erstellen

1. **SuperAdmin Login**: `http://127.0.0.1:8000/super-admin/login`

2. **Tenant erstellen**:
   - Name: "EVU Lisi"
   - Slug: "evu-lisi" (auto-generiert)
   - Contact Info
   - Admin Info: Vorname, Nachname, Email

3. **System erstellt automatisch**:
   - Tenant-Datenbank: `railsky_evulisi`
   - Domain-Eintrag: `evu-lisi.localhost`
   - Admin-User in Tenant-DB
   - Welcome-Email mit Passwort

4. **Tenant Admin Login**: `http://evu-lisi.localhost:8000/admin`
   - Email und Passwort aus Welcome-Email

## Troubleshooting

### "This site can't be reached"

- Prüfe `/etc/hosts` Eintrag
- Prüfe ob Laravel-Server läuft
- Prüfe Browser-Cache leeren

### "Tenant could not be identified"

- Prüfe Domain-Eintrag in Datenbank:
  ```bash
  php artisan tinker
  \Stancl\Tenancy\Database\Models\Domain::all();
  ```

### Tenant-DB nicht gefunden

- Prüfe ob Datenbank existiert:
  ```bash
  PGPASSWORD='Iwnwds2025#' psql -h 127.0.0.1 -U postgres -d postgres -c "\l"
  ```

### Email wird nicht gesendet

- Prüfe `.env` Konfiguration:
  ```
  MAIL_MAILER=log  # Für Entwicklung
  ```
- Emails landen in `storage/logs/laravel.log`

## Produktions-Setup

Für Produktion:

1. **DNS-Records** bei Domain-Provider:
   ```
   *.railsky.app   A   <Server-IP>
   ```

2. **Wildcard SSL-Zertifikat**:
   ```bash
   certbot certonly --dns-cloudflare -d '*.railsky.app' -d railsky.app
   ```

3. **Nginx/Apache Wildcard-Konfiguration**

4. **Laravel Queue Worker** für Email-Versand:
   ```bash
   php artisan queue:work
   ```
