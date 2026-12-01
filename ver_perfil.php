<?php
require_once "conexao.php";

if (!empty($_SESSION["profissional_id"])) {
    $tipo = "profissional";
    $id = (int) $_SESSION["profissional_id"];
    $tabela = "profissionais";
} elseif (!empty($_SESSION["cliente_id"])) {
    $tipo = "cliente";
    $id = (int) $_SESSION["cliente_id"];
    $tabela = "clientes";
} else {
    header("Location: login.php");
    exit;
}

$campos = $tipo === "profissional"
    ? "nome, email, telefone, foto_perfil, servico, preco, plano_periodo"
    : "nome, email, telefone, foto_perfil";
$stmt = $conexao->prepare("SELECT {$campos} FROM {$tabela} WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$perfil = $stmt->get_result()->fetch_assoc();

if (!$perfil) {
    header("Location: logout.php");
    exit;
}

$foto = "img/avatar-padrao.svg";
if (!empty($perfil["foto_perfil"])) {
    $caminhoSalvo = str_replace("\\", "/", $perfil["foto_perfil"]);
    $nomeArquivo = basename($caminhoSalvo);
    $caminhoLocal = __DIR__ . "/storage/perfis/" . $nomeArquivo;
    if (is_file($caminhoLocal)) {
        $foto = "storage/perfis/" . rawurlencode($nomeArquivo);
    } elseif (preg_match('~^img/[a-zA-Z0-9_./-]+$~', $caminhoSalvo) && is_file(__DIR__ . "/" . $caminhoSalvo)) {
        $foto = $caminhoSalvo;
    }
}

function e($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}
$voltar = $tipo === "profissional" ? "painel_profissional.php" : "painel_cliente.php";
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Meu perfil | CasaResolve</title>
<link rel="stylesheet" href="style.css?v=20261117-signature">

</head>
<body>
<header class="header">
<a class="logo" href="index.php"><img src="img/logo_projeto.png" alt="CasaResolve" style="width:100px"></a>
<nav><a href="index.php">Início</a><a href="<?= e($voltar) ?>">Minha conta</a><a href="logout.php">Sair</a></nav>
</header>
<main class="profile-page">
<div class="profile-card">
<span class="eyebrow">MINHA CONTA</span>
<div class="profile-heading">
<img class="profile-picture" src="<?= e($foto) ?>?v=<?= file_exists(__DIR__ . '/' . $foto) ? filemtime(__DIR__ . '/' . $foto) : '1' ?>" alt="Foto de <?= e($perfil['nome']) ?>">
<div><h1><?= e($perfil['nome']) ?></h1><p><?= $tipo === 'profissional' ? 'Perfil profissional' : 'Perfil de cliente' ?></p>
<?php if ($tipo === 'profissional'): ?><span class="profile-tag"><?= e($perfil['servico'] ?: 'Serviço não informado') ?></span><?php endif; ?>
</div>
</div>
<div class="profile-details">
<div class="profile-detail"><small>E-MAIL</small><strong><?= e($perfil['email']) ?></strong></div>
<div class="profile-detail"><small>TELEFONE</small><strong><?= e($perfil['telefone'] ?: 'Não informado') ?></strong></div>
<?php if ($tipo === 'profissional'): ?>
<div class="profile-detail"><small>VALOR POR HORA</small><strong>R$ <?= number_format((float)$perfil['preco'], 2, ',', '.') ?></strong></div>
<div class="profile-detail"><small>PLANO</small><strong><?= ($perfil['plano_periodo'] ?? 'mensal') === 'anual' ? 'Anual' : 'Mensal' ?></strong></div>
<?php endif; ?>
</div>
<div class="profile-actions"><a class="btn primary" href="editar_perfil.php">Editar perfil</a><a class="btn" href="<?= e($voltar) ?>">Voltar à minha conta</a></div>
</div>
</main>
<footer><div class="footer-content"><div><div class="logo footer-logo"><img src="img/logo_projeto.png" alt="CasaResolve"></div><p>Conectando pessoas e profissionais para cuidar da sua casa.</p></div><div class="footer-links"><a href="index.php">Início</a><a href="profissionais.php">Profissionais</a><a href="<?= e($voltar) ?>">Minha conta</a></div></div><small>© <?= date('Y') ?> CasaResolve. Todos os direitos reservados.</small></footer>
</body>
</html>
