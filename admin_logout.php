<?php
require_once "conexao.php";
unset($_SESSION["admin_id"],$_SESSION["admin_nome"],$_SESSION["admin_csrf"]);
session_regenerate_id(true);
header("Location: admin_login.php"); exit;
?>