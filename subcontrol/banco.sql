-- =====================================================
-- SubControl - Script de criação do banco de dados
-- Como importar pelo terminal:  mysql -u root -p < banco.sql
--
-- USUÁRIO DE TESTE (para a apresentação):
--   E-mail: teste@subcontrol.com
--   Senha:  123456
--
-- ATENÇÃO: rodar este script de novo APAGA as tabelas
-- e recria tudo do zero (útil para "resetar" a demonstração).
-- =====================================================

-- Garante que os acentos (Música, Educação) sejam gravados corretamente
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS subcontrol
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE subcontrol;

-- Apaga na ordem inversa por causa das chaves estrangeiras
DROP TABLE IF EXISTS assinaturas;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;

-- -----------------------------------------------------
-- Usuários do sistema
-- -----------------------------------------------------
CREATE TABLE usuarios (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nome            VARCHAR(100) NOT NULL,
    email           VARCHAR(150) NOT NULL UNIQUE,      -- RN01: e-mail único
    senha           VARCHAR(255) NOT NULL,             -- guarda o hash, nunca a senha pura
    receber_alertas TINYINT(1) NOT NULL DEFAULT 1,     -- preferência do perfil (1 = sim)
    criado_em       DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- -----------------------------------------------------
-- Categorias fixas das assinaturas (RN05)
-- -----------------------------------------------------
CREATE TABLE categorias (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL
);

INSERT INTO categorias (nome) VALUES
    ('Streaming'),               -- id 1
    ('Música'),                  -- id 2
    ('Jogos'),                   -- id 3
    ('Armazenamento em nuvem'),  -- id 4
    ('Educação'),                -- id 5
    ('Outros');                  -- id 6

-- -----------------------------------------------------
-- Assinaturas de cada usuário
-- -----------------------------------------------------
CREATE TABLE assinaturas (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id     INT NOT NULL,
    categoria_id   INT NOT NULL,
    servico        VARCHAR(100) NOT NULL,
    valor          DECIMAL(10,2) NOT NULL,                                          -- RN04
    periodicidade  ENUM('mensal', 'trimestral', 'semestral', 'anual') NOT NULL,     -- RN06
    data_renovacao DATE NOT NULL,                                                   -- RN12
    status         ENUM('ativa', 'suspensa', 'cancelada') NOT NULL DEFAULT 'ativa', -- RN07
    criado_em      DATETIME DEFAULT CURRENT_TIMESTAMP,

    -- Se o usuário for apagado, as assinaturas dele também são
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    -- Toda assinatura precisa de uma categoria que exista (RN05)
    FOREIGN KEY (categoria_id) REFERENCES categorias(id)
);

-- =====================================================
-- DADOS DE TESTE PARA A APRESENTAÇÃO
-- Login: teste@subcontrol.com  |  Senha: 123456
-- A senha abaixo é o hash gerado por password_hash('123456', PASSWORD_DEFAULT)
-- =====================================================
INSERT INTO usuarios (nome, email, senha) VALUES
    ('Usuário Teste', 'teste@subcontrol.com', '$2y$10$xdot.sZ0HR31MCGt8EPxbuWuNc/L7zNJcZlsxNsKoxS/1nI0hWpmq');

-- As datas usam CURDATE() + X dias para que, no dia da apresentação,
-- sempre existam alertas de renovação nos próximos 7 dias (RN08).
INSERT INTO assinaturas (usuario_id, categoria_id, servico, valor, periodicidade, data_renovacao, status) VALUES
    (1, 1, 'Netflix',          39.90,  'mensal',     CURDATE() + INTERVAL 5 DAY,  'ativa'),
    (1, 2, 'Spotify',          21.90,  'mensal',     CURDATE() + INTERVAL 12 DAY, 'ativa'),
    (1, 1, 'Amazon Prime',     19.90,  'mensal',     CURDATE(),                   'ativa'),
    (1, 5, 'Duolingo',         89.90,  'semestral',  CURDATE() + INTERVAL 2 DAY,  'ativa'),
    (1, 3, 'Xbox Game Pass',   134.97, 'trimestral', CURDATE() + INTERVAL 20 DAY, 'ativa'),
    (1, 4, 'Google One',       99.99,  'anual',      CURDATE() + INTERVAL 60 DAY, 'ativa'),
    (1, 1, 'Disney+',          33.90,  'mensal',     CURDATE() + INTERVAL 3 DAY,  'suspensa'),
    (1, 2, 'Deezer',           22.90,  'mensal',     CURDATE() + INTERVAL 10 DAY, 'cancelada');
