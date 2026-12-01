<?php
require_once __DIR__ . "/conexao.php";

$servico = trim((string)($_GET["servico"] ?? ""));
$permitidos = ["Encanador", "Eletricista", "Diarista", "Manutenção"];
if ($servico !== "" && !in_array($servico, $permitidos, true)) {
    $servico = "";
}

// Mantém compatibilidade com bancos antigos: preço é opcional na listagem.
$colunas = [];
$meta = $conexao->query("SHOW COLUMNS FROM profissionais");
if ($meta) {
    while ($col = $meta->fetch_assoc()) $colunas[] = $col["Field"];
}
$temPreco = in_array("preco", $colunas, true);
$temFoto = in_array("foto_perfil", $colunas, true);
$selectPreco = $temPreco ? "preco" : "100.00 AS preco";
$selectFoto = $temFoto ? "foto_perfil" : "NULL AS foto_perfil";
$sql = "SELECT id, nome, email, telefone, servico, {$selectPreco}, {$selectFoto} FROM profissionais WHERE NOT EXISTS (SELECT 1 FROM assinaturas a WHERE a.profissional_id = profissionais.id AND a.status <> 'ativa')";
if ($servico !== "") {
    $sql .= " AND servico = ?";
    $stmt = $conexao->prepare($sql . " ORDER BY nome");
    if (!$stmt) { http_response_code(500); die("Não foi possível consultar os profissionais. Verifique a estrutura da tabela profissionais."); }
    $stmt->bind_param("s", $servico);
    $stmt->execute();
    $profissionais = $stmt->get_result();
} else {
    $profissionais = $conexao->query($sql . " ORDER BY nome");
}
if (!$profissionais) {
    http_response_code(500);
    die("Não foi possível carregar os profissionais. Confira se a tabela profissionais contém id, nome, email, telefone e servico.");
}
$destinoConta = !empty($_SESSION["cliente_id"]) ? "painel_cliente.php" : (!empty($_SESSION["profissional_id"]) ? "painel_profissional.php" : "login.php");
?>

<!DOCTYPE html>

<html lang="pt-BR">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1.0"
>

<title>
Profissionais | CasaResolve
</title>

<link
rel="stylesheet"
href="style.css?v=20261119-premium"
>




</head>


<body>


<header class="header">


<a
href="index.php"
class="logo"
>

<img
src="img/logo_projeto.png"
alt="CasaResolve"
>

</a>


<nav>

<a href="index.php">
Início
</a>

<a href="profissionais.php">
Profissionais
</a>

<a href="solicitar.php">
Solicitar serviço
</a>


<?php if (!empty($_SESSION["cliente_id"]) || !empty($_SESSION["profissional_id"])): ?>
<a href="<?= htmlspecialchars($destinoConta) ?>">Minha conta</a>
<?php else: ?>
<a href="login.php">Entrar</a>
<?php endif; ?>

</nav>

</header>



<main class="professionals-page">


<div class="page-title">

<span class="eyebrow">
PROFISSIONAIS
</span>

<h1>
Encontre alguém para resolver seu problema
</h1>

<p>
Escolha uma categoria e veja os profissionais disponíveis.
</p>

</div>



<div class="filter-buttons">


<a
href="profissionais.php"
class="<?= $servico === "" ? "active" : "" ?>"
>
Todos
</a>


<a
href="profissionais.php?servico=Encanador"
class="<?= $servico === "Encanador" ? "active" : "" ?>"
>
Encanadores
</a>


<a
href="profissionais.php?servico=Eletricista"
class="<?= $servico === "Eletricista" ? "active" : "" ?>"
>
Eletricistas
</a>


<a
href="profissionais.php?servico=Diarista"
class="<?= $servico === "Diarista" ? "active" : "" ?>"
>
Diaristas
</a>


<a
href="profissionais.php?servico=Manutenção"
class="<?= $servico === "Manutenção" ? "active" : "" ?>"
>
Manutenção
</a>

</div>



<div class="professionals-list">


<?php if (
    $profissionais &&
    $profissionais->num_rows > 0
): ?>


<?php while (
    $profissional =
    $profissionais->fetch_assoc()
): ?>


<article class="professional-card">


<?php
$fotoProfissional = "";
if (!empty($profissional["foto_perfil"])) {
    $fotoSalva = str_replace("\\", "/", (string)$profissional["foto_perfil"]);
    // Aceita somente caminhos locais dentro da pasta pública de fotos.
    if (strpos($fotoSalva, "storage/perfis/") === 0) {
        $nomeFoto = basename($fotoSalva);
        $caminhoFoto = __DIR__ . "/storage/perfis/" . $nomeFoto;
        if (is_file($caminhoFoto)) {
            $fotoProfissional = "storage/perfis/" . rawurlencode($nomeFoto);
        }
    }
}
?>

<div class="professional-avatar<?= $fotoProfissional ? ' has-photo' : '' ?>">
<?php if ($fotoProfissional): ?>
    <img src="<?= htmlspecialchars($fotoProfissional, ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($caminhoFoto) ?>"
         alt="Foto de <?= htmlspecialchars($profissional["nome"], ENT_QUOTES, 'UTF-8') ?>"
         loading="lazy">
<?php else: ?>
    <span><?= htmlspecialchars(mb_strtoupper(mb_substr($profissional["nome"], 0, 1, "UTF-8"), "UTF-8"), ENT_QUOTES, "UTF-8") ?></span>
<?php endif; ?>
</div>



<div class="professional-info">


<span class="professional-category">

<?= htmlspecialchars(
    $profissional["servico"]
) ?>

</span>

<p class="professional-price"><strong>R$ <?= number_format((float)($profissional["preco"] ?? 0), 2, ',', '.') ?></strong> <span>/ hora</span></p>


<h2>

<?= htmlspecialchars(
    $profissional["nome"]
) ?>

</h2>



<div class="professional-contact">


<span>

<svg viewBox="0 0 24 24">

<path d="M22 16.92v3a2 2 0 0 1-2.18 2
A19.79 19.79 0 0 1 3.08 5.18
A2 2 0 0 1 5.06 3h3
a2 2 0 0 1 2 1.72
c.12.9.33 1.78.62 2.63
a2 2 0 0 1-.45 2.11L9 10.73
a16 16 0 0 0 4.27 4.27l1.27-1.23
a2 2 0 0 1 2.11-.45
c.85.29 1.73.5 2.63.62
A2 2 0 0 1 22 16.92z"/>

</svg>

<?= htmlspecialchars(
    $profissional["telefone"]
) ?>

</span>



<span>

<svg viewBox="0 0 24 24">

<rect
x="3"
y="5"
width="18"
height="14"
rx="2"
/>

<path d="m3 7 9 6 9-6"/>

</svg>

<?= htmlspecialchars(
    $profissional["email"]
) ?>

</span>

</div>

</div>



<div class="professional-action">


<a
href="contratar.php?id=<?= $profissional["id"] ?>"
class="btn primary"
>

Contratar


<svg viewBox="0 0 24 24">

<path d="M5 12h14"/>

<path d="m13 6 6 6-6 6"/>

</svg>

</a>

</div>

</article>


<?php endwhile; ?>


<?php else: ?>


<div class="empty-box">


<h2>
Nenhum profissional encontrado.
</h2>


<p>
Ainda não existem profissionais nessa categoria.
</p>


<a
href="cadastro_profissional.php"
class="btn primary"
>
Cadastrar profissional
</a>


</div>


<?php endif; ?>

</div>

</main>



<footer>


<div class="footer-content">


<div>


<div class="logo footer-logo">

<img
src="img/logo_projeto.png"
alt="CasaResolve"
>

</div>


<p>

Conectando pessoas e profissionais
para cuidar da sua casa.

</p>

</div>



<div class="footer-links">


<a href="index.php">
Início
</a>


<a href="profissionais.php">
Profissionais
</a>


<a href="solicitar.php">
Solicitar serviço
</a>


<a href="login.php">
Área do cliente
</a>


</div>

</div>



<small>

© 2026 CasaResolve

</small>


</footer>


</body>

</html>

