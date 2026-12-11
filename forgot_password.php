
<?php
require 'config.php';
require_once 'send_reset_email.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $email = trim((string) ($_POST['email'] ?? ''));

    // Generic response prevents account enumeration.
    $message = 'If this email is registered, a password reset link will be sent.';

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {

        // Find the registered user.
        $stmt = $pdo->prepare("
            SELECT id_pengguna
            FROM maklumat_pengguna
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);
        $userId = $stmt->fetchColumn();

        if ($userId !== false) {

            try {
                // Generate a secure, random reset token.
                $token = bin2hex(random_bytes(32));

                // Only store the hash in the database.
                $tokenHash = hash('sha256', $token);

                // Invalidate previous reset tokens.
                $stmt = $pdo->prepare("
                    DELETE FROM password_resets
                    WHERE id_pengguna = ?
                ");
                $stmt->execute([$userId]);

                // Store token with a 30-minute expiration.
                $stmt = $pdo->prepare("
                    INSERT INTO password_resets
                        (id_pengguna, token_hash, expires_at)
                    VALUES (
                        ?, ?,
                        DATE_ADD(NOW(), INTERVAL 30 MINUTE)
                    )
                ");

                $stmt->execute([
                    $userId,
                    $tokenHash
                ]);

                // Build the reset link for local XAMPP.
                $resetLink =
                    'http://localhost/buku_repository/reset_password.php?token='
                    . urlencode($token);

                // Send the email through PHPMailer.
                sendResetEmail($email, $resetLink);

            } catch (Throwable $e) {

                // Log technical errors without exposing secrets.
                error_log(
                    'Buku password reset error: ' . $e->getMessage()
                );
            }
        }
    }
}

$title = 'Forgot Password';

require 'header.php';
?>

<section class="auth-card">

    <p class="eyebrow">
        ACCOUNT RECOVERY
    </p>

    <h1>Forgot password?</h1>

    <p>
        Enter the email linked to your account.
        The reset link expires in 30 minutes.
    </p>

    <?php if ($message): ?>

        <p class="notice">
            <?= e($message) ?>
        </p>

    <?php endif; ?>

    <form class="form" method="post">

        <input
            type="hidden"
            name="csrf"
            value="<?= e(csrf_token()) ?>"
        >

        <label>
            Email address

            <input
                type="email"
                name="email"
                autocomplete="email"
                required
            >
        </label>

        <button type="submit">
            Send Reset Link
        </button>

    </form>

    <p>
        <a href="login.php">
            ← Back to login
        </a>
    </p>

</section>

<?php require 'footer.php'; ?>
