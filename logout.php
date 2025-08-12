<?php
require_once 'functions.php';
$_SESSION = [];
if (session_id()) session_destroy();
setcookie(session_name(), '', time() - 3600, '/');
header('Location: index.php');
