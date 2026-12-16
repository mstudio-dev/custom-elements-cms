# Anleitung: Element Type "Text mit Bild" erstellen

## 1. Neuen Element Type im Backend anlegen

Gehe zu **Element-Typen** → **Element-Typ erstellen** und fülle folgende Felder aus:

### Name
```
text_with_image
```

### Label
```
Text mit Bild
```

### Fields (JSON)
```json
[
  {
    "name": "headline",
    "label": "Überschrift",
    "type": "text"
  },
  {
    "name": "text",
    "label": "Text",
    "type": "richtext"
  },
  {
    "name": "image_id",
    "label": "Bild",
    "type": "media"
  },
  {
    "name": "image_position",
    "label": "Bildposition",
    "type": "choice",
    "choices": {
      "Links": "left",
      "Rechts": "right",
      "Oben": "top",
      "Unten": "bottom"
    }
  },
  {
    "name": "alt_text",
    "label": "Alt-Text",
    "type": "text"
  }
]
```

### Template-Datei
Wähle: `text_with_image.html.twig`

## 2. Element erstellen

1. **Elemente** → **Element erstellen**
2. Als Element-Typ **Text mit Bild** wählen und speichern
3. Das Element bearbeiten: Jetzt erscheinen die Felder Überschrift, Text, Bild (Auswahl aus der Mediathek), Bildposition und Alt-Text
4. **Veröffentlicht** aktivieren und speichern

Bleibt der Alt-Text leer, wird der Alt-Text aus der Mediathek verwendet.

## 3. Bildpositionen

- `"left"` - Bild links, Text rechts
- `"right"` - Bild rechts, Text links
- `"top"` - Bild über dem Text
- `"bottom"` - Bild unter dem Text

## 4. Responsive Verhalten

Auf mobilen Geräten (< 768px) wird das Layout automatisch 
zu einer vertikalen Darstellung (Bild oben, Text unten).
