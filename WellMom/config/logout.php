<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use WellMom\Security\SessionManager;

SessionManager::start();
SessionManager::destroy();
header('Location: ../login.php');
exit();

