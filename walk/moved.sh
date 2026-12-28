. walk/lib.sh
# which packages move when Exponential Platform Layouts is added to a Platform Legacy 5 project, with several composer commands
composer config -g github-oauth.github.com "$GH_TOKEN" 2>/dev/null; composer --version
r git clone -q --depth 1 -b "$BRANCH" https://github.com/se7enxweb/exponential-platform-legacy.git platform || exit 1; cd "$P"
r composer install --no-scripts --no-progress
L="netgen/layouts-ibexa netgen/layouts-standard"; F=se7enxweb/exponential-php-floor; CORE=se7enxweb/exponential-platform-dxp-core
composer config platform.php "$(php -r 'echo PHP_MAJOR_VERSION,".",PHP_MINOR_VERSION,".0";')"; composer require --no-update netgen/layouts-ibexa:^2.0 netgen/layouts-standard:^2.0 2>/dev/null
cat composer.json > ../base.json; cat composer.lock > ../base.lock
CONFLICTS=$(php -r '$i=[];foreach(json_decode(file_get_contents("composer.lock"),true)["packages"] as $p)$i[$p["name"]]=1; foreach(json_decode(file_get_contents("vendor/'$CORE'/composer.json"),true)["conflict"]??[] as $n=>$c) if(isset($i[$n])) echo $n," ";'); echo "core conflicts: $CONFLICTS"
KEEP="--with=$CORE:$(php -r 'foreach(json_decode(file_get_contents("composer.lock"),true)["packages"] as $p) if($p["name"]==="'$CORE'") echo ltrim($p["version"],"v");')"
DEV=$(php -r 'foreach(json_decode(file_get_contents("composer.lock"),true)["packages"] as $p) if(str_starts_with($p["version"],"dev-")||str_ends_with($p["version"],"-dev")) echo "--with=",$p["name"],":",$p["version"],"#",$p["source"]["reference"]," ";'); echo "branch packages: $DEV"
try() { local n=$1; shift; cat ../base.json > composer.json; cat ../base.lock > composer.lock
    composer update --no-install --no-scripts --no-interaction --no-progress "$@" >"$RUNNER_TEMP/try" 2>&1; local s=$?
    echo "=== $n: exit $s"; [ $s = 0 ] || { grep -vE '^(Loading|Updating)' "$RUNNER_TEMP/try" | cut -c1-600 | head -40; return; }
    php -r '$f=function($x){$r=[];foreach(["packages","packages-dev"] as $k)foreach(json_decode(file_get_contents($x),true)[$k] as $p)$r[$p["name"]]=$p;return $r;};$a=$f("../base.lock");$b=$f("composer.lock");
    $v=fn($p)=>$p["version"].(str_contains($p["version"],"dev")?"#".substr($p["source"]["reference"]??"",0,10):""); $m=$n=[];
    foreach($b as $k=>$p){ if(!isset($a[$k])) $n[]="$k ".$v($p); elseif($v($a[$k])!==$v($p)) $m[]="$k ".$v($a[$k])." -> ".$v($p); elseif($a[$k]!=$p) $m[]="$k metadata only"; } $g=array_keys(array_diff_key($a,$b));
    echo "moved ",count($m),"\n  ",implode("\n  ",$m),"\nnew ",count($n),"\n  ",implode("\n  ",$n),"\ngone ",count($g)," ",implode(" ",$g),"\n";'
}
try "as today" $L $F $CORE $CONFLICTS $KEEP --with-dependencies
try "only the two packages and the floor" $L $F
try "with dependencies, minimal changes" $L $F --with-dependencies --minimal-changes
try "with dependencies, minimal changes, branch packages held" $L $F --with-dependencies --minimal-changes $DEV
try "with dependencies, minimal changes, branch packages and core held" $L $F $CORE --with-dependencies --minimal-changes $KEEP $DEV
try "with all dependencies, minimal changes, branch packages held" $L $F --with-all-dependencies --minimal-changes $DEV
result "probe" "done"; exit 0
