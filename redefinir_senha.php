<?php
require_once __DIR__ . '/conexao.php';
$tipoRecebido = (string)($_GET['tipo'] ?? $_POST['tipo'] ?? 'cliente');
$tipo = in_array($tipoRecebido, ['cliente', 'profissional', 'admin'], true) ? $tipoRecebido : 'cliente';
$tabela = ['cliente' => 'clientes', 'profissional' => 'profissionais', 'admin' => 'administradores'][$tipo];
$token = (string)($_GET['token'] ?? $_POST['token'] ?? ''); $erro=''; $sucesso=''; $chave = hash('sha256', $token);
$arquivo = __DIR__ . '/storage/password_resets.json'; $dados = is_file($arquivo) ? json_decode((string)file_get_contents($arquivo), true) : [];
$registro = is_array($dados) ? ($dados[$chave] ?? null) : null;
if (!preg_match('/^[a-f0-9]{64}$/', $token) || !$registro || ($registro['expira'] ?? 0) < time() || ($registro['tipo'] ?? '') !== $tipo) $erro='Este link é inválido, expirou ou já foi utilizado. Solicite uma nova redefinição.';
elseif ($_SERVER['REQUEST_METHOD']==='POST') {
    $senha=$_POST['senha']??''; $confirmar=$_POST['confirmar']??'';
    if (strlen($senha)<6) $erro='A senha precisa ter pelo menos 6 caracteres.';
    elseif ($senha!==$confirmar) $erro='As senhas não conferem.';
    else {
        $hash=password_hash($senha, PASSWORD_DEFAULT); $id=(int)$registro['id'];
        $stmt=$conexao->prepare("UPDATE {$tabela} SET senha = ? WHERE id = ?");
        if (!$stmt) $erro='Não foi possível atualizar a senha. Verifique se a tabela possui a coluna senha.';
        else { $stmt->bind_param('si',$hash,$id); if($stmt->execute()){unset($dados[$chave]);file_put_contents($arquivo,json_encode($dados,JSON_PRETTY_PRINT),LOCK_EX);$sucesso='Senha alterada com sucesso! Agora entre com sua nova senha.';}else $erro='Não foi possível salvar a nova senha.';$stmt->close(); }
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Nova senha | CasaResolve</title>
<link rel="stylesheet" href="style.css?v=20261119-premium-fix">
</head>
<body class="cr-auth-page">
<main class="reset-card cr-reset-card">
  <a href="index.php" class="reset-back">← Voltar ao início</a>
  <span class="eyebrow">SEGURANÇA DA CONTA</span>
  <h1>Crie uma nova senha</h1>
  <p>Escolha uma senha segura para voltar a acessar sua conta.</p>
  <?php if($erro): ?>
    <div class="alert error"><?=htmlspecialchars($erro, ENT_QUOTES, 'UTF-8')?></div>
    <a class="btn secondary full" href="esqueci_senha.php?tipo=<?=rawurlencode($tipo)?>">Solicitar outro link</a>
  <?php elseif($sucesso): ?>
    <div class="alert success"><?=htmlspecialchars($sucesso, ENT_QUOTES, 'UTF-8')?></div>
    <a class="btn primary full" href="<?= $tipo==='profissional'?'login_profissional.php':($tipo==='admin'?'admin_login.php':'login.php') ?>">Ir para o login</a>
  <?php else: ?>
    <form method="post" action="redefinir_senha.php?tipo=<?=rawurlencode($tipo)?>&amp;token=<?=rawurlencode($token)?>">
      <input type="hidden" name="tipo" value="<?=htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8')?>">
      <input type="hidden" name="token" value="<?=htmlspecialchars($token, ENT_QUOTES, 'UTF-8')?>">
      <label>Nova senha<input type="password" name="senha" minlength="6" autocomplete="new-password" required></label>
      <label>Confirme a nova senha<input type="password" name="confirmar" minlength="6" autocomplete="new-password" required></label>
      <button class="btn primary full" type="submit">Salvar nova senha</button>
    </form>
  <?php endif; ?>
</main>
</body></html>
