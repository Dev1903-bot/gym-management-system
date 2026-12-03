<?php
// helper functions

function generateUniqueCode($prefix, $table, $column, $length = 6, $db_link) {
    $code = "";
    $isUnique = false;
    while (!$isUnique) {
        $code = $prefix . str_pad(mt_rand(1, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
        $stmt = $db_link->prepare("SELECT COUNT(*) FROM {$table} WHERE {$column} = ?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
        if ($count == 0) {
            $isUnique = true;
        }
    }
    return $code;
}

function formatAccountId($prefix, $record_id) {
    return $prefix . str_pad((string)$record_id, 4, '0', STR_PAD_LEFT);
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hashedPassword) {
    return password_verify($password, $hashedPassword);
}

function redirect($url) {
    header("Location: " . $url);
    exit();
}

function showAlert($type, $title, $message) {
    $_SESSION["alert"] = ["type" => $type, "title" => $title, "message" => $message];
}

function isLoggedIn() {
    return isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true;
}

function isAdmin() {
    return isLoggedIn() && isset($_SESSION["user_type"]) && $_SESSION["user_type"] === "admin";
}

function isMember() {
    return isLoggedIn() && isset($_SESSION["user_type"]) && $_SESSION["user_type"] === "member";
}

function isTrainer() {
    return isLoggedIn() && isset($_SESSION["user_type"]) && $_SESSION["user_type"] === "trainer";
}

function csrfToken() {
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

function csrfTokenIsValid($submitted_token) {
    return is_string($submitted_token)
        && isset($_SESSION["csrf_token"])
        && hash_equals($_SESSION["csrf_token"], $submitted_token);
}
?>
