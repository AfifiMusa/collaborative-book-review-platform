
<?php
require 'config.php';
require_login();

/* ==========================================
   1. INITIAL CONFIGURATION
   ========================================== */

$error = '';
$user = current_user($pdo);

$isAdmin = is_admin($user);

$approvalStatus = $isAdmin ? 'approved' : 'pending';

// Keep submitted form values if validation fails.
$form = [
    'title'     => '',
    'author'    => '',
    'publisher' => '',
    'year'      => '',
    'isbn'      => '',
    'place'     => '',
    'edition'   => '',
    'type'      => ''
];


/* ==========================================
   2. HANDLE FORM SUBMISSION
   ========================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    foreach ($form as $field => $default) {
        $form[$field] = trim(
            (string) ($_POST[$field] ?? '')
        );
    }

    $bookTitle = $form['title'];
    $author = $form['author'];
    $publisher = $form['publisher'];
    $year = filter_var(
        $form['year'],
        FILTER_VALIDATE_INT
    );

    $isbn = $form['isbn'];
    $place = $form['place'];
    $edition = $form['edition'];
    $type = $form['type'];

    $coverPath = null;


    /* ======================================
       3. VALIDATE BOOK INFORMATION
       ====================================== */

    $allowedTypes = [
        'Fiction',
        'Non-fiction',
        'Textbook',
        'Reference',
        'Biography',
        'Journal',
        'Other'
    ];

    if (
        $bookTitle === '' ||
        $author === '' ||
        $publisher === '' ||
        $place === '' ||
        $edition === '' ||
        $type === ''
    ) {
        $error = 'Please complete all required fields.';

    } elseif (
        $year === false ||
        $year < 1450 ||
        $year > (int) date('Y') + 1
    ) {
        $error = 'Please enter a valid publication year.';

    } elseif (
        mb_strlen($bookTitle) > 255 ||
        mb_strlen($author) > 190 ||
        mb_strlen($publisher) > 190 ||
        mb_strlen($place) > 190 ||
        mb_strlen($edition) > 80 ||
        mb_strlen($type) > 80 ||
        mb_strlen($isbn) > 32
    ) {
        $error = 'One or more fields exceed the maximum length.';

    } elseif (!in_array($type, $allowedTypes, true)) {
        $error = 'Please choose a valid book type.';
    }


    /* ======================================
       4. VALIDATE AND UPLOAD COVER IMAGE
       ====================================== */

    if (
        $error === '' &&
        isset($_FILES['cover']) &&
        $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        $file = $_FILES['cover'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'Unable to upload the cover image.';

        } elseif (
            $file['size'] <= 0 ||
            $file['size'] > 3 * 1024 * 1024
        ) {
            $error = 'Cover image must be smaller than 3 MB.';

        } else {

            $allowedMimeTypes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            $finfo = new finfo(FILEINFO_MIME_TYPE);

            $mimeType = $finfo->file(
                $file['tmp_name']
            );

            $extension = $allowedMimeTypes[$mimeType] ?? null;

            if (
                !$extension ||
                getimagesize($file['tmp_name']) === false
            ) {
                $error = 'Only valid JPEG, PNG, and WebP images are supported.';

            } else {

                $uploadDirectory = __DIR__ . '/uploads/';

                if (
                    !is_dir($uploadDirectory) &&
                    !mkdir($uploadDirectory, 0755, true)
                ) {
                    $error = 'Unable to create the upload directory.';

                } else {

                    $fileName = bin2hex(
                        random_bytes(16)
                    ) . '.' . $extension;

                    $coverPath = 'uploads/' . $fileName;

                    $destination = __DIR__ . '/' . $coverPath;

                    if (!move_uploaded_file(
                        $file['tmp_name'],
                        $destination
                    )) {
                        $coverPath = null;
                        $error = 'Could not save the cover image.';
                    }
                }
            }
        }
    }


    /* ======================================
       5. SAVE BOOK TO DATABASE
       ====================================== */

    if ($error === '') {

        try {

            $stmt = $pdo->prepare("
                INSERT INTO maklumat_baru (
                    tajuk_buku,
                    penulis,
                    penerbit,
                    tahun,
                    isbn_issn,
                    tempat_diterbitkan,
                    cetakan_bil,
                    jenis_buku,
                    gambar_muka_depan_buku,
                    created_by,
                    approval_status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $bookTitle,
                $author,
                $publisher,
                $year,
                $isbn !== '' ? $isbn : null,
                $place,
                $edition,
                $type,
                $coverPath,
                $user['id_pengguna'],
                $approvalStatus
            ]);


            /* ==================================
               6. GET NEWLY INSERTED BOOK ID
               ================================== */

            $newBookId = (int) $pdo->lastInsertId();


            /* ==================================
               7. SUCCESS MESSAGE
               ================================== */

            if ($isAdmin) {

                flash('Book added successfully.');

            } else {

                flash('Book submitted for administrator approval.');
            }


            /* ==================================
               8. REDIRECT USER
               ================================== */

            if ($newBookId > 0) {

                redirect('book.php?id=' . $newBookId);

            } else {

                // The book was saved, but MySQL did
                // not provide an auto-generated ID.
                redirect('profile.php');
            }

        } catch (PDOException $exception) {

            // Remove newly uploaded image if
            // the database insert fails.
            if ($coverPath !== null) {

                $uploadedFile = __DIR__ . '/' . $coverPath;

                if (is_file($uploadedFile)) {
                    unlink($uploadedFile);
                }
            }

            error_log(
                'Buku Repository insert error: ' .
                $exception->getMessage()
            );

            $error = 'Unable to save the book. Please try again.';
        }
    }
}


/* ==========================================
   9. PAGE HEADER
   ========================================== */

$title = 'Add New Book';

require 'header.php';
?>


<!-- ======================================
     10. PAGE TITLE
     ====================================== -->

<div class="page-head">

    <p class="eyebrow">
        GROW OUR COLLECTION
    </p>

    <h1>Add New Book</h1>

    <p>Share a title with the community.</p>

</div>


<!-- ERROR MESSAGE -->

<?php if ($error): ?>

    <p class="error">
        <?= e($error) ?>
    </p>

<?php endif; ?>


<!-- ======================================
     11. ADD BOOK FORM
     ====================================== -->

<form
    method="post"
    enctype="multipart/form-data"
    class="panel form two-col"
>

    <input
        type="hidden"
        name="csrf"
        value="<?= e(csrf_token()) ?>"
    >


    <!-- BOOK TITLE -->

    <label>
        Book Title *

        <input
            type="text"
            name="title"
            maxlength="255"
            value="<?= e($form['title']) ?>"
            required
        >
    </label>


    <!-- AUTHOR -->

    <label>
        Author *

        <input
            type="text"
            name="author"
            maxlength="190"
            value="<?= e($form['author']) ?>"
            required
        >
    </label>


    <!-- PUBLISHER -->

    <label>
        Publisher *

        <input
            type="text"
            name="publisher"
            maxlength="190"
            value="<?= e($form['publisher']) ?>"
            required
        >
    </label>


    <!-- PUBLICATION YEAR -->

    <label>
        Publication Year *

        <input
            type="number"
            name="year"
            min="1450"
            max="<?= (int) date('Y') + 1 ?>"
            value="<?= e($form['year']) ?>"
            required
        >
    </label>


    <!-- ISBN / ISSN -->

    <label>
        ISBN / ISSN

        <input
            type="text"
            name="isbn"
            maxlength="32"
            value="<?= e($form['isbn']) ?>"
        >
    </label>


    <!-- PLACE OF PUBLICATION -->

    <label>
        Place of Publication *

        <input
            type="text"
            name="place"
            maxlength="190"
            value="<?= e($form['place']) ?>"
            required
        >
    </label>


    <!-- EDITION / ISSUE -->

    <label>
        Edition / Issue *

        <input
            type="text"
            name="edition"
            maxlength="80"
            placeholder="e.g., 2nd edition"
            value="<?= e($form['edition']) ?>"
            required
        >
    </label>


    <!-- BOOK TYPE -->

    <label>
        Book Type *

        <select name="type" required>

            <option value="">
                Choose type
            </option>

            <?php foreach ($allowedTypes = [
                'Fiction',
                'Non-fiction',
                'Textbook',
                'Reference',
                'Biography',
                'Journal',
                'Other'
            ] as $bookType): ?>

                <option
                    value="<?= e($bookType) ?>"
                    <?= $form['type'] === $bookType ? 'selected' : '' ?>
                >
                    <?= e($bookType) ?>
                </option>

            <?php endforeach; ?>

        </select>
    </label>


    <!-- BOOK COVER -->

    <label class="span-all">

        Front Cover (JPEG, PNG, or WebP, max 3 MB)

        <input
            type="file"
            name="cover"
            accept="image/jpeg,image/png,image/webp"
        >

    </label>


    <!-- SAVE BUTTON -->

    <div class="span-all">

        <button type="submit">
            Save Book
        </button>

    </div>

</form>


<?php require 'footer.php'; ?>
