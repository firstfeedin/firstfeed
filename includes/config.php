<?php
/**
 * FirstFeed configuration.
 *
 * EDIT THE VALUES BELOW BEFORE GOING LIVE — see README.md for steps.
 * This folder is blocked from web access by includes/.htaccess.
 */

return [
    // Database — create in Hostinger hPanel > Databases > MySQL,
    // then import database.sql via phpMyAdmin.
    'db' => [
        'host' => 'localhost',
        'name' => 'CHANGE_ME_dbname',
        'user' => 'CHANGE_ME_dbuser',
        'pass' => 'CHANGE_ME_dbpassword',
    ],

    // Where new-submission notifications are sent.
    'notify_email' => 'firstfeedin@gmail.com',

    // Must be an address on your own domain or Hostinger may drop the mail.
    // Create it free in hPanel > Emails, or keep this default.
    'from_email' => 'no-reply@firstfeed.in',

    // Admin login password hash.
    // To set your own password, run this once anywhere PHP runs
    // (e.g. https://onlinephp.io): echo password_hash('YourPassword', PASSWORD_DEFAULT);
    // and paste the result here. Default password is: ChangeMe@123
    'admin_password_hash' => '$2b$10$sN4YQqtmGtws1tIy0nkj6uYGg0jXP3QbgO/MjAPy5zhjgpQrjm1ni',

    // Max form submissions per IP per hour.
    'rate_limit' => ['max' => 5, 'window_seconds' => 3600],
];
