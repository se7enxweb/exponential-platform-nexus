. walk/lib.sh
# Nexus 1.1 and 1.2 with the newest tag package: a new project of the coming release, or the release before with the update command
composer config -g github-oauth.github.com "$GH_TOKEN" 2>/dev/null; C="php bin/console"; S=$(openssl rand -hex 16); echo "::add-mask::$S"
[ "$KIND_" = new ] && REF=$BRANCH || REF=$RELEASE
if [ "$LINE" = 1.1 ]; then ENVIRONMENT=prod; SCHEMA=ezplatform:graphql:generate-schema; ADMIN=ez; else ENVIRONMENT=dev; SCHEMA=ibexa:graphql:generate-schema; ADMIN=ibexa; fi
r git clone -q --depth 1 -b "$REF" https://github.com/se7enxweb/exponential-platform-nexus.git platform || exit 1; cd "$P"; git log -1 --format='project %H'
r composer install --no-progress --no-scripts || exit 1
{ echo "APP_ENV=$ENVIRONMENT"; echo SERVER_ENVIRONMENT=dev; echo "APP_SECRET=$S"; echo 'DATABASE_URL="sqlite:///%kernel.project_dir%/var/data_%kernel.environment%.db"'; echo MESSENGER_TRANSPORT_DSN=sync://; echo SEARCH_ENGINE=legacy; } > .env.local
r $C assets:install --symlink --relative public; r $C ezpublish:legacy:assets_install --symlink --relative --force public; r $C ezpublish:legacybundles:install_extensions --relative; r $C ngsite:symlink:project; r $C ngsite:symlink:legacy
[ ! -f bin/create_install_symlinks.php ] || r php bin/create_install_symlinks.php
autoloads() { $C ezpublish:legacy:script bin/php/ezpgenerateautoloads.php >"$RUNNER_TEMP/autoloads" 2>&1; echo "autoloads: exit $?"; }; autoloads
r $C exponential:install exponential-media --no-interaction; r $C lexik:jwt:generate-keypair --skip-if-exists; r $C $SCHEMA
command -v yarn >/dev/null || npm install -g yarn@1 >/dev/null 2>&1; r yarn install --non-interactive --silent; r yarn build:$ENVIRONMENT; r $C bazinga:js-translation:dump public/assets --merge-domains
r yarn $ADMIN; r $C cache:clear
pages() {
    PHP_CLI_SERVER_WORKERS=4 php -d memory_limit=1G -d display_errors=0 -d output_buffering=65536 -d variables_order=EGPCS -d max_execution_time=300 -S 127.0.0.1:8003 -t public ../walk/router-platform.php >"$RUNNER_TEMP/server" 2>&1 & local p=$! u s; sleep 3
    for u in / /adminui/login /legacy_admin/user/login; do s=$(curl -s -L -o "$RUNNER_TEMP/page" -m 280 -w '%{http_code}' "http://127.0.0.1:8003$u"); result "$1: $u" "$s $(tr '\n' ' ' <"$RUNNER_TEMP/page" | grep -o '<title>[^<]*' | head -1 | cut -c8-90)"; [ "$s" = 200 ] || FAILED=1; done
    pkill -P $p; kill $p; sleep 1; grep -hE 'CRITICAL|Uncaught' "$RUNNER_TEMP/server" var/log/*.log 2>/dev/null | cut -c1-400 | sort -u | head -4
}
have() { php -r '$n=[]; foreach (json_decode(file_get_contents("composer.lock"),true)["packages"] as $p) if (in_array($p["name"],["se7enxweb/eztags","se7enxweb/exponential","se7enxweb/email-validator","se7enxweb/layouts-core"])) $n[]=$p["name"]." ".$p["version"]; echo implode(", ",$n);'; }
result "$KIND_ project of $REF" "$(have)"; pages "$KIND_ project"
if [ "$KIND_" = update ]; then
    cat composer.lock > "$RUNNER_TEMP/before.lock"; r composer update --no-progress se7enxweb/eztags; result "after the command of the notes" "$(have)"; autoloads
    changed=$(php -r '$n=function($f){$r=[]; foreach(json_decode(file_get_contents($f),true)["packages"] as $p)$r[$p["name"]]=$p["version"];return $r;}; $a=$n($argv[1]);$b=$n("composer.lock"); echo implode(",",array_keys(array_diff_assoc($a,$b)+array_diff_assoc($b,$a)));' "$RUNNER_TEMP/before.lock"); result "packages the command changed" "$changed"; [ "$changed" = se7enxweb/eztags ] || FAILED=1
    r $C cache:clear; pages "after the update"
fi
composer show --locked se7enxweb/eztags | grep -q '^versions.*2\.4\.38' || { result "tag package" "not 2.4.38"; FAILED=1; }
composer audit --locked --abandoned=ignore >"$RUNNER_TEMP/a" 2>&1; s=$?; result "audit" "exit $s"; [ $s = 0 ] || { FAILED=1; grep -E 'Package |Advisory ID' "$RUNNER_TEMP/a"; }
exit $FAILED
