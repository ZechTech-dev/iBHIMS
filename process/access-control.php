<?php
// Check login status and role permissions.

if (session_status() === PHP_SESSION_NONE) {
    $isHttps =
        (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ||
        strtolower((string) ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "")) === "https";
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => $isHttps,
        "httponly" => true,
        "samesite" => "Lax",
    ]);
    ini_set("session.gc_maxlifetime", "3600");
    session_start();
}

const SESSION_IDLE_SECONDS = 3600;

function destroyStaffSession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000, 'path' => $params['path'],
            'domain' => $params['domain'], 'secure' => $params['secure'],
            'httponly' => $params['httponly'], 'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

if (isset($_SESSION['user_id'])) {
    header('Cache-Control: no-store, private');
    $now = time();
    $last = (int) ($_SESSION['last_activity'] ?? $now);
    if ($now - $last >= SESSION_IDLE_SECONDS) {
        destroyStaffSession();
        $path = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        if (stripos($path, '/Api/') !== false) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Session expired due to inactivity.',
                'redirect' => '/iBHIMS/auth/login.php?expired=1']);
        } else {
            header('Location: /iBHIMS/auth/login.php?expired=1');
        }
        exit();
    }
    // Navigation and form submissions count; background GET polling does not.
    $navigation = ($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '') === 'navigate';
    $mutation = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
        && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'session.php' && isSameOriginMutation();
    if ($navigation || $mutation || !isset($_SESSION['last_activity'])) $_SESSION['last_activity'] = $now;
}

// Browser writes must originate from this host to block cross-site form/fetch requests.
function isSameOriginMutation(): bool
{
    $method = strtoupper((string) ($_SERVER["REQUEST_METHOD"] ?? "GET"));
    if (in_array($method, ["GET", "HEAD", "OPTIONS"], true)) {
        return true;
    }

    $source = $_SERVER["HTTP_ORIGIN"] ?? ($_SERVER["HTTP_REFERER"] ?? "");
    $hostHeader = (string) ($_SERVER["HTTP_HOST"] ?? "");
    if ($source === "" || $hostHeader === "" || strtolower($source) === "null") {
        return false;
    }

    $sourceHost = strtolower((string) parse_url($source, PHP_URL_HOST));
    $requestHost = strtolower((string) parse_url("http://" . $hostHeader, PHP_URL_HOST));
    if ($sourceHost === "" || $requestHost === "" || !hash_equals($requestHost, $sourceHost)) {
        return false;
    }

    $sourcePort = parse_url($source, PHP_URL_PORT);
    $requestPort = parse_url("http://" . $hostHeader, PHP_URL_PORT);
    $isHttps =
        (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ||
        strtolower((string) ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "")) === "https";
    $defaultPort = $isHttps ? 443 : 80;
    return (int) ($sourcePort ?? $defaultPort) === (int) ($requestPort ?? $defaultPort);
}

// Get the current username.
function getUsername(): ?string
{
    return $_SESSION["username"] ?? null;
}

// Get the current role.
function getRole(): ?string
{
    return $_SESSION["role"] ?? null;
}

// Check whether the user is logged in.
function isLoggedIn(): bool
{
    return isset($_SESSION["user_id"]);
}

// Check one role.
function isRole(string $role): bool
{
    if (!isset($_SESSION["role"])) {
        return false;
    }

    return strtoupper(trim($_SESSION["role"])) === strtoupper(trim($role));
}

// Check whether the current role is included in the allowed roles.
function hasAnyRole(array $roles): bool
{
    foreach ($roles as $role) {
        if (isRole($role)) {
            return true;
        }
    }

    return false;
}

// Require a logged-in user for a normal page.
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header("Location: ../auth/login.php");
        exit();
    }
}

// Require one of the supplied roles for a normal page.
function requireRole(array $allowedRoles): void
{
    requireLogin();

    if (!hasAnyRole($allowedRoles)) {
        header("Location: ../pages/dashboard.php");
        exit();
    }

    if (!isSameOriginMutation()) {
        http_response_code(403);
        exit("This request could not be verified. Reload the page and try again.");
    }
}

// Require one of the supplied roles for an API endpoint.
function requireApiRole(array $allowedRoles): void
{
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode([
            "success" => false,
            "message" => "Please log in first.",
        ]);
        exit();
    }

    if (!hasAnyRole($allowedRoles)) {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "message" => "You do not have permission to perform this action.",
        ]);
        exit();
    }

    if (!isSameOriginMutation()) {
        http_response_code(403);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode([
            "success" => false,
            "message" => "This request could not be verified. Reload the page and try again.",
        ]);
        exit();
    }
}

// Admin-level pages and actions.
function requireAdmin(): void
{
    requireRole(["ADMIN", "SUPERADMIN"]);
}

// Pages that are available to all staff roles shown in the main header.
function requireManagement(): void
{
    requireRole(["SUPERADMIN", "ADMIN", "NURSE", "BHW"]);
}

?>
