<?php
// profile pictures: stored in uploads/avatars/, file name in Users.user_avatar (and $_SESSION['avatar'] after login)
// uploaded on user/settings.php, saved by user/save-avatar.php

const AVATAR_DIR      = __DIR__ . '/../uploads/avatars/';
const AVATAR_MAX_SIZE = 2 * 1024 * 1024; // 2 MB
const AVATAR_TYPES    = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];

// round picture, or the name's initials when there's no picture (or its file is gone)
// $class sizes it, e.g. 'avatar-large' on the settings card
function avatarHtml(string $root, ?string $file, string $name, string $class = ''): string {
    $class = trim("avatar $class");
    if ($file && preg_match('/^[a-f0-9]{16}\.(jpg|png|gif|webp)$/', $file) && is_file(AVATAR_DIR . $file)) {
        $src = "$root/uploads/avatars/$file?v=" . filemtime(AVATAR_DIR . $file);
        return '<img src="' . htmlspecialchars($src) . '" alt="" class="' . $class . '">';
    }
    $words = preg_split('/[\s_.\-]+/', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    $initials = strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice($words, 0, 2))));
    return '<span class="' . $class . ' avatar-initials" aria-hidden="true">' . htmlspecialchars($initials ?: '?') . '</span>';
}

// removes an old picture's file (only names this site made)
function deleteAvatarFile(?string $file): void {
    if ($file && preg_match('/^[a-f0-9]{16}\.(jpg|png|gif|webp)$/', $file) && is_file(AVATAR_DIR . $file)) {
        unlink(AVATAR_DIR . $file);
    }
}
