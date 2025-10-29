# frontend-combined-input-display-dienstplan-wordpress
# Frontend Combined Input/Display (mit Passwortschutz)

Ein leichtgewichtiges WordPress-Plugin, das im **Frontend** ein einziges Textfeld bereitstellt. Es zeigt den aktuell gespeicherten Namen (bezogen auf `event`, `dienst`, `uhrzeit`, `nameid`) und erlaubt es, den Eintrag zu **aktualisieren oder neu zu speichern**.  
Vor dem Speichern muss das Passwort **„disco“** eingegeben werden. Meta-Daten werden nicht ausgegeben.

- **Shortcode:** `[frontend_text event="..." dienst="..." uhrzeit="..." nameid="..."]`
- **Tabelle:** `{$wpdb->prefix}event_entries` (wird bei Aktivierung erzeugt)
- **Unique Key:** (`event`, `dienst`, `uhrzeit`, `nameid`)

> **Demopage:** https://maxpfannkuch.de/1-sitzung-fidelio-demo/

---

## Features

- Ein kombiniertes Eingabe-/Anzeige-Feld im Frontend
- Speicherung in eigener DB-Tabelle via `dbDelta`
- Eindeutige Einträge per (`event`, `dienst`, `uhrzeit`, `nameid`)
- Passwortschutz vor dem Speichern (`disco`)
- WordPress-konforme Datenbereinigung & SQL-Prepared Statements

---

## Anforderungen

- WordPress 5.8+
- PHP 7.4+  
- MySQL/MariaDB mit Rechten zum Erstellen von Tabellen

---

## Installation

### Variante A: Zip & Upload
1. Erstelle die Ordnerstruktur wie unten beschrieben und zippe den Plugin-Ordner.
2. In WordPress: **Plugins → Installieren → Plugin hochladen**.
3. Zip auswählen, hochladen, **aktivieren**.

### Variante B: Manuell per (S)FTP
1. Kopiere den Plugin-Ordner in `wp-content/plugins/`.
2. Gehe in WordPress zu **Plugins** und **aktiviere** das Plugin.

---

## Verwendung

Füge den Shortcode in eine Seite/Beitrag/Block ein:

```text
[frontend_text event="FidelioFest" dienst="Bar" uhrzeit="15-19" nameid="2"]
