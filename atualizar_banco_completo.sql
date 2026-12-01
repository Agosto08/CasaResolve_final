-- ============================================================
-- CASARESOLVE | ATUALIZAÇÃO E ORGANIZAÇÃO DO BANCO
-- Banco esperado: casaResolve | MySQL 8+ / MariaDB 10.5+
-- Faça backup pelo phpMyAdmin antes de executar.
-- Esta migração NÃO apaga clientes, profissionais ou contratações.
-- ============================================================

SET NAMES utf8mb4;
SET @db := DATABASE();

-- 1) Acessos administrativos
CREATE TABLE IF NOT EXISTS administradores (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    senha VARCHAR(255) NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_administradores_email (email),
    KEY idx_administradores_criado (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Tokens de verificação. O token puro só vai por e-mail;
-- no banco fica armazenado apenas o SHA-256.
CREATE TABLE IF NOT EXISTS verificacoes_email (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tipo ENUM('cliente','profissional') NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expira_em DATETIME NOT NULL,
    usado_em DATETIME NULL DEFAULT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_verificacoes_token (token_hash),
    KEY idx_verificacoes_usuario (tipo, usuario_id),
    KEY idx_verificacoes_expira (expira_em),
    KEY idx_verificacoes_usado (usado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Conversas do sistema, se ainda não existir.
CREATE TABLE IF NOT EXISTS mensagens_chat (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    contratacao_id INT UNSIGNED NOT NULL,
    remetente_tipo ENUM('cliente','profissional') NOT NULL,
    remetente_id INT UNSIGNED NOT NULL,
    mensagem TEXT NOT NULL,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_chat_contratacao_data (contratacao_id, criado_em),
    KEY idx_chat_remetente (remetente_tipo, remetente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) Adiciona colunas ausentes sem duplicar as que já existem.
-- Clientes
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='clientes' AND COLUMN_NAME='email_verificado')=0,
    'ALTER TABLE clientes ADD COLUMN email_verificado TINYINT(1) NOT NULL DEFAULT 1', 'SELECT ''clientes.email_verificado já existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='clientes' AND COLUMN_NAME='foto_perfil')=0,
    'ALTER TABLE clientes ADD COLUMN foto_perfil VARCHAR(255) NULL', 'SELECT ''clientes.foto_perfil já existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='clientes' AND COLUMN_NAME='token_redefinicao')=0,
    'ALTER TABLE clientes ADD COLUMN token_redefinicao VARCHAR(64) NULL', 'SELECT ''clientes.token_redefinicao já existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='clientes' AND COLUMN_NAME='token_expira')=0,
    'ALTER TABLE clientes ADD COLUMN token_expira DATETIME NULL', 'SELECT ''clientes.token_expira já existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Profissionais
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='profissionais' AND COLUMN_NAME='email_verificado')=0,
    'ALTER TABLE profissionais ADD COLUMN email_verificado TINYINT(1) NOT NULL DEFAULT 1', 'SELECT ''profissionais.email_verificado já existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='profissionais' AND COLUMN_NAME='foto_perfil')=0,
    'ALTER TABLE profissionais ADD COLUMN foto_perfil VARCHAR(255) NULL', 'SELECT ''profissionais.foto_perfil já existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='profissionais' AND COLUMN_NAME='preco')=0,
    'ALTER TABLE profissionais ADD COLUMN preco DECIMAL(10,2) NOT NULL DEFAULT 100.00', 'SELECT ''profissionais.preco já existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='profissionais' AND COLUMN_NAME='plano_periodo')=0,
    'ALTER TABLE profissionais ADD COLUMN plano_periodo ENUM(''mensal'',''anual'') NOT NULL DEFAULT ''mensal''', 'SELECT ''profissionais.plano_periodo já existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='profissionais' AND COLUMN_NAME='plano_status')=0,
    'ALTER TABLE profissionais ADD COLUMN plano_status VARCHAR(40) NOT NULL DEFAULT ''aguardando_configuracao''', 'SELECT ''profissionais.plano_status já existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='profissionais' AND COLUMN_NAME='token_redefinicao')=0,
    'ALTER TABLE profissionais ADD COLUMN token_redefinicao VARCHAR(64) NULL', 'SELECT ''profissionais.token_redefinicao já existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='profissionais' AND COLUMN_NAME='token_expira')=0,
    'ALTER TABLE profissionais ADD COLUMN token_expira DATETIME NULL', 'SELECT ''profissionais.token_expira já existe''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 5) Campos usados pelo dashboard e pelas consultas de contratação.
-- Só cria índices se as tabelas/colunas já estiverem disponíveis.
SET @sql := IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='contratacoes' AND INDEX_NAME='idx_contratacoes_status')=0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='contratacoes' AND COLUMN_NAME='status')>0,
    'ALTER TABLE contratacoes ADD INDEX idx_contratacoes_status (status)', 'SELECT ''índice de status já existe ou coluna indisponível''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='contratacoes' AND INDEX_NAME='idx_contratacoes_data')=0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='contratacoes' AND COLUMN_NAME='data_servico')>0,
    'ALTER TABLE contratacoes ADD INDEX idx_contratacoes_data (data_servico)', 'SELECT ''índice de data já existe ou coluna indisponível''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='contratacoes' AND INDEX_NAME='idx_contratacoes_cliente')=0
    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='contratacoes' AND COLUMN_NAME='cliente_id')>0,
    'ALTER TABLE contratacoes ADD INDEX idx_contratacoes_cliente (cliente_id)', 'SELECT ''índice de cliente já existe ou coluna indisponível''');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- 6) Limpeza opcional de tokens vencidos: execute manualmente quando desejar.
-- DELETE FROM verificacoes_email WHERE expira_em < NOW() AND usado_em IS NOT NULL;

SELECT 'Atualização do banco CasaResolve concluída. Nenhum cadastro existente foi apagado.' AS resultado;

-- 7) Planos, assinaturas e histórico de pagamentos demonstrativos.
CREATE TABLE IF NOT EXISTS planos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(30) NOT NULL UNIQUE,
    nome VARCHAR(80) NOT NULL,
    periodicidade ENUM('mensal','anual') NOT NULL,
    valor DECIMAL(10,2) NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO planos (codigo,nome,periodicidade,valor) VALUES
('mensal','Plano Mensal','mensal',150.00),('anual','Plano Anual','anual',1500.00);

CREATE TABLE IF NOT EXISTS assinaturas (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pagamentos_assinatura (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
