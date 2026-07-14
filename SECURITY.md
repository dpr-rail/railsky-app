# Security Policy
## Schwachstellenmanagement nach BSI-TR-03185

**Produkt:** Railsky - Railway Infrastructure & Personnel Management System
**Verantwortlich:** Security Team
**Letzte Aktualisierung:** 2025-10-24
**Version:** 1.0

---

## 1. Sicherheitsmeldestelle (PROD.FIX.A.3)

### 1.1 Kontaktinformation
Wenn Sie eine Sicherheitslücke in Railsky entdecken, melden Sie diese bitte **vertraulich** an:

📧 **E-Mail:** security@railsky.app
🔐 **PGP-Key:** [Link zum Public Key] (optional)
⏱️ **Response-Zeit:** Innerhalb von 48 Stunden (Werktage)

**Bitte NICHT:**
- ❌ Sicherheitslücken über öffentliche Issue-Tracker melden
- ❌ Schwachstellen vor Koordination öffentlich machen
- ❌ Schwachstellen aktiv ausnutzen

---

## 2. Coordinated Vulnerability Disclosure (CVD)

Wir folgen dem **BSI CVD-Prozess** und arbeiten mit Sicherheitsforschern nach folgenden Prinzipien:

### 2.1 Ablauf
1. **Meldung:** Sicherheitsforscher meldet Schwachstelle an security@railsky.app
2. **Bestätigung:** Wir bestätigen den Erhalt innerhalb von 48h
3. **Analyse:** Bewertung der Schwachstelle (5-10 Werktage)
4. **Koordination:** Abstimmung über Disclosure-Zeitplan
5. **Fix-Entwicklung:** Patch-Entwicklung und Testing
6. **Release:** Koordinierte Veröffentlichung
7. **Disclosure:** Öffentliche Bekanntgabe (nach 90 Tagen oder nach Fix)

### 2.2 Disclosure-Zeitfenster
- **Kritisch (CVSS ≥ 9.0):** Patch innerhalb von 7 Tagen
- **Hoch (CVSS 7.0-8.9):** Patch innerhalb von 30 Tagen
- **Mittel (CVSS 4.0-6.9):** Patch innerhalb von 90 Tagen
- **Niedrig (CVSS < 4.0):** Patch im nächsten regulären Release

---

## 3. Unterstützte Versionen

Wir veröffentlichen Sicherheitsupdates für folgende Versionen:

| Version | Unterstützt | End of Life |
|---------|-------------|-------------|
| 1.x     | ✅ Ja       | TBD         |
| 0.x     | ❌ Nein     | 2025-10-24  |

**Wichtig:** Nach End of Life erhalten Versionen **keine** Sicherheitsupdates mehr.

---

## 4. Bewertungssystem (PROD.FIX.A.6 & A.7)

### 4.1 CVSS v3.1 Scoring
Wir nutzen das **Common Vulnerability Scoring System (CVSS v3.1)** zur Bewertung:

- **Calculator:** https://www.first.org/cvss/calculator/3.1
- **Base Score:** Technische Schwere der Schwachstelle
- **Temporal Score:** Aktuelle Ausnutzbarkeit
- **Environmental Score:** Auswirkung im Railsky-Kontext

### 4.2 Schweregrad-Einstufung

| Schweregrad | CVSS Score | Beschreibung | Beispiel |
|-------------|------------|--------------|----------|
| **Kritisch** | 9.0-10.0 | Schwachstelle ermöglicht vollständige Systemkompromittierung | SQL Injection, RCE, unautorisierter Datenzugriff über Rollen/Rechte hinweg |
| **Hoch** | 7.0-8.9 | Schwachstelle ermöglicht erhebliche Beeinträchtigung | Session Hijacking, Privilege Escalation |
| **Mittel** | 4.0-6.9 | Schwachstelle erfordert spezielle Bedingungen | CSRF, Information Disclosure |
| **Niedrig** | 0.1-3.9 | Minimale Sicherheitsauswirkung | UI Spoofing, Minor Info Leak |

### 4.3 Bewertungskriterien
- ✅ Auswirkung auf Vertraulichkeit, Integrität, Verfügbarkeit
- ✅ Erforderliche Benutzerinteraktion
- ✅ Zugriffskomplexität
- ✅ Öffentliche Verfügbarkeit von Exploits

---

## 5. Schwachstellen-Behandlungsprozess (PROD.FIX.A.8)

### 5.1 Eingang und Verifizierung (0-2 Tage)
```
1. Meldung geht ein bei security@railsky.app
2. Automatische Ticket-Erstellung im internen System
3. Sicherheitsteam prüft Reproduzierbarkeit
4. Initial Response an Melder
```

### 5.2 Analyse und Bewertung (3-10 Tage)
```
1. CVSS-Score ermitteln
2. Bedrohungsmodell prüfen (docs/security/THREAT_MODEL.md)
3. Betroffene Versionen identifizieren
4. Grundursache (Root Cause) analysieren
5. Auswirkung auf Produktionsumgebungen bewerten
```

### 5.3 Entscheidung über Behandlung
Basierend auf Schweregrad und Auswirkung wird entschieden:

#### Option A: Sofortiger Patch (Kritisch/Hoch)
- Patch-Entwicklung in separatem Security-Branch
- Code Review durch min. 2 Entwickler
- Automatisierte Tests (Unit + Integration)
- Security-Testing (Regression, Exploit-Verification)
- Emergency Release

#### Option B: Patch im nächsten Release (Mittel/Niedrig)
- Patch-Entwicklung im Hauptbranch
- Regulärer Review-Prozess
- Geplantes Release

#### Option C: Workaround-Dokumentation
- Wenn Patch technisch nicht sofort möglich
- Dokumentation von Mitigations für Kunden
- Patch in zukünftigem Release

#### Option D: Risk Accepted (Kein Patch)
- **Nur in Ausnahmefällen** bei:
  - CVSS < 4.0 UND
  - Keine praktische Ausnutzbarkeit UND
  - Prohibitiv hoher Fix-Aufwand
- **Erfordert:** Dokumentierte Begründung + Management-Approval
- **Wird kommuniziert** an betroffene Kunden

### 5.4 Patch-Entwicklung
```
1. Security-Branch erstellen (security/CVE-YYYY-XXXXX)
2. Fix implementieren nach Secure Coding Guidelines
3. Unit-Tests für Fix schreiben
4. Code Review (min. 2 Reviewer)
5. Security Review (unabhängig)
6. Regressionstests ausführen
7. Exploit-Verification (Fix verifizieren)
```

### 5.5 Qualitätssicherung
- ✅ Funktionale Tests (PROD.TEST.D.1)
- ✅ Regressionstests
- ✅ Security-Tests
- ✅ Performance-Tests (bei größeren Patches)
- ✅ Keine unbeabsichtigten Side-Effects

---

## 6. Kommunikation und Disclosure (PROD.FIX.A.9)

### 6.1 An Betreiber selbst gehosteter Installationen
**Zeitpunkt:** Sobald Patch verfügbar ist

**Kanäle:**
- 📢 GitHub Security Advisory / Release Notes
- 🔔 In-App Notification (Database Channel), sofern der Admin die Instanz aktualisiert hat

**Inhalt:**
```
- CVE-ID (falls vergeben)
- CVSS Score
- Betroffene Versionen
- Beschreibung der Schwachstelle (High-Level)
- Verfügbarer Patch/Update
- Update-Anleitung
- Workarounds (falls Patch noch nicht eingespielt)
- Empfohlene Aktionen
```

### 6.2 An Sicherheitsforscher (Melder)
- Bestätigung des Fix
- Abstimmung über Public Disclosure
- Optional: Credit in Security Advisory (wenn gewünscht)

### 6.3 Öffentliche Bekanntgabe
**Zeitpunkt:**
- Sobald der Patch als Release verfügbar ist — da jede Installation self-hosted ist und
  eigenständig aktualisiert werden muss, gibt es keine zentrale Rollout-Phase abzuwarten
- Spätestens 90 Tage nach Meldung, auch ohne verfügbaren Patch
- Oder früher nach Abstimmung mit Melder

**Plattformen:**
- GitHub Security Advisories
- CVE Database (bei CVSS ≥ 7.0)
- Optional: CSAF-Dokument nach BSI-TR-03191

---

## 7. Security Advisory Template (PROD.FIX.A.10)

```markdown
# Security Advisory: [Titel]

**Advisory ID:** RSA-YYYY-XXX
**CVE ID:** CVE-YYYY-XXXXX (falls vergeben)
**CVSS Score:** X.X (Severity)
**Veröffentlicht:** YYYY-MM-DD
**Letzte Aktualisierung:** YYYY-MM-DD

## Zusammenfassung
[Kurze Beschreibung der Schwachstelle]

## Betroffene Versionen
- Railsky Version X.Y.Z bis X.Y.Z

## Nicht betroffene Versionen
- Railsky Version X.Y.Z und höher

## Schwachstellendetails
**Typ:** [z.B. SQL Injection, XSS, ...]
**Zugriffskomplexität:** [Niedrig/Mittel/Hoch]
**Benutzerinteraktion:** [Erforderlich/Nicht erforderlich]
**Auswirkung:**
- Vertraulichkeit: [Keine/Niedrig/Hoch]
- Integrität: [Keine/Niedrig/Hoch]
- Verfügbarkeit: [Keine/Niedrig/Hoch]

## Auswirkungen
[Detaillierte Beschreibung der möglichen Auswirkungen]

## Lösung

### Patch installieren (Empfohlen)
```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate
php artisan cache:clear
```

### Workaround (falls Patch nicht sofort möglich)
[Temporäre Mitigation-Schritte]

## Verifikation
Nach dem Update verifizieren:
```bash
php artisan about | grep Version
# Sollte Version X.Y.Z oder höher anzeigen
```

## Zeitlinie
- YYYY-MM-DD: Schwachstelle gemeldet
- YYYY-MM-DD: Schwachstelle bestätigt
- YYYY-MM-DD: Patch entwickelt
- YYYY-MM-DD: Patch veröffentlicht
- YYYY-MM-DD: Public Disclosure

## Credits
[Optional: Danksagung an Security Researcher]

## Referenzen
- https://railsky.app/security/advisories/RSA-YYYY-XXX
- https://cve.mitre.org/cgi-bin/cvename.cgi?name=CVE-YYYY-XXXXX

## Kontakt
Fragen zu diesem Advisory: security@railsky.app
```

---

## 8. Dependency-Management (PROD.FIX.A.4)

### 8.1 Überwachung von Drittkomponenten
```bash
# Wöchentlich automatisch ausführen:
composer audit

# GitHub Dependabot Alerts: Aktiviert
# E-Mail Notifications: Aktiviert
```

### 8.2 Schwachstellen in Dependencies
Wenn Schwachstellen in Laravel, Filament oder anderen Dependencies entdeckt werden:

1. **Bewertung:** Ist Railsky betroffen?
2. **Update-Prüfung:** Ist ein sicheres Update verfügbar?
3. **Kompatibilitätstest:** Funktioniert das Update mit Railsky?
4. **Deployment:** Patch-Release mit Dependency-Update
5. **Kommunikation:** Security Advisory (falls relevant für Kunden)

### 8.3 End-of-Life Dependencies
- ❌ Dependencies die EOL erreicht haben, werden **nicht** mehr verwendet
- ⚠️ Migration zu unterstützten Alternativen **vor** EOL
- 📋 Regelmäßige Überprüfung (vierteljährlich)

---

## 9. Proaktive Maßnahmen (PROD.FIX.A.2 & A.5)

### 9.1 Regelmäßige Security Audits
- **Intern:** Quartalsweise Code-Reviews auf Security-Aspekte
- **Extern:** Jährlicher Penetrationstest
- **Automatisiert:** Tägliche Static Code Analysis (SAST)

### 9.2 Security Scanning
```yaml
# .github/workflows/security.yml
name: Security Scan
on: [push, pull_request]
jobs:
  security:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
      - name: Composer Audit
        run: composer audit
      - name: NPM Audit
        run: npm audit
      - name: SAST Scan
        run: ./vendor/bin/phpstan analyze
```

### 9.3 Security Champions
- Mindestens 1 Developer pro Team ist "Security Champion"
- Regelmäßige Security-Trainings
- Review von Security-relevanten Pull Requests

---

## 10. Eskalationspfad

### 10.1 Kritische Schwachstellen (CVSS ≥ 9.0)
```
Security Team → CTO → Management
Entscheidung innerhalb: 4 Stunden
Patch-Entwicklung: Sofort
Deployment: Emergency Release
```

### 10.2 Hohe Schwachstellen (CVSS 7.0-8.9)
```
Security Team → Lead Developer → CTO
Entscheidung innerhalb: 24 Stunden
Patch-Entwicklung: Priorisiert
Deployment: Geplanter Hotfix
```

### 10.3 Mittlere/Niedrige Schwachstellen
```
Security Team → Product Owner
Entscheidung innerhalb: 1 Woche
Patch-Entwicklung: Regulärer Sprint
Deployment: Nächstes Release
```

---

## 11. Post-Mortem Prozess

Nach jeder **kritischen oder hohen** Schwachstelle:

### 11.1 Analyse (1 Woche nach Fix)
- **Was ist passiert?** Root Cause Analysis
- **Warum wurde es nicht früher entdeckt?**
- **Wie kann ähnliches verhindert werden?**

### 11.2 Maßnahmen
- Aktualisierung von Secure Coding Guidelines
- Neue Test-Cases
- Tooling-Verbesserungen (SAST Rules)
- Team-Schulungen

### 11.3 Dokumentation
- Post-Mortem Report (intern)
- Lessons Learned
- Updates an docs/security/THREAT_MODEL.md

---

## 12. Metrics und KPIs

### 12.1 Erfolgsmessung
- **Mean Time to Detect (MTTD):** Durchschnitt 10 Tage
- **Mean Time to Patch (MTTP):**
  - Kritisch: < 7 Tage
  - Hoch: < 30 Tage
  - Mittel: < 90 Tage
- **Release-to-Advisory-Zeit:** Advisory wird zeitgleich mit dem Patch-Release veröffentlicht
  (keine zentrale Rollout-Messung möglich, da jede Installation self-hosted ist)

### 12.2 Reporting
- Quartalsweiser Security Report an Management
- Anzahl gemeldeter Schwachstellen
- Durchschnittliche Response-Zeit
- Patch-Deployment-Rate

---

## 13. Compliance und Regulatorisches

### 13.1 Standards
- ✅ **BSI-TR-03185:** Sicherer Software-Lebenszyklus
- ✅ **OWASP Top 10:** Alle Kategorien addressiert
- ✅ **DSGVO Art. 32:** Technische und organisatorische Maßnahmen
- ⏳ **ISO 27001:** Geplante Zertifizierung (2026)

### 13.2 Meldepflichten
Bei Sicherheitsvorfällen mit personenbezogenen Daten:
- **DSGVO Art. 33:** Meldung an Aufsichtsbehörde (72h)
- **DSGVO Art. 34:** Benachrichtigung betroffener Personen (bei hohem Risiko)

---

## 14. Kontakt und Support

### 14.1 Sicherheitsfragen
📧 **Security:** security@railsky.app
🔒 **PGP Key ID:** [ID] (Fingerprint: [Fingerprint])

### 14.2 Allgemeiner Support
📧 **Support:** support@railsky.app
📞 **Telefon:** +49 XXX XXXXXXX (Werktags 9-17 Uhr)

### 14.3 Notfall (Kritische Schwachstellen)
📱 **Security Hotline:** +49 XXX XXXXXXX (24/7)

---

## Anhang A: Schweregrad-Beispiele

### Kritisch (9.0-10.0)
- SQL Injection mit Datenbankzugriff
- Remote Code Execution (RCE)
- Umgehung der Modul-/Feature-Zugriffskontrolle (deaktivierte Module bleiben erreichbar)
- Authentication Bypass

### Hoch (7.0-8.9)
- Session Hijacking
- Privilege Escalation (User → Admin)
- Stored XSS mit Admin-Zugriff
- Rollen-/Rechte-Eskalation über die RBAC-Berechtigungsprüfung

### Mittel (4.0-6.9)
- CSRF bei nicht-kritischen Operationen
- Reflected XSS
- Information Disclosure (begrenzt)
- Denial of Service (DoS) - lokal

### Niedrig (0.1-3.9)
- UI Spoofing
- Minor Information Leaks (Version Numbers)
- Clickjacking bei unkritischen Pages

---

**Letzte Überprüfung:** 2025-10-24
**Nächste Überprüfung:** 2026-04-24 (halbjährlich)
**Verantwortlich:** Security Team Lead
**Genehmigt durch:** CTO

---

**WICHTIG:** Dieses Dokument ist öffentlich zugänglich auf GitHub/Website.
Sensitive Security-Details werden NICHT hier dokumentiert.
