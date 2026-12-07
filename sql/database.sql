-- criar_lojabd.sql — estrutura da base de dados da Vynilica (loja de vinis raros)
--
-- XAMPP: importar no phpMyAdmin (separador "Importar") ou colar no separador "SQL".
-- Hostinger: a BD já foi criada (o nome tem prefixo, ex. u123456_xxxx). Nesse caso comente
--            as duas linhas seguintes com "-- ", selecione a BD no phpMyAdmin e importe o resto.

-- CREATE DATABASE IF NOT EXISTS lojabd CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE lojabd;

-- =====================================================================
-- 1. UTILIZADORES
-- Perfil 'admin' é atribuído à mão (UPDATE no phpMyAdmin), nunca pelo registo.
-- password_hash guarda o resultado de password_hash(), não a palavra-passe.
-- =====================================================================
CREATE TABLE IF NOT EXISTS utilizadores (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nome           VARCHAR(60)  NOT NULL,
    email          VARCHAR(120) NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    perfil         ENUM('cliente','admin') NOT NULL DEFAULT 'cliente',
    ativo          BOOLEAN      NOT NULL DEFAULT TRUE,
    criado_em      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_utilizadores_email (email)
) ENGINE=InnoDB;

-- =====================================================================
-- 2. CATEGORIAS (géneros musicais)
-- =====================================================================
CREATE TABLE IF NOT EXISTS categorias (
    id    INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nome  VARCHAR(40)  NOT NULL,
    UNIQUE KEY uq_categorias_nome (nome)
) ENGINE=InnoDB;

-- =====================================================================
-- 3. ARTIGOS (um registo = uma cópia única de um vinil)
-- disponibilidade: disponivel -> reservado -> vendido
--                  (reservado volta a disponivel se a encomenda for cancelada)
-- =====================================================================
CREATE TABLE IF NOT EXISTS artigos (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    categoria_id     INT UNSIGNED NOT NULL,
    titulo           VARCHAR(120) NOT NULL,
    artista          VARCHAR(100) NOT NULL,
    ano_edicao       SMALLINT UNSIGNED NULL,
    descricao        TEXT         NULL,
    preco            DECIMAL(8,2) NOT NULL,
    conservacao      ENUM('Mint','Near Mint','Very Good Plus','Very Good','Good') NOT NULL,
    imagem           VARCHAR(255) NULL,
    disponibilidade  ENUM('disponivel','reservado','vendido') NOT NULL DEFAULT 'disponivel',
    criado_em        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_artigos_preco CHECK (preco > 0),
    CONSTRAINT fk_artigos_categoria FOREIGN KEY (categoria_id)
        REFERENCES categorias(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_artigos_filtro  (disponibilidade, categoria_id, preco),
    KEY idx_artigos_artista (artista),
    KEY idx_artigos_titulo  (titulo)
) ENGINE=InnoDB;

-- =====================================================================
-- 4. ENCOMENDAS (uma por reserva/compra de um artigo)
-- estado: reservada -> paga   |   reservada -> cancelada
-- 'ativa' vale 1 enquanto a encomenda conta e fica NULL quando é cancelada.
-- O UNIQUE (artigo_id, ativa) impede duas encomendas ativas do mesmo artigo,
-- mas permite várias canceladas (em MySQL/MariaDB os NULL não colidem no UNIQUE).
-- O PHP tem de pôr ativa = NULL ao cancelar.
-- 'preco' congela o valor no momento da compra.
-- 'expira_em' é opcional (reservas com validade, fase extra).
-- =====================================================================
CREATE TABLE IF NOT EXISTS encomendas (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    utilizador_id   INT UNSIGNED NOT NULL,
    artigo_id       INT UNSIGNED NOT NULL,
    preco           DECIMAL(8,2) NOT NULL,
    morada_envio    VARCHAR(255) NOT NULL,
    estado          ENUM('reservada','paga','cancelada') NOT NULL DEFAULT 'reservada',
    ativa           TINYINT      NULL DEFAULT 1,
    expira_em       DATETIME     NULL,
    criado_em       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_encomendas_utilizador FOREIGN KEY (utilizador_id)
        REFERENCES utilizadores(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_encomendas_artigo FOREIGN KEY (artigo_id)
        REFERENCES artigos(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    UNIQUE KEY uq_encomendas_artigo_ativa (artigo_id, ativa),
    KEY idx_encomendas_utilizador (utilizador_id, criado_em)
) ENGINE=InnoDB;

-- =====================================================================
-- 5. AUDITORIA (registo simples de ações importantes: login, compra, cancelamento, CRUD admin)
-- =====================================================================
CREATE TABLE IF NOT EXISTS auditoria (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    utilizador_id  INT UNSIGNED NULL,
    acao           VARCHAR(40)  NOT NULL,
    detalhe        VARCHAR(255) NULL,
    ip             VARCHAR(45)  NULL,
    criado_em      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_auditoria_utilizador FOREIGN KEY (utilizador_id)
        REFERENCES utilizadores(id) ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_auditoria_data (criado_em)
) ENGINE=InnoDB;

-- =====================================================================
-- 6. VISTA para o catálogo público (evita repetir o JOIN nas páginas)
-- =====================================================================
CREATE OR REPLACE VIEW v_catalogo AS
SELECT a.id, a.titulo, a.artista, a.ano_edicao, a.preco, a.conservacao,
       a.imagem, a.disponibilidade, c.id AS categoria_id, c.nome AS categoria
FROM artigos a
JOIN categorias c ON c.id = a.categoria_id;

-- =====================================================================
-- 7. DADOS INICIAIS (correr UMA só vez)
-- =====================================================================
INSERT IGNORE INTO categorias (nome) VALUES
('Rock'),('Pop'),('Jazz'),('Soul & Funk'),('Blues'),
('Eletrónica'),('Hip-Hop'),('Clássica'),('Fado & World');

INSERT INTO artigos (categoria_id, titulo, artista, ano_edicao, descricao, preco, conservacao) VALUES
(1, 'Álbum de exemplo 1', 'Artista A', 1975, 'Prensagem original, capa em bom estado.', 120.00, 'Near Mint'),
(3, 'Álbum de exemplo 2', 'Artista B', 1968, 'Edição limitada.',                         85.50, 'Very Good Plus'),
(4, 'Álbum de exemplo 3', 'Artista C', 1972, 'Primeira edição.',                         210.00, 'Mint'),
(9, 'Álbum de exemplo 4', 'Artista D', 1980, 'Edição portuguesa rara.',                  95.00, 'Very Good');

-- =====================================================================
-- RESET (só em desenvolvimento): descomente para apagar tudo e recomeçar
-- =====================================================================
-- SET FOREIGN_KEY_CHECKS = 0;
-- DROP VIEW  IF EXISTS v_catalogo;
-- DROP TABLE IF EXISTS auditoria, encomendas, artigos, categorias, utilizadores;
-- SET FOREIGN_KEY_CHECKS = 1;
