# Bedrohungsmodellierung (Threat Model)
## BSI-TR-03185 Compliance Dokument

**Produkt:** Railsky - Railway Infrastructure & Personnel Management System
**Version:** 1.1
**Datum:** 2026-07-14
**Status:** Aktuell
**Verantwortlich:** Security Team

---

## 1. Systemübersicht

### 1.1 Beschreibung
Railsky ist eine selbst gehostete, single-tenant Open-Source-Anwendung zur Verwaltung von
Eisenbahninfrastruktur und Personal — eine Installation entspricht genau einer Organisation.
Die Anwendung basiert auf Laravel 12 mit Filament 4 Admin-Panel.

### 1.2 Architektur-Komponenten
- **Frontend:** Filament 4 (Livewire, Alpine.js)
- **Backend:** Laravel 12 (PHP 8.3)
- **Datenbank:** PostgreSQL 16
- **Cache/Sessions:** Redis
- **File Storage:** Local/Cloud (konfigurierbar)

### 1.3 Deployment-Umgebung
- **Self-Hosted:** Jeder Betreiber installiert und aktualisiert seine eigene Instanz aus dem
  Git-Repository — es gibt keine zentral von Railsky betriebene Cloud-Instanz
- **Zugriff:** HTTPS (vom Admin konfigurierte Domain, `APP_URL`)

---

## 2. Datenflüsse und Vertrauensgrenzen

### 2.1 Externe Schnittstellen (Trust Boundaries)

#### TB-01: Benutzer-Login
**Beschreibung:** Authentifizierung von Admins und Usern der Installation
**Datenfluss:** Browser → HTTPS → Laravel Auth → Database
**Vertrauensgrenze:** Internet → Application
**Schutzmaßnahmen:**
- Laravel Sanctum für API-Auth
- Session-basierte Auth für Web
- 2FA (TOTP/Email-basiert)
- Password Hashing (bcrypt)
- Rate Limiting (Laravel Throttle)

#### TB-02: API-Zugriff
**Beschreibung:** REST API für Drittsysteme (u.a. die Flutter Mobile App)
**Datenfluss:** External System → HTTPS → API Middleware → Controllers → Database
**Vertrauensgrenze:** Internet → API
**Schutzmaßnahmen:**
- API Key Authentication (ApiKeyAuthMiddleware)
- Rate Limiting: 1000 req/hour (ApiRateLimitMiddleware)
- Request Logging (ApiRequestLoggerMiddleware)
- Input Validation (Laravel FormRequests)

#### TB-03: E-Mail Versand
**Beschreibung:** Transaktionale E-Mails (Notifications, Invoices)
**Datenfluss:** Application → Mail Server → Recipients
**Vertrauensgrenze:** Application → External SMTP
**Schutzmaßnahmen:**
- TLS/STARTTLS für SMTP
- Queue-basierter Versand
- No sensitive data in email body (nur Links)

#### TB-04: File Upload
**Beschreibung:** Dokumente, Zertifikate, Unterschriften
**Datenfluss:** Browser → HTTPS → Laravel Storage → Filesystem/Cloud
**Vertrauensgrenze:** User Input → Storage
**Schutzmaßnahmen:**
- File type validation
- File size limits
- Virus scanning (geplant)
- Private storage (nicht direkt zugänglich)

### 2.2 Interne Komponenten

#### IC-01: Modul-/Feature-Zugriffskontrolle
**Beschreibung:** Der Admin schaltet Personal- und Infrastrukturmodul sowie deren
Zusatzfeatures einzeln frei; deaktivierte Module/Features dürfen weder über die Navigation
noch über Direktzugriff auf die Route erreichbar sein.
**Implementierung:**
- `installed_modules`-Registry-Tabelle mit `is_enabled`-Flag je Modul/Feature
- `ModuleAccessService` (gecachte Prüfung) + `HasModuleAccess`-Trait auf allen gegateten
  Filament Resources/Pages
- Serverseitige Durchsetzung sowohl für Navigation als auch für Direktzugriff, nicht nur
  UI-Ausblendung

#### IC-02: Role-Based Access Control (RBAC)
**Beschreibung:** Rollenbasierte CRUD-Berechtigungen, grobkörnig je Modul/Feature (nicht je
einzelner Tabelle)
**Implementierung:**
- Spatie Laravel-Permission Package (Rollen, Berechtigungen)
- `view_/create_/update_/delete_{modul_oder_feature_code}`-Berechtigungen, durchgesetzt über
  `canViewAny()/canCreate()/canEdit()/canDelete()`-Overrides im `HasModuleAccess`-Trait
- Admin kann Rollen mit beliebiger Kombination dieser Berechtigungen anlegen
- Funktionstrennung (4-Augen-Prinzip wo erforderlich)

#### IC-03: Audit Logging
**Beschreibung:** Unveränderliche Protokollierung aller CRUD-Operationen
**Implementierung:**
- User, IP, Timestamp, Old/New Values
- 90 Tage Aufbewahrung (konfigurierbar)
- Export-Funktion (CSV/PDF)
- Separate audit.log Datei

---

## 3. Bedrohungsidentifikation (STRIDE-Analyse)

### 3.1 Spoofing (Identitätsfälschung)

#### THREAT-S01: Session Hijacking
**Schweregrad:** HOCH (CVSS: 7.5)
**Beschreibung:** Angreifer stiehlt Session-Cookie
**Betroffene Assets:** User Sessions, Authentication
**Mitigations:**
- [x] HttpOnly Cookies
- [x] Secure Flag (HTTPS only)
- [x] SameSite Cookie Attribute
- [x] Session Timeout (120 min)
- [ ] IP-basierte Session-Validierung (geplant)

#### THREAT-S02: API Key Leakage
**Schweregrad:** HOCH (CVSS: 8.0)
**Beschreibung:** API Keys werden versehentlich committed oder geleakt
**Betroffene Assets:** API Access, Tenant Data
**Mitigations:**
- [x] API Keys in separate Tabelle (api_keys)
- [x] Hashed Storage (nicht im Klartext)
- [x] Rotation-Mechanismus
- [x] .gitignore für .env Files
- [ ] Automatische Secret Scanning (GitHub Actions) - geplant

### 3.2 Tampering (Datenmanipulation)

#### THREAT-T01: SQL Injection
**Schweregrad:** KRITISCH (CVSS: 9.0)
**Beschreibung:** Manipulation von DB-Queries via User Input
**Betroffene Assets:** Gesamte Datenbank
**Mitigations:**
- [x] Laravel Eloquent ORM (Prepared Statements)
- [x] Query Builder statt Raw SQL
- [x] Input Validation (FormRequests)
- [x] Filament Form Validation
- [x] PostgreSQL User mit minimalen Rechten

#### THREAT-T02: Mass Assignment
**Schweregrad:** MITTEL (CVSS: 6.0)
**Beschreibung:** Unbefugte Änderung von Model-Attributen
**Betroffene Assets:** Model Integrity
**Mitigations:**
- [x] $fillable / $guarded in allen Models
- [x] Filament Form-basierte Inputs (keine direkten Model-Updates)
- [x] Authorization Policies

#### THREAT-T03: CSRF (Cross-Site Request Forgery)
**Schweregrad:** MITTEL (CVSS: 6.5)
**Beschreibung:** Ungewollte Aktionen im Namen des Users
**Betroffene Assets:** User Actions
**Mitigations:**
- [x] Laravel CSRF Middleware (Standard)
- [x] CSRF Tokens in allen Forms
- [x] Livewire CSRF Protection

### 3.3 Repudiation (Abstreitbarkeit)

#### THREAT-R01: Fehlende Nachvollziehbarkeit
**Schweregrad:** MITTEL (CVSS: 5.0)
**Beschreibung:** Aktionen können nicht zugeordnet werden
**Betroffene Assets:** Audit Trail
**Mitigations:**
- [x] Audit Logging für alle CRUD-Operationen
- [x] User-ID + IP-Adresse + Timestamp
- [x] Unveränderliche Logs (append-only)
- [x] 90 Tage Aufbewahrung

### 3.4 Information Disclosure (Informationslecks)

#### THREAT-I01: Unauthorized Access to Personnel/Employee Data
**Schweregrad:** KRITISCH (CVSS: 9.0)
**Beschreibung:** Zugriff auf personenbezogene Mitarbeiterdaten (DSGVO-relevant) ohne
passende Rolle/Berechtigung oder trotz deaktiviertem Personal-Modul
**Betroffene Assets:** Mitarbeiterdaten, medizinische/psychologische Untersuchungen
**Mitigations:**
- [x] Modul-/Feature-Zugriffskontrolle (siehe IC-01)
- [x] RBAC-Berechtigungen je Modul/Feature (siehe IC-02)
- [x] `HasEmployeeAccessControl`-Trait für hierarchiebasierten Zugriff auf einzelne
  Mitarbeiter-Datensätze (z.B. nur eigene direkte/indirekte Unterstellte)
- [x] Code Reviews
- [ ] Penetrationstests - geplant

#### THREAT-I02: Sensitive Data in Logs
**Schweregrad:** MITTEL (CVSS: 6.0)
**Beschreibung:** Passwörter, API Keys in Logs
**Betroffene Assets:** Credentials
**Mitigations:**
- [x] Laravel Log Redaction (Passwords)
- [x] Keine API Keys in Logs
- [x] Separate audit.log für sensible Daten
- [x] Log-Rotation

#### THREAT-I03: Debug Mode in Production
**Schweregrad:** HOCH (CVSS: 7.0)
**Beschreibung:** Stack Traces offenbaren Systemdetails
**Betroffene Assets:** System Architecture
**Mitigations:**
- [x] APP_DEBUG=false in Production
- [x] Custom Error Pages (Filament)
- [x] Error Logging statt Display

### 3.5 Denial of Service (Verfügbarkeit)

#### THREAT-D01: API Rate Limit Abuse
**Schweregrad:** MITTEL (CVSS: 5.5)
**Beschreibung:** Überlastung durch exzessive Requests
**Betroffene Assets:** API Availability
**Mitigations:**
- [x] Rate Limiting: 1000 req/hour per tenant
- [x] Laravel Throttle Middleware
- [x] Queue-basierte Background Jobs
- [ ] DDoS Protection (Cloudflare) - bei SaaS Deployment

#### THREAT-D02: Database Resource Exhaustion
**Schweregrad:** MITTEL (CVSS: 5.0)
**Beschreibung:** Langsame Queries blockieren DB
**Betroffene Assets:** Database Performance
**Mitigations:**
- [x] Database Indexing
- [x] Query Optimization
- [x] Pagination (Filament Tables)
- [x] Connection Pooling
- [ ] Query Monitoring - geplant

### 3.6 Elevation of Privilege (Rechteausweitung)

#### THREAT-E01: Privilege Escalation via Role Manipulation
**Schweregrad:** HOCH (CVSS: 8.0)
**Beschreibung:** User weist sich selbst Admin-Rechte zu
**Betroffene Assets:** Authorization System
**Mitigations:**
- [x] Nur User mit `tenant_admin`-Rolle können auf das Rollen-/Rechte-Resource zugreifen
  (`canAccessPanel()`/`user_type`-Check)
- [x] Authorization Checks in Controllers
- [x] Audit Logging für Permission-Änderungen

#### THREAT-E02: Module/Feature Access Bypass
**Schweregrad:** HOCH (CVSS: 7.5)
**Beschreibung:** Zugriff auf deaktivierte Module/Features (z.B. direkter Aufruf der Route,
obwohl der Admin das Modul auf der Modul-Einstellungsseite abgeschaltet hat)
**Betroffene Assets:** Feature Access Control
**Mitigations:**
- [x] `HasModuleAccess` Trait (ersetzt das frühere `HasSubscriptionAccess`)
- [x] Prüfung sowohl bei Navigation als auch bei Direktzugriff (`canAccess()`)
- [x] Cache-basierte Zugriffsprüfung (`ModuleAccessService`, 5 Min TTL), Cache-Invalidierung
  beim Speichern der Modul-Einstellungsseite

---

## 4. Abhängigkeiten von Drittkomponenten

### 4.1 Externe Komponenten mit Sicherheitsauswirkungen

| Komponente | Version | Verwendung | Sicherheitsrisiko | Mitigation |
|------------|---------|------------|-------------------|------------|
| Laravel | 12.x | Framework | High | Regelmäßige Updates, Security Advisories überwachen |
| Filament | 4.x | Admin-Panel | Medium | Regelmäßige Updates |
| PostgreSQL | 16.x | Datenbank | High | Security Patches, Principle of Least Privilege |
| Redis | 7.x | Cache/Sessions | Medium | AUTH Password, Bind to localhost |
| Livewire | 3.x | Frontend-Framework | Medium | XSS Protection via Laravel |
| Spatie Laravel-Permission | Latest | RBAC | High | Regelmäßige Updates |

### 4.2 Schwachstellen-Monitoring
- **composer audit**: Wöchentlich ausführen
- **GitHub Dependabot**: Aktiviert
- **SBOM**: Bei jedem Release generieren

---

## 5. Debug-Schnittstellen und Entwicklungstools

### 5.1 Debug-Schnittstellen
| Schnittstelle | Zugriff | Produktionsumgebung |
|---------------|---------|---------------------|
| Laravel Telescope | Local only | ❌ Deaktiviert |
| Laravel Debugbar | Local only | ❌ Deaktiviert |
| Tinker | CLI only | ⚠️ Eingeschränkt (nur Admins) |

---

## 6. Risikobewertung und Priorisierung

### 6.1 Kritische Risiken (CVSS ≥ 9.0)
1. **THREAT-T01: SQL Injection** - Mitigiert durch ORM
2. **THREAT-I01: Unauthorized Access to Personnel/Employee Data** - Mitigiert durch Modul-/
   RBAC-Zugriffskontrolle

### 6.2 Hohe Risiken (CVSS 7.0-8.9)
1. **THREAT-S01: Session Hijacking** - Zusätzliche Mitigation geplant
2. **THREAT-S02: API Key Leakage** - Secret Scanning geplant
3. **THREAT-E01: Privilege Escalation** - Mitigiert
4. **THREAT-E02: Module/Feature Access Bypass** - Mitigiert

### 6.3 Mittlere Risiken (CVSS 5.0-6.9)
- Alle anderen identifizierten Bedrohungen mit Mitigations

---

## 7. Abschwächungsmaßnahmen-Plan

### 7.1 Implementiert (Stand: 2026-07-14)
- ✅ Modul-/Feature-Zugriffskontrolle (`HasModuleAccess`, `ModuleAccessService`)
- ✅ RBAC mit Spatie Permission (grobkörnig je Modul/Feature)
- ✅ API Key Authentication
- ✅ Rate Limiting
- ✅ Audit Logging
- ✅ CSRF Protection
- ✅ Input Validation

### 7.2 Geplant
- 🔄 Penetrationstests
- 🔄 Automatisches Secret Scanning
- 🔄 Virus Scanning für Uploads
- 🔄 IP-basierte Session-Validierung
- 🔄 Query Performance Monitoring
- 🔄 Feingranulare Per-Resource-RBAC (aktuell nur je Modul/Feature, nicht je einzelner Tabelle)

### 7.3 In Überprüfung
- ⏳ DDoS Protection (abhängig vom Hosting des jeweiligen Betreibers)

---

## 8. Kommunikationsprotokolle

### 8.1 Interne Protokolle
- **Web → App:** HTTPS, TLS 1.2+
- **App → Database:** PostgreSQL Protocol (SSL)
- **App → Redis:** Redis Protocol (AUTH)

### 8.2 Externe Protokolle
- **API Clients → App:** HTTPS, TLS 1.2+
- **App → SMTP:** STARTTLS

---

## 9. Review und Aktualisierung

### 9.1 Review-Zyklus
- **Regelmäßig:** Bei jedem Major-Release
- **Anlassbezogen:**
  - Neue Features mit Sicherheitsrelevanz
  - Bekannte Schwachstellen in Dependencies
  - Sicherheitsvorfälle

### 9.2 Verantwortlichkeiten
- **Erstellung:** Security Team / Lead Developer
- **Review:** Unabhängiger Security Reviewer (extern)
- **Genehmigung:** CTO / Management

### 9.3 Änderungshistorie
| Datum | Version | Änderung | Autor |
|-------|---------|----------|-------|
| 2025-10-24 | 1.0 | Initiale Erstellung | Security Team |
| 2026-07-14 | 1.1 | Überarbeitung für Open-Source-Pivot: Multi-Tenant-SaaS-Referenzen, Stripe-Payment-Trust-Boundary und Subscription-Bypass-Threat entfernt/ersetzt (Railsky ist jetzt self-hosted, single-tenant, ohne Zahlungsabwicklung) | Security Team |

---

## 10. Referenzen

- **BSI-TR-03185:** Sicherer Software-Lebenszyklus
- **OWASP Top 10 2021**
- **STRIDE Threat Modeling (Microsoft)**
- **CVSS v3.1 Scoring**
- **Laravel Security Best Practices**

---

**Dokument-Klassifizierung:** Öffentlich (Teil der Open-Source-Dokumentation unter `docs/`)
