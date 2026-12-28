. walk/lib.sh
# the steps of the README of a line, its pages, and a package that is removed again
composer config -g github-oauth.github.com "$GH_TOKEN" 2>/dev/null
C="php bin/console"; v=mariadb-$(sql 'select version()' | cut -d- -f1); secret=$(openssl rand -hex 16); echo "::add-mask::$secret"
environment() {
    cp .env .env.local
    sed -i -E "/^(APP_SECRET|DATABASE_URL|DATABASE_VERSION|MESSENGER_TRANSPORT_DSN)=/d" .env.local
    { echo "APP_SECRET=$secret"; echo "DATABASE_URL=\"mysql://root:$DB_PW@127.0.0.1:3306/site?serverVersion=$v&charset=utf8mb4\""; echo "DATABASE_VERSION=$v"; echo "MESSENGER_TRANSPORT_DSN=sync://"; } >> .env.local
}
case $LINE in legacy*) REPO=exponential-platform-legacy;; *) REPO=exponential-platform-nexus;; esac
[ "$START" = previous ] && REF=$PREVIOUS || REF=$RELEASE
git ls-remote "https://github.com/se7enxweb/$REPO.git" "refs/heads/$REF" "refs/tags/$REF"
# the project from Packagist: a new one with the number of the README's command, the release before with its own number
created() {
    local v=$1; [ "$START" = previous ] && v=$REF
    composer create-project --no-progress "se7enxweb/$REPO:$v" platform >"$RUNNER_TEMP/create" 2>&1; local e=$? got
    got=$(grep -oE "Installing se7enxweb/$REPO \([^)]*\)" "$RUNNER_TEMP/create" | head -1 | sed 's/.*(//; s/[):].*//')
    result "create-project $v" "exit $e, version $got"; [ $e = 0 ] || { tail -30 "$RUNNER_TEMP/create"; return 1; }
    [ "$got" = "$REF" ] || { result "expected version" "$REF"; FAILED=1; }
}
VERSION=${REF#release-}; VERSION=${VERSION#v}
case $LINE in
legacy-5)
    created "~5.0.3.2" "$VERSION" || exit 1; cd "$P"; environment
    r $C exponential:install --no-interaction exponential-oss
    r yarn install --silent; r yarn build
    r $C assets:install --symlink --relative public; r $C ezpublish:legacy:assets_install --symlink --relative public
    r $C ezpublish:legacybundles:install_extensions --relative; $C ezpublish:legacy:script bin/php/ezpgenerateautoloads.php >/dev/null 2>&1; echo "exit $?"
    r yarn ibexa:build; r $C lexik:jwt:generate-keypair; r $C cache:clear;;
legacy-6)
    created "~6.0.0.0" "$VERSION" || exit 1; cd "$P"; environment
    r $C exponential:install --no-interaction exponential-oss
    r $C assets:install --symlink --relative public; r $C ezpublish:legacy:assets_install --symlink --relative --force public
    r $C ezpublish:legacybundles:install_extensions --relative; $C ezpublish:legacy:script bin/php/ezpgenerateautoloads.php >/dev/null 2>&1; echo "exit $?"
    r $C lexik:jwt:generate-keypair --skip-if-exists
    r yarn install --silent; r composer run-script ibexa-assets; r yarn build; r yarn ibexa:build; r $C cache:clear;;
nexus-1.3)
    r composer create-project --no-install --no-scripts --no-progress "se7enxweb/exponential-platform-nexus:$REF" platform || exit 1; cd "$P"
    r composer install --no-progress; environment
    r $C exponential:install exponential-media --no-interaction
    r yarn install --silent; r yarn build:dev
    r $C assets:install --symlink --relative public; r yarn ibexa:build
    r $C lexik:jwt:generate-keypair; r $C ibexa:graphql:generate-schema; r $C cache:clear;;
nexus-6)
    r composer create-project --no-install --no-scripts --no-progress "se7enxweb/exponential-platform-nexus:$REF" platform || exit 1; cd "$P"; environment
    r composer install --no-scripts --no-progress; r php bin/install-legacy-links
    r $C exponential:install exponential-media --no-interaction
    r $C assets:install --symlink --relative public; r $C ezpublish:legacy:assets_install --symlink --relative --force public
    r $C ezpublish:legacybundles:install_extensions --relative; r $C ngsite:symlink:project; $C ezpublish:legacy:script bin/php/ezpgenerateautoloads.php >/dev/null 2>&1; echo "exit $?"
    r $C cache:clear; r yarn install --silent; r composer run-script ibexa-assets; r yarn build:dev;;
esac
composer show 2>/dev/null | grep -E "^se7enxweb/(exponential-platform-dxp-core|synergy|layouts-core) " | awk '{print "package", $1, $2}'
DASH_BASE=/admin; case $LINE in nexus*) DASH_BASE=/adminui;; esac
pages() {
    PHP_CLI_SERVER_WORKERS=4 php -d memory_limit=1G -d display_errors=0 -d output_buffering=65536 -d variables_order=EGPCS -d max_execution_time=300 -S 127.0.0.1:8003 -t public ../walk/router-platform.php >"$RUNNER_TEMP/dash.log" 2>&1 & local p=$! u s; sleep 2
    for u in / $DASH_BASE/login /legacy_admin/user/login; do s=$(curl -s -L -o "$RUNNER_TEMP/page" -m 280 -w '%{http_code}' "http://127.0.0.1:8003$u"); result "$1: $u" "$s $(tr '\n' ' ' <"$RUNNER_TEMP/page" | grep -o '<title>[^<]*' | head -1 | cut -c8-90)"; [ "$s" = 200 ] || FAILED=1; done
    pkill -P $p; kill $p; sleep 1
    grep -hE 'CRITICAL|Uncaught' "$RUNNER_TEMP/dash.log" var/log/*.log 2>/dev/null | grep -oE '(Uncaught PHP|CRITICAL).{0,420}' | sort | uniq -c | sort -rn | head -4
}
pages "as in the README"
sed -i 's/^APP_ENV=.*/APP_ENV=prod/' .env.local; case $LINE in nexus*) r yarn build:prod;; esac; r $C cache:clear; pages "in prod"
audit() { composer audit --locked --no-dev --abandoned=ignore >"$RUNNER_TEMP/a" 2>&1; local s=$?; result "$1, audit" "exit $s"; [ $s = 0 ] || { FAILED=1; grep -E 'Package |Advisory ID|Reason|ignored' "$RUNNER_TEMP/a" | cut -c1-200; }; }
have() { php -r '$n=[]; foreach (json_decode(file_get_contents("composer.lock"),true)["packages"] as $p) if (in_array($p["name"],["egulias/email-validator","masterminds/html5","league/commonmark","api-platform/core","php-http/client-common","php-http/message","se7enxweb/eztags","se7enxweb/exponential","se7enxweb/exponential-platform-dxp-core"])) $n[]=$p["name"]." ".$p["version"].($p["name"]=="se7enxweb/exponential"?"#".substr($p["source"]["reference"],0,10):""); echo implode(", ",$n);'; }
result "packages at the start" "$(have)"
if [ "$START" = previous ]; then
    # the update command of the release notes, with the project's own scripts
    r composer update --no-progress $COMMAND; result "packages after the command of the notes" "$(have)"
    r $C cache:clear; audit "after the update"; php ../walk/addresses.php || FAILED=1
    pages "after the update"; exit $FAILED
fi
audit "new project"; php ../walk/addresses.php || FAILED=1
F=$FAILED; echo "failed so far: $F"
again() { # a bundle with templates comes and goes
    composer config repositories.walk path ../walk/bundle; export COMPOSER_MIRROR_PATH_REPOS=1; r composer require --no-progress "walk/moved-bundle:1.0.0"; result "$1, bundle registered" "$(grep -c MovedBundle config/bundles.php)"
    ls -ld vendor/walk/moved-bundle; r $C cache:clear; ls var/cache/prod | grep -E 'Container\.php$'
    composer remove --no-progress walk/moved-bundle >"$RUNNER_TEMP/remove.log" 2>&1; s=$?; result "$1, package removed" "exit $s"; grep -vE '^\{|Deprecat|Linked' "$RUNNER_TEMP/remove.log" | tail -25 | cut -c1-240
    ls -d vendor/walk/moved-bundle 2>/dev/null
    $C about >"$RUNNER_TEMP/about.log" 2>&1; result "$1, a command afterwards" "exit $?"
}
cmp ../walk/install-legacy-links bin/install-legacy-links && echo "the script is part of the release"; r php -l bin/install-legacy-links
again "first time"; [ $s = 0 ] || F=1
again "a second time"; [ $s = 0 ] || F=1
pages "at the end"; [ $FAILED = 0 ] || F=1
exit $F
