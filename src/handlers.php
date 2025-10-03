<?php
// -----------------------------------------------------
// --- AUTHENTICATION HANDLERS ---
// -----------------------------------------------------

function handleLoginForm() {
    renderView('login', ['errors' => []]);
}

/**
 * Handler for POST /login. Processes login credentials.
 */
function handleLoginStore() {
    $login = $_POST['login'] ?? '';
    $password = $_POST['password'] ?? '';
    $errors = [];

    try {
        $pdo = getDbConnection();
        // Retrieve password and role
        $stmt = $pdo->prepare("SELECT id, password, role FROM users WHERE login = ?");
        $stmt->execute([$login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Success: Store ID and Role in session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role']; 
            
            if ($user['role'] === 'admin') {
                header('Location: /admin/users'); 
            } else {
                header('Location: /'); // Non-admin users are directed to the homepage
            }
            exit;
        } else {
            $errors['general'] = 'Invalid login credentials.';
            return renderView('login', ['errors' => $errors]);
        }
    } catch (\PDOException $e) {
        $errors['general'] = 'Database error during login.';
        return renderView('login', ['errors' => $errors]);
    }
}

/**
 * Handler for GET /logout. Clears session and redirects.
 */
function handleLogout() {
    session_destroy();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    header('Location: /');
    exit;
}

// -----------------------------------------------------
// --- CRUD HANDLERS ---
// -----------------------------------------------------


function handleHomepage() {
    renderView('homepage'); 
}

// List with Pagination and Sorting
function handleUserList() {
    try {
        $pdo = getDbConnection();
        $perPage = 10;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $offset = ($page - 1) * $perPage;

        $defaultSort = 'id';
        $requestedSort = $_GET['sort'] ?? $defaultSort;
        $allowedSorts = ['id', 'login', 'created_at'];

        $sort = in_array($requestedSort, $allowedSorts) ? $requestedSort : $defaultSort;
        $order = (($_GET['order'] ?? 'desc') === 'asc') ? 'ASC' : 'DESC';
        
        $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $totalPages = ceil($totalUsers / $perPage);

    
        $sql = "SELECT id, login, personal_data, created_at, role 
                FROM users 
                ORDER BY `$sort` $order 
                LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $users = $stmt->fetchAll();

        renderView('user_list', [
            'users' => $users,
            'page' => $page,
            'totalPages' => $totalPages,
            'sort' => $sort,
            'order' => $order,
        ]);

    } catch (\PDOException $e) {
        http_response_code(500);
        die("DB Error: Failed to retrieve user list.");
    }
}


// Show and Edit Form
function handleUserShowOrEditForm() {
    $userId = (int)($_GET['id'] ?? 0);
    $action = $_GET['action'] ?? 'show'; 
    if (!$userId) {
        http_response_code(400); die("Invalid user ID supplied.");
    }
    try {
        $pdo = getDbConnection();
        
        $stmt = $pdo->prepare("SELECT id, login, personal_data, created_at, role FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user) {
            http_response_code(404); die("User not found.");
        }
        if ($action === 'edit') {
            renderView('user_form', ['user' => $user, 'isEdit' => true, 'errors' => []]);
        } else {
            renderView('user_show', ['user' => $user]);
        }
    } catch (\PDOException $e) {
        http_response_code(500); die("DB error: Failed to load user details.");
    }
}


// Create Form
function handleUserCreateForm() {
    renderView('user_form', ['user' => null, 'isEdit' => false, 'errors' => []]);
}


// Store/Update
function handleUserSaveStore() {
    $userId = (int)($_POST['id'] ?? 0);
    $login = trim($_POST['login'] ?? '');
    $personalData = trim($_POST['personal_data'] ?? '');
    $password = $_POST['password'] ?? '';
    $isEdit = $userId > 0;
    
    // We get the role from the form.
    $newRole = $_POST['role'] ?? 'user'; 
    
    // 1. VALIDATION
    $errors = validateUserData($_POST, $isEdit);
    
    
    $user = [
        'id' => $userId, 
        'login' => $login, 
        'personal_data' => $personalData,
        'role' => $newRole 
    ];

    if (!empty($errors)) {
        return renderView('user_form', ['user' => $user, 'isEdit' => $isEdit, 'errors' => $errors]);
    }

    try {
        $pdo = getDbConnection();

        // 2. Check Login Uniqueness 
        $sqlCheck = "SELECT id FROM users WHERE login = ?";
        $paramsCheck = [$login];
        if ($isEdit) {
            $sqlCheck .= " AND id != ?";
            $paramsCheck[] = $userId;
        }
        $stmtCheck = $pdo->prepare($sqlCheck);
        $stmtCheck->execute($paramsCheck);
        
        if ($stmtCheck->rowCount() > 0) {
            $errors['login'] = 'This login is already taken.';
            return renderView('user_form', ['user' => $user, 'isEdit' => $isEdit, 'errors' => $errors]);
        }

        if ($isEdit) {
            // 3. UPDATE
            $sql = "UPDATE users SET login = ?, personal_data = ?, role = ? WHERE id = ?";
            $params = [$login, $personalData, $newRole, $userId];

            if (!empty($password)) {
                 $sql = "UPDATE users SET login = ?, personal_data = ?, password = ?, role = ? WHERE id = ?";
                 $params = [$login, $personalData, password_hash($password, PASSWORD_DEFAULT), $newRole, $userId];
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            header('Location: /admin/user?id=' . $userId . '&action=show');
        } else {
            // 4. CREATE: Use the role from the form ($newRole)
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO users (login, password, personal_data, role, created_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$login, $hashedPassword, $personalData, $newRole]); 
            header('Location: /admin/users?created=success');
        }
        exit;
    } catch (\PDOException $e) {
        $errors['general'] = 'Database error during saving: ' . $e->getMessage();
        return renderView('user_form', ['user' => $user, 'isEdit' => $isEdit, 'errors' => $errors]);
    }
}

// Delete
function handleUserDelete() {
    $userId = (int)($_GET['id'] ?? 0);
    
    if (!$userId) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid ID']);
        return;
    }
    
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        
        $rowCount = $stmt->rowCount();

        header('Content-Type: application/json');
        if ($rowCount > 0) {
            http_response_code(200);
            echo json_encode(['success' => true, 'message' => 'User deleted successfully.']);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User not found or already deleted.']);
        }
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
}