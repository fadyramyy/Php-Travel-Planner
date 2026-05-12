<?php
require_once '../config/helpers.php';
requireLogin();
$controller = new ActivityController();
$result = $controller->checkConflict((int)$_GET['trip_id'], $_GET['date'], $_GET['start'], $_GET['end']);
header('Content-Type: application/json');
echo json_encode($result);
?>
