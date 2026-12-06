<?php
/**
 * File: manage_comments.php
 * Description: Provides protected administrator comment management.
 */
require_once __DIR__ . '/includes/session.php';

/** Protected non-public navigation entry for comment management. */
$recordType = 'comments';
require __DIR__ . '/includes/admin_view_records.inc';
