<?php

require __DIR__ . '/includes/app_paths.php';

pos_start_session();
session_destroy();

pos_redirect(POS_LOGIN);
