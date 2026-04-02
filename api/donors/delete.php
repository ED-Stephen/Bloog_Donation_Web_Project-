<?php
require_once '../config/database.php';
require_once '../models/Donor.php';

$database = new Database();
$db = $database->getConnection();
$donor = new Donor($db);

// Get donor id from URL or request body
$rawInput = file_get_contents("php://input");
$data = null;

if (!empty($rawInput)) {
    $decoded = json_decode($rawInput);
    if (json_last_error() === JSON_ERROR_NONE && $decoded !== null) {
        $data = $decoded;
    } else {
        parse_str($rawInput, $parsed);
        if (!empty($parsed)) {
            $data = (object) $parsed;
        }
    }
}

if ($data === null && !empty($_POST)) {
    $data = (object) $_POST;
}

// Allow URL query fallback
if ($data === null) {
    $data = new stdClass();
}

if (!empty($data->id) || !empty($_GET['id'])) {
    $donor->id = !empty($data->id) ? $data->id : $_GET['id'];
    $donor->id = $data->id;

    if($donor->delete()) {
        http_response_code(200);
        echo json_encode([
            "status" => "success",
            "message" => "Donor deleted successfully"
        ]);
    } else {
        http_response_code(503);
        echo json_encode([
            "status" => "error",
            "message" => "Unable to delete donor"
        ]);
    }
} else {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Donor ID is required"
    ]);
}
?>