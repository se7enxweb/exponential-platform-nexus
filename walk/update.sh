. walk/lib.sh
# an existing Platform Legacy project of the release before, with the packages it had then, and the documented update
U="se7enxweb/exponential-platform-dxp-core php-http/client-common php-http/message"
show() { echo "$1: $(for p in $U; do composer show --locked "$p" 2>/dev/null | awk -v p=$p '/^versions/{print p, $NF}'; done | tr '\n' ' ')"; }
V() { composer show --locked "$1" 2>/dev/null | awk '/^versions/{print $NF}'; }
r composer create-project --no-install --no-scripts --no-progress se7enxweb/exponential-platform-legacy platform 4.6.23.16 || exit 1
cd "$P"
export COMPOSER_NO_SECURITY_BLOCKING=1
r composer update --no-progress --with se7enxweb/exponential-platform-dxp-core:4.6.33.5 --with php-http/client-common:2.7.2 || exit 1
unset COMPOSER_NO_SECURITY_BLOCKING
show "before"; result "core before" "$(V se7enxweb/exponential-platform-dxp-core)"
secret=$(openssl rand -hex 16); echo "::add-mask::$secret"; v=mariadb-$(sql 'select version()' | cut -d- -f1)
{ echo "APP_ENV=prod"; echo "APP_SECRET=$secret"; echo "DATABASE_URL=\"mysql://root:$DB_PW@127.0.0.1:3306/site?serverVersion=$v&charset=utf8mb4\""; echo "DATABASE_VERSION=$v"; } > .env.local
export APP_ENV=prod; C="php bin/console"
r $C cache:clear; r $C exponential:install --no-interaction exponential-oss; r $C cache:clear
cp composer.lock "$RUNNER_TEMP/lock"; cp composer.json "$RUNNER_TEMP/json"
echo "--- the first package alone (for information)"; composer update --no-progress --dry-run --no-scripts se7enxweb/exponential-platform-dxp-core 2>&1 | grep -vE '^\{|Deprecat' | head -30; echo "exit ${PIPESTATUS[0]}"
echo "--- the three packages, composer.json as it is (for information)"; composer update --no-progress --dry-run --no-scripts $U 2>&1 | grep -vE '^\{|Deprecat' | head -40; echo "exit ${PIPESTATUS[0]}"
if [ "$ENTRIES" = 1 ]; then
    python3 - <<'Y'
import json, urllib.request
n = json.load(urllib.request.urlopen('https://raw.githubusercontent.com/se7enxweb/exponential-platform-legacy/v4.6.23.17/composer.json')); c = json.load(open('composer.json')); k = 'PKSA-w7t4-dwnw-cpj2'
c.setdefault('conflict', {})['php-http/client-common'] = n['conflict']['php-http/client-common']
c['config'].setdefault('audit', {}).setdefault('ignore', {})[k] = n['config']['audit']['ignore'][k]
c['config'].setdefault('policy', {}).setdefault('advisories', {}).setdefault('ignore-id', {})[k] = n['config']['policy']['advisories']['ignore-id'][k]
json.dump(c, open('composer.json', 'w'), indent=4)
Y
    diff "$RUNNER_TEMP/json" composer.json | grep -c client-common
fi
echo "--- the documented commands"; r composer update --no-progress $U; r $C cache:clear
show "after"; result "core after (expected v4.6.33.6)" "$(V se7enxweb/exponential-platform-dxp-core)"; [ "$(V se7enxweb/exponential-platform-dxp-core)" = v4.6.33.6 ] || FAILED=1
PHP_CLI_SERVER_WORKERS=4 php -d memory_limit=1G -d display_errors=0 -d output_buffering=65536 -d variables_order=EGPCS -d max_execution_time=300 -S 127.0.0.1:8002 -t public ../walk/router-platform.php >"$RUNNER_TEMP/server-8002.log" 2>&1 &
sleep 3
for u in / /admin/login; do s=$(curl -s -o "$RUNNER_TEMP/page" -m 280 -w '%{http_code}' "http://127.0.0.1:8002$u"); result "page $u" "$s $(grep -o '<title>[^<]*' "$RUNNER_TEMP/page" | head -1 | cut -c8-80)"; done
grep -hE 'CRITICAL|Uncaught' "$RUNNER_TEMP/server-8002.log" var/log/*.log 2>/dev/null | cut -c1-400 | sort | uniq -c | sort -rn | head -5
pkill -f 127.0.0.1:8002; exit $FAILED
