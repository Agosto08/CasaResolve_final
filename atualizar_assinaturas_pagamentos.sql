-- CasaResolve: planos, assinaturas e pagamentos demonstrativos.
-- Execute no banco casaResolve pelo phpMyAdmin. Não apaga dados existentes.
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
