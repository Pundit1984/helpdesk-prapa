<?php
/**
 * User Header
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle ?? 'ระบบแจ้งซ่อมไอที'; ?> - กองการประปา เทศบาลนครภูเก็ต</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/favicon.png">
    
    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="page-container">
        <!-- Header -->
        <header class="header">
            <div class="header-logo">
                <img src="assets/images/logo.png" alt="Logo">
            </div>
            <h1>ระบบแจ้งซ่อมครุภัณฑ์คอมพิวเตอร์</h1>
            <p>กองการประปา เทศบาลนครภูเก็ต</p>
            
            <a href="admin/" class="header-admin-btn">
                <i class="fas fa-shield-alt"></i> เข้าสู่ระบบ Admin
            </a>
        </header>
