<?php
// Prevent multiple declarations
if (!function_exists('validateBloodType')) {
    function validateBloodType($blood_type) {
        $valid_types = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        return in_array(trim($blood_type), $valid_types);
    }
}

if (!function_exists('validatePhone')) {
    function validatePhone($phone) {
        // Basic phone validation - allows numbers, +, -, spaces, parentheses
        // Remove common phone number characters and check if only numbers remain
        $cleaned = preg_replace('/[0-9+\-\s()]/', '', $phone);
        return empty($cleaned) && strlen(preg_replace('/[^0-9]/', '', $phone)) >= 8;
    }
}

if (!function_exists('sanitize_input')) {
    function sanitize_input($data) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        return $data;
    }
}
?>