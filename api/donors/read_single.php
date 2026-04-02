<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include required files
require_once '../config/database.php';
require_once '../models/Donor.php';

// Initialize database connection
try {
    $database = new Database();
    $db = $database->getConnection();
    $donor = new Donor($db);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Database connection failed: " . $e->getMessage()
    ]);
    exit();
}

// Get ID from query parameters or request body
$donor_id = null;

// Check query parameters first (GET)
if (!empty($_GET['id'])) {
    $donor_id = $_GET['id'];
}

// Check POST/PUT request body (JSON or form-data)
if ($donor_id === null) {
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

    // Fallback to $_POST
    if ($data === null && !empty($_POST)) {
        $data = (object) $_POST;
    }

    if ($data !== null && !empty($data->id)) {
        $donor_id = $data->id;
    }
}

// Validate ID is provided
if (empty($donor_id)) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Donor ID is required",
        "hint" => "Use ?id=123 or provide id in request body"
    ]);
    exit();
}

// Set the donor ID
$donor->id = $donor_id;

try {
    // Fetch the donor
    $stmt = $donor->readOne();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        http_response_code(200);
        echo json_encode([
            "status" => "success",
            "data" => [
                "id" => $result['id'],
                "name" => $result['name'],
                "blood_type" => $result['blood_type'],
                "city" => $result['city'],
                "phone" => $result['phone'],
                "last_donation_date" => $result['last_donation_date']
            ]
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            "status" => "error",
            "message" => "Donor not found",
            "id" => $donor_id
        ]);
    }
} catch (PDOException $e) {
    http_response_code(503);
    echo json_encode([
        "status" => "error",
        "message" => "Database error: " . $e->getMessage()
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Unexpected error: " . $e->getMessage()
    ]);
}
?>
