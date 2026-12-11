# Catálogo de Produtos — CRUD Didático (Frontend + Backend + PostgreSQL)

Sistema completo de gerenciamento de inventário (**C**reate, **R**ead, **U**pdate, **D**elete) de produtos
(`categoria`, `nome`, `descricao`, `valor`, `estoque`), refatorado com foco pedagógico para demonstrar
a comunicação desacoplada via **HTTP/JSON** entre frontend e backend, persistência relacional em **PostgreSQL 16**
e organização rigorosa em camadas seguindo os princípios **SOLID**.

**Zero frameworks ou gerenciadores de pacotes externos.** Sem Laravel, Symfony, React, Vue, jQuery,
Bootstrap, Composer ou dependências npm. Apenas Apache, PHP 8.3 puro, PostgreSQL 16, JavaScript moderno
(ES Modules), HTML5, CSS3 (Dark Mode minimalista) e Docker.

---

## 1. Arquitetura e Stack Tecnológica

| Camada        | Tecnologia                                        | Endereço / Porta             |
| ------------- | ------------------------------------------------- | ---------------------------- |
| Frontend      | Apache `httpd:2.4-alpine` + HTML5 / CSS3 / ESM    | `http://localhost:8080`      |
| Backend (API) | Apache + PHP 8.3 (`php:8.3-apache` + `pdo_pgsql`) | `http://localhost:8081`      |
| Banco de Dados| PostgreSQL 16 (`postgres:16-alpine`) em volume    | Rede interna Docker (`5432`) |

```text
┌──────────────────────────┐        HTTP + JSON        ┌──────────────────────────┐        PDO / SQL        ┌──────────────────────────┐
│  Navegador               │  fetch() + CORS           │  API PHP 8.3             │  Prepared Statements    │  PostgreSQL 16           │
│  http://localhost:8080   │ ───────────────────────►  │  http://localhost:8081   │ ──────────────────────► │  produtos_db             │
│  HTML + Dark CSS + ESM   │ ◄───────────────────────  │  Router → Controller →   │ ◄────────────────────── │  Tabela: produtos        │
└──────────────────────────┘        JSON / Erros       │  Service → Repository    │        Tuplas           └──────────────────────────┘
                                                       └──────────────────────────┘
```

Os três containers operam de forma independente: o frontend é estático e **não** executa PHP, enquanto a API
**não** renderiza HTML. O contrato exclusivo entre as pontas é a API REST/JSON documentada abaixo.

---

## 2. Como Executar com Docker

### Pré-requisitos
* **Docker Desktop** (Windows/macOS) com backend WSL 2 ativo, ou **Docker Engine + Docker Compose** (Linux).

### Subir a aplicação
Na pasta raiz do projeto (onde está o `docker-compose.yml`), execute:

```bash
docker compose up --build -d
```

O Compose orquestra automaticamente a ordem de inicialização:
1. Sobe o container `db` (`postgres:16-alpine`) e aguarda o `healthcheck` (`pg_isready`).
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

## 3. Estrutura do Projeto

```text
.
├── docker-compose.yml              # Orquestração: db (Postgres), backend, frontend e perfis de teste
├── README.md                       # Documentação do sistema
├── backend/
│   ├── Dockerfile                  # php:8.3-apache + libpq-dev + extensão pdo_pgsql + mod_rewrite
│   ├── bin/
│   │   └── init-db.php             # Script idempotente que cria a tabela no PostgreSQL na subida
│   ├── database/
│   │   └── schema.sql              # DDL PostgreSQL (SERIAL, NUMERIC, TIMESTAMPTZ, constraints)
│   ├── docker/
│   │   ├── apache-vhost.conf       # Aponta DocumentRoot para public/
│   │   └── entrypoint.sh           # Inicializa o banco e inicia o Apache
│   ├── public/
│   │   ├── .htaccess               # Redireciona todas as requisições para index.php
│   │   └── index.php               # Front controller (único arquivo exposto via HTTP)
│   ├── src/
│   │   ├── autoload.php            # Autoloader PSR-4 nativo (spl_autoload_register)
│   │   ├── Bootstrap.php           # Composition Root (injeção manual das dependências)
│   │   ├── Routes.php              # Definição declarativa das rotas da API
│   │   ├── Config/
│   │   │   └── Config.php          # Leitura tipada de variáveis de ambiente
│   │   ├── Database/
│   │   │   └── Connection.php      # Fábrica de conexão PDO para PostgreSQL
│   │   ├── Domain/
│   │   │   ├── Produto.php         # Entidade imutável (readonly class)
│   │   │   ├── ValidationResult.php        # Value Object com dados normalizados e erros
│   │   │   ├── ProdutoValidatorInterface.php # Contrato de validação (ISP / DIP)
│   │   │   └── ProdutoValidator.php        # Regras de domínio (categorias, preços, estoque)
│   │   ├── Exception/
│   │   │   ├── HttpException.php           # Exceção base com status HTTP
│   │   │   ├── NotFoundException.php       # Recurso não encontrado (404)
│   │   │   ├── ValidationException.php     # Falha de validação por campo (422)
│   │   │   └── MethodNotAllowedException.php # Verbo HTTP não suportado (405 + Allow)
│   │   ├── Http/
│   │   │   ├── Cors.php            # Política de CORS desacoplada de efeitos colaterais
│   │   │   ├── ErrorHandler.php    # Tradutor único de exceções/PDOException para JSON
│   │   │   ├── ProdutoPresenter.php # Serialização da entidade Produto para o contrato JSON
│   │   │   ├── Request.php         # Abstração da requisição HTTP e parser JSON
│   │   │   ├── Response.php        # Objeto imutável de resposta HTTP
│   │   │   ├── ResponseEmitter.php # Emissor de status, cabeçalhos e corpo HTTP
│   │   │   └── Router.php          # Roteador com tipagem de parâmetros ({id:int}) e 405
│   │   ├── Repository/
│   │   │   ├── ProdutoRepository.php         # Interface de persistência (DIP / LSP)
│   │   │   └── PostgresProdutoRepository.php # Implementação PostgreSQL via PDO + RETURNING
│   │   ├── Service/
│   │   │   └── ProdutoService.php  # Casos de uso e regra de unicidade (categoria + nome)
│   │   └── Controller/
│   │       └── ProdutoController.php # Adaptação HTTP <-> ProdutoService
│   └── tests/
│       ├── assertivas.php          # Micro-framework de asserções sem dependências
│       ├── repositorioEmMemoria.php # Dublê em memória para testes rápidos e prova LSP
│       ├── contrato.php            # Suíte de contrato executada contra Memória e PostgreSQL
│       └── unidade.php             # Runner completo dos testes de unidade e contrato
└── frontend/
    ├── Dockerfile                  # httpd:2.4-alpine servindo public/
    ├── package.json                # Declaração de "type": "module" e script de teste Node
    ├── public/
    │   ├── index.html              # Estrutura semântica acessível
    │   ├── css/
    │   │   └── style.css           # Design System Dark Mode minimalista com CSS Variables
    │   └── js/
    │       ├── config.js           # URL base da API
    │       ├── api.js              # Cliente HTTP com fetch injetável e tratamento de ApiError
    │       ├── validador.js        # Validação instantânea no cliente e normalização monetária
    │       ├── ui.js               # Fachada de componentes visuais
    │       ├── app.js              # Orquestração de estado, filtro em tempo real e eventos
    │       └── ui/
    │           ├── mensagens.js    # Banner de notificações temporizadas
    │           ├── formulario.js   # Controle de modos (Cadastro/Edição) e erros por campo
    │           └── tabela.js       # Renderização segura via DOM API (prevenção contra XSS)
    └── tests/
        ├── assertivas.js           # Utilitários de asserção ES Modules
        └── rodar.js                # Suíte automatizada de validação, moeda e cliente HTTP
```

---

## 4. Contrato da API REST

Base URL: `http://localhost:8081`

| Método   | Rota              | Descrição                  | Status Sucesso   |
| -------- | ----------------- | -------------------------- | ---------------- |
| `GET`    | `/health`         | Health check da aplicação  | `200 OK`         |
| `GET`    | `/produtos`       | Lista todos os produtos    | `200 OK`         |
| `GET`    | `/produtos/{id}`  | Busca um produto pelo ID   | `200 OK`         |
| `POST`   | `/produtos`       | Cadastra um novo produto   | `201 Created`    |
| `PUT`    | `/produtos/{id}`  | Atualiza um produto        | `200 OK`         |
| `DELETE` | `/produtos/{id}`  | Remove um produto          | `204 No Content` |

### Exemplo de Payload (`POST` / `PUT`)

```json
{
  "categoria": "Eletrônicos",
  "nome": "Monitor Ultrawide 34\"",
  "descricao": "Painel IPS WQHD 144Hz com suporte ergonômico",
  "valor": 2899.90,
  "estoque": 14
}
```

### Resposta de Sucesso (`201 Created` / `200 OK`)

```json
{
  "data": {
    "id": 1,
    "categoria": "Eletrônicos",
    "nome": "Monitor Ultrawide 34\"",
    "descricao": "Painel IPS WQHD 144Hz com suporte ergonômico",
    "valor": 2899.9,
    "estoque": 14
  }
}
```

### Resposta de Erro Padronizada (`422 Unprocessable Entity`)

```json
{
  "error": {
    "code": "validation_error",
    "message": "Existem campos inválidos na requisição.",
    "fields": {
      "nome": "Já existe um produto com este nome nesta categoria.",
      "valor": "O valor deve ser maior que zero."
    }
  }
}
```

---

## 5. Regras de Negócio e Banco de Dados

### Validação Dupla (Cliente + Servidor)
* **`categoria`**: Obrigatória; deve pertencer à lista controlada (`Eletrônicos`, `Periféricos`, `Mobiliário`, `Áudio & Vídeo`, `Armazenamento`, `Redes`, `Acessórios`).
* **`nome`**: Obrigatório, entre **3 e 120 caracteres** (espaços excedentes são normalizados). Deve ser único dentro da mesma categoria (*case-insensitive*).
* **`descricao`**: Obrigatória, entre **10 e 500 caracteres**.
* **`valor`**: Numérico positivo maior que `0` até `9.999.999,99` (aceita vírgula ou ponto decimal).
* **`estoque`**: Número inteiro maior ou igual a `0` até `1.000.000`.

### Esquema PostgreSQL (`backend/database/schema.sql`)

```sql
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
```

Caso ocorra condição de corrida (*race condition*) na inserção simultânea de dois produtos idênticos na mesma categoria, o PostgreSQL dispara o código `SQLSTATE 23505`, capturado pelo `ErrorHandler` e convertido em `409 Conflict` (`produto_conflict`).

---

## 6. Suíte de Testes Automatizados

O projeto possui suítes próprias sem dependências externas, executadas via perfil `testes` do Docker Compose:

```bash
# Testes de unidade do domínio/serviço + Contrato LSP (EmMemoria e PostgreSQL)
docker compose --profile testes run --rm unidade

# Testes dos módulos ES do frontend (validação, moeda e cliente HTTP)
docker compose --profile testes run --rm frontend-testes
```

---

## 7. Aderência aos Princípios SOLID

| Princípio | Aplicação na Arquitetura |
| --------- | ------------------------ |
| **SRP** (*Single Responsibility*) | `ProdutoController` traduz HTTP; `ProdutoService` aplica regras de negócio; `PostgresProdutoRepository` isola o SQL; `ProdutoPresenter` define a saída JSON; `ErrorHandler` centraliza o mapeamento de exceções; no frontend, `formulario.js`, `tabela.js` e `mensagens.js` isolam cada componente visual. |
| **OCP** (*Open/Closed*) | `Router::map()` aceita novos verbos e parâmetros tipados sem alteração interna; a hierarquia de `HttpException` permite novos códigos sem alterar o fluxo principal. |
| **LSP** (*Liskov Substitution*) | `PostgresProdutoRepository` e `ProdutoRepositoryEmMemoria` implementam `ProdutoRepository` e passam exatamente pelos mesmos testes de contrato (`tests/contrato.php`), garantindo comportamentos idênticos de ordenação, busca *case-insensitive* e retorno. |
| **ISP** (*Interface Segregation*) | `ProdutoValidatorInterface` expõe apenas `validar()` e `ProdutoRepository` contém somente os 6 métodos utilizados pelo serviço. |
| **DIP** (*Dependency Inversion*) | `ProdutoService` depende exclusivamente das abstrações `ProdutoRepository` e `ProdutoValidatorInterface`. O `Bootstrap` atua como *Composition Root*, montando as implementações concretas e injetando o PDO de forma preguiçosa (*lazy factory*). No frontend, `criarProdutosApi` recebe `fetchImpl` por injeção de dependência. |