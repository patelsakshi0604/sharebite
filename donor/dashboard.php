<?php
require __DIR__ . '/../includes/bootstrap.php';

$user = require_role('donor');
$pdo = db();
$errors = [];

/** Load one of this donor's donations, or stop. */
function own_donation(PDO $pdo, int $donorId, int $id): array
{
    $stmt = $pdo->prepare('SELECT * FROM donations WHERE id = ? AND donor_id = ?');
    $stmt->execute([$id, $donorId]);
    $donation = $stmt->fetch();
    if (!$donation) {
        flash('error', 'Donation not found.');
        redirect('donor/dashboard.php');
    }
    return $donation;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $food = trim($_POST['food_name'] ?? '');
        $quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
        $type = $_POST['food_type'] ?? '';
        $bestBefore = parse_datetime($_POST['best_before'] ?? '');
        $from = parse_datetime($_POST['pickup_from'] ?? '');
        $to = parse_datetime($_POST['pickup_to'] ?? '');
        $address = trim($_POST['pickup_address'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if (mb_strlen($food) < 2 || mb_strlen($food) > 120) $errors['food_name'] = 'Describe the food (2 to 120 characters).';
        if ($quantity === false) $errors['quantity'] = 'Enter the number of servings (1 to 10,000).';
        if (!isset(FOOD_TYPES[$type])) $errors['food_type'] = 'Choose a food type.';
        if (!$bestBefore || $bestBefore <= now()) $errors['best_before'] = 'Must be a date and time in the future.';
        if (!$from) $errors['pickup_from'] = 'Choose when pickup can start.';
        if (!$to || ($from && $to <= $from)) $errors['pickup_to'] = 'Must be after the pickup start time.';
        elseif ($to <= now()) $errors['pickup_to'] = 'Must be in the future.';
        if ($bestBefore && $to && $to > $bestBefore) $errors['pickup_to'] = 'Pickup must end before the food\'s best-before time.';
        if (mb_strlen($address) < 5) $errors['pickup_address'] = 'Enter the pickup address.';
        if (mb_strlen($notes) > 500) $errors['notes'] = 'Notes can be up to 500 characters.';

        if (!$errors) {
            $pdo->prepare(
                'INSERT INTO donations (donor_id, food_name, quantity, food_type, best_before, pickup_from, pickup_to, pickup_address, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$user['id'], $food, $quantity, $type, $bestBefore, $from, $to, $address, $notes ?: null]);
            flash('success', 'Thank you! "' . $food . '" is now visible to receivers.');
            redirect('donor/dashboard.php');
        }
    } elseif ($action === 'cancel') {
        $d = own_donation($pdo, (int) $user['id'], (int) ($_POST['donation_id'] ?? 0));
        if (in_array($d['status'], ['available', 'reserved'], true)) {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE donations SET status = 'cancelled' WHERE id = ?")->execute([$d['id']]);
            $pdo->prepare("UPDATE requests SET status = 'declined' WHERE donation_id = ? AND status IN ('pending', 'accepted')")->execute([$d['id']]);
            $pdo->commit();
            flash('success', 'Donation cancelled.');
        }
        redirect('donor/dashboard.php');
    } elseif (in_array($action, ['accept', 'decline'], true)) {
        $stmt = $pdo->prepare(
            "SELECT r.*, d.status AS donation_status FROM requests r
             JOIN donations d ON d.id = r.donation_id
             WHERE r.id = ? AND d.donor_id = ?"
        );
        $stmt->execute([(int) ($_POST['request_id'] ?? 0), $user['id']]);
        $req = $stmt->fetch();
        if (!$req || $req['status'] !== 'pending') {
            flash('error', 'That request is no longer pending.');
        } elseif ($action === 'decline') {
            $pdo->prepare("UPDATE requests SET status = 'declined' WHERE id = ?")->execute([$req['id']]);
            flash('success', 'Request declined.');
        } elseif ($req['donation_status'] !== 'available') {
            flash('error', 'This donation has already been reserved.');
        } else {
            // Accept one request: reserve the food and decline the other pending requests.
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE requests SET status = 'accepted' WHERE id = ?")->execute([$req['id']]);
            $pdo->prepare("UPDATE requests SET status = 'declined' WHERE donation_id = ? AND id <> ? AND status = 'pending'")
                ->execute([$req['donation_id'], $req['id']]);
            $pdo->prepare("UPDATE donations SET status = 'reserved' WHERE id = ?")->execute([$req['donation_id']]);
            $pdo->commit();
            flash('success', 'Request accepted. The receiver can now see your pickup details.');
        }
        redirect('donor/dashboard.php');
    } elseif ($action === 'collected') {
        $d = own_donation($pdo, (int) $user['id'], (int) ($_POST['donation_id'] ?? 0));
        if ($d['status'] === 'reserved') {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE donations SET status = 'collected' WHERE id = ?")->execute([$d['id']]);
            $pdo->prepare("UPDATE requests SET status = 'collected' WHERE donation_id = ? AND status = 'accepted'")->execute([$d['id']]);
            $pdo->commit();
            flash('success', 'Marked as collected. Thank you for sharing!');
        }
        redirect('donor/dashboard.php');
    }
}

// ---- Data for the page
$stmt = $pdo->prepare('SELECT * FROM donations WHERE donor_id = ? ORDER BY created_at DESC, id DESC');
$stmt->execute([$user['id']]);
$donations = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT r.*, u.name, u.organisation, u.phone, u.email FROM requests r
     JOIN users u ON u.id = r.receiver_id
     JOIN donations d ON d.id = r.donation_id
     WHERE d.donor_id = ? AND r.status <> 'withdrawn' ORDER BY r.created_at"
);
$stmt->execute([$user['id']]);
$requestsByDonation = [];
foreach ($stmt->fetchAll() as $r) {
    $requestsByDonation[$r['donation_id']][] = $r;
}

$now = now();
$isExpired = fn (array $d) => $d['status'] === 'available' && $d['pickup_to'] < $now;
$summary = [
    'Open donations' => count(array_filter($donations, fn ($d) => $d['status'] === 'available' && !$isExpired($d))),
    'Waiting for pickup' => count(array_filter($donations, fn ($d) => $d['status'] === 'reserved')),
    'Pending requests' => count(array_filter(array_merge([], ...array_values($requestsByDonation)), fn ($r) => $r['status'] === 'pending')),
    'Meals shared' => array_sum(array_map(fn ($d) => $d['status'] === 'collected' ? (int) $d['quantity'] : 0, $donations)),
];

$err = fn (string $f) => isset($errors[$f]) ? '<p class="error-text">' . e($errors[$f]) . '</p>' : '';
$cls = fn (string $f) => isset($errors[$f]) ? ' class="field-error"' : '';
$defaultFrom = date('Y-m-d\TH:i', strtotime('+1 hour'));
$defaultTo = date('Y-m-d\TH:i', strtotime('+4 hours'));
$defaultBest = date('Y-m-d\TH:i', strtotime('+1 day'));

$pageTitle = 'Donor dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="page-head">
        <h1>Hi, <?= e($user['name']) ?> 👋</h1>
        <p class="muted">Post surplus food and manage requests from community partners.</p>
    </div>

    <div class="summary">
        <?php foreach ($summary as $label => $value): ?>
            <div><strong><?= number_format($value) ?></strong><?= e($label) ?></div>
        <?php endforeach; ?>
    </div>

    <div class="dash-grid">
        <section class="card" aria-labelledby="post-title">
            <h2 id="post-title">Post surplus food</h2>
            <?php if ($errors): ?><div class="alert alert-error" role="alert" style="margin:0 0 1rem">Please fix the highlighted fields.</div><?php endif; ?>
            <form method="post" class="form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">
                <div<?= $cls('food_name') ?>>
                    <label for="food_name">What food is it?</label>
                    <input type="text" id="food_name" name="food_name" value="<?= old('food_name') ?>" placeholder="e.g. Vegetable biryani" required>
                    <?= $err('food_name') ?>
                </div>
                <div class="form-row">
                    <div<?= $cls('quantity') ?>>
                        <label for="quantity">Servings</label>
                        <input type="number" id="quantity" name="quantity" min="1" max="10000" value="<?= old('quantity') ?>" required>
                        <?= $err('quantity') ?>
                    </div>
                    <div<?= $cls('food_type') ?>>
                        <label for="food_type">Food type</label>
                        <select id="food_type" name="food_type" required>
                            <option value="">Choose…</option>
                            <?php foreach (FOOD_TYPES as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= ($_POST['food_type'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $err('food_type') ?>
                    </div>
                </div>
                <div<?= $cls('best_before') ?>>
                    <label for="best_before">Best before</label>
                    <input type="datetime-local" id="best_before" name="best_before" value="<?= old('best_before', $defaultBest) ?>" required>
                    <?= $err('best_before') ?>
                </div>
                <div class="form-row form-row-stack">
                    <div<?= $cls('pickup_from') ?>>
                        <label for="pickup_from">Pickup from</label>
                        <input type="datetime-local" id="pickup_from" name="pickup_from" value="<?= old('pickup_from', $defaultFrom) ?>" required>
                        <?= $err('pickup_from') ?>
                    </div>
                    <div<?= $cls('pickup_to') ?>>
                        <label for="pickup_to">Pickup until</label>
                        <input type="datetime-local" id="pickup_to" name="pickup_to" value="<?= old('pickup_to', $defaultTo) ?>" required>
                        <?= $err('pickup_to') ?>
                    </div>
                </div>
                <div<?= $cls('pickup_address') ?>>
                    <label for="pickup_address">Pickup address</label>
                    <input type="text" id="pickup_address" name="pickup_address" value="<?= old('pickup_address') ?>" autocomplete="street-address" required>
                    <?= $err('pickup_address') ?>
                </div>
                <div<?= $cls('notes') ?>>
                    <label for="notes">Notes <span class="muted">(optional)</span></label>
                    <textarea id="notes" name="notes" rows="3" maxlength="500" placeholder="Packaging, allergens, where to collect…"><?= old('notes') ?></textarea>
                    <?= $err('notes') ?>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Post donation</button>
            </form>
        </section>

        <section class="card" aria-labelledby="list-title">
            <h2 id="list-title">My donations</h2>
            <?php if (!$donations): ?>
                <div class="empty">You haven't posted any food yet. Use the form to share your first donation.</div>
            <?php endif; ?>
            <?php foreach ($donations as $d): $reqs = $requestsByDonation[$d['id']] ?? []; ?>
                <article class="donation">
                    <div class="donation-head">
                        <div>
                            <h3><?= e($d['food_name']) ?></h3>
                            <div class="meta">
                                <span><?= (int) $d['quantity'] ?> servings</span>
                                <span><?= e(FOOD_TYPES[$d['food_type']]) ?></span>
                                <span>Pickup <?= e(nice_date($d['pickup_from'])) ?> – <?= e(date('g:i a', strtotime($d['pickup_to']))) ?></span>
                            </div>
                        </div>
                        <?= status_badge($isExpired($d) ? 'expired' : $d['status']) ?>
                    </div>
                    <?php if ($d['notes']): ?><p class="muted"><?= e($d['notes']) ?></p><?php endif; ?>

                    <?php if ($reqs): ?>
                        <div class="requests">
                            <?php foreach ($reqs as $r): ?>
                                <div class="request">
                                    <div>
                                        <strong><?= e($r['organisation'] ?: $r['name']) ?></strong>
                                        <span class="muted">· for <?= (int) $r['people'] ?> people</span>
                                        <?php if ($r['message']): ?><br><span class="muted">“<?= e($r['message']) ?>”</span><?php endif; ?>
                                        <?php if (in_array($r['status'], ['accepted', 'collected'], true)): ?>
                                            <br><span class="muted">Contact: <?= e($r['phone'] ?: $r['email']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($r['status'] === 'pending' && $d['status'] === 'available'): ?>
                                        <div class="actions">
                                            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="accept"><input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>"><button class="btn btn-primary btn-sm">Accept</button></form>
                                            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="decline"><input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>"><button class="btn btn-light btn-sm">Decline</button></form>
                                        </div>
                                    <?php else: ?>
                                        <?= status_badge($r['status']) ?>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($d['status'] === 'available' && !$isExpired($d)): ?>
                        <p class="muted" style="margin-top:.5rem">No requests yet.</p>
                    <?php endif; ?>

                    <?php if (in_array($d['status'], ['available', 'reserved'], true) && !$isExpired($d)): ?>
                        <div class="actions" style="margin-top:.9rem">
                            <?php if ($d['status'] === 'reserved'): ?>
                                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="collected"><input type="hidden" name="donation_id" value="<?= (int) $d['id'] ?>"><button class="btn btn-primary btn-sm">Mark as collected</button></form>
                            <?php endif; ?>
                            <form method="post" onsubmit="return confirm('Cancel this donation?')"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="donation_id" value="<?= (int) $d['id'] ?>"><button class="btn btn-danger btn-sm">Cancel donation</button></form>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
