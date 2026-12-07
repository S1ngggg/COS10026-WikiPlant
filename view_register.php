<?php
/**
 * File: view_register.php
 * Description: Displays registration records and user management.
 */
require_once __DIR__ . '/includes/session.php';

// The registration view is the administrator's full registered-user management page.
define('WIKIPLANT_VIEW_REGISTER', true);
require __DIR__ . '/manage_users.php';
