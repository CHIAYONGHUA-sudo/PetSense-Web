<?php
// changes or removes the logged-in user's profile picture (the card on user/settings.php)
// action=upload with a file "avatar", or action=remove
require '../includes/auth.php';
requireRole(['Customer', 'Staff', 'Doctor', 'Admin'], '..');
require '../db_connect.php';
require '../includes/back-link.php';
require '../includes/avatar.php';

// a file bigger than post_max_size empties $_POST, so the token is missing too: say why
if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    done('error', "That picture is too big. Please choose one under 2 MB.");
}
if ($_SERVER["REQUEST_METHOD"] != "POST" || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    done('error', "That form has expired. Please try again.");
}

$stmt = $conn->prepare("SELECT user_id, user_avatar FROM Users WHERE username = ?");
$stmt->bind_param("s", $_SESSION['username']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$user) {
    session_destroy();
    header("Location: ../registration/index.php");
    exit();
}

if (($_POST['action'] ?? '') == 'remove') {
    setAvatar($conn, $user, null);
    done('success', "Profile picture removed.");
}

// upload: a real image of an allowed type, under the size limit
$file = $_FILES['avatar'] ?? null;
if (!$file || $file['error'] == UPLOAD_ERR_NO_FILE) {
    done('error', "Please choose a picture first.");
}
if ($file['error'] == UPLOAD_ERR_INI_SIZE || $file['error'] == UPLOAD_ERR_FORM_SIZE || $file['size'] > AVATAR_MAX_SIZE) {
    done('error', "That picture is too big. Please choose one under 2 MB.");
}
if ($file['error'] != UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
    done('error', "Uploading failed, please try again.");
}
// the type is read from the file itself, never from its name or what the browser says
$info = @getimagesize($file['tmp_name']);
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
$ext  = $info ? (AVATAR_TYPES[$info[2]] ?? null) : null;
if (!$ext || $mime !== $info['mime'] || $info[0] < 1 || $info[1] < 1 || $info[0] > 6000 || $info[1] > 6000) {
    done('error', "Please choose a JPG, PNG, GIF or WebP picture.");
}

// random name, so it can't be guessed or clash with another user's
$name = bin2hex(random_bytes(8)) . ".$ext";
if ((!is_dir(AVATAR_DIR) && !mkdir(AVATAR_DIR, 0755, true)) || !move_uploaded_file($file['tmp_name'], AVATAR_DIR . $name)) {
    done('error', "Saving the picture failed, please try again.");
}
setAvatar($conn, $user, $name);
done('success', "Profile picture updated.");

// saves the new name (or NULL), then deletes the old file
function setAvatar(mysqli $conn, array $user, ?string $name): void {
    $stmt = $conn->prepare("UPDATE Users SET user_avatar = ? WHERE user_id = ?");
    $stmt->bind_param("si", $name, $user['user_id']);
    $stmt->execute();
    $stmt->close();
    deleteAvatarFile($user['user_avatar']);
    $_SESSION['avatar'] = $name; // the nav bar's picture
}

// back to settings, keeping where its Back button goes
function done(string $type, string $message) {
    $_SESSION['popup'] = ['type' => $type, 'message' => $message];
    $back = safeBackUrl($_POST['back'] ?? '');
    header("Location: settings.php" . ($back !== null ? '?' . http_build_query(['back' => $back]) : ''));
    exit();
}
?>
