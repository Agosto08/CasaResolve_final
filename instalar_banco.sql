-- CasaResolve - banco inicial para instalação limpa.
-- No phpMyAdmin, selecione/importe este arquivo. Não execute sobre um banco
-- que contenha dados sem antes exportar um backup.
CREATE DATABASE IF NOT EXISTS casaResolve CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE casaResolve;

CREATE TABLE IF NOT EXISTS clientes (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profissionais (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contratacoes (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS solicitacoes (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS administradores (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  senha VARCHAR(255) NOT NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_administradores_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS verificacoes_email (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mensagens_chat (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  contratacao_id INT NOT NULL,
  remetente_tipo ENUM('cliente','profissional') NOT NULL,
  remetente_id INT NOT NULL,
  mensagem TEXT NOT NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_chat_contratacao_data (contratacao_id, criado_em),
  KEY idx_chat_remetente (remetente_tipo, remetente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Planos e assinaturas dos profissionais + histórico de pagamentos simulados.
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
