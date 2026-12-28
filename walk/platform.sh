. walk/lib.sh
export APP_ENV=prod
[ "$KIND" = nexus ] && { N=se7enxweb/exponential-platform-nexus; V=$NEXUS_VERSION; } || { N=se7enxweb/exponential-platform-legacy; V=$LEGACY_VERSION; }
if [ "$GET" = clone ]; then
    r git clone -q -c advice.detachedHead=false -b "v$V" "https://github.com/$N.git" platform || exit 1; cd "$P"
    r composer install --no-progress || exit 1
else
    r composer create-project --no-progress "$N" platform "$V" || exit 1; cd "$P"
fi
composer show 2>/dev/null | grep -E "^(se7enxweb/(exponential-platform|layouts|.*xmltext|.*enhanced-link|legacy-bridge|site-bundle|open-graph)|netgen/(layouts|open-graph))" | awk '{print "package", $1, $2}'
if [ "$DB" = mysql ]; then
    v=mariadb-$(sql 'select version()' | cut -d- -f1); url="mysql://root:$DB_PW@127.0.0.1:3306/site?serverVersion=$v&charset=utf8mb4"
else v=17; url="postgresql://site:$DB_PW@127.0.0.1:5432/site?serverVersion=17&charset=utf8"; fi
secret=$(openssl rand -hex 16); echo "::add-mask::$secret"
{ [ "$KIND" = nexus ] && echo SERVER_ENVIRONMENT=local
  echo "APP_ENV=prod"; echo "APP_SECRET=$secret"; echo "DATABASE_URL=\"$url\""; echo "DATABASE_VERSION=$v"; } > .env.local
S="ibexa:
    shared_database:
        exponential_root: $X"
C="php bin/console"
if [ "$KIND" = nexus ]; then
    printf 'imports:\n    - { resource: prod.yaml }\n\n%s\n' "$S" > config/app/server/local.yaml
else
    printf '%s\n' "$S" > config/packages/shared_database.yaml
    r $C cache:clear; echo "--- before the two changes"; r $C exponential:settings:show; grep -nE 'var_dir|languages' config/packages/ibexa.yaml
    [ "$ADMIN_LANGUAGES" = keep ] || sed -i -E '/^ *languages: \[eng-GB\] *$/d' config/packages/ibexa_admin_ui.yaml
    sed -i -E '/^ *(var_dir: var\/site|languages: \[eng-GB\]) *$/d' config/packages/ibexa.yaml; echo "--- after"; grep -nE 'var_dir|languages' config/packages/ibexa.yaml
fi
r $C cache:clear; r $C exponential:settings:show
r $C exponential:database:adopt; r $C exponential:database:adopt --apply --backup-exists --no-interaction; r $C exponential:database:adopt
r $C cache:clear
if [ "$LAYOUTS" = 1 ]; then
    cp -r config "$RUNNER_TEMP/config-before"
    # the recipes of the branch under test, instead of the published ones
    python3 - <<'Y'
import json
c = json.load(open('composer.json')); e = c['extra']['symfony']['endpoint']
c['extra']['symfony']['endpoint'] = [x.replace('/sevenx-recipes/master/', '/sevenx-recipes/layouts-ibexa-keeps-its-bundle/') for x in e]
json.dump(c, open('composer.json', 'w'), indent=4)
Y
    # what composer runs after the command, with the compiled container of the old packages
    r composer require -W "se7enxweb/layouts-core:~1.4.16" "se7enxweb/layouts-ibexa:~1.4.11" "netgen/layouts-ibexa-site-api:~1.4.0"
    echo "--- real changes in config"; diff -r "$RUNNER_TEMP/config-before" config
    r mv var/cache/prod "$RUNNER_TEMP/cache-before"
    r $C cache:clear; r composer run-script post-update-cmd
    cp ../walk/legacy/layouts.yaml config/packages/layouts.yaml; mkdir -p templates/themes/standard/content
    cp ../walk/legacy/layouts_page.html.twig templates/themes/standard/; cp ../walk/legacy/page.html.twig templates/themes/standard/content/
    r $C exponential:database:adopt; r $C cache:clear
fi
r yarn install >"$RUNNER_TEMP/yarn.log" 2>&1; tail -n 4 "$RUNNER_TEMP/yarn.log"
r $C assets:install --symlink --relative public
if [ "$KIND" = nexus ]; then r yarn build:prod >"$RUNNER_TEMP/build.log" 2>&1; else r yarn encore production >"$RUNNER_TEMP/build.log" 2>&1; fi; tail -n 12 "$RUNNER_TEMP/build.log"
[ "$KIND" = nexus ] && r composer ibexa-assets
[ "$KIND" = legacy ] && r $C cache:clear
exit $FAILED
