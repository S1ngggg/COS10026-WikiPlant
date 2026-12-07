<?php
/** Redirects the legacy plant management URL to the unified admin module. */
require_once __DIR__ . '/includes/session.php';

// Require administrator authentication.
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Prevent outdated forms from submitting changes.
if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit('Please reopen Plant Management and submit the current form.');
}

// Preserve supported search and edit parameters.
$params = [];

$edit = filter_var(
    $_GET['edit'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($edit !== false && $edit !== null) {
    $params['edit'] = $edit;
}

if (isset($_GET['search']) && is_string($_GET['search'])) {
    $params['search'] = $_GET['search'];
}

$query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

header(
    'Location: plant_contribution_management.php' .
    ($query !== '' ? '?' . $query : ''),
    true,
    302
);
exit;
