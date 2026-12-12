# Estoque ON — Sistema de Gestão de Inventário, Movimentações e Auditoria

Sistema web desacoplado (*headless*) para controle de inventário, categorização normalizada, movimentação transacional de estoque (entrada e saída) e trilha de auditoria imutável. Refatorado com foco pedagógico para demonstrar a comunicação via **HTTP/JSON** entre frontend e backend, integridade referencial em **PostgreSQL 16** com transações **ACID** e organização rigorosa em camadas seguindo os princípios **SOLID**.

**Zero frameworks ou gerenciadores de pacotes externos.** Sem Laravel, Symfony, React, Vue, jQuery, Bootstrap, Composer ou dependências npm em produção. Apenas Apache, PHP 8.3 puro, PostgreSQL 16, JavaScript moderno (ES Modules), HTML5, CSS3 (Dark Mode minimalista) e Docker.

---

## 1. Arquitetura e Stack Tecnológica

| Camada         | Tecnologia                                        | Endereço / Porta             |
| -------------- | ------------------------------------------------- | ---------------------------- |
| Frontend       | Apache `httpd:2.4-alpine` + HTML5 / CSS3 / ESM    | `http://localhost:8080`      |
| Backend (API)  | Apache + PHP 8.3 (`php:8.3-apache` + `pdo_pgsql`) | `http://localhost:8081`      |
| Banco de Dados | PostgreSQL 16 (`postgres:16-alpine`) em volume    | `localhost:5432` (`estoque_on`) |

```text
┌──────────────────────────┐        HTTP + JSON        ┌──────────────────────────┐        PDO / ACID       ┌──────────────────────────┐
│  Navegador               │  fetch() + CORS           │  API PHP 8.3             │  Prepared Statements    │  PostgreSQL 16           │
│  http://localhost:8080   │ ───────────────────────►  │  http://localhost:8081   │ ──────────────────────► │  estoque_on              │
│  Splash + Sidebar + ESM  │ ◄───────────────────────  │  Router → Controller →   │ ◄────────────────────── │  categorias | produtos   │
└──────────────────────────┘        JSON / Erros       │  Service → Repository    │        Tuplas / JSONB   │  movimentacoes | logs    │
                                                       └──────────────────────────┘                         └──────────────────────────┘
```

Os três containers operam de forma independente: o frontend é estático e **não** executa PHP, enquanto a API **não** renderiza HTML. O contrato exclusivo entre as pontas é a API REST/JSON documentada abaixo.

---

## 2. Funcionalidades e Experiência do Usuário (UX/UI)

* **Tela Inicial (*Welcome / Splash Screen*):** Apresentação centralizada do **Estoque ON** sem expor os dados internos antes do clique no botão de entrada.
* **Sidebar Lateral Retrátil e Responsiva:** Aberta por padrão no desktop (`250px`), com botão de recolhimento para modo compacto de ícones (`74px`) e menu gaveta (*drawer*) com *overlay* em dispositivos móveis.
* **Produtos & Inventário:** Cards de KPIs em tempo real (Total de Produtos, Categorias Ativas, Estoque Crítico e Valor Total do Patrimônio), cadastro/edição com categorias dinâmicas do banco e **filtros combinados** (busca textual, categoria e 5 faixas exclusivas de saldo: **Estoque Alto**, **Normal**, **Baixo**, **Crítico** e **Zerado**).
* **Entrada e Saída de Estoque:** Registro transacional com 6 tipos padrão (`Compra / Reposição`, `Devolução de Cliente`, `Ajuste de Entrada`, `Venda / Expedição`, `Avaria / Perda`, `Ajuste de Saída`), bloqueio de saldo negativo e extrato completo com saldo anterior e posterior.
* **Categorias (1:N):** Gerenciamento completo com contagem de produtos vinculados e bloqueio de exclusão (`409 Conflict`) caso existam produtos associados.
* **Histórico & Auditoria (*Append-Only*):** Trilha imutável gravada automaticamente na mesma transação das operações de escrita, exibindo entidade, ação, IP de origem e snapshot JSON (`Antes` vs. `Depois`).

---

## 3. Como Executar com Docker

### Pré-requisitos
- **Docker Desktop** (Windows/macOS) com backend WSL 2 ativo, ou **Docker Engine + Docker Compose** (Linux).

### Subir a aplicação
Na pasta raiz `estoque_on/` (onde está o `docker-compose.yml`), execute:

```bash
docker compose up --build -d
```

O Compose orquestra automaticamente a ordem de inicialização:
1. Sobe o container `db` (`postgres:16-alpine`) e aguarda o `healthcheck` (`pg_isready` no banco `estoque_on`).
2. Executa `backend/docker/entrypoint.sh`, que roda `bin/init-db.php` para aplicar o `database/schema.sql` e sobe o Apache com PHP 8.3.
3. Sobe o container `frontend` após o endpoint `/health` do backend responder `200 OK`.

Acesse a interface em: **<http://localhost:8080>**

### Comandos úteis de operação

```bash
# Verificar status e saúde dos containers
docker compose ps

# Acompanhar logs em tempo real
docker compose logs -f backend
docker compose logs -f db

# Parar os containers mantendo os dados salvos no volume
docker compose down

# Parar os containers e apagar completamente o banco de dados (volume)
docker compose down -v
```

---

## 4. Estrutura do Projeto

```text
estoque_on/
├── docker-compose.yml                        # Orquestração: db, backend, frontend e perfis de teste
├── README.md                                 # Documentação técnica completa do sistema
├── backend/
│   ├── Dockerfile                            # php:8.3-apache + libpq-dev + pdo_pgsql + mod_rewrite
│   ├── bin/
│   │   └── init-db.php                       # Script idempotente que aplica schema.sql na subida
│   ├── database/
│   │   └── schema.sql                        # DDL PostgreSQL 16 (4 tabelas 3FN, FKs, CHECK, JSONB)
│   ├── docker/
│   │   ├── apache-vhost.conf                 # Aponta DocumentRoot para public/
│   │   └── entrypoint.sh                     # Inicializa o banco e inicia o Apache
│   ├── public/
│   │   ├── .htaccess                         # Redireciona requisições para index.php
│   │   └── index.php                         # Front controller (único arquivo exposto via HTTP)
│   ├── src/
│   │   ├── autoload.php                      # Autoloader PSR-4 nativo (spl_autoload_register)
│   │   ├── Bootstrap.php                     # Composition Root (injeção manual das dependências)
│   │   ├── Routes.php                        # Definição declarativa das rotas da API REST
│   │   ├── Config/
│   │   │   └── Config.php                    # Leitura tipada de variáveis de ambiente
│   │   ├── Database/
│   │   │   └── Connection.php                # Fábrica de conexão PDO para PostgreSQL
│   │   ├── Domain/
│   │   │   ├── Categoria.php                 # Entidade imutável Categoria (readonly)
│   │   │   ├── CategoriaValidatorInterface.php # Contrato de validação de Categoria (DIP)
│   │   │   ├── CategoriaValidator.php        # Regras de validação de Categoria
│   │   │   ├── Produto.php                   # Entidade imutável Produto (readonly)
│   │   │   ├── ProdutoValidatorInterface.php # Contrato de validação de Produto (DIP)
│   │   │   ├── ProdutoValidator.php          # Regras de validação de Produto
│   │   │   ├── MovimentacaoEstoque.php       # Entidade imutável de entrada/saída (readonly)
│   │   │   ├── MovimentacaoValidatorInterface.php # Contrato de validação de Movimentação (DIP)
│   │   │   ├── MovimentacaoValidator.php     # Validação dos 6 tipos padrão e quantidades
│   │   │   ├── RegistroAuditoria.php         # Entidade imutável de log de auditoria (readonly)
│   │   │   └── ValidationResult.php          # Value Object com dados normalizados e erros
│   │   ├── Exception/
│   │   │   ├── HttpException.php             # Exceção base com status HTTP e código de erro
│   │   │   ├── NotFoundException.php         # Recurso não encontrado (404)
│   │   │   ├── ValidationException.php       # Falha de validação por campo (422)
│   │   │   └── MethodNotAllowedException.php # Verbo HTTP não suportado (405 + Allow)
│   │   ├── Http/
│   │   │   ├── Cors.php                      # Política de CORS desacoplada
│   │   │   ├── ErrorHandler.php              # Tradutor único de exceções/PDOException (23505/23503)
│   │   │   ├── CategoriaPresenter.php        # Serialização JSON de Categoria
│   │   │   ├── ProdutoPresenter.php          # Serialização JSON de Produto
│   │   │   ├── MovimentacaoPresenter.php     # Serialização JSON de Movimentação
│   │   │   ├── AuditoriaPresenter.php        # Serialização JSON de Auditoria
│   │   │   ├── Request.php                   # Abstração HTTP, query params, IP e parser JSON
│   │   │   ├── Response.php                  # Objeto imutável de resposta HTTP
│   │   │   ├── ResponseEmitter.php           # Emissor de status, cabeçalhos e corpo HTTP
│   │   │   └── Router.php                    # Roteador com tipagem ({id:int}) e 405
│   │   ├── Repository/
│   │   │   ├── TransactionManager.php        # Contrato de transação ACID (DIP)
│   │   │   ├── PdoTransactionManager.php     # Implementação PDO (beginTransaction/commit/rollBack)
│   │   │   ├── CategoriaRepository.php       # Interface de persistência de Categorias
│   │   │   ├── PostgresCategoriaRepository.php # Implementação PostgreSQL de Categorias
│   │   │   ├── ProdutoRepository.php         # Interface de persistência de Produtos
│   │   │   ├── PostgresProdutoRepository.php # Implementação PostgreSQL com JOIN e filtros SQL
│   │   │   ├── MovimentacaoRepository.php    # Interface de persistência de Movimentações
│   │   │   ├── PostgresMovimentacaoRepository.php # Implementação PostgreSQL append-only
│   │   │   ├── AuditoriaRepository.php       # Interface de persistência de Auditoria
│   │   │   └── PostgresAuditoriaRepository.php # Implementação PostgreSQL com JSONB
│   │   ├── Service/
│   │   │   ├── AuditoriaService.php          # Registro e consulta da trilha de auditoria
│   │   │   ├── CategoriaService.php          # Casos de uso e bloqueio de exclusão em uso
│   │   │   ├── ProdutoService.php            # Casos de uso, unicidade e integridade referencial
│   │   │   └── EstoqueService.php            # Movimentações ACID com atualização atômica de saldo
│   │   └── Controller/
│   │       ├── CategoriaController.php       # Adaptação HTTP <-> CategoriaService
│   │       ├── ProdutoController.php         # Adaptação HTTP <-> ProdutoService
│   │       ├── EstoqueController.php         # Adaptação HTTP <-> EstoqueService
│   │       └── AuditoriaController.php       # Adaptação HTTP <-> AuditoriaService (GET)
│   └── tests/
│       ├── assertivas.php                    # Micro-framework de asserções sem dependências
│       ├── repositorioEmMemoria.php          # Dublês em memória para testes rápidos e prova LSP
│       ├── contrato.php                      # Suíte de contrato LSP (Memória vs PostgreSQL)
│       └── unidade.php                       # Runner completo de unidade, transações e contrato
└── frontend/
    ├── Dockerfile                            # httpd:2.4-alpine servindo public/
    ├── package.json                          # Declaração de "type": "module"
    ├── public/
    │   ├── index.html                        # Splash Screen, Sidebar retrátil e 4 views SPA
    │   ├── css/
    │   │   └── style.css                     # Design System Dark Mode responsivo
    │   └── js/
    │       ├── config.js                     # URL base da API
    │       ├── api.js                        # Cliente HTTP modular com fetch injetável (DIP)
    │       ├── validador.js                  # Validação dupla no cliente (Produto, Categoria, Estoque)
    │       ├── app.js                        # Orquestração SPA e comunicação entre views
    │       └── ui/
    │           ├── mensagens.js              # Banner de notificações temporizadas
    │           ├── navegacao.js              # Controle da tela inicial, sidebar e troca de abas
    │           ├── produtosView.js           # KPIs, formulário, filtros combinados e tabela
    │           ├── estoqueView.js            # Formulário de entrada/saída e extrato
    │           ├── categoriasView.js         # CRUD de categorias e contagem de vínculos
    │           └── auditoriaView.js          # Listagem de logs e diff Antes -> Depois
    └── tests/
        ├── assertivas.js                     # Utilitários de asserção ES Modules
        └── rodar.js                          # Suíte automatizada de validação, moeda e cliente HTTP
```

---

## 5. Contrato da API REST

Base URL: `http://localhost:8081`

| Método   | Rota                  | Descrição                                                   | Status Sucesso   |
| -------- | --------------------- | ----------------------------------------------------------- | ---------------- |
| `GET`    | `/health`             | Health check da aplicação                                   | `200 OK`         |
| `GET`    | `/categorias`         | Lista categorias com contagem de produtos vinculados        | `200 OK`         |
| `GET`    | `/categorias/{id}`    | Busca uma categoria pelo ID                                 | `200 OK`         |
| `POST`   | `/categorias`         | Cadastra uma nova categoria                                 | `201 Created`    |
| `PUT`    | `/categorias/{id}`    | Atualiza uma categoria existente                            | `200 OK`         |
| `DELETE` | `/categorias/{id}`    | Remove categoria (`409 Conflict` se houver produtos)        | `204 No Content` |
| `GET`    | `/produtos`           | Lista produtos (`?busca=&categoria_id=&status_estoque=`)    | `200 OK`         |
| `GET`    | `/produtos/{id}`      | Busca um produto pelo ID                                    | `200 OK`         |
| `POST`   | `/produtos`           | Cadastra um novo produto vinculado a uma categoria          | `201 Created`    |
| `PUT`    | `/produtos/{id}`      | Atualiza um produto existente                               | `200 OK`         |
| `DELETE` | `/produtos/{id}`      | Remove produto (`409 Conflict` se houver movimentações)     | `204 No Content` |
| `GET`    | `/movimentacoes`      | Lista extrato de movimentações (`?produto_id=&direcao=`)    | `200 OK`         |
| `POST`   | `/movimentacoes`      | Registra entrada/saída e atualiza saldo em transação ACID   | `201 Created`    |
| `GET`    | `/auditoria`          | Consulta trilha imutável de auditoria (`?entidade=&acao=`)  | `200 OK`         |

### Exemplo de Payload (`POST /produtos`)

```json
{
  "categoria_id": 1,
  "nome": "Monitor Ultrawide 34\"",
  "descricao": "Painel IPS WQHD 144Hz com suporte ergonômico",
  "valor": 2899.90,
  "estoque": 14
}
```

### Exemplo de Payload (`POST /movimentacoes`)

```json
{
  "produto_id": 1,
  "tipo": "Venda / Expedição",
  "quantidade": 3,
  "observacao": "Pedido #1048"
}
```

### Resposta de Erro Padronizada (`422 Unprocessable Entity`)

```json
{
  "error": {
    "code": "validation_error",
    "message": "Existem campos inválidos na requisição.",
    "fields": {
      "quantidade": "Saldo insuficiente para esta saída. Estoque atual disponível: 2 unidade(s)."
    }
  }
}
```

### Resposta de Integridade Referencial (`409 Conflict`)

```json
{
  "error": {
    "code": "integrity_conflict",
    "message": "Não é possível excluir a categoria \"Eletrônicos\" porque existem 3 produto(s) vinculado(s) a ela. Reclassifique ou remova os produtos antes."
  }
}
```

---

## 6. Regras de Negócio e Banco de Dados

### Faixas Exclusivas de Classificação e Filtro de Estoque (`status_estoque`)
Para evitar redundâncias na consulta de inventário, o filtro `status_estoque` divide o saldo em 5 faixas mutuamente exclusivas:
* **`alto` — Estoque Alto (`> 50 un.`):** Excedente ou alta disponibilidade imediata (`estoque > 50`).
* **`normal` — Normal (`16 a 50 un.`):** Nível saudável de operação (`estoque >= 16 AND estoque <= 50`).
* **`baixo` — Baixo (`6 a 15 un.`):** Alerta preventivo de reposição (`estoque >= 6 AND estoque <= 15`).
* **`critico` — Crítico (`1 a 5 un.`):** Urgência de reposição antes da ruptura (`estoque >= 1 AND estoque <= 5`).
* **`zerado` — Zerado (`0 un.`):** Produto esgotado em ruptura de estoque (`estoque = 0`).

### Validação Dupla (Cliente + Servidor) e Segurança
* **Categorias:** `nome` obrigatório entre **3 e 80 caracteres** (único *case-insensitive*) e `descricao` opcional até **255 caracteres**.
* **Produtos:** `categoria_id` existente no banco; `nome` entre **3 e 120 caracteres** (único dentro da mesma categoria); `descricao` entre **10 e 500 caracteres**; `valor` numérico positivo até `9.999.999,99`; `estoque` inteiro maior ou igual a `0` até `1.000.000`.
* **Movimentações:** `tipo` restrito aos 6 tipos padrão (`Compra / Reposição`, `Devolução de Cliente`, `Ajuste de Entrada`, `Venda / Expedição`, `Avaria / Perda`, `Ajuste de Saída`), bloqueando saídas superiores ao saldo atual.
* **Auditoria Imutável:** A API não expõe rotas `PUT` ou `DELETE` para `/auditoria` nem `/movimentacoes`, preservando a integridade histórica.

### Esquema PostgreSQL (`backend/database/schema.sql`)

```sql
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
```

---

## 7. Suíte de Testes Automatizados

O projeto possui suítes próprias sem dependências externas, executadas via perfil `testes` do Docker Compose:

```bash
# Testes de unidade, transações, integridade referencial e Contrato LSP (EmMemoria e PostgreSQL)
docker compose --profile testes run --rm unidade

# Testes dos módulos ES do frontend (validação, moeda e cliente HTTP)
docker compose --profile testes run --rm frontend-testes
```

---

## 8. Aderência aos Princípios SOLID

### **S — SRP (*Single Responsibility Principle*)**
Cada classe e módulo possui um único motivo para mudar:
* **Backend:** `Controllers` traduzem apenas HTTP; `Services` concentram regras de negócio; `Repositories` isolam o SQL; `Presenters` formatam a saída JSON; `ErrorHandler` centraliza o tratamento de exceções.
* **Frontend:** Cada tela e utilitário é isolado em seu próprio arquivo (`produtosView.js`, `estoqueView.js`, `categoriasView.js`, `auditoriaView.js`, `navegacao.js`, `mensagens.js`).

### **O — OCP (*Open/Closed Principle*)**
A estrutura permite adicionar novos recursos sem modificar o núcleo existente:
* `Router::map()` aceita novos endpoints e parâmetros tipados (ex.: `{id:int}`) sem alteração interna no roteador.
* A hierarquia de `HttpException` permite criar novos erros HTTP específicos sem alterar o fluxo do `Bootstrap`.

### **L — LSP (*Liskov Substitution Principle*)**
Implementações reais e dublês em memória são perfeitamente intercambiáveis:
* `PostgresCategoriaRepository` e `CategoriaRepositoryEmMemoria` (assim como `PostgresProdutoRepository` e `ProdutoRepositoryEmMemoria`) passam exatamente pela mesma suíte de testes de contrato (`backend/tests/contrato.php`).
* Garante comportamento idêntico em ordenação, filtros combinados e busca *case-insensitive*.

### **I — ISP (*Interface Segregation Principle*)**
Interfaces enxutas e específicas por contexto, evitando contratos inchados:
* **Persistência:** `CategoriaRepository`, `ProdutoRepository`, `MovimentacaoRepository`, `AuditoriaRepository` e `TransactionManager`.
* **Validação:** `CategoriaValidatorInterface`, `ProdutoValidatorInterface` e `MovimentacaoValidatorInterface`.

### **D — DIP (*Dependency Inversion Principle*)**
Módulos de alto nível dependem apenas de abstrações (interfaces), nunca de detalhes de infraestrutura:
* **Backend:** Os serviços recebem interfaces via construtor, sem acoplamento direto a `PDO`. O `Bootstrap.php` atua como *Composition Root* com fábricas preguiçosas (*lazy factories*).
* **Frontend:** O cliente HTTP (`criarEstoqueOnApi` em `api.js`) recebe `fetchImpl` por injeção de dependência, permitindo testes automatizados offline sem rede.