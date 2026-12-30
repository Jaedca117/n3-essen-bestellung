# Vereins-Essen (PHP + MySQL, Shared Hosting geeignet)

Pragmatische, mobilfreundliche Webanwendung für Vereine:

- **Abstimmung** für Lieferanten bis zur konfigurierten Deadline.
- **Automatischer Wechsel** in den Bestellmodus.
- **Öffentliche Bestellliste** inkl. Summen (Gesamt/Bar/PayPal).
- **Druckansicht** für den Verantwortlichen.
- **Admin-Bereich** mit Passwort-Login (Session + CSRF-Schutz).
- **Automatischer Tages-Reset** ohne Cron/Daemon (Prüfung bei Seitenaufruf).

## Tech-Stack

- **PHP 8.1+** (serverseitiges Rendering, kein Node.js im Betrieb)
- **MySQL/MariaDB**
- **Plain CSS** (keine Build-Toolchain)

Warum passend:
- Läuft auf klassischem Webspace.
- Deployment per FTP/SFTP/Git möglich.
- Wartbar, wenig moving parts, keine Spezialinfrastruktur.

## Struktur

- `public/index.php` – Hauptseite (Abstimmung + Bestellung, erreichbar über `/`)
- `public/admin.php` – Admin-Login und Einstellungen (erreichbar über `/admin`)
- `public/print.php` – Druckansicht (erreichbar über `/print`)
- `src/` – DB + Businesslogik
- `sql/schema.sql` – Tabellen + Standarddaten
- `config.sample.php` – Konfigurationsvorlage

## Anleitungen

- Für Enduser: `docs/anleitung-enduser.md`
- Für Orgamitglieder: `docs/anleitung-orgamitglieder.md`

## Lokale Testumgebung mit Docker

Starte die Testumgebung im Projektordner. Getestet mit Docker 29.1.3 und Docker Compose 2.40.3.

```bash
docker compose up -d --build --wait
```

1. Öffne die [Verwaltung](http://127.0.0.1:8088/admin) und lege beim ersten Aufruf dein lokales Admin-Konto an.
2. Lege unter **Lieferanten** mindestens zwei aktive Testlieferanten an oder importiere die unten beschriebenen Beispieldaten.
3. Passe bei Bedarf den heutigen Tag im **Wochenplan** an. Vor dem Abstimmungsende kannst du [abstimmen](http://127.0.0.1:8088/), danach bis zum Bestellende bestellen. Nach Bestellende können Personen mit Bestellung den Lieferanten bewerten.
4. Prüfe Bestellungen und Zahlungen in der [Druckansicht](http://127.0.0.1:8088/print). Zum Testen mit mehreren Mitgliedern eignen sich getrennte Browserprofile.

| Aufgabe | Befehl |
| --- | --- |
| Status prüfen | `docker compose ps` |
| Webserver-Protokoll ansehen | `docker compose logs -f web` |
| Anhalten | `docker compose stop` |
| Wieder starten | `docker compose up -d --wait` |
| Container entfernen und Daten behalten | `docker compose down` |

Apache mit PHP 8.3 liest `public/`, `src/`, `sql/` und `docker/config.php` schreibgeschützt aus dem Projekt. Änderungen daran sind beim nächsten Aufruf wirksam. Nach Änderungen am Dockerfile oder der Apache-Konfiguration führe den ersten Startbefehl erneut aus.

Die Testumgebung verwendet eine eigene MariaDB 11.4 im Docker-Netz und das Volume `n3-essensbestellung_database`. Die Anwendung führt auch hier den regulären Tagesreset durch. **`docker compose down -v` löscht zusätzlich die gesamte lokale Testdatenbank einschließlich der Konten.**

Nur der Webserver ist über die lokale Adresse erreichbar. Für einen anderen Port kannst du in einer lokalen `.env` beispielsweise `N3_PORT=8090` setzen. Das voreingestellte Datenbankpasswort ist ausschließlich für lokale Tests gedacht. Ein eigenes `N3_DB_PASSWORD` kannst du vor der ersten Initialisierung in `.env` festlegen. Bei einem vorhandenen Volume ändert diese Einstellung das Passwort des Datenbankbenutzers nicht. Die `config.php` einer Webspace-Installation bleibt separat.

### Beispieldaten für Docker

Öffne zuerst die [Startseite](http://127.0.0.1:8088/), damit die Anwendung einen fälligen Tagesreset abschließt. Führe dann im Projektordner diesen Befehl aus.

```bash
docker compose exec -T web php < docker/seed.php
```

Der Import ergänzt fiktive Lieferanten mit unterschiedlichen Öffnungstagen und Bewertungen. Er lässt vorhandene Konten, Einstellungen und gleichnamige Lieferanten unverändert. An aktiven Tagen kommen Stimmen für verfügbare Anbieter hinzu. Wenn die Pizzeria Forno Rosso führt und noch keine Bestellungen vorliegen, legt er 14 Bestellungen an. PayPal wird nur bei aktiviertem Tageskonto als Zahlungsart eingetragen. Der Import löst keine Zahlung aus.

Die Beispielbestellungen gehören zu fiktiven Browserprofilen. Du siehst sie in der Verwaltung und der Druckansicht, auch während der Abstimmung. Nach dem automatischen Tagesreset kannst du den Befehl erneut ausführen.

## Installation (Webspace)

1. Dateien hochladen.
2. `config.sample.php` zu `config.php` kopieren und DB-Daten eintragen.
3. Document Root auf `public/` setzen.

> Die Anwendung initialisiert das DB-Schema beim ersten Aufruf automatisch (inkl. Standarddaten).

## Ubuntu 22.04 Anleitung (Apache)

Die folgenden Schritte installieren die Anwendung auf einem frischen **Ubuntu 22.04** Server mit **Apache2**, **PHP 8.1** und **MariaDB**.

### 1) System aktualisieren

```bash
sudo apt update
sudo apt upgrade -y
```

### 2) Apache, PHP und MariaDB installieren

```bash
sudo apt install -y apache2 mariadb-server \
  php8.1 libapache2-mod-php8.1 php8.1-mysql php8.1-mbstring php8.1-xml php8.1-curl
```

Dienste starten und beim Boot aktivieren:

```bash
sudo systemctl enable --now apache2
sudo systemctl enable --now mariadb
```

Optional Firewall freigeben:

```bash
sudo ufw allow 'Apache Full'
sudo ufw status
```

### 3) Datenbank anlegen

MariaDB absichern (empfohlen):

```bash
sudo mysql_secure_installation
```

Datenbank, Benutzer und Rechte erstellen:

```sql
sudo mysql
CREATE DATABASE essenbestellung CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'essenuser'@'localhost' IDENTIFIED BY 'BITTE_STARKES_PASSWORT_SETZEN';
GRANT ALL PRIVILEGES ON essenbestellung.* TO 'essenuser'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Schema-Import ist optional: Beim ersten Aufruf legt die Anwendung Tabellen und Basisdaten selbst an.

### 4) Projekt bereitstellen

Beispiel per Git:

```bash
cd /var/www
sudo git clone <REPO_URL> essenbestellung
sudo chown -R www-data:www-data /var/www/essenbestellung
```

Konfiguration erzeugen:

```bash
cd /var/www/essenbestellung
cp config.sample.php config.php
```

Danach in `config.php` die Zugangsdaten für MySQL/MariaDB eintragen.

Optional kannst du ein Vereinslogo auf der Startseite anzeigen:
- Lege die Datei z. B. unter `public/assets/vereinslogo.png` ab.
- Setze in `config.php` den Key `app_logo` auf den relativen Pfad, z. B. `assets/vereinslogo.png`.

### 5) Apache VirtualHost einrichten

Datei anlegen: `/etc/apache2/sites-available/essenbestellung.conf`

```apache
<VirtualHost *:80>
    ServerName beispiel.de
    ServerAlias www.beispiel.de

    DocumentRoot /var/www/essenbestellung/public

    <Directory /var/www/essenbestellung/public>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/essenbestellung_error.log
    CustomLog ${APACHE_LOG_DIR}/essenbestellung_access.log combined
</VirtualHost>
```

Site aktivieren und Apache neu laden:

```bash
sudo a2ensite essenbestellung.conf
sudo a2dissite 000-default.conf
sudo systemctl reload apache2
```

### 6) Schreibrechte und Sicherheit

```bash
sudo chown -R www-data:www-data /var/www/essenbestellung
sudo find /var/www/essenbestellung -type d -exec chmod 755 {} \;
sudo find /var/www/essenbestellung -type f -exec chmod 644 {} \;
```

Wichtig:
- `config.php` niemals im Web ausliefern (liegt im Projektroot, nicht im `public/`-Ordner).
- Möglichst HTTPS aktivieren (z. B. mit Let's Encrypt / certbot).

### 7) HTTPS aktivieren (optional, empfohlen)

```bash
sudo apt install -y certbot python3-certbot-apache
sudo certbot --apache -d beispiel.de -d www.beispiel.de
```

### 8) Funktion prüfen

```bash
sudo apache2ctl configtest
sudo systemctl status apache2 --no-pager
php -v
```

Dann im Browser öffnen:
- `http://beispiel.de/` (oder direkt die Server-IP)
- Admin: `http://beispiel.de/admin`

## Erster Admin-Zugang

Beim ersten Aufruf von `/admin` ohne vorhandenen Benutzer erscheint ein Setup-Formular.
Dort legst du den ersten Admin-Benutzer inkl. sicherem Passwort an.

## Betriebslogik

Die Anwendung bestimmt den Status aus aktueller Uhrzeit + Einstellungen:

- `voting_end_time` → Ende Abstimmung
- `order_end_time` → Ende Bestellphase

### Abstimmung und Gewinner

Pro Browser und Tag sind zwei Stimmen für Restaurants aus unterschiedlichen Kategorien möglich. Jede Stimme zählt für das gewählte Restaurant und für dessen Kategorie. Zuerst entscheidet die Summe der Stimmen je Kategorie, dann die Stimmenzahl der Restaurants in der führenden Kategorie. Bei Gleichstand hat auf jeder Stufe die kleinere ID Vorrang. Ohne Stimmen gibt es keinen automatischen Gewinner. Die manuelle Auswahl der Orga hat weiterhin Vorrang.

Bei mehreren früheren Stimmen desselben Browsers in einer Kategorie zählt nur die erste. Die gespeicherten Stimmen bleiben bis zum regulären Reset erhalten.

### Reset ohne Cron

Der automatische Tagesreset erfolgt beim ersten Seitenaufruf ab 23:00 Uhr (Standard bei Neuinstallationen). Unter **Einstellungen** kannst du die Uhrzeit ändern. Bei bestehenden Installationen gilt der gespeicherte Wert von `daily_reset_time`.

Sind beim ersten Aufruf am Folgetag noch Stimmen oder Bestellungen vom Vortag vorhanden, werden sie direkt gelöscht. Der nächste Abendtermin bleibt bestehen. Bewertungen bleiben erhalten.

## Sicherheit / Missbrauchsschutz

- Passwort-Hashing über `password_hash` / `password_verify`
- Session-Login im Admin-Bereich
- CSRF-Token im Admin-Bereich
- Serverseitige Validierung + Feldlängenlimits
- Prepared Statements (PDO)
- Einfaches Rate-Limiting (Votes/Bestellungen/Login)
- Bearbeitung/Löschung von Bestellungen nur via Bearbeitungstoken

## Bestehende Installation aktualisieren

1. Warte das Ende der Bestellrunde ab. Unterbrich während des Updates die Zugriffe und sichere Dateien und Datenbank zusammen. Der erste Seitenaufruf kann einen fälligen Tagesreset auslösen.
2. Kopiere `public/` einschließlich `.htaccess`, `src/` und `sql/` vollständig über die vorhandenen Ordner. Behalte `config.php`, den Tabellenpräfix und eigene Dateien wie das Vereinslogo bei.
3. Leere bei aktivem PHP-OPcache den Cache der Anwendung oder starte den zugehörigen PHP-Dienst neu, damit alle Dateien vom gleichen Stand geladen werden.
4. Öffne die Startseite einmal. Die Anwendung ergänzt das Schema automatisch. Der Datenbankbenutzer benötigt dafür auch die Rechte zum Anlegen und Ändern der Tabellen und Indizes. Ein manueller SQL-Import ist für die getesteten Versionen nicht erforderlich.
5. Prüfe Anmeldung, Restaurants, Bestellzeiten und PayPal-Zuordnung je Wochentag. Die gespeicherte Resetzeit bleibt erhalten. Für einen Reset um 23 Uhr stelle unter **Einstellungen → Täglicher Reset** den Wert **23:00** ein. Gib die Anwendung danach wieder frei.

Alte Bestellkennungen (`public_id`, `edit_token`) bleiben erhalten. Neue Bestellungen dürfen diese Felder leer lassen. Die Bearbeitung im ursprünglichen Browser setzt eine gespeicherte Browserzuordnung (`created_by_token`) voraus. Bei einem Rollback stelle Datenbank und Dateien gemeinsam aus der Sicherung wieder her.

### Update lokal testen

Mit Docker Compose und der Git-Historie prüft `bash tests/upgrade.sh` das Update von `a13d2e6` und `4dfe387`. Der Test legt mit dem jeweiligen alten PHP-Code Beispieldaten in einer separaten, flüchtigen MariaDB an und prüft sie nach dem Update. Die laufende Testdatenbank bleibt unverändert.
