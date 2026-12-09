<?php
require __DIR__ . '/includes/bootstrap.php';

// Logging out is a POST with a CSRF token, so other sites can't log users out.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
verify_csrf();
$_SESSION = [];
session_regenerate_id(true);
flash('success', 'You have been logged out.');
redirect('index.php');
