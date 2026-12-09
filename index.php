<?php
require __DIR__ . '/includes/bootstrap.php';

$pdo = db();
$stats = [
    'meals'   => (int) $pdo->query("SELECT COALESCE(SUM(quantity), 0) FROM donations WHERE status = 'collected'")->fetchColumn(),
    'donors'  => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'donor'")->fetchColumn(),
    'kitchens'=> (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'receiver'")->fetchColumn(),
];
$latest = $pdo->prepare(
    "SELECT d.food_name, d.quantity, d.food_type, d.pickup_to, u.city
     FROM donations d JOIN users u ON u.id = d.donor_id
     WHERE d.status = 'available' AND d.best_before > ? AND d.pickup_to > ?
     ORDER BY d.created_at DESC LIMIT 3"
);
$latest->execute([now(), now()]);
$latest = $latest->fetchAll();
$user = current_user();

$pageTitle = '';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-grid">
        <div>
            <h1>Good food should feed people, <em>not landfills.</em></h1>
            <p class="lead">ShareBite connects hotels, restaurants and event venues that have surplus food with community kitchens and people in need, so good food reaches plates instead of bins.</p>
            <div class="actions">
                <?php if ($user): ?>
                    <a href="<?= e(url(dashboard_path($user['role']))) ?>" class="btn btn-primary">Go to my dashboard</a>
                <?php else: ?>
                    <a href="<?= e(url('register.php?role=donor')) ?>" class="btn btn-primary">Donate food</a>
                    <a href="<?= e(url('register.php?role=receiver')) ?>" class="btn btn-outline">I need food</a>
                <?php endif; ?>
            </div>
        </div>
        <aside class="hero-card" aria-label="Food available right now">
            <h2>🍽️ Available right now</h2>
            <?php if ($latest): ?>
                <ul class="mini-list">
                    <?php foreach ($latest as $d): ?>
                        <li>
                            <div>
                                <strong><?= e($d['food_name']) ?></strong>
                                <small><?= (int) $d['quantity'] ?> servings · <?= e($d['city'] ?: 'Nearby') ?> · pick up by <?= e(date('g:i a', strtotime($d['pickup_to']))) ?></small>
                            </div>
                            <span class="tag"><?= e(FOOD_TYPES[$d['food_type']]) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="muted">No open donations at the moment. Check back soon!</p>
            <?php endif; ?>
        </aside>
    </div>
</section>

<div class="quote-band">
    “Cutting food waste is a delicious way of <span>saving money</span>, helping to <span>feed the world</span> and <span>protecting the planet</span>.”
</div>

<section class="section">
    <div class="container">
        <h2 class="section-title">Our impact so far</h2>
        <p class="section-sub">Every number below comes straight from the ShareBite database.</p>
        <div class="stats">
            <div class="stat"><strong><?= number_format($stats['meals']) ?></strong>meals shared</div>
            <div class="stat"><strong><?= number_format($stats['donors']) ?></strong>food donors</div>
            <div class="stat"><strong><?= number_format($stats['kitchens']) ?></strong>community partners</div>
        </div>
    </div>
</section>

<section class="section" id="how" style="background:#fff">
    <div class="container">
        <h2 class="section-title">How it works</h2>
        <p class="section-sub">Three simple steps from surplus to served.</p>
        <div class="steps">
            <div class="step"><h3>Donors post surplus food</h3><p class="muted">A restaurant, hotel or event venue lists what's left over, how many servings, and when it can be picked up.</p></div>
            <div class="step"><h3>Receivers request it</h3><p class="muted">Community kitchens, shelters and families browse food near them and send a request in one click.</p></div>
            <div class="step"><h3>Pick up and share</h3><p class="muted">The donor accepts a request, the receiver collects the food, and both mark it as collected.</p></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta">
            <h2>Have extra food today?</h2>
            <p>It takes less than a minute to post a donation.</p>
            <a href="<?= e(url($user ? dashboard_path($user['role']) : 'register.php?role=donor')) ?>" class="btn btn-accent">Start sharing</a>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
