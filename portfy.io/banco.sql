DROP DATABASE IF EXISTS gerador_portfolio;



CREATE DATABASE gerador_portfolio
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE gerador_portfolio;

-- =========================================================================
-- 1. CRIAÇÃO DAS TABELAS
-- =========================================================================

select * from usuarios;

CREATE TABLE planos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(50) NOT NULL,
    preco DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    limite_projetos INT NOT NULL,
    limite_templates INT NOT NULL DEFAULT 1,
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
    logo_url VARCHAR(255) NULL,
    exibir_logo TINYINT(1) NOT NULL DEFAULT 0,
    perfil ENUM('cliente', 'admin') NOT NULL DEFAULT 'cliente',
    status ENUM('ativo', 'inativo') NOT NULL DEFAULT 'ativo',
    google_id VARCHAR(255) UNIQUE NULL,
    apple_id VARCHAR(255) UNIQUE NULL,
    token_recuperacao VARCHAR(255) NULL,
    token_expiracao DATETIME NULL,
    plano_id INT NOT NULL DEFAULT 1,
    template_id INT NOT NULL DEFAULT 1,
    cor_personalizada VARCHAR(20) DEFAULT '#00b8c8',
    fonte_familia VARCHAR(80) NOT NULL DEFAULT 'Inter',
    cor_secundaria VARCHAR(7) NOT NULL DEFAULT '#0f172a',
    cor_fundo VARCHAR(7) NOT NULL DEFAULT '#ffffff',
    banner_img VARCHAR(255) NULL,
    banner_titulo VARCHAR(140) NULL,
    banner_subtitulo VARCHAR(255) NULL,
    estilo_galeria VARCHAR(20) NOT NULL DEFAULT 'posts',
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

CREATE TABLE portfolio_trajetoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    categoria ENUM('profissional', 'academica') NOT NULL DEFAULT 'profissional',
    titulo VARCHAR(120) NOT NULL,
    instituicao VARCHAR(120) NULL,
    periodo VARCHAR(60) NULL,
    descricao TEXT NOT NULL,
    imagem VARCHAR(255) NULL,
    ordem INT NOT NULL DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
select * from usuarios;

CREATE TABLE portfolio_galeria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    imagem VARCHAR(255) NOT NULL,
    legenda TEXT NULL,
    ordem INT NOT NULL DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =========================================================================
-- 2. CHAVES ESTRANGEIRAS (RELACIONAMENTOS)
-- =========================================================================

ALTER TABLE templates
    ADD CONSTRAINT fk_templates_plano
        FOREIGN KEY (plano_minimo_id) REFERENCES planos(id);

ALTER TABLE usuarios
    ADD CONSTRAINT fk_usuarios_plano
        FOREIGN KEY (plano_id) REFERENCES planos(id),
    ADD CONSTRAINT fk_usuarios_template
        FOREIGN KEY (template_id) REFERENCES templates(id);

ALTER TABLE projetos
    ADD CONSTRAINT fk_projetos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE;

ALTER TABLE pagamentos
    ADD CONSTRAINT fk_pagamentos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE,
    ADD CONSTRAINT fk_pagamentos_plano
        FOREIGN KEY (plano_id) REFERENCES planos(id);

ALTER TABLE portfolio_trajetoria
    ADD CONSTRAINT fk_trajetoria_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE;

ALTER TABLE portfolio_galeria
    ADD CONSTRAINT fk_galeria_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE;

-- =========================================================================
-- 3. DADOS INICIAIS (SEED)
-- =========================================================================

INSERT INTO planos (id, nome, preco, limite_projetos, limite_templates, acesso_templates_pro, descricao) VALUES
(1, 'Plano Gratuito', 0.00, 5, 1, FALSE, 'Até 5 projetos publicados e acesso a 1 estrutura de layout.'),
(2, 'Plano Pro', 29.90, 15, 4, TRUE, 'Até 15 projetos publicados e acesso a mais 3 estruturas de layout exclusivas.'),
(3, 'Cachorro Belga', 59.90, 9999, 99, TRUE, 'Projetos ilimitados, todas as estruturas de layout e personalização completa.');

UPDATE planos
SET nome = 'Cachorro Belga'
WHERE id = 3;

UPDATE planos
SET preco = '119.90'
WHERE id = 3;

INSERT INTO templates (id, nome, arquivo_css, preview_img, plano_minimo_id) VALUES
(1, 'Clássico Minimalista', 'tema-minimal.css', 'preview-minimal.png', 1),
(2, 'Dark Developer Pro', 'tema-dark.css', 'preview-dark.png', 2),
(3, 'Criativo Moderno Pro', 'tema-criativo.css', 'preview-criativo.png', 2),
(4, 'Grid Bento Moderno', 'tema-bento.css', 'preview-bento.png', 2),
(5, 'Vitrine Agência Split', 'tema-agencia.css', 'preview-agencia.png', 2),
(6, 'Portfólio Editorial Luxo', 'tema-editorial.css', 'preview-editorial.png', 3);

-- Usuário Administrador padrão (E-mail: admin@portfy.io | Senha: admin123)
INSERT INTO usuarios (nome, email, senha, perfil, plano_id) VALUES
('Administrador portFY', 'admin@portfy.io', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 3);


USE gerador_portfolio;

-- Garante que os 6 layouts estejam cadastrados na tabela templates
INSERT INTO templates (id, nome, arquivo_css, plano_minimo_id) VALUES
(1, 'Clássico Minimalista', 'tema-minimal.css', 1),
(2, 'Dark Developer Pro', 'tema-dark.css', 2),
(3, 'Criativo Editorial', 'tema-criativo.css', 2),
(4, 'Split Lateral Fixo', 'tema-split.css', 2),
(5, 'Bento Grid Moderno', 'tema-bento.css', 3),
(6, 'Executivo Corporativo', 'tema-executivo.css', 1)
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    arquivo_css = VALUES(arquivo_css),
    plano_minimo_id = VALUES(plano_minimo_id);
    
    
    
    
    USE gerador_portfolio;

-- 1. Garante colunas visuais e de personalização na tabela usuarios
ALTER TABLE usuarios
    ADD COLUMN IF NOT EXISTS logo_url VARCHAR(255) NULL AFTER foto_perfil,
    ADD COLUMN IF NOT EXISTS exibir_logo TINYINT(1) NOT NULL DEFAULT 0 AFTER logo_url,
    ADD COLUMN IF NOT EXISTS fonte_familia VARCHAR(80) NOT NULL DEFAULT 'Inter' AFTER cor_personalizada,
    ADD COLUMN IF NOT EXISTS cor_secundaria VARCHAR(7) NOT NULL DEFAULT '#0f172a' AFTER fonte_familia,
    ADD COLUMN IF NOT EXISTS cor_fundo VARCHAR(7) NOT NULL DEFAULT '#ffffff' AFTER cor_secundaria,
    ADD COLUMN IF NOT EXISTS banner_img VARCHAR(255) NULL AFTER cor_fundo,
    ADD COLUMN IF NOT EXISTS banner_titulo VARCHAR(140) NULL AFTER banner_img,
    ADD COLUMN IF NOT EXISTS banner_subtitulo VARCHAR(255) NULL AFTER banner_titulo,
    ADD COLUMN IF NOT EXISTS estilo_galeria VARCHAR(20) NOT NULL DEFAULT 'posts' AFTER banner_subtitulo;

-- 2. Tabela de Trajetória (Profissional & Acadêmica)
CREATE TABLE IF NOT EXISTS portfolio_trajetoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    categoria ENUM('profissional', 'academica') NOT NULL DEFAULT 'profissional',
    titulo VARCHAR(140) NOT NULL,
    instituicao VARCHAR(140) NULL,
    periodo VARCHAR(80) NULL,
    descricao TEXT NOT NULL,
    imagem VARCHAR(255) NULL,
    ordem INT NOT NULL DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_trajetoria_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- 3. Tabela de Galeria de Fotos
CREATE TABLE IF NOT EXISTS portfolio_galeria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    imagem VARCHAR(255) NOT NULL,
    legenda VARCHAR(150) NULL,
    ordem INT NOT NULL DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_galeria_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- 4. Tabela de Atuação & Especialidades (Editável pelo usuário)

CREATE TABLE IF NOT EXISTS portfolio_especialidades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    icone VARCHAR(60) NOT NULL DEFAULT 'bi-layers',
    titulo VARCHAR(100) NOT NULL,
    descricao TEXT NOT NULL,
    ordem INT NOT NULL DEFAULT 0,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_especialidades_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- 5. Trava dos Layouts por Plano (Gratuito = 1 layout | Pro = 4 layouts | Cachorro Belga = todos)
UPDATE templates SET plano_minimo_id = 1 WHERE id = 1;
UPDATE templates SET plano_minimo_id = 2 WHERE id IN (2, 3, 4);
UPDATE templates SET plano_minimo_id = 3 WHERE id IN (5, 6);