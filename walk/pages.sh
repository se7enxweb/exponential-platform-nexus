. walk/lib.sh
serve() { # directory, port, document root, router
    ( cd "$1" && PHP_CLI_SERVER_WORKERS=4 APP_ENV=prod nohup php -d memory_limit=1G -d display_errors=0 -d output_buffering=65536 -d variables_order=EGPCS -d opcache.enable_cli=1 -d max_execution_time=300 -S 127.0.0.1:$2 -t "$3" "$4" >"$RUNNER_TEMP/server-$2.log" 2>&1 & )
}
serve "$X" 8001 . "$W/walk/router-exponential.php"
[ "$KIND" = exponential ] || serve "$P" 8002 public "$W/walk/router-platform.php"
sleep 3
r python3 walk/signin.py "$KIND"
L() { ls out/pages-site-$1.json out/pages-bold-$1.json out/pages-bold_ger-$1.json 2>/dev/null; }
[ "$KIND" = exponential ] && p=- || p=8002
echo "=== visitor"; r python3 walk/cmp.py 8001 $p 0 out/visitor.json $(L anonymous)
if [ "$KIND" = nexus ]; then
    python3 walk/ana.py out/visitor.json; r python3 walk/img.py 8001 8002 out/visitor.json
    echo "=== signed-in member"; r python3 walk/cmp.py 8001 8002 1 out/member.json $(L member)
fi
[ "$KIND" = legacy ] && r python3 walk/img.py 8001 8002 out/visitor.json
if [ "$KIND" != exponential ]; then
    echo "=== messages of the Platform's server"; grep -E 'CRITICAL|"level_name":"(CRITICAL|ERROR)"|Fatal|Uncaught' "$RUNNER_TEMP/server-8002.log" | grep -v '\[404\]' | cut -c1-900 | sort | uniq -c | sort -rn | head -12
    echo "=== log of the Platform"; grep -hE 'CRITICAL|ERROR' "$P"/var/log/*.log 2>/dev/null | sed -E 's/^\[[^]]*\] //' | cut -c1-220 | sort | uniq -c | sort -rn | head -15
fi
exit $FAILED
