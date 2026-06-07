<?php

require __DIR__ . '/includes/app_paths.php';

pos_start_session();

if (! pos_is_logged_in()) {
    pos_redirect(POS_LOGIN);
}

pos_redirect(POS_HOME);
