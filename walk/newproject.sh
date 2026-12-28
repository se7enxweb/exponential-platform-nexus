. walk/lib.sh
# a new project of a line with the published recipes: install, database, the commands Composer runs, two pages
r composer create-project --no-progress se7enxweb/exponential-platform-legacy platform "$LINE" || exit 1
cd "$P"; S=bin/install-legacy-links; grep -hE "^APP_ENV=" .env .env.dev 2>/dev/null; echo "files with a secret: $(grep -lE "^APP_SECRET=.+" .env .env.* 2>/dev/null | tr "\n" " ")"; result "recipe has the new script" "$(grep -c 'App_Kernel\*Container' $S)"
composer show 2>/dev/null | grep -E "^(se7enxweb/(exponential-platform|layouts)|netgen/layouts|symfony/framework|se7enxweb/synergy)" | awk '{print "package", $1, $2}'
secret=$(openssl rand -hex 16); echo "::add-mask::$secret"; v=mariadb-$(sql 'select version()' | cut -d- -f1)
{ echo "APP_ENV=prod"; echo "APP_SECRET=$secret"; echo "DATABASE_URL=\"mysql://root:$DB_PW@127.0.0.1:3306/site?serverVersion=$v&charset=utf8mb4\""; echo "DATABASE_VERSION=$v"; } > .env.local
export APP_ENV=prod
C="php bin/console"
r $C cache:clear; r $C exponential:install --no-interaction exponential-oss; r $C cache:clear
ls var/cache/prod | grep -E 'Container\.php$'
for f in var/cache/prod/App_Kernel*Container.php; do touch -d '1 day ago' "$f"; done
r composer run-script post-update-cmd
r composer update --no-progress nyholm/psr7
( PHP_CLI_SERVER_WORKERS=4 nohup php -d memory_limit=1G -d display_errors=0 -d output_buffering=65536 -d variables_order=EGPCS -d max_execution_time=300 -S 127.0.0.1:8002 -t public ../walk/router-platform.php >"$RUNNER_TEMP/server-8002.log" 2>&1 & )
sleep 3
for u in / /admin/login; do s=$(curl -s -o "$RUNNER_TEMP/page" -m 280 -w '%{http_code}' "http://127.0.0.1:8002$u"); result "page $u" "$s $(grep -o '<title>[^<]*' "$RUNNER_TEMP/page" | head -1 | cut -c8-80)"; done
grep -hE 'CRITICAL|Uncaught' "$RUNNER_TEMP/server-8002.log" var/log/*.log 2>/dev/null | cut -c1-400 | sort | uniq -c | sort -rn | head -5
exit $FAILED
