<?php
require 'includes/db.php';
require 'includes/auth.php';
require_login();

$user_id = (int) $_SESSION['user']['id'];
$user_stmt = $conn->prepare('SELECT full_name, email, phone, password FROM users WHERE id=?');
$user_stmt->bind_param('i', $user_id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();

if (!$user) {
    set_flash('Your account could not be found. Please log in again.', 'danger');
    redirect('logout.php');
}

$error = '';
$password_error = '';
$active_tab = 'profile';
$name = $user['full_name'];
$email = $user['email'];
$phone = $user['phone'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'profile') {
    $active_tab = 'profile';
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (!$name || !$email || !$phone) {
        $error = 'All fields are required.';
    } elseif (!preg_match('/^[\p{L}][\p{L}\p{M}\s.\'-]*$/u', $name) || preg_match('/\d/', $name)) {
        $error = 'Name can only contain letters, spaces, and basic punctuation. Numbers are not allowed.';
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = 'Phone number must be exactly 10 digits.';
    } elseif (!preg_match('/^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/', $email)) {
        $error = 'Enter a valid email address.';
    } else {
        $check = $conn->prepare('SELECT id FROM users WHERE email=? AND id<>?');
        $check->bind_param('si', $email, $user_id);
        $check->execute();

        if ($check->get_result()->num_rows) {
            $error = 'This email is already registered.';
        } else {
            $update = $conn->prepare('UPDATE users SET full_name=?, email=?, phone=? WHERE id=?');
            $update->bind_param('sssi', $name, $email, $phone, $user_id);
            $update->execute();

            $_SESSION['user']['name'] = $name;
            set_flash('Your profile has been updated.');
            redirect('profile.php');
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'password') {
    $active_tab = 'password';
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!$current_password || !$new_password || !$confirm_password) {
        $password_error = 'All password fields are required.';
    } elseif (!password_verify($current_password, $user['password'])) {
        $password_error = 'Current password is incorrect.';
    } elseif ($new_password !== $confirm_password) {
        $password_error = 'New passwords do not match.';
    } elseif (strlen($new_password) < 8 || !preg_match('/[A-Z]/', $new_password) || !preg_match('/[a-z]/', $new_password) || !preg_match('/\d/', $new_password) || !preg_match('/[^A-Za-z0-9]/', $new_password)) {
        $password_error = 'New password must be at least 8 characters and include uppercase, lowercase, number, and special character.';
    } else {
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        $update = $conn->prepare('UPDATE users SET password=? WHERE id=?');
        $update->bind_param('si', $hash, $user_id);
        $update->execute();

        session_unset();
        session_destroy();
        session_start();
        session_regenerate_id(true);
        $_SESSION['flash'] = 'Your password has been changed. Please log in again.';
        $_SESSION['flash_type'] = 'success';
        redirect('login.php');
    }
}

$page_title = 'My Profile';
require 'includes/header.php';
?>

<div class="form-card profile-card">
    <div class="profile-tabs" role="tablist" aria-label="Profile settings">
        <button type="button" role="tab" data-profile-tab="profile" aria-controls="profile-panel" aria-selected="<?= $active_tab === 'profile' ? 'true' : 'false' ?>" tabindex="<?= $active_tab === 'profile' ? '0' : '-1' ?>">My Profile</button>
        <button type="button" role="tab" data-profile-tab="password" aria-controls="password-panel" aria-selected="<?= $active_tab === 'password' ? 'true' : 'false' ?>" tabindex="<?= $active_tab === 'password' ? '0' : '-1' ?>">Change Password</button>
    </div>

    <section class="profile-panel" id="profile-panel" role="tabpanel" data-profile-panel="profile" <?= $active_tab === 'profile' ? '' : 'hidden' ?>>
        <form class="auth-form" method="post">
            <input type="hidden" name="action" value="profile">
            <h1>My Profile</h1>
            <p class="muted">Update your account details.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="form-group">
                <label for="profile-name">Full Name</label>
                <input id="profile-name" name="name" required maxlength="100" value="<?= e($name) ?>">
            </div>

            <div class="form-group">
                <label for="profile-email">Email</label>
                <input id="profile-email" type="email" name="email" required maxlength="120" value="<?= e($email) ?>">
            </div>

            <div class="form-group">
                <label for="profile-phone">Phone</label>
                <div class="phone-field">
                    <span class="phone-prefix">+977</span>
                    <input id="profile-phone" type="tel" inputmode="numeric" name="phone" required pattern="[0-9]{10}" maxlength="10" value="<?= e($phone) ?>">
                </div>
            </div>

            <button class="btn" type="submit">Save changes</button>
        </form>
    </section>

    <section class="profile-panel" id="password-panel" role="tabpanel" data-profile-panel="password" <?= $active_tab === 'password' ? '' : 'hidden' ?>>
        <form class="auth-form" method="post">
            <input type="hidden" name="action" value="password">
            <h1>Change Password</h1>
            <p class="muted">Enter your current password and choose a new one.</p>

            <?php if ($password_error): ?>
                <div class="alert alert-danger"><?= e($password_error) ?></div>
            <?php endif; ?>

            <div class="form-group">
                <label for="current-password">Current Password</label>
                <div class="password-input-wrap">
                    <input id="current-password" type="password" name="current_password" required autocomplete="current-password">
                    <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="current-password">
                        <svg data-eye-open viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <use href="#eye-open"></use>
                        </svg>
                        <svg data-eye-closed viewBox="0 0 24 24" aria-hidden="true" focusable="false" hidden>
                            <use href="#eye-closed"></use>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label for="new-password">New Password</label>
                <div class="password-input-wrap">
                    <input id="new-password" type="password" name="new_password" required minlength="8" autocomplete="new-password">
                    <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="new-password">
                        <svg data-eye-open viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <use href="#eye-open"></use>
                        </svg>
                        <svg data-eye-closed viewBox="0 0 24 24" aria-hidden="true" focusable="false" hidden>
                            <use href="#eye-closed"></use>
                        </svg>
                    </button>
                </div>
                <small class="muted">At least 8 characters with uppercase, lowercase, number, and special character.</small>
            </div>

            <div class="form-group">
                <label for="confirm-password">Confirm New Password</label>
                <div class="password-input-wrap">
                    <input id="confirm-password" type="password" name="confirm_password" required minlength="8" autocomplete="new-password">
                    <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="confirm-password">
                        <svg data-eye-open viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                            <use href="#eye-open"></use>
                        </svg>
                        <svg data-eye-closed viewBox="0 0 24 24" aria-hidden="true" focusable="false" hidden>
                            <use href="#eye-closed"></use>
                        </svg>
                    </button>
                </div>
            </div>

            <button class="btn" type="submit">Change password</button>
        </form>
    </section>
</div>

<?php require 'includes/footer.php'; ?>
