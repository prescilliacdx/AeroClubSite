<?php
    session_start();
    session_unset();
    session_destroy();
  
    unset($_SESSION['user_id']);  //normalement inutile mais il est préférable de le laisser

    header('Location: index.php');
    
    exit;
