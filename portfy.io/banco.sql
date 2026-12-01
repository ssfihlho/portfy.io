DROP DATABASE IF EXISTS gerador_portfolio;

CREATE DATABASE gerador_portfolio
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE gerador_portfolio;

-- 1. Criação das Tabelas
CREATE TABLE planos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL,
    preco DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    limite_projetos INT NOT NULL,
    acesso_templates_pro BOOLEAN NOT NULL DEFAULT FALSE,
    descricao TEXT
);

CREATE TABLE templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    arquivo_css VARCHAR(255) NOT NULL,
    preview_img VARCHAR(255),
    plano_minimo_id INT NOT NULL DEFAULT 1
);
-- ------- -------- ----------- ----------- ALTER TABLES --------------- --------------------- --  --

USE gerador_portfolio;

-- 1. Novos campos de identidade visual na tabela usuarios
ALTER TABLE usuarios
    ADD COLUMN logo_url VARCHAR(255) NULL AFTER foto_perfil,
    ADD COLUMN exibir_logo TINYINT(1) NOT NULL DEFAULT 0 AFTER logo_url,
    ADD COLUMN fonte_familia VARCHAR(80) NOT NULL DEFAULT 'Inter' AFTER cor_personalizada,
    ADD COLUMN cor_secundaria VARCHAR(7) NOT NULL DEFAULT '#0f172a' AFTER fonte_familia,
    ADD COLUMN cor_fundo VARCHAR(7) NOT NULL DEFAULT '#ffffff' AFTER cor_secundaria,
    ADD COLUMN banner_img VARCHAR(255) NULL AFTER cor_fundo,
    ADD COLUMN banner_titulo VARCHAR(140) NULL AFTER banner_img,
    ADD COLUMN banner_subtitulo VARCHAR(255) NULL AFTER banner_titulo;

-- 2. Tabela dedicada para a Galeria de Fotos do Portfólio
CREATE TABLE IF NOT EXISTS portfolio_galeria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    imagem VARCHAR(255) NOT NULL,
    legenda VARCHAR(150) NULL,
    ordem INT NOT NULL DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_galeria_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- ------------ -------- ----------- ----------- --------------- --------------------- --

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NULL,
    telefone VARCHAR(20),
    endereco VARCHAR(255),
    titulo_profissional VARCHAR(100),
    biografia TEXT,
    foto_perfil VARCHAR(255),
    perfil ENUM('cliente', 'admin') NOT NULL DEFAULT 'cliente',
    status ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo',
    google_id VARCHAR(255) UNIQUE NULL,
    apple_id VARCHAR(255) UNIQUE NULL,
    token_recuperacao VARCHAR(255) NULL,
    token_expiracao DATETIME NULL,
    plano_id INT NOT NULL DEFAULT 1,
    template_id INT NOT NULL DEFAULT 1,
    cor_personalizada VARCHAR(20) DEFAULT '#00b8c8',
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE projetos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    titulo VARCHAR(100) NOT NULL,
    descricao TEXT NOT NULL,
    imagem VARCHAR(255),
    link_projeto VARCHAR(255),
    tecnologias VARCHAR(150),
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE pagamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    plano_id INT NOT NULL,
    metodo ENUM('cartao', 'pix') NOT NULL DEFAULT 'cartao',
    valor DECIMAL(10, 2) NOT NULL,
    status ENUM('pendente', 'aprovado', 'cancelado') DEFAULT 'aprovado',
    data_pagamento TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Chaves Estrangeiras
ALTER TABLE templates
    ADD CONSTRAINT fk_templates_plano FOREIGN KEY (plano_minimo_id) REFERENCES planos(id);

ALTER TABLE usuarios
    ADD CONSTRAINT fk_usuarios_plano FOREIGN KEY (plano_id) REFERENCES planos(id),
    ADD CONSTRAINT fk_usuarios_template FOREIGN KEY (template_id) REFERENCES templates(id);

ALTER TABLE projetos
    ADD CONSTRAINT fk_projetos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE;

ALTER TABLE pagamentos
    ADD CONSTRAINT fk_pagamentos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    ADD CONSTRAINT fk_pagamentos_plano FOREIGN KEY (plano_id) REFERENCES planos(id);

-- 3. Dados Iniciais
INSERT INTO planos (id, nome, preco, limite_projetos, acesso_templates_pro, descricao) VALUES
(1, 'Plano Gratuito', 0.00, 3, FALSE, 'Até 3 projetos publicados e acesso a templates básicos.'),
(2, 'Plano Pro', 29.90, 15, TRUE, 'Até 15 projetos, personalização de cores e templates Pro.'),
(3, 'Plano Avançado', 59.90, 9999, TRUE, 'Projetos ilimitados, todos os templates Pro e personalização completa.');

INSERT INTO templates (id, nome, arquivo_css, preview_img, plano_minimo_id) VALUES
(1, 'Clássico Minimalista', 'tema-minimal.css', 'preview-minimal.png', 1),
(2, 'Dark Developer Pro', 'tema-dark.css', 'preview-dark.png', 2),
(3, 'Criativo Moderno Pro', 'tema-criativo.css', 'preview-criativo.png', 2);

INSERT INTO templates (id, nome, arquivo_css, preview_img, plano_minimo_id) VALUES
(4, 'Bento Grid Moderno', 'tema-bento.css', 'preview-bento.png', 2),
(5, 'Sidebar Fixa (Dev/Tech)', 'tema-sidebar.css', 'preview-sidebar.png', 2),
(6, 'Executivo Corporativo', 'tema-executivo.css', 'preview-executivo.png', 3);

INSERT INTO usuarios (nome, email, senha, perfil, plano_id) VALUES
('Administrador portFY', 'admin@portfy.io', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 3);