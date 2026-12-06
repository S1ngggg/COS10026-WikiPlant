<?php
/**
 * File: view_contribute.php
 * Description: Displays and manages submitted plant contributions.
 */
require_once __DIR__ . '/includes/session.php';

// The contribution view includes the complete plant and contribution workflow.
define('WIKIPLANT_VIEW_CONTRIBUTIONS', true);
require __DIR__ . '/plant_contribution_management.php';
