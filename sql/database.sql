-- database.sql — base de dados da Vynilica (loja de vinis raros)

-- =====================================================================
-- 0. LIMPEZA — ATENÇÃO: apaga todas as tabelas e todos os dados.
-- Serve para recriar a BD do zero em desenvolvimento.
-- =====================================================================
SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW  IF EXISTS v_catalogo;
DROP TABLE IF EXISTS pagamento_eventos, encomenda_itens, encomendas, artigos,
                     categorias, tentativas_login, tokens, auditoria, utilizadores;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- 1. UTILIZADORES
-- O perfil 'admin' nunca é atribuído pelo registo. password_hash guarda o resultado
-- de password_hash(). email_confirmado_em fica NULL até o link de confirmação ser usado.
-- =====================================================================
CREATE TABLE utilizadores (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nome                 VARCHAR(60)  NOT NULL,
    email                VARCHAR(120) NOT NULL,
    password_hash        VARCHAR(255) NOT NULL,
    perfil               ENUM('cliente','admin') NOT NULL DEFAULT 'cliente',
    email_confirmado_em  DATETIME     NULL,
    criado_em            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_utilizadores_email (email)
) ENGINE=InnoDB;

-- =====================================================================
-- 2. TOKENS (confirmação de email e recuperação de password)
-- Guarda-se o hash (SHA-256) do token, não o token: o token vai só no link do email.
-- Uso único: usado_em deixa de ser NULL. Validade: expira_em (recuperação: máx. 30 min).
-- =====================================================================
CREATE TABLE tokens (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    utilizador_id  INT UNSIGNED NOT NULL,
    tipo           ENUM('confirmar_email','recuperar_password') NOT NULL,
    token_hash     CHAR(64)     NOT NULL,
    expira_em      DATETIME     NOT NULL,
    usado_em       DATETIME     NULL,
    criado_em      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tokens_hash (token_hash),
    KEY idx_tokens_utilizador (utilizador_id, tipo),
    CONSTRAINT fk_tokens_utilizador FOREIGN KEY (utilizador_id)
        REFERENCES utilizadores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- 3. TENTATIVAS (limite de tentativas por email e por IP)
-- Cada tentativa de login (ou pedido de recuperação/reenvio) fica registada.
-- O PHP conta as recentes por email e por IP antes de aceitar nova tentativa.
-- =====================================================================
CREATE TABLE tentativas_login (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(120) NOT NULL,
    ip         VARCHAR(45)  NOT NULL,
    tipo       ENUM('login','recuperar_password','reenviar_confirmacao') NOT NULL DEFAULT 'login',
    sucesso    BOOLEAN      NOT NULL DEFAULT FALSE,
    criado_em  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_tentativas_email (email, tipo, criado_em),
    KEY idx_tentativas_ip    (ip, tipo, criado_em)
) ENGINE=InnoDB;

-- =====================================================================
-- 4. CATEGORIAS (géneros musicais)
-- =====================================================================
CREATE TABLE categorias (
    id    INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    nome  VARCHAR(40)  NOT NULL,
    UNIQUE KEY uq_categorias_nome (nome)
) ENGINE=InnoDB;

-- =====================================================================
-- 5. ARTIGOS (um registo = uma cópia única de um vinil)
-- disponibilidade: disponivel -> reservado (encomenda pendente) -> vendido (paga)
--                  reservado volta a disponivel se a encomenda expirar ou falhar.
-- =====================================================================
CREATE TABLE artigos (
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
-- 6. ENCOMENDAS (cabeçalho; criada como 'pendente' ANTES de ir para o pagamento)
-- estado: pendente -> paga | falhada | expirada
-- Só o webhook do serviço de pagamento muda pendente -> paga (nunca a página de retorno).
-- expira_em: fim da reserva dos artigos; o cron.php expira as encomendas vencidas.
-- pagamento_referencia: identificador da sessão de pagamento no fornecedor.
-- Datas: comparar sempre datas geradas pelo mesmo lado (todas pelo PHP ou todas pelo MySQL).
-- =====================================================================
CREATE TABLE encomendas (
    id                    INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    utilizador_id         INT UNSIGNED NOT NULL,
    total                 DECIMAL(10,2) NOT NULL,
    morada_envio          VARCHAR(255)  NOT NULL,
    estado                ENUM('pendente','paga','falhada','expirada') NOT NULL DEFAULT 'pendente',
    expira_em             DATETIME      NOT NULL,
    pagamento_referencia  VARCHAR(255)  NULL,
    pago_em               DATETIME      NULL,
    criado_em             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_encomendas_total CHECK (total >= 0),
    CONSTRAINT fk_encomendas_utilizador FOREIGN KEY (utilizador_id)
        REFERENCES utilizadores(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    UNIQUE KEY uq_encomendas_referencia (pagamento_referencia),
    KEY idx_encomendas_utilizador (utilizador_id, criado_em),
    KEY idx_encomendas_estado (estado, expira_em)
) ENGINE=InnoDB;

-- =====================================================================
-- 7. ITENS DA ENCOMENDA (um vinil por linha; o carrinho pode ter vários)
-- 'ativo' vale 1 enquanto a encomenda conta (pendente ou paga) e fica NULL quando expira
-- ou falha. O UNIQUE (artigo_id, ativo) impede que o mesmo vinil esteja em duas encomendas
-- ativas, mas permite várias antigas (em MySQL/MariaDB os NULL não colidem no UNIQUE).
-- O PHP tem de pôr ativo = NULL ao expirar/falhar a encomenda.
-- 'preco' congela o valor no momento da compra.
-- =====================================================================
CREATE TABLE encomenda_itens (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    encomenda_id  INT UNSIGNED NOT NULL,
    artigo_id     INT UNSIGNED NOT NULL,
    preco         DECIMAL(8,2) NOT NULL,
    ativo         TINYINT      NULL DEFAULT 1,
    CONSTRAINT fk_itens_encomenda FOREIGN KEY (encomenda_id)
        REFERENCES encomendas(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_itens_artigo FOREIGN KEY (artigo_id)
        REFERENCES artigos(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    UNIQUE KEY uq_itens_artigo_ativo (artigo_id, ativo),
    KEY idx_itens_encomenda (encomenda_id)
) ENGINE=InnoDB;

-- =====================================================================
-- 8. EVENTOS DE PAGAMENTO (webhook idempotente)
-- Cada evento recebido do fornecedor é registado com o seu identificador único.
-- Se o mesmo evento chegar duas vezes, o INSERT falha no UNIQUE e o PHP ignora-o.
-- =====================================================================
CREATE TABLE pagamento_eventos (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    evento_id     VARCHAR(100) NOT NULL,
    tipo          VARCHAR(80)  NOT NULL,
    encomenda_id  INT UNSIGNED NULL,
    recebido_em   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_eventos_evento (evento_id),
    CONSTRAINT fk_eventos_encomenda FOREIGN KEY (encomenda_id)
        REFERENCES encomendas(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- 9. VISTA para o catálogo público (evita repetir o JOIN nas páginas)
-- =====================================================================
CREATE VIEW v_catalogo AS
SELECT a.id, a.titulo, a.artista, a.ano_edicao, a.preco, a.conservacao,
       a.imagem, a.disponibilidade, c.id AS categoria_id, c.nome AS categoria
FROM artigos a
JOIN categorias c ON c.id = a.categoria_id;

-- =====================================================================
-- 10. DADOS DE EXEMPLO
-- Utilizadores de teste, com email já confirmado:
--   admin@vynilica.test    / Admin#2026   (perfil admin)
--   cliente@vynilica.test  / Cliente#2026 (perfil cliente)
-- =====================================================================
INSERT INTO utilizadores (nome, email, password_hash, perfil, email_confirmado_em) VALUES
('Administrador', 'admin@vynilica.test',   '$2y$10$nhCiTV5qrLvt6UyJNT8NPeovoUjmkbTxfiv3l.k3Zd.VnPbTddrWa',   'admin',   NOW()),
('Cliente de Teste', 'cliente@vynilica.test', '$2y$10$ClDpVhAXdkoa5VA9JmAtmedoLsIc6jobE7YkCc8ZN3J76VPjJgURO', 'cliente', NOW());

INSERT INTO categorias (nome) VALUES
('Rock'),('Pop'),('Jazz'),('Soul & Funk'),('Blues'),
('Eletrónica'),('Hip-Hop'),('Clássica'),('Fado & World');

-- categoria_id: 1 Rock, 2 Pop, 3 Jazz, 4 Soul & Funk, 5 Blues, 6 Eletrónica,
--               7 Hip-Hop, 8 Clássica, 9 Fado & World
INSERT INTO artigos (categoria_id, titulo, artista, ano_edicao, descricao, preco, conservacao) VALUES
(1, 'Álbum de exemplo 1',  'Artista A', 1975, 'Prensagem original, capa em bom estado.', 120.00, 'Near Mint'),
(1, 'Álbum de exemplo 2',  'Artista B', 1983, 'Edição europeia.',                         65.00, 'Very Good Plus'),
(2, 'Álbum de exemplo 3',  'Artista C', 1987, 'Edição limitada numerada.',                 90.00, 'Mint'),
(3, 'Álbum de exemplo 4',  'Artista D', 1968, 'Prensagem mono.',                           85.50, 'Very Good Plus'),
(3, 'Álbum de exemplo 5',  'Artista E', 1959, 'Primeira edição.',                         240.00, 'Very Good'),
(4, 'Álbum de exemplo 6',  'Artista F', 1972, 'Primeira edição.',                         210.00, 'Mint'),
(5, 'Álbum de exemplo 7',  'Artista G', 1964, 'Reedição de colecionador.',                 70.00, 'Near Mint'),
(6, 'Álbum de exemplo 8',  'Artista H', 1994, 'Maxi-single em edição de 12 polegadas.',    35.00, 'Very Good'),
(7, 'Álbum de exemplo 9',  'Artista I', 1996, 'Prensagem original.',                      110.00, 'Near Mint'),
(9, 'Álbum de exemplo 10', 'Artista J', 1980, 'Edição portuguesa rara.',                   95.00, 'Very Good');