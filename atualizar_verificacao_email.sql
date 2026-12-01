-- CasaResolve: estrutura de confirmação de e-mail.
-- A conexao.php também aplica estas alterações automaticamente ao abrir o site.
ALTER TABLE clientes ADD COLUMN email_verificado TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE profissionais ADD COLUMN email_verificado TINYINT(1) NOT NULL DEFAULT 1;
CREATE TABLE IF NOT EXISTS verificacoes_email (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipo ENUM('cliente','profissional') NOT NULL,
  usuario_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expira_em DATETIME NOT NULL,
  usado_em DATETIME NULL,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_token_hash (token_hash),
  KEY idx_usuario (tipo, usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
