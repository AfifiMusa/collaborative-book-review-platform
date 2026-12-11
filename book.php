
<?php
require 'config.php';
require_login();

/* =========================================
   1. GET BOOK INFORMATION
   ========================================= */

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    http_response_code(404);
    exit('Book not found');
}

$viewer = current_user($pdo);

$stmt = $pdo->prepare("
    SELECT
        b.*,
        p.nama AS contributor
    FROM maklumat_baru b
    JOIN maklumat_pengguna p
        ON p.id_pengguna = b.created_by
    WHERE b.id_buku = ?
");

$stmt->execute([$id]);
$book = $stmt->fetch();

if (!$book || !can_view_book($viewer, $book)) {
    http_response_code(404);
    exit('Book not available');
}

$error = '';
$can_manage = may_manage_book($viewer, $book);

$can_interact = is_admin($viewer) || (
    $book['visibility'] === 'visible' &&
    $book['approval_status'] === 'approved'
);


/* =========================================
   2. HANDLE REVIEWS AND RATINGS
   ========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $action = (string) ($_POST['action'] ?? '');

    if (!$can_interact) {

        $error = 'Reviews and ratings are disabled while the book is hidden or awaiting approval.';

    } elseif ($action === 'review') {

        $summary = trim((string) ($_POST['summary'] ?? ''));

        if (mb_strlen($summary) < 10 || mb_strlen($summary) > 5000) {

            $error = 'Review must be between 10 and 5,000 characters.';

        } else {

            $moderation_status = is_admin($viewer)
                ? 'approved'
                : 'pending';

            $stmt = $pdo->prepare("
                INSERT INTO `Review`
                    (id_buku, id_pengguna, summary, tahun, moderation_status)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $id,
                $viewer['id_pengguna'],
                $summary,
                (int) date('Y'),
                $moderation_status
            ]);

            flash(
                $moderation_status === 'approved'
                    ? 'Your review has been published.'
                    : 'Your review has been submitted for approval.'
            );

            redirect('book.php?id=' . $id . '#reviews');
        }

    } elseif ($action === 'rating') {

        $score = filter_var(
            $_POST['score'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($score === false || $score < 1 || $score > 5) {

            $error = 'Choose a rating from 1 to 5 stars.';

        } else {

            $stmt = $pdo->prepare("
                INSERT INTO Rating
                    (id_buku, id_pengguna, score)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    score = VALUES(score),
                    tarikh_rating = CURRENT_TIMESTAMP
            ");

            $stmt->execute([
                $id,
                $viewer['id_pengguna'],
                $score
            ]);

            flash('Your rating has been saved.');

            redirect('book.php?id=' . $id . '#ratings');
        }

    } else {

        $error = 'Invalid form action.';
    }
}


/* =========================================
   3. GET REVIEWS WITH MEMBER RATINGS
   ========================================= */

$stmt = $pdo->prepare("
    SELECT
        r.*,
        u.nama,
        rt.score AS user_rating

    FROM `Review` r

    JOIN maklumat_pengguna u
        ON u.id_pengguna = r.id_pengguna

    LEFT JOIN Rating rt
        ON rt.id_buku = r.id_buku
        AND rt.id_pengguna = r.id_pengguna

    WHERE r.id_buku = ?
      AND (
          r.moderation_status = 'approved'
          OR r.id_pengguna = ?
          OR ? = 1
      )

    ORDER BY
        r.masa_review DESC,
        r.id_review DESC
");

$stmt->execute([
    $id,
    $viewer['id_pengguna'],
    is_admin($viewer) ? 1 : 0
]);

$reviews = $stmt->fetchAll();


/* =========================================
   4. CALCULATE AVERAGE BOOK RATING
   ========================================= */

$stmt = $pdo->prepare("
    SELECT
        ROUND(AVG(score), 1) AS average_rating,
        COUNT(*) AS total
    FROM Rating
    WHERE id_buku = ?
");

$stmt->execute([$id]);
$rating = $stmt->fetch();

$average_rating = $rating['average_rating'] !== null
    ? (float) $rating['average_rating']
    : null;

$total_ratings = (int) $rating['total'];


/* =========================================
   5. GET CURRENT USER'S RATING
   ========================================= */

$stmt = $pdo->prepare("
    SELECT score
    FROM Rating
    WHERE id_buku = ?
      AND id_pengguna = ?
");

$stmt->execute([
    $id,
    $viewer['id_pengguna']
]);

$mine = $stmt->fetchColumn();


/* =========================================
   6. PAGE HEADER
   ========================================= */

$title = $book['tajuk_buku'];

require 'header.php';
?>


<!-- ======================================
     BOOK STATUS
     ====================================== -->

<?php if (
    $book['visibility'] === 'hidden' ||
    $book['approval_status'] !== 'approved'
): ?>

    <p class="notice">
        Book status:
        <?= status_badges($book) ?>.
        Only the contributor and admins can view this book.
    </p>

<?php endif; ?>


<!-- BACK TO LIBRARY -->

<p>
    <a class="back" href="index.php">
        &larr; Back to Library
    </a>
</p>


<!-- ERROR MESSAGE -->

<?php if ($error): ?>

    <p class="error">
        <?= e($error) ?>
    </p>

<?php endif; ?>


<!-- ======================================
     7. EDIT AND DELETE BOOK
     ====================================== -->

<?php if ($can_manage): ?>

    <div class="manage-actions book-detail-actions">

        <a
            class="btn secondary"
            href="edit_book.php?id=<?= $id ?>"
        >
            Edit Book
        </a>

        <form
            method="post"
            action="delete_book.php"
            onsubmit="return confirm('Permanently delete this book and all reviews and ratings?');"
        >

            <input
                type="hidden"
                name="csrf"
                value="<?= e(csrf_token()) ?>"
            >

            <input
                type="hidden"
                name="id"
                value="<?= $id ?>"
            >

            <button class="danger" type="submit">
                Delete Book
            </button>

        </form>

    </div>

<?php endif; ?>


<!-- ======================================
     8. BOOK INFORMATION
     ====================================== -->

<section class="detail">

    <!-- BOOK COVER -->

    <div class="detail-cover">

        <?php if ($book['gambar_muka_depan_buku']): ?>

            <img
                src="<?= e($book['gambar_muka_depan_buku']) ?>"
                alt="Cover of <?= e($book['tajuk_buku']) ?>"
            >

        <?php else: ?>

            <div class="placeholder">
                📖
                <small>No cover available</small>
            </div>

        <?php endif; ?>

    </div>


    <!-- BOOK DETAILS -->

    <div>

        <p class="eyebrow">
            <?= e($book['jenis_buku']) ?>
        </p>

        <h1>
            <?= e($book['tajuk_buku']) ?>
        </h1>

        <h2 class="byline">
            by <?= e($book['penulis']) ?>
        </h2>


        <!-- AVERAGE RATING -->

        <p class="big-rating">

            <?php if ($average_rating !== null): ?>

                <?php
                $rounded_average = (int) round($average_rating);
                ?>

                <span
                    class="gold-stars"
                    aria-label="<?= e((string) $average_rating) ?> out of 5 stars"
                >

                    <?php for ($i = 1; $i <= 5; $i++): ?>

                        <span
                            style="color: <?= $i <= $rounded_average ? '#E4A11B' : '#A8A8A8' ?>"
                        >
                            ★
                        </span>

                    <?php endfor; ?>

                </span>

                <?= e(number_format($average_rating, 1)) ?> / 5

            <?php else: ?>

                <span class="muted">
                    Not rated yet
                </span>

            <?php endif; ?>

            <small>
                (<?= $total_ratings ?> ratings)
            </small>

        </p>


        <!-- BOOK METADATA -->

        <dl class="metadata">

            <dt>Book ID</dt>
            <dd><?= (int) $book['id_buku'] ?></dd>

            <dt>Publisher</dt>
            <dd><?= e($book['penerbit']) ?></dd>

            <dt>Publication Year</dt>
            <dd><?= (int) $book['tahun'] ?></dd>

            <dt>ISBN / ISSN</dt>
            <dd>
                <?= e($book['isbn_issn'] ?: 'Not provided') ?>
            </dd>

            <dt>Place of Publication</dt>
            <dd><?= e($book['tempat_diterbitkan']) ?></dd>

            <dt>Edition / Issue</dt>
            <dd><?= e($book['cetakan_bil']) ?></dd>

            <dt>Added By</dt>
            <dd><?= e($book['contributor']) ?></dd>

        </dl>

    </div>

</section>


<!-- ======================================
     9. COMMUNITY REVIEWS AND RATINGS
     ====================================== -->

<section class="content-grid">


    <!-- COMMUNITY REVIEWS -->

    <div id="reviews">

        <h2 class="section-title">
            Community Reviews (<?= count($reviews) ?>)
        </h2>


        <!-- REVIEW FORM -->

        <?php if ($can_interact): ?>

            <form method="post" class="panel form">

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= e(csrf_token()) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="review"
                >

                <label>
                    Write a Review

                    <textarea
                        name="summary"
                        rows="5"
                        minlength="10"
                        maxlength="5000"
                        placeholder="What did you think about this book?"
                        required
                    ></textarea>

                </label>

                <button type="submit">
                    Post Review
                </button>

            </form>

        <?php else: ?>

            <p class="notice">
                Reviews are currently disabled for this book.
            </p>

        <?php endif; ?>


        <!-- NO REVIEWS -->

        <?php if (!$reviews): ?>

            <p class="muted">
                No reviews yet. Share the first one!
            </p>

        <?php endif; ?>


        <!-- REVIEW LIST -->

        <?php foreach ($reviews as $review): ?>

            <article class="review">

                <!-- REVIEW HEADER -->

                <div class="review-top">

                    <strong>
                        <?= e($review['nama']) ?>
                    </strong>

                    <?php if ($review['moderation_status'] !== 'approved'): ?>

                        <span class="pill">
                            <?= e(ucfirst($review['moderation_status'])) ?>
                        </span>

                    <?php endif; ?>

                    <time datetime="<?= e($review['masa_review']) ?>">
                        <?= e(date(
                            'j M Y, g:i A',
                            strtotime($review['masa_review'])
                        )) ?>
                    </time>

                </div>


                <!-- MEMBER'S STAR RATING -->

                <?php if ($review['user_rating'] !== null): ?>

                    <?php
                    $user_score = (int) $review['user_rating'];
                    ?>

                    <div
                        class="comment-rating"
                        aria-label="<?= $user_score ?> out of 5 stars"
                    >

                        <?php for ($i = 1; $i <= 5; $i++): ?>

                            <span class="<?= $i <= $user_score ? 'rating-filled' : 'rating-unfilled' ?>">
                                ★
                            </span>

                        <?php endfor; ?>

                        <small>
                            <?= $user_score ?>/5
                        </small>

                    </div>

                <?php endif; ?>


                <!-- REVIEW CONTENT -->

                <p>
                    <?= nl2br(e($review['summary'])) ?>
                </p>


                <!-- REVIEW METADATA -->

                <small class="muted">

                    Review ID <?= (int) $review['id_review'] ?>

                    &middot;

                    User ID <?= (int) $review['id_pengguna'] ?>

                    &middot;

                    Book ID <?= (int) $review['id_buku'] ?>

                    &middot;

                    Year <?= (int) $review['tahun'] ?>

                </small>

            </article>

        <?php endforeach; ?>

    </div>


    <!-- ======================================
         10. RATE THIS BOOK
         ====================================== -->

    <aside id="ratings">

        <h2 class="section-title">
            Rate This Book
        </h2>

        <?php if ($can_interact): ?>

            <form method="post" class="panel form">

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= e(csrf_token()) ?>"
                >

                <input
                    type="hidden"
                    name="action"
                    value="rating"
                >


                <!-- INTERACTIVE STAR PICKER -->

                <fieldset class="star-field">

                    <legend>
                        Your Rating
                    </legend>

                    <div
                        class="star-picker"
                        aria-label="Choose a star rating"
                    >

                        <?php for ($i = 5; $i >= 1; $i--): ?>

                            <input
                                type="radio"
                                id="star<?= $i ?>"
                                name="score"
                                value="<?= $i ?>"
                                <?= (string) $mine === (string) $i ? 'checked' : '' ?>
                                required
                            >

                            <label
                                for="star<?= $i ?>"
                                title="<?= $i ?> stars"
                                aria-label="<?= $i ?> stars"
                            >
                                ★
                            </label>

                        <?php endfor; ?>

                    </div>

                </fieldset>


                <!-- SUBMIT RATING -->

                <button type="submit">

                    <?= $mine !== false
                        ? 'Update Rating'
                        : 'Submit Rating'
                    ?>

                </button>

                <small class="muted">
                    One rating per user per book.
                    You can update yours.
                </small>

            </form>

        <?php else: ?>

            <p class="notice">
                Ratings are currently disabled for this book.
            </p>

        <?php endif; ?>

    </aside>

</section>


<?php require 'footer.php'; ?>
