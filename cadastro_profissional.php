<?php

include "conexao.php";
require_once "resend_mailer.php";

$mensagem = "";
$erro = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nome = trim($_POST["nome"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $telefone = trim($_POST["telefone"] ?? "");
    $servicos = array_values(array_unique(array_filter(array_map("trim", (array)($_POST["servicos"] ?? [])))));
    $servico = implode(", ", $servicos);
    $plano_periodo = in_array($_POST["plano_periodo"] ?? "mensal", ["mensal", "anual"], true) ? $_POST["plano_periodo"] : "mensal";
    $senha = $_POST["senha"] ?? "";

    if (
        !$nome ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !$telefone ||
        !$servico ||
        strlen($senha) < 6
    ) {

        $erro = "Preencha os campos corretamente e use uma senha com pelo menos 6 caracteres.";

    } else {

        $check = $conexao->prepare("SELECT id FROM profissionais WHERE email = ? LIMIT 1");
        if (!$check) {
            error_log("CasaResolve cadastro profissional: " . $conexao->error);
            $erro = "Não foi possível validar o cadastro. Confira se o banco de dados está atualizado.";
        } else {
        $check->bind_param("s", $email);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {

            $erro = "Este e-mail já está cadastrado.";

        } else {

            $hash = password_hash(
                $senha,
                PASSWORD_DEFAULT
            );

            $stmt = $conexao->prepare("INSERT INTO profissionais (nome, email, telefone, servico, senha, plano_periodo, plano_status, email_verificado) VALUES (?, ?, ?, ?, ?, ?, 'aguardando_configuracao', 0)");
            if (!$stmt) {
                error_log("CasaResolve insert profissional: " . $conexao->error);
                $erro = "Não foi possível preparar o cadastro. Confira a estrutura do banco de dados.";
            } else {
            $stmt->bind_param(
                "ssssss",
                $nome,
                $email,
                $telefone,
                $servico,
                $hash,
                $plano_periodo
            );

            if ($stmt->execute()) {

                $novoId = (int)$stmt->insert_id;
                $codigoPlano = $plano_periodo;
                $pl = $conexao->prepare("SELECT id, valor FROM planos WHERE codigo = ? AND ativo = 1 LIMIT 1");
                $pl->bind_param("s", $codigoPlano);
                $pl->execute();
                $plano = $pl->get_result()->fetch_assoc();
                if (!$plano) {
                    throw new RuntimeException("Plano selecionado não encontrado.");
                }
                $planoId = (int)$plano['id'];
                $valorPlano = (float)$plano['valor'];
                $sub = $conexao->prepare("INSERT INTO assinaturas (profissional_id, plano_id, periodicidade, valor, status) VALUES (?, ?, ?, ?, 'aguardando_pagamento')");
                $sub->bind_param("iisd", $novoId, $planoId, $plano_periodo, $valorPlano);
                $sub->execute();
                $_SESSION['profissional_id'] = $novoId;
                $_SESSION['profissional_nome'] = $nome;
                $_SESSION['profissional_servico'] = $servico;
                try {
                    cr_enviar_verificacao("profissional", $novoId, $email, $nome, $conexao);
                } catch (Throwable $e) {
                    error_log("CasaResolve verificação profissional: " . $e->getMessage());
                }
                header("Location: assinatura.php?novo=1");
                exit;

            } else {

                error_log("CasaResolve execute profissional: " . $stmt->error);
                $erro = "Não foi possível realizar o cadastro. Verifique se os dados e as tabelas do banco estão atualizados.";
            }
            }
        }
        }
    }
}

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
Cadastro profissional | CasaResolve
</title>

<link rel="stylesheet" href="style.css?v=20261126-form-button">



</head>

<body>


<!-- =========================
     CABEÇALHO
========================= -->

<header class="header">

    <a
        class="logo"
        href="index.php"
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

        <a href="login.php">
            Área do cliente
        </a>

        <a
            href="login_profissional.php"
            class="nav-cta"
        >
            Área profissional
        </a>

    </nav>

</header>


<!-- =========================
     FORMULÁRIO
========================= -->

<main class="form-page">

    <div class="form-card">

        <span class="eyebrow">
            SEJA UM PROFISSIONAL
        </span>


        <h1>
            Faça parte do CasaResolve.
        </h1>


        <p>
            Cadastre seu serviço e receba pedidos
            de clientes através da plataforma.
        </p>


        <?php if ($erro): ?>

            <div class="alert error">

                <?= htmlspecialchars($erro) ?>

            </div>

        <?php endif; ?>


        <form
            method="POST"
            class="form-grid"
        >


            <!-- NOME -->

            <label>

                Nome completo

                <input
                    required
                    name="nome"
                    placeholder="Seu nome"
                    value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>"
                >

            </label>


            <!-- TELEFONE -->

            <label>

                Telefone

                <input
                    required
                    name="telefone"
                    placeholder="(12) 99999-9999"
                    value="<?= htmlspecialchars($_POST['telefone'] ?? '') ?>"
                >

            </label>


            <!-- EMAIL -->

            <label class="wide">

                E-mail

                <input
                    required
                    type="email"
                    name="email"
                    placeholder="voce@email.com"
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                >

            </label>


            <fieldset class="wide"><legend>Profissões (selecione uma ou mais)</legend><?php foreach (["Encanador","Eletricista","Diarista","Manutenção"] as $op): ?><label><input type="checkbox" name="servicos[]" value="<?= htmlspecialchars($op) ?>"> <?= htmlspecialchars($op) ?></label><?php endforeach; ?></fieldset>
            <fieldset class="wide"><legend>Plano de acesso</legend><label><input type="radio" name="plano_periodo" value="mensal" checked> Mensal — R$ 150,00/mês</label><label><input type="radio" name="plano_periodo" value="anual"> Anual — R$ 1.500,00/ano (equivale a R$ 125,00/mês)</label><small>Valores demonstrativos. Após criar a conta, você escolherá Pix, cartão ou boleto na etapa de pagamento simulado. Nenhuma cobrança real será feita.</small></fieldset>

            <!-- SENHA -->

            <label>

                Senha

                <input
                    required
                    type="password"
                    name="senha"
                    placeholder="Mínimo de 6 caracteres"
                >

            </label>


            <!-- BOTÃO -->

            <button
                type="submit"
                class="btn primary signup-submit"
            >

                Criar conta profissional

                <svg
                    class="signup-arrow"
                    viewBox="0 0 24 24"
                >

                    <path d="M5 12h14"/>
                    <path d="m13 6 6 6-6 6"/>

                </svg>

            </button>

        </form>


        <!-- LOGIN -->

        <p class="form-bottom">

            Já possui uma conta?

            <a href="login_profissional.php">
                Entrar como profissional
            </a>

        </p>

    </div>

</main>


</body>

</html>