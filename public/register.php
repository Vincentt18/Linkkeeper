<?php
require_once __DIR__ . '/_layout.php';
if (!empty($_SESSION['user_id'])) { header('Location: dashboard.php'); exit; }
auth_form('Create your account', 'Start saving your favorite things from the web.', 'register', [
    ['label' => 'Name', 'name' => 'name', 'type' => 'text', 'required' => true, 'autocomplete' => 'name'],
    ['label' => 'Email address', 'name' => 'email', 'type' => 'email', 'required' => true, 'autocomplete' => 'email'],
    ['label' => 'Password (10+ characters)', 'name' => 'password', 'type' => 'password', 'required' => true, 'autocomplete' => 'new-password'],
], 'Create account');
?>
