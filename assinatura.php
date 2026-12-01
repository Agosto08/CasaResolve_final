
<?php
require_once __DIR__ . '/conexao.php';

if (empty($_SESSION['profissional_id'])) {
    header('Location: login_profissional.php');
    exit;
}

$profissionalId = (int) $_SESSION['profissional_id'];
$nome = (string) ($_SESSION['profissional_nome'] ?? 'Profissional');
$erro = '';
$metodoSelecionado = $_POST['metodo'] ?? 'pix';

$stmt = $conexao->prepare("
    SELECT a.id, a.periodicidade, a.valor, a.status,
           p.nome AS plano_nome
    FROM assinaturas a
    INNER JOIN planos p ON p.id = a.plano_id
    WHERE a.profissional_id = ?
    ORDER BY a.id DESC LIMIT 1
");
$stmt->bind_param('i', $profissionalId);
$stmt->execute();
$assinatura = $stmt->get_result()->fetch_assoc();

if (!$assinatura) {
    header('Location: painel_profissional.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_assinatura']) ||
        !hash_equals($_SESSION['csrf_assinatura'], $token)
    ) {
        $erro = 'Sessão expirada. Atualize a página.';

    } elseif (!in_array($metodoSelecionado, ['pix', 'cartao', 'boleto'], true)) {
        $erro = 'Selecione uma forma de pagamento válida.';

    } elseif (
        $metodoSelecionado === 'cartao' &&
        (
            empty(trim($_POST['nome_cartao'] ?? '')) ||
            empty(trim($_POST['numero_teste'] ?? '')) ||
            empty(trim($_POST['validade_teste'] ?? ''))
        )
    ) {
        $erro = 'Preencha os campos demonstrativos do cartão.';

    } elseif (
        $metodoSelecionado === 'boleto' &&
        (
            empty(trim($_POST['nome_boleto'] ?? '')) ||
            empty(trim($_POST['referencia_boleto'] ?? ''))
        )
    ) {
        $erro = 'Preencha os campos demonstrativos do boleto.';

    } else {

    $statusPagamento = 'aprovado';

        $codigo = strtoupper(substr(
            hash('sha256', $profissionalId . '|' . microtime(true) . '|' . random_int(1000, 9999)),
            0,
            18
        ));

        $observacao = 'Pagamento ';

        $conexao->begin_transaction();

        try {

            $assinaturaId = (int) $assinatura['id'];
            $valor = (float) $assinatura['valor'];
            $periodicidade = (string) $assinatura['periodicidade'];

            $sql = "
                INSERT INTO pagamentos_assinatura
                (assinatura_id, profissional_id, metodo, valor,
                 status, codigo_demonstrativo, observacao, pago_em)
                VALUES (?, ?, ?, ?, ?, ?, ?,
                " . ($statusPagamento === 'aprovado' ? 'NOW()' : 'NULL') . ")
            ";

            $pag = $conexao->prepare($sql);
            $pag->bind_param(
                'iisdsss',
                $assinaturaId,
                $profissionalId,
                $metodoSelecionado,
                $valor,
                $statusPagamento,
                $codigo,
                $observacao
            );

            $pag->execute();

            if ($statusPagamento === 'aprovado') {

                $periodo = $periodicidade === 'anual'
                    ? '+1 year'
                    : '+1 month';

                $inicio = date('Y-m-d H:i:s');
                $vencimento = date('Y-m-d H:i:s', strtotime($periodo));

                $up = $conexao->prepare("
                    UPDATE assinaturas
                    SET status='ativa', inicio_em=?, vence_em=?
                    WHERE id=? AND profissional_id=?
                ");

                $up->bind_param(
                    'ssii',
                    $inicio,
                    $vencimento,
                    $assinaturaId,
                    $profissionalId
                );

                $up->execute();

                $upProf = $conexao->prepare("
                    UPDATE profissionais
                    SET plano_periodo=?, plano_status='ativo'
                    WHERE id=?
                ");

                $upProf->bind_param(
                    'si',
                    $periodicidade,
                    $profissionalId
                );

                $upProf->execute();

                $conexao->commit();

                header('Location: verificar_email.php?pagamento=aprovado');
                exit;
            }

            $conexao->commit();

            $erro = 'Pagamento demonstrativo recusado. Você pode tentar novamente.';

        } catch (Throwable $e) {

            $conexao->rollback();
            error_log($e->getMessage());

            $erro = 'Erro ao registrar o pagamento demonstrativo.';
        }
    }
}

$_SESSION['csrf_assinatura'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf_assinatura'];

$valorFormatado = number_format(
    (float)$assinatura['valor'],
    2,
    ',',
    '.'
);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Pagamento | CasaResolve</title>

<link rel="stylesheet" href="style.css?v=pagamento2">

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<style>
.pagamento-container {
    max-width: 760px;
    margin: 45px auto;
    padding: 20px;
}

.pagamento-card {
    background: var(--white, #fff);
    padding: 35px;
    border-radius: 22px;
    border: 1px solid var(--line, #ddd);
    box-shadow: var(--shadow-md);
}

.pagamento-card h1 {
    color: var(--navy, #16324F);
    font-size: 32px;
}

.resumo-plano {
    background: var(--sage-soft, #eef1e9);
    padding: 20px;
    border-radius: 15px;
    margin: 25px 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.valor-plano {
    font-size: 26px;
    font-weight: bold;
    color: var(--navy, #16324F);
}

.metodos {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin: 20px 0;
}

.metodo {
    padding: 16px;
    border: 1px solid var(--line, #ddd);
    border-radius: 12px;
    cursor: pointer;
    text-align: center;
    font-weight: bold;
}

.metodo:has(input:checked) {
    border: 2px solid var(--navy, #16324F);
    background: var(--sage-soft, #eef1e9);
}

.metodo input {
    margin-right: 5px;
}

.campo {
    margin: 17px 0;
}

.campo label {
    display: block;
    font-weight: 600;
    margin-bottom: 8px;
}

.campo input {
    width: 100%;
    padding: 14px;
    border: 1px solid #d9ded5;
    border-radius: 10px;
    box-sizing: border-box;
    font-size: 15px;
    background: var(--white, #fff);
}

.area-pagamento {
    display: none;
    padding: 20px;
    margin: 20px 0;
    border: 1px solid var(--line, #ddd);
    border-radius: 15px;
}

.area-pagamento.ativa {
    display: block;
}

.qrcode-area {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 20px;
}

#qrcode {
    padding: 12px;
    background: white;
    border: 1px solid #ddd;
    border-radius: 12px;
    margin: 15px;
}

.codigo-boleto {
    padding: 15px;
    background: #f2f2f2;
    border-radius: 10px;
    word-break: break-all;
    font-family: monospace;
    font-size: 15px;
    margin: 15px 0;
}

.aviso-demo {
    background: #fff5d9;
    border: 1px solid #e5d39b;
    padding: 15px;
    border-radius: 12px;
    margin: 20px 0;
    color: #66521e;
    font-size: 13px;
}

.resultados {
    margin: 20px 0;
    padding: 18px;
    background: var(--sage-soft, #eef1e9);
    border-radius: 12px;
}

.resultados label {
    display: block;
    margin: 12px 0;
}

.btn-confirmar {
    width: 100%;
    min-height: 52px;
    border: none;
    border-radius: 30px;
    background: var(--navy, #16324F);
    color: white;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

.btn-confirmar:hover {
    opacity: .9;
}

@media(max-width: 600px) {
    .metodos {
        grid-template-columns: 1fr;
    }

    .pagamento-card {
        padding: 22px;
    }

    .resumo-plano {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>
</head>

<body>

<header class="header">
    <a class="logo" href="index.php">
        <img src="img/logo_projeto.png" alt="CasaResolve">
    </a>

    <nav>
        <a href="index.php">Início</a>
        <a href="painel_profissional.php">Minha área</a>
    </nav>
</header>

<main class="pagamento-container">

<section class="pagamento-card">

<span class="eyebrow">ASSINATURA PROFISSIONAL</span>

<h1>Finalize sua assinatura</h1>

<p>
Olá, <?= htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') ?>!
Escolha a forma de pagamento para continuar.
</p>

<div class="resumo-plano">
    <div>
        <strong>
            <?= htmlspecialchars($assinatura['plano_nome'], ENT_QUOTES, 'UTF-8') ?>
        </strong>

        <p>
            <?= $assinatura['periodicidade'] === 'anual'
                ? 'Plano anual - 12 meses'
                : 'Plano mensal - 1 mês' ?>
        </p>
    </div>

    <div class="valor-plano">
        R$ <?= $valorFormatado ?>
    </div>
</div>

<?php if ($erro): ?>
<div class="alert error">
    <?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?>
</div>
<?php endif; ?>


<form method="POST" id="formPagamento">

<input type="hidden" name="csrf_token"
value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

<h2>Forma de pagamento</h2>

<div class="metodos">

<label class="metodo">
    <input type="radio" name="metodo" value="pix" checked>
    Pix
</label>

<label class="metodo">
    <input type="radio" name="metodo" value="cartao">
    Cartão de crédito
</label>

<label class="metodo">
    <input type="radio" name="metodo" value="boleto">
    Boleto
</label>

</div>

<!-- PIX -->

<div class="area-pagamento ativa" id="areaPix">

    <h3>Pagamento por Pix</h3>

    <p>
        QR Code demonstrativo do CasaResolve.
    </p>

    <div class="qrcode-area">

        <div id="qrcode"></div>

        <strong>QR Code de demonstração</strong>

        <p>
            Este código não é uma cobrança Pix válida.
        </p>

    </div>

    <p>
        Identificador:
        <strong>CASARESOLVE-DEMO</strong>
    </p>

</div>

<!-- CARTÃO -->

<div class="area-pagamento" id="areaCartao">

    <h3>Cartão de crédito demonstrativo</h3>

    <div class="aviso-demo">
        Utilize somente informações fictícias.
        Não coloque o número de um cartão verdadeiro.
    </div>

    <div class="campo">
        <label>Nome fictício do titular</label>

        <input
            type="text"
            name="nome_cartao"
            placeholder="Ex.: Gabriel Teste"
            maxlength="80"
            autocomplete="off"
        >
    </div>

    <div class="campo">
        <label>Número de cartão de teste</label>

        <input
            type="text"
            name="numero_teste"
            placeholder="0000 0000 0000 0000"
            maxlength="19"
            autocomplete="off"
        >
    </div>

    <div class="campo">
        <label>Validade fictícia</label>

        <input
            type="text"
            name="validade_teste"
            placeholder="MM/AA"
            maxlength="5"
            autocomplete="off"
        >
    </div>

    <p>
        Não é solicitado CVV e nenhum dado é armazenado.
    </p>

</div>

<!-- BOLETO -->

<div class="area-pagamento" id="areaBoleto">

    <h3>Boleto demonstrativo</h3>

    <div class="campo">
        <label>Nome fictício para o boleto</label>

        <input
            type="text"
            name="nome_boleto"
            placeholder="Nome de demonstração"
            maxlength="80"
            autocomplete="off"
        >
    </div>

    <div class="campo">
        <label>Referência de teste</label>

        <input
            type="text"
            name="referencia_boleto"
            placeholder="Ex.: TESTE-001"
            maxlength="30"
            autocomplete="off"
        >
    </div>

    <div class="codigo-boleto">
        00000.00000 00000.000000 00000.000000 0 00000000000000
    </div>

    <p>
        <strong>Boleto fictício</strong>
    </p>

    <p>
        Este código não é registrado por banco e não pode
        ser utilizado para pagamento.
    </p>

</div>



<button type="submit" class="btn-confirmar">
    Confirmação do pagamento
</button>

</form>

</section>

</main>

<script>

// Alternar entre as formas de pagamento

const metodos = document.querySelectorAll('input[name="metodo"]');

const areas = {
    pix: document.getElementById('areaPix'),
    cartao: document.getElementById('areaCartao'),
    boleto: document.getElementById('areaBoleto')
};

function atualizarPagamento() {

    const selecionado = document.querySelector(
        'input[name="metodo"]:checked'
    ).value;

    Object.keys(areas).forEach(function(metodo) {

        areas[metodo].classList.toggle(
            'ativa',
            metodo === selecionado
        );

        areas[metodo].querySelectorAll('input').forEach(function(campo) {
            campo.required = metodo === selecionado;
        });

    });
}

metodos.forEach(function(metodo) {
    metodo.addEventListener('change', atualizarPagamento);
});

// Gerar QR Code fictício

const conteudoQR =
    'CASARESOLVE-DEMONSTRACAO|NAO-E-PIX-VALIDO|ASSINATURA';

if (typeof QRCode !== 'undefined') {
    new QRCode(document.getElementById('qrcode'), {
        text: conteudoQR,
        width: 190,
        height: 190,
        correctLevel: QRCode.CorrectLevel.M
    });
}

// Evitar envio de campos bancários reais

document.getElementById('formPagamento').addEventListener(
    'submit',
    function(event) {

        const metodo = document.querySelector(
            'input[name="metodo"]:checked'
        ).value;

        if (metodo === 'cartao') {
            const numero = document.querySelector(
                '[name="numero_teste"]'
            ).value.replace(/\s/g, '');

            if (numero !== '0000000000000000') {
                event.preventDefault();
                alert('Utilize somente o número fictício 0000 0000 0000 0000.');
                return;
            }
        }
    }
);

atualizarPagamento();

</script>

</body>
</html>
