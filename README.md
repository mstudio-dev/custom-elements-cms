# Custom Elements CMS

Ein flexibles Content Management System basierend auf Symfony 6.4 und EasyAdmin, das dynamische Element-Typen mit individuellen Formularfeldern ermöglicht.

## Features

- 🎨 **Dynamische Element-Typen** - Erstelle eigene Content-Elemente mit JSON-Definition
- 📝 **Rich-Text-Editor** - Trix-Integration mit Formatierungen (Fett, Kursiv, Links)
- 🖼️ **Mediathek** - Ordnerbasierte Dateiverwaltung mit Drag & Drop
- 📰 **News-System** - Mit Teaser-Bildern, Highlights und Listenansichten
- 👤 **Personen-Verwaltung** - Für Team-Seiten und Autorenprofile
- 🔒 **Benutzer-Authentifizierung** - Sicheres Login-System

## Installation

```bash
# Dependencies installieren
composer install

# Datenbank anlegen (SQLite-Datei var/data.db entsteht automatisch)
php bin/console doctrine:migrations:migrate

# Admin-User erstellen
php bin/console app:create-admin

# Development-Server starten
php -S localhost:8000 -t public
```

Admin-Login: http://localhost:8000/admin

### Mit DDEV

```bash
ddev start
ddev composer install
ddev exec php bin/console doctrine:migrations:migrate
ddev exec php bin/console app:create-admin
```

Admin-Login: https://custom-elements-cms.localhost/admin

## Element-Typen

Element-Typen definieren die Struktur deiner Content-Elemente. Jeder Element-Typ hat:
- **Name**: Technischer Identifier (z.B. `text_with_image`)
- **Label**: Anzeigename im Backend
- **Fields**: JSON-Array mit Felddefinitionen
- **Template**: Twig-Datei für die Frontend-Ausgabe

### Verfügbare Feldtypen

#### 1. Text (Einzeiliges Eingabefeld)
```json
{
  "name": "headline",
  "type": "text",
  "label": "Überschrift",
  "required": false
}
```

#### 2. Textarea (Mehrzeiliges Textfeld)
```json
{
  "name": "description",
  "type": "textarea",
  "label": "Beschreibung",
  "required": false
}
```

#### 3. Rich Text (Formatierter Text mit Trix-Editor)
```json
{
  "name": "content",
  "type": "richtext",
  "label": "Inhalt",
  "required": false
}
```
**Verfügbare Formatierungen:**
- Fett
- Kursiv
- Links

#### 4. Checkbox / Boolean
```json
{
  "name": "show_border",
  "type": "checkbox",
  "label": "Rahmen anzeigen",
  "required": false
}
```
Alternative: `"type": "boolean"`

#### 5. Choice (Dropdown-Auswahl)
```json
{
  "name": "alignment",
  "type": "choice",
  "label": "Ausrichtung",
  "required": false,
  "choices": {
    "Linksbündig": "left",
    "Zentriert": "center",
    "Rechtsbündig": "right"
  }
}
```
Format: `"Label": "gespeicherter Wert"`. Alternativ eine einfache Liste wie `["klein", "groß"]`, dann sind Label und Wert gleich.

**Formular-Auswahl:** Heißt das Feld `form_id`, erscheinen automatisch alle angelegten Formulare zur Auswahl (für `form.html.twig`).

#### 6. Media / Image (Medien-Auswahl)
```json
{
  "name": "image",
  "type": "media",
  "label": "Bild",
  "required": false
}
```
Alternative: `"type": "image"`

Zeigt ein Dropdown mit allen Dateien aus der Mediathek an (inkl. Ordnerpfad).

## Beispiel: Element-Typ "Text mit Bild"

### 1. Element-Typ anlegen

**Admin** → **Element-Typen** → **Element-Typ erstellen**

```json
[
  {
    "name": "headline",
    "type": "text",
    "label": "Überschrift"
  },
  {
    "name": "text",
    "type": "richtext",
    "label": "Text"
  },
  {
    "name": "image_id",
    "type": "media",
    "label": "Bild"
  },
  {
    "name": "image_position",
    "type": "choice",
    "label": "Bildposition",
    "choices": {
      "Links vom Text": "left",
      "Rechts vom Text": "right",
      "Über dem Text": "top",
      "Unter dem Text": "bottom"
    }
  }
]
```

**Template**: `text_with_image.html.twig`

### 2. Template

`templates/element_types/text_with_image.html.twig` ist bereits vorhanden. Ein eigenes Template ist nach demselben Muster aufgebaut:

```twig
{% set media = get_media(data.image_id ?? null) %}

<div class="mein-element">
  {% if data.headline ?? null %}
    <h2>{{ data.headline }}</h2>
  {% endif %}

  {% if media %}
    <img src="{{ media.url }}" alt="{{ media.alt }}" class="img-fluid">
  {% endif %}

  {{ (data.text ?? '')|rich_text }}
</div>
```

### 3. Element verwenden

1. **Elemente** → **Element erstellen**
2. Element-Typ und Seite auswählen (ohne Seite erscheint das Element auf der Startseite) und speichern
3. Element **bearbeiten**: Jetzt erscheinen die Felder des gewählten Typs
4. Felder ausfüllen, **Veröffentlicht** aktivieren und speichern

## Beispiel: Accordion

Das Accordion-Element hat 5 feste Item-Felder (keine JSON-Struktur):

```json
[
  {
    "name": "headline",
    "type": "text",
    "label": "Überschrift (optional)",
    "required": false
  },
  {
    "name": "keep_open",
    "type": "checkbox",
    "label": "Mehrere Panels gleichzeitig öffnen",
    "required": false
  },
  {
    "name": "item1_title",
    "type": "text",
    "label": "Item 1 - Titel",
    "required": false
  },
  {
    "name": "item1_content",
    "type": "textarea",
    "label": "Item 1 - Inhalt",
    "required": false
  },
  {
    "name": "item2_title",
    "type": "text",
    "label": "Item 2 - Titel",
    "required": false
  },
  {
    "name": "item2_content",
    "type": "textarea",
    "label": "Item 2 - Inhalt",
    "required": false
  }
  // ... bis item5
]
```

## Zugriff auf Daten im Template

### Einfache Felder
```twig
{{ data.headline ?? '' }}
{{ (data.text ?? '')|rich_text }}
{{ data.show_border ?? false }}
```
`rich_text` gibt HTML aus dem Trix-Editor unverändert aus. Reiner Text wird escaped und erhält Zeilenumbrüche.

### Media-Felder
```twig
{% set media = get_media(data.image_id ?? null) %}
{% if media %}
  <img src="{{ media.url }}" alt="{{ media.alt }}">
{% endif %}
```
Kurzform nur für die URL: `media_url(data.image_id ?? null)`

### Repository-Zugriff
Verfügbar für `Form`, `Media`, `News`, `Page` und `Person`:
```twig
{% set team = repository('Person').findPublished() %}
{% set news = repository('News').findPublished(5) %}
```

## Struktur

```
src/
├── Controller/
│   └── Admin/              # EasyAdmin CRUD-Controller
├── Entity/                 # Doctrine Entities
├── EventListener/          # Event Subscribers
├── Form/                   # Custom Form Types
├── Repository/             # Doctrine Repositories
└── Twig/                   # Twig-Funktionen und -Filter

templates/
├── element_types/          # Element-Templates
├── page/                   # Seiten-Templates
├── news/                   # News-Templates
└── admin/                  # Admin-Customizations

public/
├── uploads/                # Hochgeladene Dateien
├── trix-integration.js     # Trix-Editor Integration
└── admin-media-dragdrop.js # Mediathek Drag & Drop
```

## Technische Details

### System
- **PHP**: ab 8.2
- **Symfony**: 6.4
- **EasyAdmin**: 4.27
- **Datenbank**: SQLite
- **Rich-Text-Editor**: Trix 2.0.8

### Datenstruktur

**Element.data** (JSON):
```json
{
  "headline": "Meine Überschrift",
  "text": "<p>Formatierter Text</p>",
  "image_id": 42,
  "alignment": "center"
}
```

Media-IDs werden als Integer gespeichert und im Template mit `get_media(id)` aufgelöst.

## Tipps & Best Practices

### 1. Feld-Namen
- Verwende `snake_case` für technische Namen
- Sprechende Labels für die Nutzer

### 2. Required-Felder
- Nur wirklich notwendige Felder als `required: true` markieren
- Fehlende Felder im Template mit `?? ''` oder `?? null` abfangen

### 3. Media-Felder
- Immer prüfen ob Media-ID existiert: `{% if media %}` nach `get_media(...)`
- Fallback-Bild oder Platzhalter vorsehen

### 4. Choice-Felder
- Kurze Werte als Keys (werden im JSON gespeichert)
- Sprechende Labels als Values

### 5. Templates
- Template-Name sollte dem Element-Type entsprechen
- Konsistente CSS-Klassen verwenden
- Bootstrap 5 ist bereits eingebunden

## Support

Bei Fragen oder Problemen:
1. Cache löschen: `php bin/console cache:clear`
2. Log-Dateien prüfen: `var/log/`
3. Browser-Konsole auf JavaScript-Fehler prüfen
