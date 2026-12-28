<?php // two accounts for the test: an administrator and a member
$a = eZUser::fetchByName('admin'); eZUser::setCurrentlyLoggedInUser($a, $a->attribute('contentobject_id'));
$pw = getenv('TEST_PW');
foreach (array('testadmin' => 13, 'testadmin2' => 13, 'testmember' => 12) as $n => $p) {
    if (!eZUser::fetchByName($n)) {
        eZContentFunctions::createAndPublishObject(array('parent_node_id' => $p, 'class_identifier' => 'user', 'creator_id' => 14, 'attributes' => array('first_name' => 'Test', 'last_name' => $n,
            'user_account' => "$n|$n@localhost|" . eZUser::createHash($n, $pw, eZUser::site(), eZUser::hashType()) . '|' . eZUser::passwordHashTypeName(eZUser::hashType()) . '|1')));
    }
    echo $n, ' ', eZUser::fetchByName($n) ? 'ok' : 'FAILED', "\n";
}
foreach (eZRole::fetchByName('Anonymous')->policyList() as $p) { if ($p->attribute('module_name') == 'tags') { echo 'visitors have tags/', $p->attribute('function_name'), "\n"; } }
