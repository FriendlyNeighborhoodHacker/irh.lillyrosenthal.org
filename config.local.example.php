<?php
/**
 * Example secrets file.
 *
 * Copy this to ~/deploy/irh.lillyrosenthal.org.secrets/config.local.php on the
 * server and fill it in. The deploy script copies it next to wp-config.php on
 * every deploy. The real file must never be committed to git.
 */
return [
    // The "Secret" typed into the GitHub webhook settings.
    'webhook_password' => 'CHANGE-ME-long-random-string',

    // MySQL database (create it in the DreamHost panel first).
    'db_name'     => 'CHANGE-ME',
    'db_user'     => 'CHANGE-ME',
    'db_password' => 'CHANGE-ME',
    'db_host'     => 'mysql.lillyrosenthal.org',

    // Any long random string. WordPress login cookies are signed with it.
    // Changing it later simply signs everyone out.
    'salt' => 'CHANGE-ME-another-long-random-string',

    // Only used the very first time the site is installed, to create the
    // "lilly" account. After that, change the password inside WordPress.
    'lilly_password' => 'CHANGE-ME',
    'lilly_email'    => 'CHANGE-ME@example.com',

    // Optional.
    // 'table_prefix'  => 'wp_',
    // 'debug'         => false,
    // 'deploy_script' => '/home/lillydebate/deploy/irh.lillyrosenthal.org.sh',
];
