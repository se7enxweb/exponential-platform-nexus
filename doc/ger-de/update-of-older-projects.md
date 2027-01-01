# Ältere Projekte aktualisieren: Exponential Platform Nexus 1.1

Diese Seite ist die deutsche Fassung des Abschnitts "Updating an older project" der [Kurzanleitung](../INSTALL.md).

Arbeiten Sie in einer Kopie des Projekts (Entwicklung oder Test), nicht auf dem Live-Server, und bringen Sie das
Ergebnis mit Git auf den Live-Server. Committen Sie vorher Ihre eigenen Dateien, aber keine Datenbanken und keine
hochgeladenen Dateien.

Aktualisieren Sie die Pakete, vorerst ohne die Skripte:
```bash
composer update --no-scripts
```

## Wenn Composer die Aktualisierung ablehnt: diese Zeilen übernehmen

In Projekten aus älteren Versionen bricht `composer update` mit "Your requirements could not be resolved" ab, weil ihre
`composer.json` noch Anforderungen enthält, die heutige Pakete nicht mehr erfüllen. Holen Sie die `composer.json` der
aktuellen Version und vergleichen Sie. Ihre eigenen Pakete und Einstellungen bleiben:
```bash
curl -f -o ../composer.new.json https://raw.githubusercontent.com/se7enxweb/exponential-platform-nexus/1.1.0.x/composer.json
diff composer.json ../composer.new.json
```

Projekte aus v1.1.0.16 brauchen diese Zeilen der neuen Datei:

| Abschnitt | Zeilen |
|---|---|
| `require` | `se7enxweb/twig` |
| `conflict` | `twig/twig`, `twig/intl-extra`, `php-http/client-common` |
| `config`, `audit`, `ignore` | die Einträge, die in Ihrer Datei fehlen |
| `config`, `policy`, `advisories`, `ignore-id` | die Einträge, die in Ihrer Datei fehlen |

Übernehmen Sie die Zeilen aus `require` und `conflict` zusammen mit den Einträgen: Diese nennen Korrekturen, die erst das
neue `se7enxweb/twig` enthält.

Führen Sie dann noch einmal `composer update --no-scripts` aus.

## Nach der Aktualisierung

Lassen Sie die Skripte laufen, bauen Sie Website und Administration und öffnen Sie von beiden
eine Seite:
```bash
composer install
yarn install
yarn build:prod
yarn ez
php bin/console cache:clear
```
Getestet mit v1.1.0.16; es ändern sich nur `composer.json` und `composer.lock`.
