<?php $f=getcwd().parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH); if(is_file($f)&&!preg_match('/\.php$/',$f)) return false;
$_SERVER['SCRIPT_NAME']='/index.php'; $_SERVER['PHP_SELF']='/index.php'; $_SERVER['SCRIPT_FILENAME']=getcwd().'/index.php'; require getcwd().'/index.php';
