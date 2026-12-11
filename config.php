<?php
declare(strict_types=1);
session_start();
const DB_HOST = '127.0.0.1';
const DB_NAME = 'Buku';
const DB_USER = 'root';
const DB_PASS = ''; // Change for your local MySQL configuration.
try {
    $pdo = new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) { http_response_code(500); exit('Database connection failed. Check config.php and import schema.sql.'); }
function e(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function logged_in(): bool { return isset($_SESSION['user_id']); }
function require_login(): void { if (!logged_in()) { header('Location: login.php'); exit; } }
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_check(): void { if (!isset($_POST['csrf']) || !hash_equals(csrf_token(), (string)$_POST['csrf'])) { http_response_code(403); exit('Invalid form token'); } }
function redirect(string $path): never { header('Location: '.$path); exit; }
function current_user(PDO $pdo): array { $stmt=$pdo->prepare('SELECT * FROM maklumat_pengguna WHERE id_pengguna=?'); $stmt->execute([$_SESSION['user_id']]); $user=$stmt->fetch(); if (!$user) { session_destroy(); redirect('login.php'); } return $user; }
function flash(string $message): void { $_SESSION['flash']=$message; }
function show_flash(): void { if (isset($_SESSION['flash'])) { echo '<p class="notice">'.e($_SESSION['flash']).'</p>'; unset($_SESSION['flash']); } }

function is_admin(array $user): bool { return $user['kategori'] === 'admin'; }
function may_manage_book(array $user, array $book): bool { return is_admin($user) || (int)$user['id_pengguna'] === (int)$book['created_by']; }
function find_book(PDO $pdo, int $id): ?array { $s=$pdo->prepare('SELECT * FROM maklumat_baru WHERE id_buku=?'); $s->execute([$id]); return $s->fetch() ?: null; }
function require_book_manager(PDO $pdo, int $id): array { $book=find_book($pdo,$id); if (!$book) { http_response_code(404); exit('Book not found.'); } if (!may_manage_book(current_user($pdo),$book)) { http_response_code(403); exit('You are not allowed to manage this book.'); } return $book; }
function store_cover(string $field, ?string &$error): ?string {
 if (!isset($_FILES[$field]) || $_FILES[$field]['error']===UPLOAD_ERR_NO_FILE) return null;
 $f=$_FILES[$field]; if ($f['error']!==UPLOAD_ERR_OK || $f['size']>3*1024*1024) { $error='Cover image must be under 3 MB.'; return null; }
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']); $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
 if (!$ext || !getimagesize($f['tmp_name'])) { $error='Please upload a valid JPEG, PNG or WebP image.'; return null; }
 $name='uploads/'.bin2hex(random_bytes(16)).'.'.$ext;
 if (!move_uploaded_file($f['tmp_name'], __DIR__.'/'.$name)) { $error='Unable to save cover image.'; return null; }
 return $name;
}
function book_input_error(array $p): string {
 $required=['title'=>255,'author'=>190,'publisher'=>190,'place'=>190,'edition'=>80,'type'=>80];
 foreach ($required as $k=>$limit) { $v=trim((string)($p[$k]??'')); if ($v==='' || mb_strlen($v)>$limit) return 'Please complete all required fields with valid lengths.'; }
 $y=filter_var($p['year']??null,FILTER_VALIDATE_INT);
 if ($y===false || $y<1450 || $y>(int)date('Y')+1 || mb_strlen(trim((string)($p['isbn']??'')))>32) return 'Please enter a valid publication year and ISBN/ISSN.';
 return '';
}

function can_view_book(array $user, array $book): bool {
 return is_admin($user) || (int)$user['id_pengguna']===(int)$book['created_by']
     || ($book['visibility']==='visible' && $book['approval_status']==='approved');
}
function require_visible_book(PDO $pdo, int $id): array {
 $book=find_book($pdo,$id);
 if (!$book || !can_view_book(current_user($pdo),$book)) { http_response_code(404); exit('Book not available.'); }
 return $book;
}
function status_badges(array $book): string {
 return '<span class="pill">'.e(ucfirst($book['approval_status'])).'</span> <span class="pill">'.e(ucfirst($book['visibility'])).'</span>';
}
