CREATE TABLE IF NOT EXISTS categorias (
    id            SERIAL PRIMARY KEY,
    nome          VARCHAR(80) NOT NULL,
    descricao     VARCHAR(255) NOT NULL DEFAULT '',
    criado_em     TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_categoria_nome UNIQUE (nome)
);

CREATE TABLE IF NOT EXISTS produtos (
    id            SERIAL PRIMARY KEY,
    categoria_id  INTEGER NOT NULL REFERENCES categorias(id) ON DELETE RESTRICT,
    nome          VARCHAR(120) NOT NULL,
    descricao     TEXT NOT NULL,
    valor         NUMERIC(12, 2) NOT NULL CHECK (valor > 0),
    estoque       INTEGER NOT NULL CHECK (estoque >= 0),
    criado_em     TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_produto_categoria_nome UNIQUE (categoria_id, nome)
);

CREATE TABLE IF NOT EXISTS movimentacoes_estoque (
    id              SERIAL PRIMARY KEY,
    produto_id      INTEGER NOT NULL REFERENCES produtos(id) ON DELETE RESTRICT,
    direcao         VARCHAR(10) NOT NULL CHECK (direcao IN ('ENTRADA', 'SAIDA')),
    tipo            VARCHAR(40) NOT NULL,
    quantidade      INTEGER NOT NULL CHECK (quantidade > 0),
    saldo_anterior  INTEGER NOT NULL CHECK (saldo_anterior >= 0),
    saldo_posterior INTEGER NOT NULL CHECK (saldo_posterior >= 0),
    observacao      VARCHAR(255) NOT NULL DEFAULT '',
    criado_em       TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS auditoria_logs (
    id               SERIAL PRIMARY KEY,
    entidade         VARCHAR(30) NOT NULL,
    entidade_id      INTEGER NOT NULL,
    acao             VARCHAR(30) NOT NULL,
    dados_anteriores JSONB,
    dados_novos      JSONB,
    ip_origem        VARCHAR(45) NOT NULL DEFAULT '127.0.0.1',
    criado_em        TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_produtos_categoria ON produtos(categoria_id);
CREATE INDEX IF NOT EXISTS idx_movimentacoes_produto ON movimentacoes_estoque(produto_id);
CREATE INDEX IF NOT EXISTS idx_auditoria_entidade ON auditoria_logs(entidade, criado_em DESC);

-- Categorias iniciais padrão (idempotente)
INSERT INTO categorias (nome, descricao) VALUES
    ('Eletrônicos', 'Computadores, monitores e dispositivos eletrônicos'),
    ('Periféricos', 'Teclados, mouses, webcams e acessórios de entrada'),
    ('Armazenamento', 'SSDs, HDs externos, pendrives e cartões de memória'),
    ('Redes', 'Roteadores, switches, cabos e equipamentos de conectividade')
ON CONFLICT (nome) DO NOTHING;