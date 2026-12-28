. walk/lib.sh
R=https://raw.githubusercontent.com/se7enxweb/sevenx-recipes/layouts-ibexa-keeps-its-bundle/se7enxweb/exponential-platform-dxp/1.2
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
if [ "$OWN" = 1 ]; then
    r $C exponential:install --no-interaction; r $C cache:clear
elif [ "$KIND" = nexus ]; then
    printf 'imports:\n    - { resource: prod.yaml }\n\n%s\n' "$S" > config/app/server/local.yaml
else
    printf '%s\n' "$S" > config/packages/shared_database.yaml
    r $C cache:clear; echo "--- before the two changes"; r $C exponential:settings:show; grep -nE 'var_dir|languages' config/packages/ibexa.yaml
    [ "$ADMIN_LANGUAGES" = keep ] || sed -i -E '/^ *languages: \[eng-GB\] *$/d' config/packages/ibexa_admin_ui.yaml
    sed -i -E '/^ *(var_dir: var\/site|languages: \[eng-GB\]) *$/d' config/packages/ibexa.yaml; echo "--- after"; grep -nE 'var_dir|languages' config/packages/ibexa.yaml
fi
if [ "$OWN" != 1 ]; then
r $C cache:clear; r $C exponential:settings:show
r $C exponential:database:adopt; r $C exponential:database:adopt --apply --backup-exists --no-interaction; r $C exponential:database:adopt
r $C cache:clear
fi
if [ "$LAYOUTS" = 1 ]; then
    cp -r config "$RUNNER_TEMP/config-before"
    # the recipes of the branch under test, instead of the published ones
    python3 - <<'Y'
import json
c = json.load(open('composer.json')); e = c['extra']['symfony']['endpoint']
c['extra']['symfony']['endpoint'] = [x.replace('/sevenx-recipes/master/', '/sevenx-recipes/layouts-ibexa-keeps-its-bundle/') for x in e]
json.dump(c, open('composer.json', 'w'), indent=4)
Y
    L='se7enxweb/layouts-core:~1.4.16 se7enxweb/layouts-ibexa:~1.4.11 netgen/layouts-ibexa-site-api:~1.4.0'
    if [ "$EXISTING" = 1 ]; then # a project made before the change of the recipe
        r composer require --no-scripts -W $L
        r rm -f var/cache/prod/App_KernelProdContainer.php
        r composer run-script post-update-cmd
    else
        curl -fsSL "$R/bin/install-legacy-links" > bin/install-legacy-links
        r composer require -W $L
        echo "--- a container of another user"; o=$RUNNER_TEMP/other; mkdir -p $o/bin $o/var/cache/prod $o/vendor/composer; cp bin/install-legacy-links $o/bin/
        touch -d '1 hour ago' $o/var/cache/prod/App_KernelProdContainer.php $o/var/cache/prod/other.php; echo '{}' > $o/vendor/composer/installed.json; sudo chown -R root:root $o/var; sudo chmod -R go-w $o/var
        r php $o/bin/install-legacy-links; ls -l $o/var/cache/prod
    fi
    echo "--- real changes in config"; diff -r "$RUNNER_TEMP/config-before" config
    cp ../walk/legacy/layouts.yaml config/packages/layouts.yaml; mkdir -p templates/themes/standard/content
    cp ../walk/legacy/layouts_page.html.twig templates/themes/standard/; cp ../walk/legacy/page.html.twig templates/themes/standard/content/
    r $C exponential:database:adopt; r $C cache:clear
fi
r yarn install >"$RUNNER_TEMP/yarn.log" 2>&1; tail -n 4 "$RUNNER_TEMP/yarn.log"
r $C assets:install --symlink --relative public
if [ "$KIND" = nexus ]; then r yarn build:prod >"$RUNNER_TEMP/build.log" 2>&1; else r yarn encore production >"$RUNNER_TEMP/build.log" 2>&1; fi; tail -n 12 "$RUNNER_TEMP/build.log"
[ "$KIND" = nexus ] && r composer ibexa-assets
[ "$KIND" = legacy ] && r $C cache:clear
if [ -n "$CORE_PR" ]; then
    dash() {
        PHP_CLI_SERVER_WORKERS=4 php -d memory_limit=1G -d display_errors=0 -d output_buffering=65536 -d variables_order=EGPCS -d max_execution_time=300 -S 127.0.0.1:8003 -t public ../walk/router-platform.php >"$RUNNER_TEMP/dash.log" 2>&1 & local p=$!; sleep 2
        r python3 ../walk/dash.py "$1" "$2"; pkill -P $p; kill $p; sleep 1
        grep -ohE "Uncaught PHP Exception[^{]{0,260}" "$RUNNER_TEMP/dash.log" var/log/*.log 2>/dev/null | sort | uniq -c | tail -4; : > "$RUNNER_TEMP/dash.log"; for l in var/log/*.log; do [ -f "$l" ] && : > "$l"; done
    }
    F=config/packages/ibexa_admin_ui.yaml; export DASH_USER=testadmin DASH_PW=$TEST_PW
    if [ "$OWN" = 1 ]; then
        export DASH_USER=admin DASH_PW=publish; echo "languages of the database: $(sql 'select locale from ezcontent_language' | tr '\n' ' ')"
        dash "as installed" 200
        sed -i 's/languages: \[eng-GB\]/languages: [eng-GB, pol-PL]/' $F; r $C cache:clear
    fi
    grep -n 'languages: ' $F; dash "with a language the database does not have" 500
    curl -fsSL "https://github.com/se7enxweb/core/pull/$CORE_PR.diff" > "$RUNNER_TEMP/core.diff"; V=vendor/se7enxweb/exponential-platform-dxp-core
    filterdiff -p1 -i 'src/lib/*' "$RUNNER_TEMP/core.diff" > "$RUNNER_TEMP/lib.diff"; filterdiff -p1 -i 'src/bundle/*' "$RUNNER_TEMP/core.diff" > "$RUNNER_TEMP/bundle.diff"
    echo "--- only the search is changed"; r patch -p1 -d $V -i "$RUNNER_TEMP/lib.diff"; r $C cache:clear; dash "the same, with the changed search" 200
    [ "$OWN" = 1 ] || { r patch -p1 -d $V -i "$RUNNER_TEMP/bundle.diff"; r $C cache:clear; r $C exponential:settings:show; }
    echo "--- the released search and the recipe under test"; r patch -R -p1 -d $V -i "$RUNNER_TEMP/lib.diff"; curl -fsSL "$R/$F" > $F; r $C cache:clear; dash "with the recipe under test" 200
fi
exit $FAILED
