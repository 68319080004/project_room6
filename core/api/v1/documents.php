<?php
require_once '../../core/Bootstrap.php';
require_once '../../core/Database.php';

$payload = json_decode(file_get_contents('php://input'), true);
$controller = new DocumentController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo json_encode(
        $controller->createInvoice($payload)
    );
}
