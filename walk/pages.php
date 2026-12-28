<?php // pages of this siteaccess: every node of its tree, whether the anonymous visitor may read it, and its URL
$sa = $GLOBALS['eZCurrentAccess']['name']; $ini = eZINI::instance(); $ix = $ini->variable('SiteSettings','IndexPage'); $root = (int)basename($ix); if($root<2) $root=(int)eZINI::instance('content.ini')->variable('NodeSettings','RootNode');
$u=getenv('WHO')=='member' ? eZUser::fetchByName('testmember') : eZUser::fetch(eZUser::anonymousId()); eZUser::setCurrentlyLoggedInUser($u,$u->attribute('contentobject_id'));
$out=array('siteaccess'=>$sa,'root'=>$root,'pathprefix'=>$ini->variable('SiteAccessSettings','PathPrefix'),'languages'=>$ini->variable('RegionalSettings','SiteLanguageList'),'nodes'=>array());
foreach(eZDB::instance()->arrayQuery("SELECT node_id,remote_id,is_invisible,path_string FROM ezcontentobject_tree WHERE node_id>1 ORDER BY path_string") as $r){
 $n=eZContentObjectTreeNode::fetch($r['node_id']); if(!$n){ $out['nodes'][]=array('id'=>(int)$r['node_id'],'remote'=>$r['remote_id'],'loadable'=>false,'invisible'=>(int)$r['is_invisible'],'in'=>strpos($r['path_string'],"/$root/")!==false); continue; }
 $url=$n->attribute('url_alias'); eZURI::transformURI($url,false,'relative');
 $out['nodes'][]=array('id'=>(int)$r['node_id'],'remote'=>$r['remote_id'],'loadable'=>true,'class'=>$n->attribute('class_identifier'),'name'=>$n->attribute('name'),'read'=>(bool)$n->canRead(),'invisible'=>(int)$r['is_invisible'],'in'=>strpos($r['path_string'],"/$root/")!==false,'url'=>$url); }
file_put_contents("var/tmp/pages-$sa-".getenv("WHO").".json",json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)); echo getenv('WHO'),' ',$sa,' root ',$root,' nodes ',count($out['nodes']),"\n";
