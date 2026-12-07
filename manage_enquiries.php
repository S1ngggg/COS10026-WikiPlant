<?php
/**
 * File: manage_enquiries.php
 * Description: Provides protected administrator enquiry management.
 */
require_once __DIR__ . '/includes/session.php';

/** Protected non-public navigation entry for enquiry management. */
$recordType = 'enquiry';
require __DIR__ . '/includes/admin_view_records.inc';
