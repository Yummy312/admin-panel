<?php

/**
 * Renders a HTML template (View).
 * @param string $templateName The name of the view file (without extension).
 * @param array $data Data to be passed to the view (will be extracted).
 */
function renderView(string $templateName, array $data = []): void {
    extract($data); 
    
    $viewPath = __DIR__ . '/views/' . $templateName . '.html'; 

    if (!file_exists($viewPath)) {
        http_response_code(500);
        die("View not found: " . htmlspecialchars($templateName));
    }

    header('Content-Type: text/html; charset=utf-8');
    include $viewPath; 
}

/**
 * Validates user input data for creation or update.
 * @param array $data Input data ($_POST).
 * @param bool $isEdit True if updating an existing record, false otherwise.
 * @return array Array of errors, empty if validation passes.
 */
function validateUserData(array $data, bool $isEdit): array {
    $errors = [];
    $login = trim($data['login'] ?? '');
    $password = $data['password'] ?? '';
    $personalData = trim($data['personal_data'] ?? '');
    $role = $data['role'] ?? 'user'; // We check the role


    // 1. Login validation
    if (empty($login)) {
        $errors['login'] = 'Login is required.';
    } elseif (strlen($login) < 3 || strlen($login) > 50) {
        $errors['login'] = 'Login must be between 3 and 50 characters.';
    }

    // 2. Password validation
    if (!$isEdit || (!empty($password))) {
        if (empty($password) && !$isEdit) {
            $errors['password'] = 'Password is required for new user.';
        } elseif (!empty($password) && strlen($password) < 6) {
            $errors['password'] = 'Password must be at least 6 characters.';
        }
    }

    // 3. Role validation 
    if (!in_array($role, ['user', 'admin'])) {
        $errors['role'] = 'Invalid role selected.';
    }

    // 4. Personal data validation
    if (strlen($personalData) > 500) {
        $errors['personal_data'] = 'Personal data must not exceed 500 characters.';
    }

    return $errors;
}