<?php
require __DIR__ . '/includes/bootstrap.php';

if ($u = current_user()) {
    redirect(dashboard_path($u['role']));
}

$errors = [];
$role = $_POST['role'] ?? ($_GET['role'] ?? 'donor');
$role = in_array($role, ['donor', 'receiver'], true) ? $role : 'donor';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $organisation = trim($_POST['organisation'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors['name'] = 'Please enter your name (2 to 100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Please enter a valid email address.';
    if ($phone !== '' && !preg_match('/^[0-9 +().-]{7,20}$/', $phone)) $errors['phone'] = 'Please enter a valid phone number.';
    if (mb_strlen($city) > 80) $errors['city'] = 'City name is too long.';
    if (strlen($password) < 8) $errors['password'] = 'Password must be at least 8 characters.';
    if ($password !== $confirm) $errors['confirm'] = 'Passwords do not match.';

    if (!$errors) {
        $exists = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $exists->execute([$email]);
        if ($exists->fetchColumn()) {
            $errors['email'] = 'An account with this email already exists. Try logging in.';
        }
    }

    if (!$errors) {
        db()->prepare('INSERT INTO users (name, email, password_hash, role, phone, city, organisation) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $phone ?: null, $city ?: null, $organisation ?: null]);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) db()->lastInsertId();
        flash('success', 'Welcome to ShareBite, ' . $name . '! Your account is ready.');
        redirect(dashboard_path($role));
    }
}

$err = fn (string $f) => isset($errors[$f]) ? '<p class="error-text" id="' . $f . '-err">' . e($errors[$f]) . '</p>' : '';
$cls = fn (string $f) => isset($errors[$f]) ? ' class="field-error"' : '';
$pageTitle = 'Join us';
require __DIR__ . '/includes/header.php';
?>
<div class="container auth-wrap">
    <div class="card">
        <h1>Join ShareBite</h1>
        <p class="muted" style="margin-bottom:1.5rem">Create a free account to donate or receive food.</p>
        <?php if ($errors): ?><div class="alert alert-error" role="alert">Please fix the highlighted fields.</div><?php endif; ?>
        <form method="post" class="form" novalidate style="margin-top:1rem">
            <?= csrf_field() ?>
            <fieldset style="border:0">
                <legend style="font-weight:600;margin-bottom:.5rem">I want to…</legend>
                <div class="role-picker">
                    <input type="radio" name="role" id="role-donor" value="donor" <?= $role === 'donor' ? 'checked' : '' ?>>
                    <label for="role-donor"><strong>Donate food</strong><span class="muted">Restaurant, hotel, caterer or individual</span></label>
                    <input type="radio" name="role" id="role-receiver" value="receiver" <?= $role === 'receiver' ? 'checked' : '' ?>>
                    <label for="role-receiver"><strong>Receive food</strong><span class="muted">Community kitchen, shelter, NGO or family</span></label>
                </div>
            </fieldset>
            <div<?= $cls('name') ?>>
                <label for="name">Name</label>
                <input type="text" id="name" name="name" value="<?= old('name') ?>" autocomplete="name" required>
                <?= $err('name') ?>
            </div>
            <div>
                <label for="organisation">Organisation <span class="muted">(optional)</span></label>
                <input type="text" id="organisation" name="organisation" value="<?= old('organisation') ?>" autocomplete="organization">
            </div>
            <div<?= $cls('email') ?>>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= old('email') ?>" autocomplete="email" required>
                <?= $err('email') ?>
            </div>
            <div class="form-row">
                <div<?= $cls('phone') ?>>
                    <label for="phone">Phone <span class="muted">(optional)</span></label>
                    <input type="tel" id="phone" name="phone" value="<?= old('phone') ?>" autocomplete="tel">
                    <?= $err('phone') ?>
                </div>
                <div<?= $cls('city') ?>>
                    <label for="city">City</label>
                    <input type="text" id="city" name="city" value="<?= old('city') ?>" autocomplete="address-level2">
                    <?= $err('city') ?>
                </div>
            </div>
            <div class="form-row">
                <div<?= $cls('password') ?>>
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" required>
                    <?= $err('password') ?: '<p class="hint">At least 8 characters</p>' ?>
                </div>
                <div<?= $cls('confirm') ?>>
                    <label for="confirm">Repeat password</label>
                    <input type="password" id="confirm" name="confirm" autocomplete="new-password" required>
                    <?= $err('confirm') ?>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Create account</button>
            <p class="center muted">Already a member? <a href="<?= e(url('login.php')) ?>">Log in</a></p>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
