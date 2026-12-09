<?php
/** Demo accounts and donations so the app has something to show on first run (SQLite only). */
function seed_demo_data(PDO $pdo): void
{
    $hash = password_hash('password123', PASSWORD_DEFAULT);
    $users = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, phone, city, organisation) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $users->execute(['Green Leaf Restaurant', 'donor@sharebite.test', $hash, 'donor', '250-555-0101', 'Victoria', 'Green Leaf Restaurant']);
    $donorId = (int) $pdo->lastInsertId();
    $users->execute(['Hope Community Kitchen', 'receiver@sharebite.test', $hash, 'receiver', '250-555-0144', 'Victoria', 'Hope Community Kitchen']);
    $receiverId = (int) $pdo->lastInsertId();

    $at = fn (string $modify) => (new DateTime($modify))->format('Y-m-d H:i:s');
    $donations = $pdo->prepare(
        'INSERT INTO donations (donor_id, food_name, quantity, food_type, best_before, pickup_from, pickup_to, pickup_address, notes, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $rows = [
        ['Vegetable biryani', 25, 'vegetarian', '+1 day', '+2 hours', '+5 hours', '1020 Fort St, Victoria', 'Packed in foil trays. Please bring bags.', 'available'],
        ['Fresh sandwiches (assorted)', 40, 'non-vegetarian', '+10 hours', '+1 hour', '+3 hours', '1020 Fort St, Victoria', 'Chicken and egg sandwiches, labelled.', 'available'],
        ['Bread and pastries', 60, 'vegetarian', '+2 days', '+1 day', '+1 day 3 hours', '1020 Fort St, Victoria', null, 'available'],
        ['Lentil soup', 30, 'vegan', '+1 day', '-1 day', '-1 day +2 hours', '1020 Fort St, Victoria', null, 'collected'],
    ];
    foreach ($rows as $r) {
        $donations->execute([$donorId, $r[0], $r[1], $r[2], $at($r[3]), $at($r[4]), $at($r[5]), $r[6], $r[7], $r[8]]);
    }
    $soupId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO requests (donation_id, receiver_id, people, message, status) VALUES (?, ?, ?, ?, ?)')
        ->execute([$soupId, $receiverId, 30, 'For our evening meal service.', 'collected']);
}
