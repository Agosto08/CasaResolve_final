<?php
require_once "conexao.php";
require_once "resend_mailer.php";
$erro = ""; $sucesso = "";
$email = trim($_POST["email"] ?? $_GET["email"] ?? "");
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erro = "Informe um endereço de e-mail válido.";
    else {
        $encontrado = false;
        foreach (["cliente"=>"clientes", "profissional"=>"profissionais"] as $tipo=>$tabela) {
            $st=$conexao->prepare("SELECT id,nome,email_verificado FROM `$tabela` WHERE email=? LIMIT 1");
            $st->bind_param("s",$email); $st->execute(); $u=$st->get_result()->fetch_assoc();
            if ($u) {
                $encontrado=true;
                if ((int)$u["email_verificado"] === 1) $sucesso="Este endereço já está confirmado. Você já pode entrar na sua conta.";
                else {
                    try { cr_enviar_verificacao($tipo,(int)$u["id"],$email,$u["nome"],$conexao); $sucesso="Se a conta estiver pendente, um novo link de confirmação foi enviado. Confira sua caixa de entrada e o spam."; }
                    catch(Throwable $e){ error_log("CasaResolve reenvio: ".$e->getMessage()); $erro="Não foi possível enviar agora. Verifique a configuração de e-mail e tente novamente."; }
                }
                break;
            }
        }
        if (!$encontrado) $sucesso="Se houver uma conta pendente para esse endereço, enviaremos um link de confirmação.";
    }
}
?><!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Reenviar confirmação | CasaResolve</title><link rel="stylesheet" href="style.css?v=20261117-signature"></head><body><header class="header"><a class="logo" href="index.php"><img src="img/logo_projeto.png" alt="CasaResolve"></a><nav><a href="index.php">Início</a><a href="login.php">Entrar</a></nav></header><main class="resend-page"><section class="resend-card"><span class="eyebrow">CONFIRMAÇÃO DE CONTA</span><h1>Receber novo link</h1><p>Informe o e-mail usado no cadastro. Vamos enviar uma nova mensagem de confirmação, caso a conta ainda esteja pendente.</p><?php if($erro): ?><div class="alert error"><?=htmlspecialchars($erro)?></div><?php endif; ?><?php if($sucesso): ?><div class="alert success"><?=htmlspecialchars($sucesso)?></div><?php endif; ?><form method="post"><label>Seu e-mail<input type="email" name="email" value="<?=htmlspecialchars($email)?>" required placeholder="voce@email.com"></label><button class="btn primary full" type="submit">Enviar novo link</button></form><p><a href="login.php">Voltar para o login</a></p></section></main></body></html>
