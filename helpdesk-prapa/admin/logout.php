<?php
/**
 * Logout
 * IT Helpdesk System - กองการประปา เทศบาลนครภูเก็ต
 */

session_start();
session_destroy();
header('Location: login.php');
exit;
