
<?php
require 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

csrf_check();

$user = current_user($pdo);
$userId = (int) $user['id_pengguna'];

if (
    !isset($_FILES['profile_picture']) ||
    $_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK
) {
    flash('Please select a valid image.');
    redirect('profile.php');
}

$file = $_FILES['profile_picture'];

if ($file['size'] > 2 * 1024 * 1024 || $file['size'] <= 0) {
    flash('Image must be smaller than 2 MB.');
    redirect('profile.php');
}

// Validate the actual file type, not its filename.
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);

$allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp'
];

if (
    !isset($allowed[$mime]) ||
    getimagesize($file['tmp_name']) === false
) {
    flash('Only valid JPG, PNG and WebP images are allowed.');
    redirect('profile.php');
}

$uploadDirectory = __DIR__ . '/uploads/profiles/';

if (!is_dir($uploadDirectory)) {
    if (!mkdir($uploadDirectory, 0755, true)) {
        http_response_code(500);
        exit('Unable to create upload directory.');
    }
}

$fileName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

$destination = $uploadDirectory . $fileName;
$relativePath = 'uploads/profiles/' . $fileName;

if (!move_uploaded_file($file['tmp_name'], $destination)) {
    flash('Unable to upload profile picture.');
    redirect('profile.php');
}

try {
    $stmt = $pdo->prepare("
        UPDATE maklumat_pengguna
        SET profile_picture = ?
        WHERE id_pengguna = ?
    ");

    $stmt->execute([$relativePath, $userId]);

} catch (Throwable $e) {
    unlink($destination);
    throw $e;
}

flash('Profile picture updated successfully.');
redirect('profile.php');
