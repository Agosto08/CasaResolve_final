<?php
require_once __DIR__ . '/conexao.php';

$tipo = !empty($_SESSION['cliente_id']) ? 'cliente' : (!empty($_SESSION['profissional_id']) ? 'profissional' : '');
if (!$tipo) {
    header('Location: login.php');
    exit;
}

$id = (int) $_SESSION[$tipo . '_id'];
$contratacaoId = (int) ($_GET['contratacao_id'] ?? $_POST['contratacao_id'] ?? 0);
$stmt = $conexao->prepare("SELECT c.id, c.cliente_id, c.profissional_id, c.servico, c.status, cl.nome AS cliente_nome, pr.nome AS profissional_nome FROM contratacoes c INNER JOIN clientes cl ON cl.id = c.cliente_id INNER JOIN profissionais pr ON pr.id = c.profissional_id WHERE c.id = ? AND c." . ($tipo === 'cliente' ? 'cliente_id' : 'profissional_id') . " = ? LIMIT 1");
$stmt->bind_param('ii', $contratacaoId, $id);
$stmt->execute();
$pedido = $stmt->get_result()->fetch_assoc();
if (!$pedido || $pedido['status'] !== 'confirmado') {
    http_response_code(403);
    exit('A conversa será liberada quando o profissional aceitar o serviço.');
}

$erro = '';
if (empty($_SESSION['csrf_chat'])) {
    $_SESSION['csrf_chat'] = bin2hex(random_bytes(32));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $mensagem = trim((string) ($_POST['mensagem'] ?? ''));
    if (!hash_equals($_SESSION['csrf_chat'], $token)) {
        $erro = 'Sua sessão expirou. Atualize a página e tente novamente.';
    } elseif ($mensagem === '' || mb_strlen($mensagem) > 4000) {
        $erro = 'Digite uma mensagem de até 4.000 caracteres.';
    } else {
        $in = $conexao->prepare('INSERT INTO mensagens_chat (contratacao_id, remetente_tipo, remetente_id, mensagem) VALUES (?, ?, ?, ?)');
        $in->bind_param('isis', $contratacaoId, $tipo, $id, $mensagem);
        $in->execute();
        header('Location: chat.php?contratacao_id=' . $contratacaoId);
        exit;
    }
}

$q = $conexao->prepare('SELECT remetente_tipo, mensagem, criado_em FROM mensagens_chat WHERE contratacao_id = ? ORDER BY id ASC');
$q->bind_param('i', $contratacaoId);
$q->execute();
$mensagens = $q->get_result();
$outroParticipante = $tipo === 'cliente' ? $pedido['profissional_nome'] : $pedido['cliente_nome'];
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Conversa com <?= htmlspecialchars($outroParticipante, ENT_QUOTES, 'UTF-8') ?> | CasaResolve</title>
<link rel="stylesheet" href="style.css?v=20261201-chat">
</head>
<body>
<header class="header">
<a class="logo" href="index.php"><img src="img/logo_projeto.png" alt="CasaResolve"></a>
<nav><a href="<?= $tipo === 'cliente' ? 'painel_cliente.php' : 'painel_profissional.php' ?>">Voltar ao painel</a></nav>
</header>
<main class="chat">
<a href="<?= $tipo === 'cliente' ? 'painel_cliente.php' : 'painel_profissional.php' ?>">← Voltar ao painel</a>
<span class="eyebrow">CHAT DO SERVIÇO</span>
<h1><?= htmlspecialchars($outroParticipante, ENT_QUOTES, 'UTF-8') ?></h1>
<p><strong>Serviço:</strong> <?= htmlspecialchars($pedido['servico'], ENT_QUOTES, 'UTF-8') ?></p>
<p>Converse diretamente com <?= htmlspecialchars($outroParticipante, ENT_QUOTES, 'UTF-8') ?> para combinar os detalhes do atendimento.</p>
<?php if ($erro): ?><div class="alert error"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<section class="msgs" aria-label="Mensagens da conversa">
<?php if ($mensagens->num_rows === 0): ?><p class="chat-empty">Esta conversa começou agora. Envie a primeira mensagem.</p><?php endif; ?>
<?php while ($mensagem = $mensagens->fetch_assoc()): ?>
<article class="msg <?= $mensagem['remetente_tipo'] === $tipo ? 'mine' : '' ?>">
<b><?= $mensagem['remetente_tipo'] === $tipo ? 'Você' : htmlspecialchars($outroParticipante, ENT_QUOTES, 'UTF-8') ?></b>
<p><?= nl2br(htmlspecialchars($mensagem['mensagem'], ENT_QUOTES, 'UTF-8')) ?></p>
<small><?= htmlspecialchars($mensagem['criado_em'], ENT_QUOTES, 'UTF-8') ?></small>
</article>
<?php endwhile; ?>
</section>
<form class="send" method="post">
<input type="hidden" name="contratacao_id" value="<?= $contratacaoId ?>">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_chat'], ENT_QUOTES, 'UTF-8') ?>">
<textarea name="mensagem" required maxlength="4000" placeholder="Escreva sua mensagem..."></textarea>
<button type="submit">Enviar mensagem</button>
</form>
</main>
</body>
</html>
