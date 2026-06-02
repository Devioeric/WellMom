<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

use WellMom\Security\SessionManager;

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

// Start session with HttpOnly, SameSite=Strict, and Secure (when on HTTPS)
SessionManager::start();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') . ' - Santa Matilda Clinic' : 'Santa Matilda Clinic - Specialized Women\'s Healthcare'; ?></title>
    <meta name="description" content="Santa Matilda Clinic provides specialized healthcare for women, including obstetrics, gynecology, and family planning services.">
    <!-- Custom CSS -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="./assets/styles.css" rel="stylesheet">
</head>
<body>
    <main>
