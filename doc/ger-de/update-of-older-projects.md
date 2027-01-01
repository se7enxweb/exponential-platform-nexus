# Ältere Projekte aktualisieren: Exponential Platform Nexus 1.2

Diese Seite ist die deutsche Fassung des Abschnitts "Updating an older project" der [Kurzanleitung](../INSTALL.md).

Arbeiten Sie in einer Kopie des Projekts (Entwicklung oder Test), nicht auf dem Live-Server, und bringen Sie das
Ergebnis mit Git auf den Live-Server.

Die Pakete älterer Projekte sind durch ihre Nachfolger von `se7enxweb` ersetzt. Bei `composer update` nimmt Symfony
Flex deshalb die Dateien der alten Pakete aus dem Projekt und schreibt die der neuen hinein. Dabei ändert es `.env`,
`.gitignore`, `config/bundles.php` und weitere Dateien, und eigene Einträge können verloren gehen.
Die Schritte sind bei einem `composer update` eines Projekts der Linie 1.2 nötig, solange noch Pakete ersetzt werden.
Zeigt `git status` in Schritt 2 nur `composer.lock` und `symfony.lock`, wurde nichts ersetzt: Lassen Sie die Schritte 3
und 4 aus.

1. Committen Sie Ihre eigenen Dateien, aber keine Datenbanken und keine hochgeladenen Dateien. Übernehmen Sie dann die
   Anforderungen der neuen Version in Ihre `composer.json` und committen Sie auch das. Lassen Sie Namen weg, die es in Ihrem
   Projekt nicht gibt: Meldet Git "pathspec ... did not match", hat es nichts getan. Wiederholen Sie den Befehl dann
   ohne diesen Namen.
   ```bash
   git status
   git add .env .env.dev .gitignore composer.json composer.lock symfony.lock config src templates assets translations
   git commit -m "Vor der Aktualisierung"
   # composer.json bearbeiten (Zeilen für Projekte aus v1.2.0.8: siehe unter den Schritten)
   git commit -m "composer.json der neuen Version" composer.json
   ```
2. Aktualisieren Sie, vorerst ohne die Skripte, und sehen Sie sich die Änderungen an:
   ```bash
   composer update --no-scripts
   git status
   git diff
   ```
3. Holen Sie Ihre Dateien zurück. Damit gilt auch wieder Ihr eigenes `APP_SECRET`: Flex hängt ein weiteres an das Ende
   von `.env` an, und das letzte zählt. Lassen Sie auch hier Namen weg, die es in Ihrem Projekt nicht gibt: Meldet Git
   "pathspec ... did not match", hat es nichts zurückgeholt. Wiederholen Sie den Befehl dann ohne diesen Namen.
   ```bash
   git checkout HEAD -- .env .env.dev .gitignore config src
   ```
4. Von den neuen Dateien braucht das Projekt nur `config/packages/synergy.yaml`. Lassen Sie sich die übrigen anzeigen (in
   Bash):
   ```bash
   new='assets config public/favicon.ico public/favicon.png src templates translations :!config/packages/synergy.yaml'
   git ls-files --others --exclude-standard -- $new
   ```
   Verschieben Sie sie dann in einen Ordner neben dem Projekt:
   ```bash
   to=../added-by-the-update/$(date +%Y%m%d-%H%M%S)
   git ls-files -z --others --exclude-standard -- $new | while IFS= read -r -d '' f; do
       mkdir -p "$to/$(dirname "$f")" && mv "$f" "$to/$f"
   done
   ```
   Darunter sind die Willkommensseite und ihr Seitenlayout (`templates/base.html.twig`,
   `templates/themes/standard/`); sie gehören nicht in ein Nexus-Projekt.

   Flex kann in der Kopie außerdem `public/.htaccess`, `public/index_cluster.php`, `public/index_rest.php` und
   `bin/install-legacy-links` angelegt haben. Git ignoriert diese Dateien. Kopieren Sie sie nicht auf die Live-Website.

   Projekte aus v1.2.0.8 oder älter brauchen außerdem drei Dinge aus v1.2.0.9. Ohne die ersten beiden bricht die
   Konsole mit "Cannot autowire service" ab. Das erste ist diese Datei:
   ```bash
   curl -f -o src/DependencyInjection/CompilerPass/ExponentialMediaInstallerArgumentsPass.php \
     https://raw.githubusercontent.com/se7enxweb/exponential-platform-nexus/v1.2.0.9/src/DependencyInjection/CompilerPass/ExponentialMediaInstallerArgumentsPass.php
   ```
   Das zweite ist diese Zeile in `src/Kernel.php`, unter der Zeile mit `ExponentialInstallerTagPass`:
   ```php
   $container->addCompilerPass(new CompilerPass\ExponentialMediaInstallerArgumentsPass());
   ```
   Das dritte ist diese Zeile in `package.json`, direkt unter `"devDependencies": {`. Ohne sie bricht
   `composer ibexa-assets` mit "item.node is not a function" ab. Fügen Sie nur diese Zeile ein, und behalten Sie den
   Rest Ihrer `package.json`:
   ```json
   "webpack-sources": "^3.6.0",
   ```
   Getestet wurde das mit v1.2.0.8. Projekte aus v1.2.0.0 und v1.2.0.1 haben eine ältere `package.json` und keine
   `yarn.lock`; das Update aus diesen beiden Versionen ist nicht getestet.
5. Schieben Sie den alten Cache beiseite, prüfen Sie die Konsole, lassen Sie die Skripte laufen, bauen Sie das
   Frontend und öffnen Sie eine Seite der Website:
   ```bash
   mv var/cache/prod var/cache/prod.before-update
   [ ! -d var/cache/dev ] || mv var/cache/dev var/cache/dev.before-update
   php bin/console list
   composer install
   yarn install
   yarn build:prod
   composer ibexa-assets
   php bin/console cache:clear
   ```
   Wenn alles stimmt, committen Sie:
   ```bash
   git add .env .env.dev .gitignore composer.json composer.lock symfony.lock package.json yarn.lock
   git add config src templates assets translations
   git commit -m "Pakete aktualisiert"
   ```
6. Holen Sie das Ergebnis auf dem Live-Server mit Git. `symfony.lock` kommt dabei mit, deshalb lässt Flex Ihre Dateien
   dort in Ruhe. Während die Pakete ersetzt werden, kann die Website nicht arbeiten. Schalten Sie deshalb vorher in
   den Wartungsmodus:
   ```bash
   git pull
   composer install --no-scripts
   mv var/cache/prod var/cache/prod.before-update
   [ ! -d var/cache/dev ] || mv var/cache/dev var/cache/dev.before-update
   composer install
   yarn install
   yarn build:prod
   composer ibexa-assets
   php bin/console cache:clear
   git status
   ```

## Wenn Composer die Aktualisierung ablehnt: diese Zeilen übernehmen

In Projekten aus älteren Versionen bricht `composer update` mit "Your requirements could not be resolved" ab, weil ihre
`composer.json` noch Anforderungen enthält, die heutige Pakete nicht mehr erfüllen. Holen Sie die `composer.json` der
aktuellen Version und vergleichen Sie. Ihre eigenen Pakete und Einstellungen bleiben:
```bash
curl -f -o ../composer.new.json https://raw.githubusercontent.com/se7enxweb/exponential-platform-nexus/1.2.0.x/composer.json
diff composer.json ../composer.new.json
```

Projekte aus v1.2.0.8 brauchen diese Änderungen:

| Abschnitt | Änderung |
|---|---|
| `require` | die Zeile `se7enxweb/oss` durch die Zeile `se7enxweb/exponential-platform-dxp` der neuen Datei ersetzen |
| `require` | `"se7enxweb/site-legacy-bundle": "v2.0.0-p3"` |
| `conflict` | die Zeile `ibexa/core` entfernen |

Führen Sie dann noch einmal `composer update --no-scripts` aus.
Die Schritte oben sind mit v1.2.0.8 getestet.

## Wenn Sie schon aktualisiert haben

**Wenn Sie schon aktualisiert und Ihre Dateien nicht zurückgeholt haben**, stehen am Ende von `.env` möglicherweise ein
oder zwei Blöcke mit Standardwerten, und der letzte Wert zählt. Suchen Sie danach:
```bash
grep -nE '###[<>] se7enxweb/(exponential-platform-dxp|synergy) ###' .env
```
Jeder Block reicht von seiner Zeile mit `###>` bis zu seiner Zeile mit `###<`. Vergleichen Sie die Werte darin mit den
gleichen Namen weiter oben in `.env`. Wenn Sie seitdem einen Wert in einem Block geändert haben oder ein Name nur dort
steht, übernehmen Sie ihn nach oben. Löschen Sie dann jeden Block samt seinen beiden Markierungszeilen. Sehen Sie zuerst
nach diesen Namen; sie gelten, wenn weder der Webserver noch `.env.local` sie setzt:
- `APP_ENV`: Der Block setzt `dev`. Eine Live-Website muss in `prod` laufen.
- `MAILER_DSN`: Der Block setzt `null://null`, und die Website verschickt keine E-Mails.
- `APP_SECRET`: Der Wert im Block gilt seit der Aktualisierung. Nach der Reparatur gilt wieder Ihr eigener Wert, und
  angemeldete Benutzer müssen sich eventuell neu anmelden.

Nehmen Sie dann die anderen Änderungen zurück. Flex hat möglicherweise auch Zeilen aus `config/bundles.php` und Dateien
aus `config` entfernt. Ohne sie bricht die Konsole ab, zum Beispiel mit "There is no extension able to load the
configuration". Vergleichen Sie mit Ihrem letzten Commit vor der Aktualisierung; `git log` zeigt seine Nummer:
```bash
git diff <Nummer> -- .gitignore config src
```
Holen Sie zurück, was fehlt, und nehmen Sie die neuen Zeilen heraus. Wenn Sie diese Dateien seitdem nicht geändert haben,
erledigt ein Befehl beides:
```bash
git checkout <Nummer> -- .gitignore config src
```
Ist die Zeile mit `IbexaDoctrineMigrationsBundle` neu, sehen Sie mit
`composer show se7enxweb/exponential-platform-dxp-core` nach, welche Version der Kern hat:
- Ab 4.6.33.10 darf die Zeile bleiben. Die Vorlage hat sie ab v1.2.0.19 auch.
- Mit einem älteren Kern muss sie heraus: Ihr Befehl `ibexa:doctrine:migrations:diff` konnte Migrationen schreiben, die
  Tabellen löschen oder ändern.

Führen Sie Migrationsdateien, die ein älterer Kern erzeugt hat, nicht aus.

Machen Sie dann die Schritte 4 und 5. Wenn Sie die Aktualisierung schon committet haben, zeigt Schritt 4 die neuen Dateien
nicht an. Dieser Befehl zeigt sie, mit `$new` aus Schritt 4; verschieben Sie die, die nicht von Ihnen sind:
```bash
git diff --name-only --diff-filter=A <Nummer> -- $new
```

Behalten Sie die neue `symfony.lock` und committen Sie sie. Mit ihr fügt Flex die Blöcke nicht noch einmal ein.
