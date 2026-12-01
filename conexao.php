<?php
/**
 * Conexão e preparação segura do banco CasaResolve.
 * - Cria o banco se ainda não existir (quando o usuário MySQL tiver permissão).
 * - Cria as tabelas principais na primeira execução.
 * - Acrescenta colunas ausentes sem apagar os dados existentes.
 * - Exibe instruções úteis em caso de falha, sem revelar a senha do banco.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$configPath = __DIR__ . '/db_config.php';
$dbConfig = is_file($configPath) ? require $configPath : [];

$host = (string)($dbConfig['host'] ?? '127.0.0.1');
$port = (int)($dbConfig['port'] ?? 3306);
$database = (string)($dbConfig['database'] ?? 'casaResolve');
$username = (string)($dbConfig['username'] ?? 'root');
$password = (string)($dbConfig['password'] ?? '');
$charset = (string)($dbConfig['charset'] ?? 'utf8mb4');

if (!preg_match('/^[a-zA-Z0-9_]+$/', $database)) {
    http_response_code(500);
    exit('Configuração inválida: o nome do banco deve conter apenas letras, números e _.');
}

try {
    // Primeiro conecta ao servidor, sem selecionar um banco específico.
    $servidor = new mysqli($host, $username, $password, '', $port);
    $servidor->set_charset($charset);

    // Cria o banco caso ainda não exista. Se não houver permissão para criar,
    // a conexão abaixo ainda poderá funcionar se o banco já existir.
    try {
        $servidor->query("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET {$charset} COLLATE utf8mb4_unicode_ci");
    } catch (mysqli_sql_exception $e) {
        error_log('[CasaResolve DB] Não foi possível criar/verificar o banco: ' . $e->getMessage());
    }

    $conexao = new mysqli($host, $username, $password, $database, $port);
    $conexao->set_charset($charset);

    cr_preparar_banco_casaresolve($conexao);

} catch (Throwable $e) {
    error_log('[CasaResolve DB] ' . $e->getMessage());
    http_response_code(500);
    $detalhe = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Conexão com o banco | CasaResolve</title><link rel="stylesheet" href="style.css?v=20261117-signature"></head><body class="db-error"><main class="box"><h1>Não foi possível conectar ao banco de dados</h1><p class="muted">O CasaResolve não conseguiu acessar o MySQL. Confira se o MySQL está iniciado no XAMPP e se os dados em <strong>db_config.php</strong> estão corretos.</p><div class="detail">' . $detalhe . '</div><h3>Confira estes passos:</h3><ol class="steps"><li>Abra o XAMPP e inicie o <strong>MySQL</strong>.</li><li>Confirme se o host é <strong>127.0.0.1</strong> e a porta é <strong>3306</strong>.</li><li>No XAMPP padrão, o usuário costuma ser <strong>root</strong> e a senha fica vazia.</li><li>Confirme o nome do banco em <strong>db_config.php</strong> (padrão: casaResolve).</li><li>Atualize a página. O sistema cria as tabelas principais automaticamente se o usuário tiver permissão.</li></ol></main></body></html>';
    exit;
}

/** Cria uma tabela base se ela ainda não existir. */
function cr_criar_tabela(mysqli $db, string $sql): void
{
    $db->query($sql);
}

/** Acrescenta uma coluna apenas quando ela não existe. */
function cr_garantir_coluna(mysqli $db, string $tabela, string $coluna, string $definicao): void
{
    $tabelaSql = str_replace('`', '', $tabela);
    $colunaSql = str_replace('`', '', $coluna);
    $stmt = $db->prepare('SELECT COUNT(*) AS total FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $stmt->bind_param('ss', $tabelaSql, $colunaSql);
    $stmt->execute();
    $existe = (int)$stmt->get_result()->fetch_assoc()['total'] > 0;
    $stmt->close();
    if (!$existe) {
        $db->query("ALTER TABLE `{$tabelaSql}` ADD COLUMN `{$colunaSql}` {$definicao}");
    }
}

function cr_preparar_banco_casaresolve(mysqli $db): void
{
    // Tabelas principais: estrutura padrão para uma instalação nova.
    cr_criar_tabela($db, "CREATE TABLE IF NOT EXISTS clientes (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        nome VARCHAR(150) NOT NULL,
        email VARCHAR(190) NOT NULL,
        telefone VARCHAR(30) NOT NULL,
        senha VARCHAR(255) NOT NULL,
        email_verificado TINYINT(1) NOT NULL DEFAULT 1,
        foto_perfil VARCHAR(255) NULL,
        token_redefinicao VARCHAR(64) NULL,
        token_expira DATETIME NULL,
        criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_clientes_email (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    cr_criar_tabela($db, "CREATE TABLE IF NOT EXISTS profissionais (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        nome VARCHAR(150) NOT NULL,
        email VARCHAR(190) NOT NULL,
        telefone VARCHAR(30) NOT NULL,
        servico VARCHAR(255) NOT NULL,
        senha VARCHAR(255) NOT NULL,
        preco DECIMAL(10,2) NOT NULL DEFAULT 100.00,
        plano_periodo ENUM('mensal','anual') NOT NULL DEFAULT 'mensal',
        plano_status VARCHAR(40) NOT NULL DEFAULT 'aguardando_configuracao',
        email_verificado TINYINT(1) NOT NULL DEFAULT 1,
        foto_perfil VARCHAR(255) NULL,
        token_redefinicao VARCHAR(64) NULL,
        token_expira DATETIME NULL,
        criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_profissionais_email (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    cr_criar_tabela($db, "CREATE TABLE IF NOT EXISTS contratacoes (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        cliente_id INT NOT NULL,
        profissional_id INT NOT NULL,
        servico VARCHAR(255) NOT NULL,
        descricao TEXT NOT NULL,
        data_servico DATE NULL,
        horario TIME NULL,
        endereco VARCHAR(255) NULL,
        telefone_cliente VARCHAR(30) NULL,
        preco DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        status VARCHAR(40) NOT NULL DEFAULT 'pendente',
        criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_contratacoes_cliente (cliente_id),
        KEY idx_contratacoes_profissional (profissional_id),
        KEY idx_contratacoes_status (status),
        KEY idx_contratacoes_data (data_servico)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Compatibilidade com a tela antiga de solicitação simples.
    cr_criar_tabela($db, "CREATE TABLE IF NOT EXISTS solicitacoes (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        cliente VARCHAR(150) NULL,
        cliente_id INT NULL,
        profissional_id INT NULL,
        servico VARCHAR(255) NOT NULL,
        descricao TEXT NOT NULL,
        data_servico DATE NULL,
        horario TIME NULL,
        endereco VARCHAR(255) NULL,
        telefone_cliente VARCHAR(30) NULL,
        preco DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        status VARCHAR(40) NOT NULL DEFAULT 'pendente',
        criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_solicitacoes_cliente (cliente_id),
        KEY idx_solicitacoes_profissional (profissional_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    cr_criar_tabela($db, "CREATE TABLE IF NOT EXISTS administradores (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        nome VARCHAR(150) NOT NULL,
        email VARCHAR(190) NOT NULL,
        senha VARCHAR(255) NOT NULL,
        criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_administradores_email (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    cr_criar_tabela($db, "CREATE TABLE IF NOT EXISTS verificacoes_email (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        tipo ENUM('cliente','profissional') NOT NULL,
        usuario_id INT NOT NULL,
        token_hash CHAR(64) NOT NULL,
        expira_em DATETIME NOT NULL,
        usado_em DATETIME NULL,
        criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_verificacoes_token (token_hash),
        KEY idx_verificacoes_usuario (tipo, usuario_id),
        KEY idx_verificacoes_expira (expira_em)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    cr_criar_tabela($db, "CREATE TABLE IF NOT EXISTS mensagens_chat (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        contratacao_id INT NOT NULL,
        remetente_tipo ENUM('cliente','profissional') NOT NULL,
        remetente_id INT NOT NULL,
        mensagem TEXT NOT NULL,
        criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_chat_contratacao_data (contratacao_id, criado_em),
        KEY idx_chat_remetente (remetente_tipo, remetente_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Planos, assinaturas e pagamentos demonstrativos (sem cobrança real).
    cr_criar_tabela($db, "CREATE TABLE IF NOT EXISTS planos (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        codigo VARCHAR(30) NOT NULL UNIQUE,
        nome VARCHAR(80) NOT NULL,
        periodicidade ENUM('mensal','anual') NOT NULL,
        valor DECIMAL(10,2) NOT NULL,
        ativo TINYINT(1) NOT NULL DEFAULT 1,
        criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    cr_criar_tabela($db, "CREATE TABLE IF NOT EXISTS assinaturas (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        profissional_id INT NOT NULL,
        plano_id INT UNSIGNED NOT NULL,
        periodicidade ENUM('mensal','anual') NOT NULL,
        valor DECIMAL(10,2) NOT NULL,
        status ENUM('aguardando_pagamento','ativa','vencida','cancelada') NOT NULL DEFAULT 'aguardando_pagamento',
        inicio_em DATETIME NULL,
        vence_em DATETIME NULL,
        criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        atualizado_em TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_assinaturas_profissional (profissional_id),
        KEY idx_assinaturas_status_vencimento (status, vence_em)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    cr_criar_tabela($db, "CREATE TABLE IF NOT EXISTS pagamentos_assinatura (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        assinatura_id BIGINT UNSIGNED NOT NULL,
        profissional_id INT NOT NULL,
        metodo ENUM('pix','cartao','boleto') NOT NULL,
        valor DECIMAL(10,2) NOT NULL,
        status ENUM('pendente','aprovado','recusado') NOT NULL DEFAULT 'pendente',
        codigo_demonstrativo VARCHAR(100) NULL,
        observacao VARCHAR(255) NULL,
        pago_em DATETIME NULL,
        criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_pagamentos_assinatura (assinatura_id),
        KEY idx_pagamentos_profissional (profissional_id, criado_em)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $db->query("INSERT IGNORE INTO planos (codigo,nome,periodicidade,valor) VALUES ('mensal','Plano Mensal','mensal',150.00),('anual','Plano Anual','anual',1500.00)");

    // Compatibilidade com bancos antigos: adiciona campos utilizados pelas páginas.
    $colunas = [
        'clientes' => [
            'nome' => 'VARCHAR(150) NULL', 'email' => 'VARCHAR(190) NULL', 'telefone' => 'VARCHAR(30) NULL',
            'senha' => 'VARCHAR(255) NULL', 'email_verificado' => 'TINYINT(1) NOT NULL DEFAULT 1',
            'foto_perfil' => 'VARCHAR(255) NULL', 'token_redefinicao' => 'VARCHAR(64) NULL', 'token_expira' => 'DATETIME NULL'
        ],
        'profissionais' => [
            'nome' => 'VARCHAR(150) NULL', 'email' => 'VARCHAR(190) NULL', 'telefone' => 'VARCHAR(30) NULL',
            'servico' => 'VARCHAR(255) NULL', 'senha' => 'VARCHAR(255) NULL', 'preco' => 'DECIMAL(10,2) NOT NULL DEFAULT 100.00',
            'plano_periodo' => "ENUM('mensal','anual') NOT NULL DEFAULT 'mensal'", 'plano_status' => "VARCHAR(40) NOT NULL DEFAULT 'aguardando_configuracao'",
            'email_verificado' => 'TINYINT(1) NOT NULL DEFAULT 1', 'foto_perfil' => 'VARCHAR(255) NULL',
            'token_redefinicao' => 'VARCHAR(64) NULL', 'token_expira' => 'DATETIME NULL'
        ],
        'contratacoes' => [
            'cliente_id' => 'INT NULL', 'profissional_id' => 'INT NULL', 'servico' => 'VARCHAR(255) NULL',
            'descricao' => 'TEXT NULL', 'data_servico' => 'DATE NULL', 'horario' => 'TIME NULL', 'endereco' => 'VARCHAR(255) NULL',
            'telefone_cliente' => 'VARCHAR(30) NULL', 'preco' => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00', 'status' => "VARCHAR(40) NOT NULL DEFAULT 'pendente'"
        ],
        'solicitacoes' => [
            'cliente' => 'VARCHAR(150) NULL', 'cliente_id' => 'INT NULL', 'profissional_id' => 'INT NULL',
            'servico' => 'VARCHAR(255) NULL', 'descricao' => 'TEXT NULL', 'data_servico' => 'DATE NULL', 'horario' => 'TIME NULL',
            'endereco' => 'VARCHAR(255) NULL', 'telefone_cliente' => 'VARCHAR(30) NULL', 'preco' => 'DECIMAL(10,2) NOT NULL DEFAULT 0.00',
            'status' => "VARCHAR(40) NOT NULL DEFAULT 'pendente'"
        ]
    ];

    foreach ($colunas as $tabela => $campos) {
        foreach ($campos as $campo => $definicao) {
            cr_garantir_coluna($db, $tabela, $campo, $definicao);
        }
    }
}
