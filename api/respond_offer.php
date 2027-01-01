<?php
$decision = $_POST['action'] ?? '';
if ($decision === 'close') $decision = '';
require __DIR__.'/../includes/decision.php';
