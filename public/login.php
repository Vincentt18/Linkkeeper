<?php
require_once __DIR__ . '/_layout.php';
if (!empty($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }
auth_form('Welcome back', 'Sign in to your Linkkeeper workspace.', 'login', [
    ['label' => 'Email address', 'name' => 'email', 'type' => 'email', 'required' => true, 'autocomplete' => 'email'],
    ['label' => 'Password', 'name' => 'password', 'type' => 'password', 'required' => true, 'autocomplete' => 'current-password'],
], 'Log in');
?>
