<?php
require_once "conexao.php";
if (empty($_SESSION["admin_id"])) { header("Location: admin_login.php"); exit; }

if (empty($_SESSION["admin_csrf"])) $_SESSION["admin_csrf"] = bin2hex(random_bytes(32));
$csrf = $_SESSION["admin_csrf"];
$adminId = (int)$_SESSION["admin_id"];
$aba = $_GET["aba"] ?? "dashboard";
if (!in_array($aba, ["dashboard", "clientes", "profissionais", "administradores"], true)) $aba = "dashboard";
$mensagem = "";
$erro = "";
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); }
function total($db, $sql) { $r=$db->query($sql); return $r ? (int)($r->fetch_row()[0] ?? 0) : 0; }

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($csrf, $_POST["csrf"] ?? "")) { http_response_code(403); exit("Solicitação inválida."); }
    $acao = $_POST["acao"] ?? "";
    if ($acao === "excluir_cliente") {
        $id = (int)($_POST["cliente_id"] ?? 0);
        if ($id < 1) $erro = "Cliente inválido.";
        else {
            try {
                $conexao->begin_transaction();
                $delPedidos = $conexao->prepare("DELETE FROM contratacoes WHERE cliente_id = ?");
                $delPedidos->bind_param("i", $id); $delPedidos->execute();
                $delCliente = $conexao->prepare("DELETE FROM clientes WHERE id = ?");
                $delCliente->bind_param("i", $id); $delCliente->execute();
                if ($delCliente->affected_rows < 1) throw new Exception("Cliente não encontrado.");
                $conexao->commit(); $mensagem = "Cliente e seus pedidos foram excluídos.";
            } catch (Throwable $e) { $conexao->rollback(); $erro = "Não foi possível excluir o cliente. Verifique os vínculos no banco de dados."; }
        }
        $aba = "clientes";
    } elseif ($acao === "criar_admin") {
        $nome=trim($_POST["nome"] ?? ""); $email=trim($_POST["email"] ?? ""); $senha=$_POST["senha"] ?? "";
        if ($nome === "" || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($senha)<8) $erro="Informe nome, e-mail válido e senha com pelo menos 8 caracteres.";
        else {
            $hash=password_hash($senha,PASSWORD_DEFAULT);
            $st=$conexao->prepare("INSERT INTO administradores (nome,email,senha) VALUES (?,?,?)");
            $st->bind_param("sss",$nome,$email,$hash);
            if ($st->execute()) $mensagem="Administrador cadastrado com sucesso.";
            else $erro=($conexao->errno===1062)?"Este e-mail já está cadastrado.":"Não foi possível cadastrar o administrador.";
        }
        $aba="administradores";
    } elseif ($acao === "excluir_admin") {
        $id=(int)($_POST["admin_id"] ?? 0);
        if ($id === $adminId) $erro="Você não pode excluir seu próprio acesso.";
        elseif (total($conexao,"SELECT COUNT(*) FROM administradores") <= 1) $erro="Mantenha pelo menos um administrador.";
        else { $st=$conexao->prepare("DELETE FROM administradores WHERE id=?"); $st->bind_param("i",$id); $st->execute(); $mensagem=$st->affected_rows?"Administrador removido.":"Administrador não encontrado."; }
        $aba="administradores";
    }
}

$clientesTotal=total($conexao,"SELECT COUNT(*) FROM clientes");
$profissionaisTotal=total($conexao,"SELECT COUNT(*) FROM profissionais");
$pedidosTotal=total($conexao,"SELECT COUNT(*) FROM contratacoes");
$adminsTotal=total($conexao,"SELECT COUNT(*) FROM administradores");
$pendentes=total($conexao,"SELECT COUNT(*) FROM contratacoes WHERE status='pendente'");
$clientes=$conexao->query("SELECT c.id,c.nome,c.email,c.telefone,COUNT(ct.id) AS pedidos FROM clientes c LEFT JOIN contratacoes ct ON ct.cliente_id=c.id GROUP BY c.id ORDER BY c.id DESC");
$admins=$conexao->query("SELECT id,nome,email,criado_em FROM administradores ORDER BY id DESC");
$profissionais=$conexao->query("SELECT * FROM profissionais ORDER BY id DESC");
$statusLabels=[]; $statusValues=[];
$rs=$conexao->query("SELECT status,COUNT(*) total FROM contratacoes GROUP BY status");
if($rs) while($r=$rs->fetch_assoc()){ $statusLabels[]=$r["status"] ?: "Sem status"; $statusValues[]=(int)$r["total"]; }
$mesLabels=[]; $mesValues=[];
$rs=$conexao->query("SELECT DATE_FORMAT(data_servico,'%m/%Y') mes,COUNT(*) total FROM contratacoes WHERE data_servico >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH) GROUP BY YEAR(data_servico),MONTH(data_servico) ORDER BY YEAR(data_servico),MONTH(data_servico)");
if($rs) while($r=$rs->fetch_assoc()){ $mesLabels[]=$r["mes"]; $mesValues[]=(int)$r["total"]; }
$nomeAdmin=$_SESSION["admin_nome"] ?? "Administrador";
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Administração | CasaResolve</title><link rel="stylesheet" href="admin.css?v=20261117-signature"><script src="https://cdn.jsdelivr.net/npm/chart.js"></script></head>
<body><div class="admin-shell">
<aside class="sidebar"><a class="brand" href="admin.php"><img src="img/logo_projeto.png" alt="CasaResolve"></a><span class="side-caption">PAINEL ADMINISTRATIVO</span>
<nav><a class="<?= $aba==='dashboard'?'active':'' ?>" href="admin.php">▦ <span>Dashboard</span></a><a class="<?= $aba==='clientes'?'active':'' ?>" href="admin.php?aba=clientes">♙ <span>Clientes</span></a><a class="<?= $aba==='profissionais'?'active':'' ?>" href="admin.php?aba=profissionais">✦ <span>Profissionais</span></a><a class="<?= $aba==='administradores'?'active':'' ?>" href="admin.php?aba=administradores">⚙ <span>Administradores</span></a></nav>
<div class="side-bottom"><div class="admin-mini"><span class="mini-avatar"><?= h(mb_strtoupper(mb_substr($nomeAdmin,0,1))) ?></span><div><strong><?= h($nomeAdmin) ?></strong><small>Administrador</small></div></div><a class="logout" href="admin_logout.php">↪ Sair</a></div></aside>
<main class="main-area"><header class="topbar"><div><span class="eyebrow">CASARESOLVE / ADMIN</span><h1><?= $aba==='clientes'?'Clientes cadastrados':($aba==='administradores'?'Administradores':($aba==='profissionais'?'Profissionais cadastrados':'Visão geral')) ?></h1></div><div class="top-user">⌂ <span>Central de gestão</span></div></header>
<?php if($mensagem): ?><div class="notice success"><?= h($mensagem) ?></div><?php endif; ?><?php if($erro): ?><div class="notice error"><?= h($erro) ?></div><?php endif; ?>
<?php if($aba==='dashboard'): ?>
<section class="welcome"><div><span class="eyebrow light">RESUMO DA OPERAÇÃO</span><h2>Olá, <?= h($nomeAdmin) ?>!</h2><p>Acompanhe os principais indicadores da plataforma em um só lugar.</p></div><div class="welcome-mark">⌂</div></section>
<section class="stats-grid">
<div class="stat-card"><span class="stat-icon green">♙</span><span class="stat-label">Clientes cadastrados</span><strong><?= number_format($clientesTotal,0,',','.') ?></strong><small>Contas na plataforma</small></div>
<div class="stat-card"><span class="stat-icon blue">✦</span><span class="stat-label">Profissionais</span><strong><?= number_format($profissionaisTotal,0,',','.') ?></strong><small>Prestadores cadastrados</small></div>
<div class="stat-card"><span class="stat-icon orange">▤</span><span class="stat-label">Solicitações</span><strong><?= number_format($pedidosTotal,0,',','.') ?></strong><small><?= $pendentes ?> aguardando atendimento</small></div>
<div class="stat-card"><span class="stat-icon purple">⚙</span><span class="stat-label">Administradores</span><strong><?= number_format($adminsTotal,0,',','.') ?></strong><small>Acessos de gestão</small></div>
</section>
<section class="charts-grid"><article class="panel chart-panel"><div class="panel-head"><div><h3>Solicitações por período</h3><p>Distribuição por mês, conforme a data do serviço</p></div><span class="panel-tag">Últimos 6 meses</span></div><div class="chart-wrap"><canvas id="monthlyChart"></canvas></div></article><article class="panel chart-panel"><div class="panel-head"><div><h3>Status das solicitações</h3><p>Visão geral dos atendimentos</p></div></div><div class="chart-wrap doughnut"><canvas id="statusChart"></canvas></div></article></section>
<?php elseif($aba==='clientes'): ?>
<section class="panel table-panel"><div class="panel-head"><div><h3>Base de clientes</h3><p>Consulte os cadastros e gerencie as contas.</p></div><span class="panel-tag"><?= $clientesTotal ?> clientes</span></div><div class="table-scroll"><table><thead><tr><th>Cliente</th><th>E-mail</th><th>Telefone</th><th>Pedidos</th><th>Ação</th></tr></thead><tbody>
<?php if($clientes && $clientes->num_rows): while($c=$clientes->fetch_assoc()): ?><tr><td><div class="person"><span class="table-avatar"><?= h(mb_strtoupper(mb_substr($c["nome"],0,1))) ?></span><strong><?= h($c["nome"]) ?></strong></div></td><td><?= h($c["email"]) ?></td><td><?= h($c["telefone"]) ?></td><td><span class="count-pill"><?= (int)$c["pedidos"] ?></span></td><td><form method="post" onsubmit="return confirm('Excluir este cliente e todos os pedidos vinculados? Esta ação não pode ser desfeita.');"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="acao" value="excluir_cliente"><input type="hidden" name="cliente_id" value="<?= (int)$c["id"] ?>"><button class="btn-danger" type="submit">Excluir</button></form></td></tr><?php endwhile; else: ?><tr><td colspan="5" class="empty">Nenhum cliente cadastrado.</td></tr><?php endif; ?>
</tbody></table></div><p class="table-foot">A exclusão também remove as solicitações vinculadas ao cliente.</p></section>
<?php elseif($aba==='profissionais'): ?>
<section class="panel table-panel"><div class="panel-head"><div><h3>Profissionais cadastrados</h3><p>Consulte os prestadores e os planos escolhidos no cadastro.</p></div><span class="panel-tag"><?= $profissionaisTotal ?> profissionais</span></div><div class="table-scroll"><table><thead><tr><th>Profissional</th><th>E-mail</th><th>Telefone</th><th>Serviços</th><th>Plano</th></tr></thead><tbody>
<?php if($profissionais && $profissionais->num_rows): while($p=$profissionais->fetch_assoc()): ?><tr><td><div class="person"><span class="table-avatar"><?= h(mb_strtoupper(mb_substr((string)($p['nome'] ?? 'P'),0,1))) ?></span><strong><?= h($p['nome'] ?? '') ?></strong></div></td><td><?= h($p['email'] ?? '') ?></td><td><?= h($p['telefone'] ?? '') ?></td><td><?= h($p['servico'] ?? '') ?></td><td><?= h(($p['plano_periodo'] ?? 'mensal') === 'anual' ? 'Anual — R$ 1.500,00' : 'Mensal — R$ 150,00') ?></td></tr><?php endwhile; else: ?><tr><td colspan="5" class="empty">Nenhum profissional cadastrado.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php elseif($aba==='administradores'): ?>
<div class="admin-columns"><section class="panel form-panel"><div class="panel-head"><div><h3>Novo administrador</h3><p>Crie um acesso para a equipe de gestão.</p></div></div><form method="post" class="admin-form"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="acao" value="criar_admin"><label>Nome completo<input name="nome" required placeholder="Nome do administrador"></label><label>E-mail<input type="email" name="email" required placeholder="email@exemplo.com"></label><label>Senha<input type="password" name="senha" minlength="8" required placeholder="Mínimo de 8 caracteres"></label><button class="btn-primary" type="submit">Adicionar administrador</button></form></section>
<section class="panel table-panel"><div class="panel-head"><div><h3>Acessos administrativos</h3><p><?= $adminsTotal ?> conta(s) com acesso.</p></div></div><div class="table-scroll"><table><thead><tr><th>Administrador</th><th>E-mail</th><th>Ação</th></tr></thead><tbody><?php if($admins): while($a=$admins->fetch_assoc()): ?><tr><td><div class="person"><span class="table-avatar"><?= h(mb_strtoupper(mb_substr($a["nome"],0,1))) ?></span><strong><?= h($a["nome"]) ?><?= (int)$a["id"]===$adminId?' (você)':'' ?></strong></div></td><td><?= h($a["email"]) ?></td><td><?php if((int)$a["id"]!==$adminId): ?><form method="post" onsubmit="return confirm('Remover este administrador?');"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="acao" value="excluir_admin"><input type="hidden" name="admin_id" value="<?= (int)$a["id"] ?>"><button class="btn-danger" type="submit">Remover</button></form><?php else: ?><span class="you-label">Acesso atual</span><?php endif; ?></td></tr><?php endwhile; endif; ?></tbody></table></div></section></div>
<?php else: ?><div class="panel"><h3>Página não encontrada</h3><a href="admin.php">Voltar ao dashboard</a></div><?php endif; ?>
<footer class="admin-footer">© <?= date('Y') ?> CasaResolve · Painel administrativo</footer></main></div>
<?php if($aba==='dashboard'): ?><script>
const monthlyLabels=<?= json_encode($mesLabels,JSON_UNESCAPED_UNICODE) ?>, monthlyValues=<?= json_encode($mesValues) ?>;
const statusLabels=<?= json_encode($statusLabels,JSON_UNESCAPED_UNICODE) ?>, statusValues=<?= json_encode($statusValues) ?>;
Chart.defaults.font.family="Inter,system-ui,sans-serif"; Chart.defaults.color="#77818b";
new Chart(document.getElementById('monthlyChart'),{type:'bar',data:{labels:monthlyLabels,datasets:[{label:'Solicitações',data:monthlyValues,backgroundColor:'#7c9273',borderRadius:7,maxBarThickness:38}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{x:{grid:{display:false}},y:{beginAtZero:true,ticks:{precision:0},grid:{color:'#edf0ed'}}}}});
new Chart(document.getElementById('statusChart'),{type:'doughnut',data:{labels:statusLabels,datasets:[{data:statusValues,backgroundColor:['#7c9273','#16324f','#d6a15d','#b9c8d4','#a8a2c4'],borderWidth:0,hoverOffset:5}]},options:{responsive:true,maintainAspectRatio:false,cutout:'70%',plugins:{legend:{position:'bottom',labels:{usePointStyle:true,padding:18}}}}});
</script><?php endif; ?></body></html>