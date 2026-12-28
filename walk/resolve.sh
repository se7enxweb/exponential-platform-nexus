# which versions Composer chooses for new and existing projects
composer config -g github-oauth.github.com "$GH_TOKEN" 2>/dev/null; composer --version; php -v | head -1
P=egulias/email-validator; V=$(php -r 'echo PHP_MAJOR_VERSION.PHP_MINOR_VERSION;'); L="$RUNNER_TEMP/log"
result() { echo "RESULT | $1 | $2"; echo "| $1 | $2 |" >>"$GITHUB_STEP_SUMMARY"; }
said() { grep -vE '^ *$|abandoned|Deprecat' "$L" | grep -iE "$P|swiftmailer|layouts-core|advisor|security|problem|could not|conflict|affected" | cut -c1-420 | head -${1:-14}; }
version() { php -r '$n=[]; $j=json_decode(@file_get_contents("composer.lock"),true)?:[]; foreach (array_merge($j["packages"]??[],$j["packages-dev"]??[]) as $p) { if ($p["name"]===$argv[1]) $n[]=$p["version"]; if (isset($p["require"][$argv[1]])) $n[]="<- ".$p["name"]." ".$p["version"]." (".$p["require"][$argv[1]].")"; } echo $n?implode(" ",$n):"not installed";' "$P"; }
echo '| what | result |' >>"$GITHUB_STEP_SUMMARY"; echo '|---|---|' >>"$GITHUB_STEP_SUMMARY"
mkdir work; cd work; T=$(cd .. && pwd)
have() { php -r '$j=json_decode(@file_get_contents("composer.lock"),true)?:[]; $n=[]; foreach ($j["packages"]??[] as $p) if (in_array($p["name"],["egulias/email-validator","walk/validator-provide","swiftmailer/swiftmailer","se7enxweb/layouts-core","se7enxweb/user","se7enxweb/ezplatform-user"])) $n[]=preg_replace("~.*/~","",$p["name"])." ".$p["version"]; echo implode(", ",$n);'; }
line() { # name, package, user package, its stand-in version
    echo "::group::$1"; composer create-project --no-install --no-scripts --no-progress "$2" "$1" >"$L" 2>&1 || { result "$1" "no project on this PHP"; tail -3 "$L"; echo "::endgroup::"; return; }
    ( cd "$1"; N=$1 U=$3 W=$4; cp composer.json "$T/$N.json"
      if [ ! -f composer.lock ]; then COMPOSER_NO_SECURITY_BLOCKING=1 composer update --no-install --no-scripts --no-progress --no-plugins >"$L" 2>&1 || said; fi; cp composer.lock "$T/$N.lock"; result "$N, existing project" "$(have)"
      go() { composer $2 --no-install --no-scripts --no-progress --no-plugins >"$L" 2>&1; e=$?; result "$N, $1" "exit $e | $(have)"; [ $e = 0 ] || said 5; }
      back() { cp "$T/$N.json" composer.json; cp "$T/$N.lock" composer.lock; }
      new() { php "$T/walk/standin.php" "$T/$N.lock" "$U" "$W" "$T/walk/validator-provide"; }
      go "existing, update today" "update"; back
      new || exit; go "existing, update" "update"; composer audit --locked --no-dev >"$L" 2>&1; e=$?; result "$N, audit afterwards" "exit $e | $(grep -oE '(PKSA|CVE)-[A-Za-z0-9-]+' "$L" | sort -u | tr '\n' ' ')"; grep -vE '^ *$|^[+-]' "$L" | cut -c1-200 | head -30
      for x in report ignore; do composer audit --locked --no-dev --abandoned=$x >"$L" 2>&1; result "$N, audit with --abandoned=$x" "exit $?"; done
      composer install --dry-run --no-scripts --no-plugins >"$L" 2>&1; result "$N, install from the new lock file" "exit $?"
      back; new; go "existing, update the user package and the validator" "update $U walk/validator-provide egulias/email-validator"
      back; new; go "existing, update the user package and the original name" "update $U egulias/email-validator"
      back; new; go "existing, update se7enxweb packages" "update se7enxweb/*"; back; new; go "existing, update se7enxweb packages with -W" "update se7enxweb/* -W"
      back; new; mv composer.lock "$T/old.lock"; go "new project" "update"; back
      if grep -q '"se7enxweb/layouts-core"' composer.json; then new; php -r '$c=json_decode(file_get_contents("composer.json"),true); unset($c["require"]["se7enxweb/layouts-core"]); file_put_contents("composer.json",preg_replace("/\": \[\]/","\": {}",json_encode($c,448)));'; go "existing without layouts, update" "update"; back; fi )
    echo "::endgroup::"
}
set -f
line legacy-4.6 "se7enxweb/exponential-platform-legacy:~4.6.23.3" se7enxweb/user v4.6.33.99
line legacy-3.3 "se7enxweb/exponential-platform-legacy:~3.3.44.22" se7enxweb/ezplatform-user v2.3.99
line legacy-2.5 "se7enxweb/exponential-platform-legacy:~2.5.0.15" se7enxweb/ezplatform-user v1.0.99
line nexus-1.1 "se7enxweb/exponential-platform-nexus:v1.1.0.18" se7enxweb/ezplatform-user v2.3.99
line nexus-1.2 "se7enxweb/exponential-platform-nexus:v1.2.0.13" se7enxweb/user v4.6.33.99
exit 0
