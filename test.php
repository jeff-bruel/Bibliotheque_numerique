<?php
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;

if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    echo "PHPMailer est installé !";
} else {
    echo "PHPMailer n'est pas installé.";
}
?>
