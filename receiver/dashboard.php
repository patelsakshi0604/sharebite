<?php
require __DIR__ . '/../includes/bootstrap.php';

$user = require_role('receiver');
$pdo = db();
$formErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'request') {
        $donationId = (int) ($_POST['donation_id'] ?? 0);
        $people = filter_var($_POST['people'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
        $message = trim($_POST['message'] ?? '');

        $stmt = $pdo->prepare("SELECT * FROM donations WHERE id = ? AND status = 'available' AND pickup_to > ?");
        $stmt->execute([$donationId, now()]);
        $donation = $stmt->fetch();

        if (!$donation) {
            flash('error', 'Sorry, that food is no longer available.');
        } elseif ($people === false) {
            $formErrors[$donationId] = 'Enter how many people this will feed.';
        } elseif (mb_strlen($message) > 300) {
            $formErrors[$donationId] = 'Message can be up to 300 characters.';
        } else {
            $exists = $pdo->prepare('SELECT id, status FROM requests WHERE donation_id = ? AND receiver_id = ?');
            $exists->execute([$donationId, $user['id']]);
            $previous = $exists->fetch();
            if ($previous && $previous['status'] !== 'withdrawn') {
                flash('info', 'You have already requested this donation.');
            } elseif ($previous) {
                $pdo->prepare("UPDATE requests SET status = 'pending', people = ?, message = ?, created_at = ? WHERE id = ?")
                    ->execute([$people, $message ?: null, now(), $previous['id']]);
                flash('success', 'Request sent! The donor will accept or decline it.');
            } else {
                $pdo->prepare('INSERT INTO requests (donation_id, receiver_id, people, message) VALUES (?, ?, ?, ?)')
                    ->execute([$donationId, $user['id'], $people, $message ?: null]);
                flash('success', 'Request sent! The donor will accept or decline it.');
            }
        }
        if (!$formErrors) {
            redirect('receiver/dashboard.php');
        }
    } elseif ($action === 'withdraw') {
        $pdo->prepare("UPDATE requests SET status = 'withdrawn' WHERE id = ? AND receiver_id = ? AND status = 'pending'")
            ->execute([(int) ($_POST['request_id'] ?? 0), $user['id']]);
        flash('success', 'Request withdrawn.');
        redirect('receiver/dashboard.php');
    }
}

// ---- Available food, optionally filtered by type
$type = $_GET['type'] ?? '';
$type = isset(FOOD_TYPES[$type]) ? $type : '';
$sql = "SELECT d.*, u.name AS donor_name, u.organisation AS donor_org, u.city AS donor_city,
               (SELECT status FROM requests r WHERE r.donation_id = d.id AND r.receiver_id = ?) AS my_status
        FROM donations d JOIN users u ON u.id = d.donor_id
        WHERE d.status = 'available' AND d.pickup_to > ? AND d.best_before > ?";
$params = [$user['id'], now(), now()];
if ($type) {
    $sql .= ' AND d.food_type = ?';
    $params[] = $type;
}
$sql .= ' ORDER BY d.pickup_to ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$available = $stmt->fetchAll();

// ---- My requests
$stmt = $pdo->prepare(
    "SELECT r.*, d.food_name, d.quantity, d.pickup_from, d.pickup_to, d.pickup_address, d.notes,
            u.name AS donor_name, u.organisation AS donor_org, u.phone AS donor_phone, u.email AS donor_email
     FROM requests r JOIN donations d ON d.id = r.donation_id JOIN users u ON u.id = d.donor_id
     WHERE r.receiver_id = ? AND r.status <> 'withdrawn' ORDER BY r.created_at DESC"
);
$stmt->execute([$user['id']]);
$myRequests = $stmt->fetchAll();

$summary = [
    'Food available now' => count($available),
    'Pending requests' => count(array_filter($myRequests, fn ($r) => $r['status'] === 'pending')),
    'Ready to collect' => count(array_filter($myRequests, fn ($r) => $r['status'] === 'accepted')),
    'Meals received' => array_sum(array_map(fn ($r) => $r['status'] === 'collected' ? (int) $r['quantity'] : 0, $myRequests)),
];

$pageTitle = 'Find food';
require __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <div class="page-head">
        <h1>Hi, <?= e($user['name']) ?> 👋</h1>
        <p class="muted">Browse surplus food near you and request what you need.</p>
    </div>

    <div class="summary">
        <?php foreach ($summary as $label => $value): ?>
            <div><strong><?= number_format($value) ?></strong><?= e($label) ?></div>
        <?php endforeach; ?>
    </div>

    <div class="dash-grid dash-grid-reverse">
        <section class="card" aria-labelledby="avail-title">
            <h2 id="avail-title">Available food</h2>
            <nav class="filters" aria-label="Filter by food type">
                <a href="dashboard.php" class="<?= $type === '' ? 'active' : '' ?>">All</a>
                <?php foreach (FOOD_TYPES as $value => $label): ?>
                    <a href="?type=<?= e($value) ?>" class="<?= $type === $value ? 'active' : '' ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>

            <?php if (!$available): ?>
                <div class="empty">No food available<?= $type ? ' of this type' : '' ?> right now. Please check again later.</div>
            <?php endif; ?>

            <?php foreach ($available as $d): ?>
                <article class="donation">
                    <div class="donation-head">
                        <div>
                            <h3><?= e($d['food_name']) ?></h3>
                            <div class="meta">
                                <span><?= (int) $d['quantity'] ?> servings</span>
                                <span><?= e($d['donor_org'] ?: $d['donor_name']) ?><?= $d['donor_city'] ? ', ' . e($d['donor_city']) : '' ?></span>
                                <span>Pickup <?= e(nice_date($d['pickup_from'])) ?> – <?= e(date('g:i a', strtotime($d['pickup_to']))) ?></span>
                                <span>Best before <?= e(nice_date($d['best_before'])) ?></span>
                            </div>
                        </div>
                        <span class="tag"><?= e(FOOD_TYPES[$d['food_type']]) ?></span>
                    </div>
                    <?php if ($d['notes']): ?><p class="muted"><?= e($d['notes']) ?></p><?php endif; ?>

                    <?php if ($d['my_status'] && $d['my_status'] !== 'withdrawn'): ?>
                        <p style="margin-top:.6rem">Your request: <?= status_badge($d['my_status']) ?></p>
                    <?php else: ?>
                        <details class="request-form" style="margin-top:.8rem" <?= isset($formErrors[$d['id']]) ? 'open' : '' ?>>
                            <summary class="btn btn-primary btn-sm">Request this food</summary>
                            <form method="post" class="form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="request">
                                <input type="hidden" name="donation_id" value="<?= (int) $d['id'] ?>">
                                <div class="form-row">
                                    <div<?= isset($formErrors[$d['id']]) ? ' class="field-error"' : '' ?>>
                                        <label for="people-<?= (int) $d['id'] ?>">People to feed</label>
                                        <input type="number" id="people-<?= (int) $d['id'] ?>" name="people" min="1" max="10000" value="<?= (int) min((int) $d['quantity'], 10) ?>" required>
                                    </div>
                                    <div>
                                        <label for="msg-<?= (int) $d['id'] ?>">Message <span class="muted">(optional)</span></label>
                                        <input type="text" id="msg-<?= (int) $d['id'] ?>" name="message" maxlength="300" placeholder="When you can collect…">
                                    </div>
                                </div>
                                <?php if (isset($formErrors[$d['id']])): ?><p class="error-text"><?= e($formErrors[$d['id']]) ?></p><?php endif; ?>
                                <button type="submit" class="btn btn-accent btn-sm">Send request</button>
                            </form>
                        </details>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>

        <section class="card" aria-labelledby="req-title">
            <h2 id="req-title">My requests</h2>
            <?php if (!$myRequests): ?>
                <div class="empty">You haven't requested any food yet.</div>
            <?php endif; ?>
            <?php foreach ($myRequests as $r): ?>
                <article class="donation">
                    <div class="donation-head">
                        <h3><?= e($r['food_name']) ?></h3>
                        <?= status_badge($r['status']) ?>
                    </div>
                    <div class="meta">
                        <span>From <?= e($r['donor_org'] ?: $r['donor_name']) ?></span>
                        <span>For <?= (int) $r['people'] ?> people</span>
                    </div>
                    <?php if ($r['status'] === 'accepted'): ?>
                        <div class="alert alert-success" style="margin-top:.5rem">
                            <strong>Ready to collect</strong><br>
                            <?= e($r['pickup_address']) ?><br>
                            <?= e(nice_date($r['pickup_from'])) ?> – <?= e(date('g:i a', strtotime($r['pickup_to']))) ?><br>
                            Contact: <?= e($r['donor_phone'] ?: $r['donor_email']) ?>
                        </div>
                    <?php elseif ($r['status'] === 'pending'): ?>
                        <form method="post" style="margin-top:.5rem">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="withdraw">
                            <input type="hidden" name="request_id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn-light btn-sm">Withdraw request</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
