<?php
include "conexao.php";

$tipo = isset($_SESSION["profissional_id"]) ? "profissional" : (isset($_SESSION["cliente_id"]) ? "cliente" : "");
if ($tipo === "") { header("Location: login.php"); exit; }
$id = (int)($_SESSION[$tipo . "_id"]);
$tabela = $tipo === "profissional" ? "profissionais" : "clientes";
$erro = ""; $sucesso = "";

$stmt = $conexao->prepare("SELECT id, nome, email, telefone, foto_perfil" . ($tipo === "profissional" ? ", servico, preco" : "") . " FROM {$tabela} WHERE id = ?");
$stmt->bind_param("i", $id); $stmt->execute(); $perfil = $stmt->get_result()->fetch_assoc();
if (!$perfil) { session_destroy(); header("Location: login.php"); exit; }

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome = trim($_POST["nome"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $telefone = trim($_POST["telefone"] ?? "");
    $senha = $_POST["senha"] ?? "";
    $fotoAtual = $perfil["foto_perfil"] ?? null;
    $fotoNova = $fotoAtual;
    if (isset($_FILES["foto_perfil"]) && $_FILES["foto_perfil"]["error"] !== UPLOAD_ERR_NO_FILE) {
        $arquivo = $_FILES["foto_perfil"];
        $permitidos = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
        $mime = "";
        if ($arquivo["error"] !== UPLOAD_ERR_OK || $arquivo["size"] > 3 * 1024 * 1024) {
            $erro = "A foto deve ter até 3 MB.";
        } elseif (function_exists("finfo_open")) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE); $mime = finfo_file($finfo, $arquivo["tmp_name"]); finfo_close($finfo);
            if (!isset($permitidos[$mime]) || @getimagesize($arquivo["tmp_name"]) === false) $erro = "Envie uma imagem JPG, PNG ou WEBP válida.";
        } else { $erro = "Não foi possível validar a imagem neste servidor."; }
        if ($erro === "") {
            $diretorio = __DIR__ . "/storage/perfis";
            if (!is_dir($diretorio) && !mkdir($diretorio, 0755, true)) $erro = "Não foi possível preparar o armazenamento da foto.";
            else {
                $nomeArquivo = $tipo . "_" . $id . "_" . bin2hex(random_bytes(8)) . "." . $permitidos[$mime];
                if (move_uploaded_file($arquivo["tmp_name"], $diretorio . "/" . $nomeArquivo)) $fotoNova = "storage/perfis/" . $nomeArquivo;
                else $erro = "Não foi possível salvar a foto. Tente novamente.";
            }
        }
    }
    $servico = trim($_POST["servico"] ?? ($perfil["servico"] ?? ""));
    $preco = str_replace(",", ".", trim($_POST["preco"] ?? ($perfil["preco"] ?? "")));

    if ($erro !== "") {
        // Mantém a mensagem de validação da foto e não grava os demais campos.
    } elseif ($nome === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || $telefone === "") {
        $erro = "Confira o nome, e-mail e telefone.";
    } elseif ($tipo === "profissional" && (!is_numeric($preco) || (float)$preco <= 0 || $servico === "")) {
        $erro = "Informe um serviço e um preço maior que zero.";
    } elseif ($senha !== "" && strlen($senha) < 6) {
        $erro = "A nova senha precisa ter pelo menos 6 caracteres.";
    } else {
        $check = $conexao->prepare("SELECT id FROM {$tabela} WHERE email = ? AND id <> ?");
        $check->bind_param("si", $email, $id); $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $erro = "Este e-mail já está sendo usado por outra conta.";
        } else {
            if ($tipo === "profissional") {
                if ($senha !== "") {
                    $hash = password_hash($senha, PASSWORD_DEFAULT);
                    $up = $conexao->prepare("UPDATE profissionais SET nome=?, email=?, telefone=?, servico=?, preco=?, senha=?, foto_perfil=? WHERE id=?");
                    $up->bind_param("ssssdssi", $nome, $email, $telefone, $servico, $preco, $hash, $fotoNova, $id);
                } else {
                    $up = $conexao->prepare("UPDATE profissionais SET nome=?, email=?, telefone=?, servico=?, preco=?, foto_perfil=? WHERE id=?");
                    $up->bind_param("ssssdsi", $nome, $email, $telefone, $servico, $preco, $fotoNova, $id);
                }
            } else {
                if ($senha !== "") {
                    $hash = password_hash($senha, PASSWORD_DEFAULT);
                    $up = $conexao->prepare("UPDATE clientes SET nome=?, email=?, telefone=?, senha=?, foto_perfil=? WHERE id=?");
                    $up->bind_param("sssssi", $nome, $email, $telefone, $hash, $fotoNova, $id);
                } else {
                    $up = $conexao->prepare("UPDATE clientes SET nome=?, email=?, telefone=?, foto_perfil=? WHERE id=?");
                    $up->bind_param("ssssi", $nome, $email, $telefone, $fotoNova, $id);
                }
            }
            if ($up->execute()) {
                $_SESSION[$tipo . "_nome"] = $nome;
                if ($tipo === "profissional") $_SESSION["profissional_servico"] = $servico;
                $sucesso = "Perfil atualizado com sucesso!";
                $stmt = $conexao->prepare("SELECT id, nome, email, telefone, foto_perfil" . ($tipo === "profissional" ? ", servico, preco" : "") . " FROM {$tabela} WHERE id = ?");
                $stmt->bind_param("i", $id); $stmt->execute(); $perfil = $stmt->get_result()->fetch_assoc();
            } else $erro = "Não foi possível atualizar o perfil.";
        }
    }
}
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$fotoExibicao = 'img/avatar-padrao.svg';
if (!empty($perfil['foto_perfil'])) {
    $caminhoSalvo = str_replace('\\', '/', $perfil['foto_perfil']);
    $nomeArquivo = basename($caminhoSalvo);
    if (is_file(__DIR__ . '/storage/perfis/' . $nomeArquivo)) {
        $fotoExibicao = 'storage/perfis/' . rawurlencode($nomeArquivo);
    } elseif (preg_match('~^img/[a-zA-Z0-9_./-]+$~', $caminhoSalvo) && is_file(__DIR__ . '/' . $caminhoSalvo)) {
        $fotoExibicao = $caminhoSalvo;
    }
}
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Editar perfil | CasaResolve</title><link rel="stylesheet" href="style.css?v=20261117-signature"></head><body>
<header class="header"><a class="logo" href="index.php"><img src="img/logo_projeto.png" alt="CasaResolve" style="width:100px"></a><nav><a href="index.php">Início</a><a href="<?= $tipo === 'profissional' ? 'painel_profissional.php' : 'painel_cliente.php' ?>">Minha conta</a><a href="logout.php">Sair</a></nav></header>
<main class="edit-wrap"><span class="eyebrow">MINHA CONTA</span><h1>Editar perfil</h1><p>Atualize seus dados. Deixe a senha em branco se não quiser alterá-la.</p>
<?php if ($erro): ?><div class="msg err"><?= h($erro) ?></div><?php endif; ?><?php if ($sucesso): ?><div class="msg"><?= h($sucesso) ?></div><?php endif; ?>
<div class="profile-photo"><img src="<?= h($fotoExibicao) ?>?v=<?= is_file(__DIR__ . '/' . $fotoExibicao) ? filemtime(__DIR__ . '/' . $fotoExibicao) : '1' ?>" alt="Foto do perfil"><p>Foto atual</p></div><form method="post" enctype="multipart/form-data"><label>Foto de perfil (JPG, PNG ou WEBP; até 3 MB)<input type="file" name="foto_perfil" accept="image/jpeg,image/png,image/webp"></label><label>Nome completo<input name="nome" required value="<?= h($perfil['nome']) ?>"></label><label>E-mail<input type="email" name="email" required value="<?= h($perfil['email']) ?>"></label><label>Telefone<input name="telefone" required value="<?= h($perfil['telefone']) ?>"></label>
<?php if ($tipo === 'profissional'): ?><label>Serviço<select name="servico" required><?php foreach (['Encanador','Eletricista','Diarista','Manutenção'] as $op): ?><option value="<?= h($op) ?>" <?= $perfil['servico']===$op?'selected':'' ?>><?= h($op) ?></option><?php endforeach; ?></select></label><label>Valor por hora (R$)<input type="number" min="0.01" step="0.01" name="preco" required value="<?= h($perfil['preco']) ?>"></label><?php endif; ?>
<label>Nova senha (opcional)<input type="password" name="senha" minlength="6" placeholder="Mínimo de 6 caracteres"></label><div class="edit-actions"><button class="btn primary" type="submit">Salvar alterações</button><a class="btn" href="<?= $tipo === 'profissional' ? 'painel_profissional.php' : 'painel_cliente.php' ?>">Voltar</a></div></form></main></body></html>
