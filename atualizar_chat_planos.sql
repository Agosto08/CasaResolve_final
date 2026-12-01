-- Executar no banco casaResolve pelo phpMyAdmin.
ALTER TABLE profissionais ADD COLUMN IF NOT EXISTS plano_periodo ENUM('mensal','anual') NOT NULL DEFAULT 'mensal';
ALTER TABLE profissionais ADD COLUMN IF NOT EXISTS plano_status VARCHAR(40) NOT NULL DEFAULT 'aguardando_configuracao';
CREATE TABLE IF NOT EXISTS mensagens_chat (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, contratacao_id INT NOT NULL, remetente_tipo ENUM('cliente','profissional') NOT NULL, remetente_id INT NOT NULL, mensagem TEXT NOT NULL, criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_chat_contratacao (contratacao_id, criado_em)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
