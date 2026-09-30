<?php

require_once __DIR__ . "/../process/access-control.php";
header("Content-Type: application/json; charset=utf-8");
requireApiRole(["SUPERADMIN", "ADMIN"]);
require_once __DIR__ . "/../config/db.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$db = (new Database())->getConnection();
$db->set_charset('utf8mb4');

const SUPER_ADMIN = 1;

// username prefix per role, e.g. bhw_regina
const PREFIXES = [1 => 'super', 2 => 'admin', 3 => 'nurse', 4 => 'bhw', 5 => 'capt'];

const UPLOAD_DIR = __DIR__ . '/../Assets/uploads/employees/';
const UPLOAD_URL = '/iBHIMS/Assets/uploads/employees/';

const SELECT_USER = "SELECT u.user_id, u.role_id, u.username, u.first_name, u.middle_name, u.last_name,
        u.birth_date, u.sex, u.email, u.contact_no, u.address, u.profile_picture, u.status, u.created_at, r.role_name
    FROM users u
    JOIN roles r ON r.role_id = u.role_id";

/* ---------- helpers ---------- */

function respond($ok, $data = null, $message = '')
{
    echo json_encode(['success' => $ok, 'message' => $message, 'data' => $data]);
    exit;
}

// form posts (with a picture) come in $_POST, JSON posts in the body
function getInput()
{
    if (!empty($_POST)) {
        return $_POST;
    }
    $json = json_decode(file_get_contents('php://input'), true);
    return is_array($json) ? $json : [];
}

// the table stores "Not Stated" for empty values
function clean($value)
{
    $value = trim((string)$value);
    return strcasecmp($value, 'Not Stated') === 0 ? '' : $value;
}

function orNotStated($value)
{
    $value = trim((string)$value);
    return $value === '' ? 'Not Stated' : $value;
}

function run($sql, $types = '', $params = [])
{
    global $db;
    $stmt = $db->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

function getRows($sql, $types = '', $params = [])
{
    return run($sql, $types, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getRow($sql, $types = '', $params = [])
{
    $rows = getRows($sql, $types, $params);
    return $rows[0] ?? null;
}

/* ---------- role rules ---------- */

// assumes the login saves the role in $_SESSION['role_id']
function myRole()
{
    return (int)($_SESSION['role_id'] ?? 0);
}

// only a Super Admin can give the Super Admin position
function checkRoleAllowed($roleId)
{
    if ($roleId === SUPER_ADMIN && myRole() !== SUPER_ADMIN) {
        throw new Exception('Only a Super Admin can add or assign the Super Admin position.');
    }
}

// admins can't edit or delete Super Admin accounts
function checkCanManage($targetRoleId)
{
    if ($targetRoleId === SUPER_ADMIN && myRole() !== SUPER_ADMIN) {
        throw new Exception('Only a Super Admin can manage a Super Admin account.');
    }
}

/* ---------- reading ---------- */

function shapeUser($r)
{
    $middle = clean($r['middle_name']);
    $photo = (string)$r['profile_picture'];
    $nameParts = array_filter([$r['first_name'], $middle, $r['last_name']]);

    return [
        'id'          => (int)$r['user_id'],
        'name'        => implode(' ', $nameParts),
        'first_name'  => $r['first_name'],
        'middle_name' => $middle,
        'last_name'   => $r['last_name'],
        'username'    => $r['username'],
        'role_id'     => (int)$r['role_id'],
        'position'    => $r['role_name'],
        'birth_date'  => $r['birth_date'] ? substr($r['birth_date'], 0, 10) : null,
        'sex'         => $r['sex'],
        'email'       => $r['email'] ?? '',
        'contact_no'  => clean($r['contact_no']),
        'address'     => clean($r['address']),
        'photo'       => str_starts_with($photo, '/') ? $photo : null,
        'status'      => $r['status'],
        'created_at'  => $r['created_at'] ? substr($r['created_at'], 0, 10) : null,
    ];
}

function getMeta()
{
    $roles = [];
    foreach (getRows('SELECT role_id, role_name FROM roles ORDER BY role_id') as $r) {
        $roles[] = ['id' => (int)$r['role_id'], 'name' => $r['role_name']];
    }
    return ['roles' => $roles, 'my_role' => myRole()];
}

function listEmployees($req)
{
    $page = max(1, (int)($req['page'] ?? 1));
    $perPage = min(50, max(1, (int)($req['per_page'] ?? 10)));

    $where = '';
    $types = '';
    $params = [];

    $search = trim($req['q'] ?? '');
    if ($search !== '') {
        $where .= " AND (CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR u.username LIKE ? OR u.email LIKE ?)";
        $types .= 'sss';
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $roleId = (int)($req['role_id'] ?? 0);
    if ($roleId > 0) {
        $where .= ' AND u.role_id = ?';
        $types .= 'i';
        $params[] = $roleId;
    }

    $count = getRow("SELECT COUNT(*) AS n FROM users u WHERE 1 = 1 $where", $types, $params);

    $params[] = $perPage;
    $params[] = ($page - 1) * $perPage;
    $rows = getRows(SELECT_USER . " WHERE 1 = 1 $where ORDER BY u.created_at DESC, u.user_id DESC LIMIT ? OFFSET ?", $types . 'ii', $params);

    $items = [];
    foreach ($rows as $r) {
        $items[] = shapeUser($r);
    }

    return ['items' => $items, 'page' => $page, 'per_page' => $perPage, 'total' => (int)$count['n']];
}

function getStats()
{
    $s = getRow("SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'Active'), 0) AS active,
            COALESCE(SUM(status = 'Inactive'), 0) AS inactive
        FROM users");
    $roles = getRow('SELECT COUNT(*) AS n FROM roles');

    $rows = getRows('SELECT r.role_name, COUNT(*) AS n FROM users u
        JOIN roles r ON r.role_id = u.role_id
        GROUP BY u.role_id, r.role_name ORDER BY n DESC');
    $byPosition = [];
    foreach ($rows as $r) {
        $byPosition[] = ['name' => $r['role_name'], 'n' => (int)$r['n']];
    }

    return [
        'total'       => (int)$s['total'],
        'active'      => (int)$s['active'],
        'inactive'    => (int)$s['inactive'],
        'roles'       => (int)$roles['n'],
        'by_position' => $byPosition,
    ];
}

/* ---------- usernames ---------- */

function usernameTaken($username, $exceptId = 0)
{
    return getRow('SELECT user_id FROM users WHERE username = ? AND user_id <> ?', 'si', [$username, $exceptId]) !== null;
}

function slug($text)
{
    return preg_replace('/[^a-z0-9]/', '', strtolower($text));
}

// tries prefix_first, prefix_first_last, then prefix_first2, prefix_first3, ...
function suggestUsername($first, $last, $roleId)
{
    $firstWord = slug(explode(' ', trim($first))[0]);
    $prefix = PREFIXES[$roleId] ?? 'user';
    $base = $prefix . '_' . ($firstWord !== '' ? $firstWord : slug($last));

    if (!usernameTaken($base)) {
        return $base;
    }
    if (!usernameTaken($base . '_' . slug($last))) {
        return $base . '_' . slug($last);
    }
    for ($i = 2; $i < 100; $i++) {
        if (!usernameTaken($base . $i)) {
            return $base . $i;
        }
    }
    return $base . random_int(100, 999);
}

/* ---------- pictures ---------- */

function savePicture($file, $username)
{
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
        throw new Exception('Profile picture must be a JPG or PNG under 2 MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if ($mime === 'image/jpeg') {
        $ext = 'jpg';
    } elseif ($mime === 'image/png') {
        $ext = 'png';
    } else {
        throw new Exception('Profile picture must be a JPG or PNG.');
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }

    $name = slug($username) . '_' . time() . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        throw new Exception('Could not save the profile picture.');
    }

    return UPLOAD_URL . $name;
}

function deletePicture($url)
{
    if ($url && str_starts_with($url, UPLOAD_URL)) {
        @unlink(UPLOAD_DIR . basename($url));
    }
}

/* ---------- writing ---------- */

// checks the fields used by both add and edit
function validateEmployee($in, $selfId)
{
    $first = trim($in['first_name'] ?? '');
    $last = trim($in['last_name'] ?? '');
    $roleId = (int)($in['role_id'] ?? 0);
    $birth = trim($in['birth_date'] ?? '');
    $sex = ucfirst(strtolower(trim($in['sex'] ?? '')));
    $email = strtolower(trim($in['email'] ?? ''));

    if ($first === '' || $last === '') {
        throw new Exception('First name and last name are required.');
    }
    if (!getRow('SELECT role_id FROM roles WHERE role_id = ?', 'i', [$roleId])) {
        throw new Exception('Please select a position.');
    }
    if ($birth === '') {
        throw new Exception('Birth date is required.');
    }
    if ($sex !== 'Male' && $sex !== 'Female') {
        throw new Exception('Please select a valid sex.');
    }

    // email is optional, but must be valid and unique when given
    if ($email === '') {
        $email = null;
    } else {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please enter a valid email address.');
        }
        if (getRow('SELECT user_id FROM users WHERE email = ? AND user_id <> ?', 'si', [$email, $selfId])) {
            throw new Exception('That email address is already used by another employee.');
        }
    }

    return [
        'first_name'  => $first,
        'middle_name' => orNotStated($in['middle_name'] ?? ''),
        'last_name'   => $last,
        'role_id'     => $roleId,
        'birth_date'  => $birth,
        'sex'         => $sex,
        'email'       => $email,
        'contact_no'  => orNotStated($in['contact_no'] ?? ''),
        'address'     => orNotStated($in['address'] ?? ''),
    ];
}

// password is required when adding; when editing, blank means keep the old one
function checkPassword($password, $confirm, $required)
{
    if ($password === '' && !$required) {
        return;
    }
    if (strlen($password) < 8) {
        throw new Exception('Password must be at least 8 characters.');
    }
    if ($password !== $confirm) {
        throw new Exception('Passwords do not match.');
    }
}

function createEmployee($in, $file)
{
    $d = validateEmployee($in, 0);
    checkRoleAllowed($d['role_id']);

    $password = (string)($in['password'] ?? '');
    checkPassword($password, (string)($in['confirm_password'] ?? ''), true);

    $manual = ($in['id_mode'] ?? 'auto') === 'manual';
    $username = strtolower(trim($in['username'] ?? ''));

    // auto mode: keep the previewed ID if it's still free, else make a new one
    if ($username === '' || (!$manual && usernameTaken($username))) {
        $username = suggestUsername($d['first_name'], $d['last_name'], $d['role_id']);
    }
    if (!preg_match('/^[a-z0-9_.-]{3,30}$/', $username)) {
        throw new Exception('ID must be 3-30 characters: letters, numbers, dot, dash or underscore.');
    }
    if (usernameTaken($username)) {
        throw new Exception('That ID is already taken.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $picture = savePicture($file, $username) ?? 'Not Stated';

    $sql = "INSERT INTO users (role_id, username, password_hash, first_name, middle_name, last_name,
                birth_date, sex, email, contact_no, address, profile_picture, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')";
    $stmt = run($sql, 'i' . str_repeat('s', 11), [
        $d['role_id'],
        $username,
        $hash,
        $d['first_name'],
        $d['middle_name'],
        $d['last_name'],
        $d['birth_date'],
        $d['sex'],
        $d['email'],
        $d['contact_no'],
        $d['address'],
        $picture,
    ]);

    return ['user_id' => $stmt->insert_id, 'username' => $username];
}

function updateEmployee($in, $file)
{
    $id = (int)($in['user_id'] ?? 0);
    $old = getRow('SELECT username, role_id, profile_picture FROM users WHERE user_id = ?', 'i', [$id]);
    if (!$old) {
        throw new Exception('Employee not found.');
    }

    checkCanManage((int)$old['role_id']);

    $d = validateEmployee($in, $id);
    checkRoleAllowed($d['role_id']);

    $password = (string)($in['password'] ?? '');
    checkPassword($password, (string)($in['confirm_password'] ?? ''), false);

    $status = ($in['status'] ?? '') === 'Inactive' ? 'Inactive' : 'Active';

    $sql = "UPDATE users SET role_id = ?, first_name = ?, middle_name = ?, last_name = ?, birth_date = ?,
                sex = ?, email = ?, contact_no = ?, address = ?, status = ?
            WHERE user_id = ?";
    run($sql, 'i' . str_repeat('s', 9) . 'i', [
        $d['role_id'],
        $d['first_name'],
        $d['middle_name'],
        $d['last_name'],
        $d['birth_date'],
        $d['sex'],
        $d['email'],
        $d['contact_no'],
        $d['address'],
        $status,
        $id,
    ]);

    // only change the password if a new one was typed
    if ($password !== '') {
        run('UPDATE users SET password_hash = ? WHERE user_id = ?', 'si', [password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    // only touch the picture if a new one was uploaded
    $picture = savePicture($file, $old['username']);
    if ($picture) {
        run('UPDATE users SET profile_picture = ? WHERE user_id = ?', 'si', [$picture, $id]);
        deletePicture($old['profile_picture']);
    }
}

function deleteEmployee($id)
{
    $user = getRow('SELECT role_id, profile_picture FROM users WHERE user_id = ?', 'i', [$id]);
    if (!$user) {
        throw new Exception('Employee not found.');
    }

    checkCanManage((int)$user['role_id']);

    try {
        run('DELETE FROM users WHERE user_id = ?', 'i', [$id]);
    } catch (mysqli_sql_exception $e) {
        // 1451 = other tables still point to this user
        if ($e->getCode() === 1451) {
            throw new Exception('This employee has linked records and cannot be deleted. Set the status to Inactive instead.');
        }
        throw $e;
    }

    deletePicture($user['profile_picture']);
}

/* ---------- router ---------- */

try {
    $action = $_GET['action'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        switch ($action) {
            case 'meta':
                respond(true, getMeta());
            case 'list':
                respond(true, listEmployees($_GET));
            case 'stats':
                respond(true, getStats());
            case 'username':
                respond(true, suggestUsername($_GET['first_name'] ?? '', $_GET['last_name'] ?? '', (int)($_GET['role_id'] ?? 0)));
            default:
                throw new Exception('Unknown GET action.');
        }
    }

    if ($method !== 'POST') {
        throw new Exception('Unsupported request method.');
    }

    $in = getInput();
    $file = $_FILES['profile_picture'] ?? null;

    switch ($action) {
        case 'create':
            respond(true, createEmployee($in, $file), 'Employee added successfully.');
        case 'update':
            updateEmployee($in, $file);
            respond(true, null, 'Employee updated successfully.');
        case 'delete':
            deleteEmployee((int)($in['user_id'] ?? 0));
            respond(true, null, 'Employee deleted successfully.');
        default:
            throw new Exception('Unknown POST action.');
    }
} catch (Throwable $e) {
    http_response_code(500);
    respond(false, null, $e->getMessage());
}
