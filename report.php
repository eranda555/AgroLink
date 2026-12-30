<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/home.php';
try {
    if ((currentUser()['role'] ?? null) !== 'administrator') {
        http_response_code(403);
        exit('Administrator access required.');
    }
    $report = new SimpleXMLElement('<agrolink/>');
    foreach (platformSnapshot(database()) as $metric => $count) {
        $report->addChild($metric, (string) $count);
    }
    header('Content-Type: application/xml; charset=utf-8');
    header('Content-Disposition: attachment; filename="agrolink-snapshot.xml"');
    echo $report->asXML();
} catch (PDOException $error) {
    http_response_code(503);
    exit('Report temporarily unavailable.');
}
