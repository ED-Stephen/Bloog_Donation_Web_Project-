<?php
// Enable error reporting for debugging (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include required files with absolute paths
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Donor.php';
require_once __DIR__ . '/../helpers/validation.php';

// Check if files are included correctly
if (!function_exists('validateBloodType')) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Validation functions not loaded. Check file paths."
    ]);
    exit();
}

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

// Get posted data (JSON preferred, fallback to form-data / x-www-form-urlencoded)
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

// Fallback to $_POST (e.g., form-data from Postman)
if ($data === null && !empty($_POST)) {
    $data = (object) $_POST;
}

if ($data === null) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Request body is empty or malformed. Use JSON payload or form-data."
    ]);
    exit();
}

// Validate required fields
$required_fields = ['name', 'blood_type', 'city', 'phone'];
$missing_fields = [];

foreach ($required_fields as $field) {
    if (!isset($data->$field) || empty(trim($data->$field))) {
        $missing_fields[] = $field;
    }
}

if (!empty($missing_fields)) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Missing required fields: " . implode(', ', $missing_fields),
        "required_fields" => $required_fields
    ]);
    exit();
}

// Validate blood type
if (!validateBloodType($data->blood_type)) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Invalid blood type. Allowed types: A+, A-, B+, B-, AB+, AB-, O+, O-",
        "provided" => $data->blood_type
    ]);
    exit();
}

// Validate phone number
if (!validatePhone($data->phone)) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Invalid phone number format. Use only numbers, +, -, spaces, and parentheses.",
        "provided" => $data->phone
    ]);
    exit();
}

// Set donor properties
$donor->name = trim($data->name);
$donor->blood_type = trim($data->blood_type);
$donor->city = trim($data->city);
$donor->phone = trim($data->phone);
$donor->last_donation_date = isset($data->last_donation_date) && !empty($data->last_donation_date) 
    ? trim($data->last_donation_date) 
    : null;

// Validate date format if provided
if ($donor->last_donation_date !== null) {
    $date = DateTime::createFromFormat('Y-m-d', $donor->last_donation_date);
    if (!$date || $date->format('Y-m-d') !== $donor->last_donation_date) {
        http_response_code(400);
        echo json_encode([
            "status" => "error",
            "message" => "Invalid date format. Use YYYY-MM-DD",
            "provided" => $donor->last_donation_date
        ]);
        exit();
    }
}

// Attempt to create donor
try {
    if ($donor->create()) {
        http_response_code(201);
        echo json_encode([
            "status" => "success",
            "message" => "Donor registered successfully",
            "data" => [
                "id" => $donor->id,
                "name" => $donor->name,
                "blood_type" => $donor->blood_type,
                "city" => $donor->city,
                "phone" => $donor->phone,
                "last_donation_date" => $donor->last_donation_date
            ]
        ]);
    } else {
        http_response_code(503);
        echo json_encode([
            "status" => "error",
            "message" => "Unable to register donor. Database error occurred."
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