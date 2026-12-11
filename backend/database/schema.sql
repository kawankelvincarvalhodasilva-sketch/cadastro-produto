CREATE TABLE IF NOT EXISTS produtos (
    id            SERIAL PRIMARY KEY,
    categoria     VARCHAR(60) NOT NULL,
    nome          VARCHAR(120) NOT NULL,
    descricao     TEXT NOT NULL,
    valor         NUMERIC(12, 2) NOT NULL CHECK (valor > 0),
    estoque       INTEGER NOT NULL CHECK (estoque >= 0),
    criado_em     TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_produto_categoria_nome UNIQUE (categoria, nome)
);