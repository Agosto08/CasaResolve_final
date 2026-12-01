<?php
require_once "conexao.php";
if (!empty($_SESSION["admin_id"])) { header("Location: admin.php"); exit; }
$erro="";
if($_SERVER["REQUEST_METHOD"]==="POST"){
$email=trim($_POST["email"]??""); $senha=$_POST["senha"]??"";
$st=$conexao->prepare("SELECT id,nome,senha FROM administradores WHERE email=? LIMIT 1");
$st->bind_param("s",$email); $st->execute(); $a=$st->get_result()->fetch_assoc();
if($a && password_verify($senha,$a["senha"])){session_regenerate_id(true);$_SESSION["admin_id"]=(int)$a["id"];$_SESSION["admin_nome"]=$a["nome"];header("Location: admin.php");exit;}
$erro="E-mail ou senha inválidos.";
}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Entrar | CasaResolve Admin</title><link rel="stylesheet" href="admin.css?v=20261117-signature"></head><body class="login-body"><main class="login-card"><a class="brand login-brand" href="index.php"><img src="img/logo_projeto.png" alt="CasaResolve"></a><span class="eyebrow">ÁREA RESTRITA</span><h1>Acesso administrativo</h1><p>Entre com suas credenciais para gerenciar a plataforma.</p><?php if($erro): ?><div class="notice error"><?= htmlspecialchars($erro) ?></div><?php endif; ?><form method="post" class="admin-form"><label>E-mail<input type="email" name="email" required autocomplete="username"></label><label>Senha<input type="password" name="senha" required autocomplete="current-password"></label><button class="btn-primary" type="submit">Entrar no painel</button></form><p><a href="esqueci_senha.php?tipo=admin">Esqueci minha senha</a></p><a class="back-link" href="index.php">← Voltar ao site</a></main></body></html>