<?php // what the installed project does with addresses
require 'vendor/autoload.php'; $bad = 0;
use Egulias\EmailValidator\EmailValidator; use Egulias\EmailValidator\Validation\RFCValidation;
echo 'validator: ', substr((new ReflectionClass(EmailValidator::class))->getFileName(), strlen(getcwd()) + 1), "\n";
$say = function ($what, $address, $accepted, $wanted) use (&$bad) { $ok = $accepted === $wanted; $bad += $ok ? 0 : 1; printf("RESULT | %s %s | %s%s\n", $what, json_encode($address), $accepted ? 'accepted' : 'refused', $ok ? '' : ' | WRONG'); };
$list = ['editor@example.com' => true, 'first.last+tag@example.co.uk' => true, 'editor@[127.0.0.1]' => true, "editor@example.com\r\nX: y" => false, "editor@[127.0.0.1]\r\nX: y" => false, "\"a\r\n b\"@example.com" => false, "editor\n@example.com" => false, 'editor@[127.0.0.1]text' => false, 'editor@' . str_repeat('a', 300) . '.com' => false];
foreach ($list as $address => $wanted) {
    $say('validator', substr($address, 0, 60), (new EmailValidator())->isValid($address, new RFCValidation()), $wanted);
    if (class_exists('Swift_Message')) {
        try { (new Swift_Message('x'))->setTo($address)->toString(); $a = true; } catch (Swift_RfcComplianceException $e) { $a = false; }
        $say('mail', substr($address, 0, 60), $a, $wanted);
    }
}
exit($bad ? 1 : 0);
