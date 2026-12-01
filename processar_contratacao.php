<?php
require_once __DIR__ . '/conexao.php';
if(empty($_SESSION['cliente_id'])){ $pid=(int)($_POST['profissional_id']??0);header('Location: login.php?redirect='.rawurlencode('contratar.php?id='.$pid));exit; }
$clienteId=(int)$_SESSION['cliente_id'];$profissionalId=(int)($_POST['profissional_id']??0);$descricao=trim($_POST['descricao']??'');$data=$_POST['data_servico']??'';$horario=$_POST['horario']??'';$endereco=trim($_POST['endereco']??'');$telefone=trim($_POST['telefone_cliente']??'');$horas=(int)($_POST['horas_estimadas']??1);
if($profissionalId<1||mb_strlen($descricao)<10||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$data)||$data<date('Y-m-d')||!preg_match('/^\d{2}:\d{2}$/',$horario)||$endereco===''||$telefone===''||$horas<1||$horas>8){header('Location: contratar.php?id='.$profissionalId.'&erro=dados');exit;}
$pc=$conexao->query('SHOW COLUMNS FROM profissionais');$pcols=[];if($pc)while($c=$pc->fetch_assoc())$pcols[]=$c['Field'];$precoExpr=in_array('preco',$pcols,true)?'preco':'100.00 AS preco';
$stmt=$conexao->prepare("SELECT id,nome,email,servico,{$precoExpr} FROM profissionais WHERE id=? LIMIT 1");if(!$stmt){http_response_code(500);die('Não foi possível consultar o profissional.');}$stmt->bind_param('i',$profissionalId);$stmt->execute();$prof=$stmt->get_result()->fetch_assoc();$stmt->close();if(!$prof){header('Location: profissionais.php?erro=profissional');exit;}
$valorHora=(float)$prof['preco'];$estimativa=round($valorHora*$horas,2);$descricaoCompleta=$descricao."\n\nDuração estimada: {$horas} hora(s). Estimativa: R$ ".number_format($estimativa,2,',','.').". Valor final depende da avaliação e aprovação do cliente.";
// Insere apenas campos existentes na tabela atual: nenhuma migração ou alteração no banco.
$tab=$conexao->query("SHOW TABLES LIKE 'contratacoes'");$tabela=$tab&&$tab->num_rows?'contratacoes':'solicitacoes';$meta=$conexao->query("SHOW COLUMNS FROM `{$tabela}`");$cols=[];if($meta)while($c=$meta->fetch_assoc())$cols[$c['Field']]=$c;
$valores=['cliente_id'=>$clienteId,'profissional_id'=>$profissionalId,'servico'=>$prof['servico'],'descricao'=>$descricaoCompleta,'data_servico'=>$data,'horario'=>$horario,'endereco'=>$endereco,'telefone_cliente'=>$telefone,'preco'=>$estimativa,'status'=>'pendente','cliente'=>$_SESSION['cliente_nome']??'Cliente'];
$campos=[];$place=[];$tipos='';$params=[];foreach($valores as $campo=>$valor){if(isset($cols[$campo])){$campos[]="`{$campo}`";$place[]='?';$params[]=$valor;$tipos.=is_int($valor)?'i':(is_float($valor)?'d':'s');}}
if(!$campos){http_response_code(500);die('A tabela de solicitações não possui campos compatíveis. Nenhuma alteração foi feita no banco. Envie a estrutura da tabela para adequarmos o cadastro.');}
$sql="INSERT INTO `{$tabela}` (".implode(',',$campos).") VALUES (".implode(',',$place).")";$ins=$conexao->prepare($sql);if(!$ins){http_response_code(500);die('Não foi possível preparar a solicitação: '.htmlspecialchars($conexao->error));}$refs=[];$refs[]=$tipos;foreach($params as $k=>$v)$refs[]=&$params[$k];call_user_func_array([$ins,'bind_param'],$refs);
if($ins->execute()){
    $ins->close();
    // A contratação permanece salva mesmo se qualquer notificação de e-mail falhar.
    try {
        require_once __DIR__ . '/resend_mailer.php';
        $emailCfg = cr_email_config();
        $nomeCliente = (string)($_SESSION['cliente_nome'] ?? 'Cliente');

        // Aviso ao profissional.
        try {
            $resumoProf = "Olá, {$prof['nome']}!\n\nVocê recebeu uma nova solicitação no CasaResolve.\nServiço: {$prof['servico']}\nCliente: {$nomeCliente}\nData: {$data} às {$horario}\nDescrição: {$descricaoCompleta}\n\nEntre na sua área profissional para acompanhar o pedido.";
            cr_send_email((string)$prof['email'], 'Nova solicitação de serviço - CasaResolve', $resumoProf);
        } catch (Throwable $e) {
            error_log('[CasaResolve Gmail SMTP] Falha ao avisar profissional: ' . $e->getMessage());
        }

        // Confirmação ao cliente.
        try {
            $clienteStmt = $conexao->prepare('SELECT email FROM clientes WHERE id = ? LIMIT 1');
            $clienteStmt->bind_param('i', $clienteId);
            $clienteStmt->execute();
            $clienteEmail = (string)($clienteStmt->get_result()->fetch_assoc()['email'] ?? '');
            $clienteStmt->close();
            if (filter_var($clienteEmail, FILTER_VALIDATE_EMAIL)) {
                cr_send_email($clienteEmail, 'Solicitação registrada - CasaResolve',
                    "Olá, {$nomeCliente}!\n\nSua solicitação foi registrada no CasaResolve.\nProfissional: {$prof['nome']}\nServiço: {$prof['servico']}\nData: {$data} às {$horario}\nValor estimado: R$ " . number_format($estimativa, 2, ',', '.') . ".\n\nAcompanhe o pedido pelo painel do cliente.");
            }
        } catch (Throwable $e) {
            error_log('[CasaResolve Gmail SMTP] Falha ao confirmar para o cliente: ' . $e->getMessage());
        }

        // Aviso ao administrador do site.
        $adminEmail = (string)($emailCfg['admin_email'] ?? '');
        if (filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            try {
                cr_send_email($adminEmail, 'Nova contratação registrada - CasaResolve',
                    "Uma nova contratação foi registrada.\nProfissional: {$prof['nome']}\nCliente: {$nomeCliente}\nServiço: {$prof['servico']}\nData: {$data} às {$horario}\nValor estimado: R$ " . number_format($estimativa, 2, ',', '.') . ".");
            } catch (Throwable $e) {
                error_log('[CasaResolve Gmail SMTP] Falha ao avisar administrador: ' . $e->getMessage());
            }
        }
    } catch (Throwable $emailError) {
        error_log('[CasaResolve Gmail SMTP] Notificações indisponíveis; contratação foi salva: ' . $emailError->getMessage());
    }
    header('Location: painel_cliente.php?pedido=enviado');exit;
}$erro=$ins->error;$ins->close();http_response_code(500);die('Não foi possível registrar a solicitação: '.htmlspecialchars($erro));
