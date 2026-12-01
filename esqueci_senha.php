<?php
require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/resend_mailer.php';

$erro = '';
$mensagem = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $tipoRecebido = (string)($_POST['tipo'] ?? $_GET['tipo'] ?? 'cliente');
    $tipo = in_array($tipoRecebido, ['cliente', 'profissional', 'admin'], true) ? $tipoRecebido : 'cliente';
    $tabela = ['cliente' => 'clientes', 'profissional' => 'profissionais', 'admin' => 'administradores'][$tipo];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um e-mail válido.';
    } else {
        $stmt = $conexao->prepare("SELECT id FROM {$tabela} WHERE email = ? LIMIT 1");
        if (!$stmt) {
            $erro = 'Não foi possível consultar a conta. Verifique a conexão com o banco.';
        } else {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $conta = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            // A mensagem não revela se o e-mail existe ou não.
            $mensagem = 'Se o endereço estiver cadastrado, enviaremos um link de redefinição. Verifique também a caixa de spam.';
            if ($conta) {
                $dir = __DIR__ . '/storage';
                if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
                    $erro = 'Não foi possível preparar a redefinição. Verifique as permissões da pasta do site.';
                } else {
                    $arquivo = $dir . '/password_resets.json';
                    $dados = is_file($arquivo) ? json_decode((string)file_get_contents($arquivo), true) : [];
                    if (!is_array($dados)) $dados = [];

                    $token = bin2hex(random_bytes(32));
                    $dados[hash('sha256', $token)] = [
                        'tipo' => $tipo,
                        'id' => (int)$conta['id'],
                        'expira' => time() + 3600
                    ];
                    foreach ($dados as $k => $v) {
                        if (($v['expira'] ?? 0) < time()) unset($dados[$k]);
                    }
                    if (file_put_contents($arquivo, json_encode($dados, JSON_PRETTY_PRINT), LOCK_EX) === false) {
                        $erro = 'Não foi possível salvar o token. Verifique as permissões da pasta storage.';
                    } else {
                        try {
                            $emailCfg = cr_email_config();
                            // O endereço configurado tem prioridade. No XAMPP, mantenha
                            // http://localhost/CasaResolve_Profissional (ou o nome real da pasta).
                            $base = rtrim(trim((string)($emailCfg['base_url'] ?? '')), '/');
                            if ($base === '') {
                                $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
                                $scheme = $https ? 'https://' : 'http://';
                                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                                $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
                                $base = $scheme . $host . (($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/'));
                            }
                            $link = $base . '/redefinir_senha.php?tipo=' . rawurlencode($tipo) . '&token=' . rawurlencode($token);
                            $safeLink = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
                            $corpo = "Olá!\n\nRecebemos uma solicitação para redefinir sua senha do CasaResolve.\n\nAcesse o link abaixo em até 1 hora:\n{$link}\n\nSe você não solicitou esta alteração, ignore este e-mail.";
                            $html = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;padding:30px;color:#173342"><h2>Recupere seu acesso ao CasaResolve</h2><p>Recebemos uma solicitação para redefinir sua senha.</p><p><a href="' . $safeLink . '" style="display:inline-block;padding:14px 22px;border-radius:9px;background:#193c52;color:#fff;text-decoration:none;font-weight:bold">Criar nova senha</a></p><p>Este link expira em 1 hora. Se você não solicitou a alteração, ignore esta mensagem.</p><p style="font-size:12px;color:#667">Se o botão não funcionar, copie este endereço para o navegador:<br>' . $safeLink . '</p></div>';
                            cr_send_email($email, 'Redefinição de senha - CasaResolve', $corpo, $html);
                        } catch (Throwable $e) {
                            error_log('[CasaResolve Gmail SMTP] ' . $e->getMessage());
                            $erro = 'Não foi possível enviar o e-mail. Confira o Gmail e a senha de app em email_config.php e tente novamente.';
                            $mensagem = '';
                            unset($dados[hash('sha256', $token)]);
                            file_put_contents($arquivo, json_encode($dados, JSON_PRETTY_PRINT), LOCK_EX);
                        }
                    }
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Recuperar senha | CasaResolve</title>
<link rel="stylesheet" href="style.css?v=20261117-signature">
</head>
<body>
<main class="reset-card">
<a href="index.php" class="reset-back">← Voltar ao início</a>
<span class="eyebrow">SEGURANÇA DA CONTA</span>
<h1>Recupere seu acesso</h1>
<p>Informe o e-mail cadastrado para receber as instruções de redefinição.</p>
<?php if ($erro): ?><div class="alert error"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<?php if ($mensagem): ?><div class="alert success"><?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<form method="post">
<label>Tipo de conta
<select name="tipo">
<option value="cliente" <?= ($_POST['tipo'] ?? ($_GET['tipo'] ?? 'cliente')) === 'cliente' ? 'selected' : '' ?>>Cliente</option>
<option value="profissional" <?= ($_POST['tipo'] ?? ($_GET['tipo'] ?? '')) === 'profissional' ? 'selected' : '' ?>>Profissional</option>
<option value="admin" <?= ($_POST['tipo'] ?? ($_GET['tipo'] ?? '')) === 'admin' ? 'selected' : '' ?>>Administrador</option>
</select>
</label>
<label>E-mail
<input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="voce@email.com">
</label>
<button class="btn primary full" type="submit">Enviar link de redefinição</button>
</form>
</main>
</body>
</html>
