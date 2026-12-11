
<?php
require 'config.php';
require_login();

/* =========================================
   1. GET CURRENT USER INFORMATION
   ========================================= */

$user = current_user($pdo);

/*
 * Retrieve the profile picture path.
 * If no picture exists, display the user's initial.
 */
$profilePicture = $user['profile_picture'] ?? null;

$userInitial = mb_strtoupper(
    mb_substr($user['nama'], 0, 1)
);

/* =========================================
   2. GET BOOKS SUBMITTED BY USER
   ========================================= */

$stmt = $pdo->prepare("
    SELECT *
    FROM maklumat_baru
    WHERE created_by = ?
    ORDER BY created_at DESC, id_buku DESC
");

$stmt->execute([
    $user['id_pengguna']
]);

$books = $stmt->fetchAll();

$title = 'My Profile';

require 'header.php';
?>


<!-- ======================================
     3. PAGE HEADER
     ====================================== -->

<div class="page-head">

    <p class="eyebrow">
        YOUR ACCOUNT
    </p>

    <h1>My Profile</h1>

</div>


<!-- ======================================
     4. USER PROFILE INFORMATION
     ====================================== -->

<div class="panel profile">

    <!-- PROFILE PICTURE -->

    <div class="profile-picture-section">

        <div class="avatar profile-avatar">

            <?php if ($profilePicture): ?>

                <img
                    src="<?= e($profilePicture) ?>"
                    alt="Profile picture of <?= e($user['nama']) ?>"
                    class="profile-image"
                >

            <?php else: ?>

                <span class="profile-initial">
                    <?= e($userInitial) ?>
                </span>

            <?php endif; ?>

        </div>


        <!-- CHANGE PROFILE PICTURE -->

        <form
            action="upload_profile_picture.php"
            method="POST"
            enctype="multipart/form-data"
            class="profile-upload-form"
        >

            <input
                type="hidden"
                name="csrf"
                value="<?= e(csrf_token()) ?>"
            >

            <label for="profile_picture">
                Change Profile Picture
            </label>

            <input
                type="file"
                id="profile_picture"
                name="profile_picture"
                accept="image/jpeg,image/png,image/webp"
                required
            >

            <small class="muted">
                JPG, PNG or WebP. Maximum 2 MB.
            </small>

            <button type="submit">
                Upload Picture
            </button>

        </form>

    </div>


    <!-- USER DETAILS -->

    <div class="profile-details">

        <h2 class="profile-username">
            <?= e($user['nama']) ?>
        </h2>

        <p class="muted">
            <?= e($user['email']) ?>
        </p>

        <p>
            <span class="pill">
                <?= e(ucfirst($user['kategori'])) ?>
            </span>
        </p>

        <p>
            <strong>User ID:</strong>
            <?= (int) $user['id_pengguna'] ?>

            &nbsp;

            <strong>Books Added:</strong>
            <?= count($books) ?>
        </p>

        <p>
            <strong>Member Since:</strong>
            <?= e(date(
                'j F Y',
                strtotime($user['created_at'])
            )) ?>
        </p>

    </div>

</div>


<!-- ======================================
     5. BOOKS I'VE ADDED
     ====================================== -->

<div class="section-heading">

    <h2>
        Books I've Added (<?= count($books) ?>)
    </h2>

    <a class="btn" href="add_book.php">
        + Add a Book
    </a>

</div>


<!-- EMPTY BOOK LIST -->

<?php if (!$books): ?>

    <div class="empty">
        You haven't added any books yet.
    </div>

<?php else: ?>


    <!-- USER'S BOOK LIST -->

    <div class="my-books">

        <?php foreach ($books as $book): ?>

            <article class="my-book panel">

                <!-- BOOK COVER -->

                <a
                    class="my-book-cover"
                    href="book.php?id=<?= (int) $book['id_buku'] ?>"
                >

                    <?php if ($book['gambar_muka_depan_buku']): ?>

                        <img
                            src="<?= e($book['gambar_muka_depan_buku']) ?>"
                            alt="Cover of <?= e($book['tajuk_buku']) ?>"
                        >

                    <?php else: ?>

                        📖

                    <?php endif; ?>

                </a>


                <!-- BOOK INFORMATION -->

                <div>

                    <h3>
                        <a href="book.php?id=<?= (int) $book['id_buku'] ?>">
                            <?= e($book['tajuk_buku']) ?>
                        </a>
                    </h3>

                    <p>
                        <?= status_badges($book) ?>
                    </p>

                    <p class="muted">

                        <?= e($book['penulis']) ?>

                        &middot;

                        <?= (int) $book['tahun'] ?>

                        &middot;

                        ID <?= (int) $book['id_buku'] ?>

                    </p>


                    <!-- BOOK MANAGEMENT ACTIONS -->

                    <div class="manage-actions">

                        <!-- HIDE / SHOW BOOK -->

                        <form
                            action="toggle_visibility.php"
                            method="post"
                        >

                            <input
                                type="hidden"
                                name="csrf"
                                value="<?= e(csrf_token()) ?>"
                            >

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int) $book['id_buku'] ?>"
                            >

                            <button
                                class="secondary"
                                type="submit"
                            >
                                <?= $book['visibility'] === 'hidden'
                                    ? 'Show Book'
                                    : 'Hide Book'
                                ?>
                            </button>

                        </form>


                        <!-- EDIT BOOK -->

                        <a
                            class="btn secondary"
                            href="edit_book.php?id=<?= (int) $book['id_buku'] ?>"
                        >
                            Edit
                        </a>


                        <!-- DELETE BOOK -->

                        <form
                            method="post"
                            action="delete_book.php"
                            onsubmit="return confirm('Delete this book and all of its reviews and ratings? This cannot be undone.');"
                        >

                            <input
                                type="hidden"
                                name="csrf"
                                value="<?= e(csrf_token()) ?>"
                            >

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int) $book['id_buku'] ?>"
                            >

                            <button
                                class="danger"
                                type="submit"
                            >
                                Delete
                            </button>

                        </form>

                    </div>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

<?php endif; ?>


<?php require 'footer.php'; ?>
