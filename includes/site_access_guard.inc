<?php
/** Enforces temporary website access restrictions for enquiry abuse. */

require_once __DIR__ . '/enquiry_rate_limit.inc';

function enforceSiteAccessLimit(): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }

    require __DIR__ . '/db_config.inc';

    $rateConnection = null;
    $blocked = false;

    try {
        $rateConnection = mysqli_connect(
            $db_host,
            $db_user,
            $db_pass,
            $db_name
        );

        if (!$rateConnection) {
            throw new RuntimeException('Access check connection failed.');
        }

        mysqli_set_charset($rateConnection, 'utf8mb4');

        $blocked = isEnquiryBlocked(
            $rateConnection,
            getEnquiryIpHash()
        );

    } catch (mysqli_sql_exception $exception) {
        // Permit first-time database and table initialization.
        if (in_array((int) $exception->getCode(), [1049, 1146], true)) {
            return;
        }

        error_log('Site access check failed: ' . $exception->getMessage());

        renderSiteStatusPage(
            503,
            'Website temporarily unavailable',
            'Please try again later.'
        );

    } catch (Throwable $exception) {
        error_log('Site access check failed: ' . $exception->getMessage());

        renderSiteStatusPage(
            503,
            'Website temporarily unavailable',
            'Please try again later.'
        );

    } finally {
        if ($rateConnection instanceof mysqli) {
            mysqli_close($rateConnection);
        }
    }

    if ($blocked) {
        renderEnquiryBlockedPage();
        exit;
    }
}