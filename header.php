<?php $title = $title ?? 'Buku Repository'; ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($title) ?> | Buku Repository</title><link rel="stylesheet" href="assets/style.css" defer></head><body>
<?php if (logged_in()): $nav_user=current_user($pdo); ?>
<header id="navbar" class="navbar"><a class="brand" href="index.php">📚 Buku Repository</a><nav aria-label="Main navigation"><a href="index.php">Library</a><a href="add_book.php">Add New Book</a><a href="profile.php">My Profile</a><?php if (is_admin($nav_user)): ?><a href="manage_books.php">Manage Books</a><a href="manage_reviews.php">Moderate Reviews</a><a href="admin_summary.php">Dashboard</a><?php endif; ?><form action="logout.php" method="post" class="inline"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button class="navlogout" type="submit">Log Out</button></form></nav></header>
<?php endif; ?><?php $active_page=basename($_SERVER['SCRIPT_NAME']); ?>
<script>document.addEventListener('DOMContentLoaded',()=>{const path=location.pathname.split('/').pop();document.querySelectorAll('.navbar nav a').forEach(a=>{if(a.getAttribute('href')===path){a.classList.add('active');a.setAttribute('aria-current','page')}})});</script>
<main class="container <?= logged_in() ? 'with-nav' : '' ?>">
<?php show_flash(); ?>
