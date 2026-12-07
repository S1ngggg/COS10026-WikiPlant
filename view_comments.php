<?php
/**
 * File: view_comments.php
 * Description: Displays submitted community comment records.
 */
require_once __DIR__ . '/includes/session.php';

/** Configures the reusable administrator view for comment records. */
$recordType = 'comments';
require __DIR__ . '/includes/admin_view_records.inc';
