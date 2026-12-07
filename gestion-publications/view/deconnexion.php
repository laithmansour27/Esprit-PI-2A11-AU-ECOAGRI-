<?php
include_once '../controller/auth.php';

unset($_SESSION['user']);

header('Location: conseils.php');
exit;