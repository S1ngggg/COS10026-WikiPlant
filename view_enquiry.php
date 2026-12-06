<?php
/**
 * File: view_enquiry.php
 * Description: Displays submitted enquiry records.
 */
require_once __DIR__ . '/includes/session.php';

/** Configures the reusable administrator view for enquiry records. */
$recordType = 'enquiry';
require __DIR__ . '/includes/admin_view_records.inc';
