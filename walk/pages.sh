. walk/lib.sh
. walk/tables.sh
[ -f "$P/vendor/autoload.php" ] || { echo "The packages of the Platform are not installed; no pages to compare."; exit 1; }
serve() { # directory, port, document root, router
    ( cd "$1" && PHP_CLI_SERVER_WORKERS=4 APP_ENV=prod SERVER_ENVIRONMENT=local nohup php -d memory_limit=1G -d display_errors=0 -d output_buffering=65536 -d variables_order=EGPCS -d opcache.enable_cli=1 -d max_execution_time=300 -S 127.0.0.1:$2 -t "$3" "$4" >"$RUNNER_TEMP/server-$2.log" 2>&1 & )
}
serve "$X" 8001 . "$W/walk/router-exponential.php"
serve "$P" 8002 public "$W/walk/router-platform.php"
sleep 3
for u in / /adminui/login /legacy_site/ /legacy_admin/user/login; do
    s=$(curl -s -L -o "$RUNNER_TEMP/page" -m 280 -w '%{http_code}' "http://127.0.0.1:8002$u"); result "Platform $u" "$s $(tr '\n' ' ' <"$RUNNER_TEMP/page" | grep -o '<title>[^<]*' | head -1 | cut -c8-90)"; [ "$s" = 200 ] || FAILED=1
done
echo "=== the legacy front end of the project"
for u in /legacy_site/content/view/full/2 /legacy_site/content/view/full/43 /legacy_site/user/login /legacy_site/content/search; do
    s=$(curl -s -L -o "$RUNNER_TEMP/page" -m 280 -w '%{http_code}' "http://127.0.0.1:8002$u"); echo "$u $s $(tr '\n' ' ' <"$RUNNER_TEMP/page" | grep -o '<title>[^<]*' | head -1 | cut -c8-120)"; done
( cd "$P" && find ezpublish_legacy/ var -name '404.log' -size +0 2>/dev/null | sort -u | while read -r f; do echo "--- $f"; tail -n 30 "$f" | cut -c1-300; done )
curl -s "http://127.0.0.1:8002/legacy_site/" | sed 's/<[^>]*>//g' | grep -vE '^\s*$' | head -25
( cd "$P" && for s in site.ini:SiteSettings:IndexPage site.ini:SiteSettings:DefaultPage site.ini:SiteAccessSettings:PathPrefix content.ini:NodeSettings:RootNode; do printf '%s = ' "$s"; grep -h "^${s##*:}=" ezpublish_legacy/settings/siteaccess/legacy_site/${s%%:*}.append.php ezpublish_legacy/settings/override/${s%%:*}.append.php 2>/dev/null | tr '\n' ' '; echo; done
  php bin/console debug:container --parameters 2>/dev/null | grep -E 'legacy_site\.(index_page|default_page|content\.tree_root|languages|legacy_mode)' | cut -c1-200
  find ezpublish_legacy/ -name 'error.log' -size +0 2>/dev/null | while read -r f; do echo "--- $f"; tail -n 25 "$f" | cut -c1-300; done )
r python3 walk/cmp.py 8001 8002 out/visitor.json out/pages-site.json out/pages-bold.json out/pages-bold_ger.json
r python3 walk/ana.py out/visitor.json; r python3 walk/img.py 8001 8002 out/visitor.json
echo "=== messages of the Platform's server"; grep -E 'CRITICAL|"level_name":"(CRITICAL|ERROR)"|Fatal|Uncaught' "$RUNNER_TEMP/server-8002.log" | grep -v '\[404\]' | cut -c1-900 | sort | uniq -c | sort -rn | head -12
echo "=== log of the Platform"; grep -hE 'CRITICAL|ERROR' "$P"/var/log/*.log 2>/dev/null | sed -E 's/^\[[^]]*\] //' | cut -c1-400 | sort | uniq -c | sort -rn | head -15

exit $FAILED
