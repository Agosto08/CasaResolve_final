-- CasaResolve: migracao segura e repetivel para MySQL/MariaDB.
-- Selecione primeiro o banco casaResolve no phpMyAdmin.
-- Cada coluna so sera criada quando ainda nao existir.

SET @db_name = DATABASE();

-- profissionais.preco
SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'profissionais' AND COLUMN_NAME = 'preco') = 0,
  'ALTER TABLE profissionais ADD COLUMN preco DECIMAL(10,2) NOT NULL DEFAULT 100.00',
  'SELECT ''OK: profissionais.preco ja existe; nenhuma alteracao necessaria'' AS mensagem'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- contratacoes.preco
SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'contratacoes' AND COLUMN_NAME = 'preco') = 0,
  'ALTER TABLE contratacoes ADD COLUMN preco DECIMAL(10,2) NOT NULL DEFAULT 0.00',
  'SELECT ''OK: contratacoes.preco ja existe; nenhuma alteracao necessaria'' AS mensagem'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- profissionais.token_redefinicao
SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'profissionais' AND COLUMN_NAME = 'token_redefinicao') = 0,
  'ALTER TABLE profissionais ADD COLUMN token_redefinicao VARCHAR(64) NULL',
  'SELECT ''OK: profissionais.token_redefinicao ja existe'' AS mensagem'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- profissionais.token_expira
SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'profissionais' AND COLUMN_NAME = 'token_expira') = 0,
  'ALTER TABLE profissionais ADD COLUMN token_expira DATETIME NULL',
  'SELECT ''OK: profissionais.token_expira ja existe'' AS mensagem'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- clientes.token_redefinicao
SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'clientes' AND COLUMN_NAME = 'token_redefinicao') = 0,
  'ALTER TABLE clientes ADD COLUMN token_redefinicao VARCHAR(64) NULL',
  'SELECT ''OK: clientes.token_redefinicao ja existe'' AS mensagem'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- clientes.token_expira
SET @sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db_name AND TABLE_NAME = 'clientes' AND COLUMN_NAME = 'token_expira') = 0,
  'ALTER TABLE clientes ADD COLUMN token_expira DATETIME NULL',
  'SELECT ''OK: clientes.token_expira ja existe'' AS mensagem'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- Foto de perfil para clientes e profissionais.
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'clientes' AND COLUMN_NAME = 'foto_perfil') = 0, 'ALTER TABLE clientes ADD COLUMN foto_perfil VARCHAR(255) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'profissionais' AND COLUMN_NAME = 'foto_perfil') = 0, 'ALTER TABLE profissionais ADD COLUMN foto_perfil VARCHAR(255) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
