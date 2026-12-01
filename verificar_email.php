<?php
require_once "conexao.php";
$mensagem = "";
$erro = "";
if (!empty($_GET["token"])) {
    $token = (string)$_GET["token"];
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        $erro = "Este link de confirmação é inválido.";
    } else {
        $hash = hash("sha256", $token);
        $st = $conexao->prepare("SELECT id,tipo,usuario_id FROM verificacoes_email WHERE token_hash=? AND usado_em IS NULL AND expira_em>NOW() LIMIT 1");
        $st->bind_param("s", $hash); $st->execute();
        $registro = $st->get_result()->fetch_assoc();
        if (!$registro) {
            $erro = "O link expirou ou já foi utilizado. Solicite um novo e-mail de confirmação.";
        } else {
            $tabela = $registro["tipo"] === "cliente" ? "clientes" : "profissionais";
            $conexao->begin_transaction();
            try {
                $up = $conexao->prepare("UPDATE `$tabela` SET email_verificado=1 WHERE id=?");
                $up->bind_param("i", $registro["usuario_id"]); $up->execute();
                $used = $conexao->prepare("UPDATE verificacoes_email SET usado_em=NOW() WHERE id=?");
                $used->bind_param("i", $registro["id"]); $used->execute();
                $conexao->commit();
                $mensagem = "E-mail confirmado com sucesso! Sua conta já está liberada para acesso.";
            } catch (Throwable $e) {
                $conexao->rollback(); $erro = "Não foi possível confirmar agora. Tente novamente.";
            }
        }
    }
} elseif (!empty($_GET["pagamento"]) && $_GET["pagamento"] === "aprovado") {
    $mensagem = "Pagamento demonstrativo aprovado! Sua assinatura foi ativada. Agora confirme seu e-mail pelo link enviado para concluir o cadastro.";
} elseif (!empty($_GET["enviado"])) {
    $mensagem = "Enviamos um link de confirmação para o endereço informado no cadastro. Confira também a pasta de spam.";
} elseif (!empty($_GET["erro_envio"])) {
    $erro = "A conta foi criada, mas não conseguimos enviar o e-mail. Confira a configuração do serviço e solicite o reenvio.";
} else {
    $mensagem = "Para ativar sua conta, abra o link de confirmação enviado ao seu e-mail.";
}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Verificação de e-mail | CasaResolve</title><link rel="stylesheet" href="style.css?v=20261117-signature"></head><body>
<header class="header"><a class="logo" href="index.php"><img src="img/logo_projeto.png" alt="CasaResolve"></a><nav><a href="index.php">Início</a><a href="login.php">Entrar</a></nav></header>
<main class="verify-wrap"><section class="verify-card"><div class="verify-icon">✉</div><span class="eyebrow">SEGURANÇA DA CONTA</span><h1>Verificação de e-mail</h1>
<?php if($mensagem): ?><div class="alert success"><?= htmlspecialchars($mensagem) ?></div><?php endif; ?>
<?php if($erro): ?><div class="alert error"><?= htmlspecialchars($erro) ?></div><?php endif; ?>
<p>Essa etapa ajuda a proteger sua conta e garante que o endereço de e-mail informado pertence a você.</p>
<div class="verify-actions"><a class="btn primary full" href="reenviar_verificacao.php">Reenviar e-mail de confirmação</a><a href="login.php">Voltar para entrar</a></div></section></main></body></html>
