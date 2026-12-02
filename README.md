# Nosso Blog — Projeto Final de Programação Web I (2026/2027)

Aplicação web completa de **Blog e Painel Administrativo (Backoffice)** desenvolvida em **PHP 8.6 puro** (Programação Orientada a Objetos), **PostgreSQL 17**, **HTML5**, **CSS3** e **JavaScript vanilla**, com ambiente totalmente gerido via **Docker**.

---

## Equipa e Turma

- **Turma:** LCC3N
- **Grupo:**
  - Carlos Marques
  - Edgar Dikenge
  - Miguel Caála
  - Octávio Crafter

---

## Descrição Geral

O projeto implementa um portal de blog público alinhado com o desenho de interface definido em `./ui` e um backoffice administrativo com a mesma linguagem visual, permitindo gerir conteúdos, utilizadores, papéis, permissões e configurações gerais da plataforma.

### Funcionalidades Principais

#### Área Pública
- Listagem de artigos em grelha responsiva (3 colunas em desktop, 1 coluna em dispositivos móveis) com carregamento progressivo (*Load More*).
- Pesquisa de artigos e filtros por categoria, etiqueta (*tag*) e autor.
- Página de detalhe do artigo com leitura formatada, tempo estimado de leitura, partilha de ligação (*copy link*) e secção de comentários.
- Seletor de idioma com suporte completo a **Português (pt-AO / AO90)**, **Inglês (en)** e **Francês (fr)**.

#### Backoffice (Painel Administrativo)
- Autenticação segura (`/login`, `/register`, `/logout`) com sessões protegidas, proteção CSRF e suporte opcional a *remember-me*.
- Painel inicial (`/admin`) com métricas gerais e atalhos filtrados consoante as permissões do utilizador autenticado.
- **Gestão do Blog (CRUD):**
  - **Artigos:** criação, edição, eliminação, estados (rascunho/publicado), carregamento de imagem de capa com pré-visualização, geração automática de *slug* e sanitização de HTML.
  - **Categorias e Etiquetas:** criação, edição inline e eliminação.
  - **Comentários:** moderação (aprovar, rejeitar, eliminar) e pesquisa.
- **Gestão de Utilizadores e Controlo de Acessos (RBAC):**
  - **Utilizadores:** listagem, criação, edição, carregamento de avatar, ativação/desativação e proteção contra eliminação própria ou do último administrador ativo.
  - **Papéis e Permissões:** criação e edição de papéis (*roles*) com matriz de permissões granulares agrupadas por módulo.
- **Configurações:** gestão persistente de parâmetros do sítio (nome do blog, descrição, idioma por defeito, artigos por página, registo público ativo/inativo e moderação de comentários).

---

## Aspetos Técnicos e Critérios Considerados

### 1. Arquitetura e Boas Práticas
- **PHP 8.6 Puro e POO:** código escrito integralmente em inglês, com `strict_types=1`, autoloading PSR-4 próprio e separação clara de responsabilidades seguindo os princípios **SOLID**, **KISS** e **DRY**.
- **Camadas do Sistema:**
  - `src/Core/` — núcleo da aplicação (roteamento, contentor de dependências, ligação PDO à base de dados, migrador, sessão, CSRF, tradutor e motor de vistas).
  - `src/Domain/` — entidades de domínio e enumerações (*enums*).
  - `src/Repository/` — interfaces e implementações PDO com consultas preparadas (*prepared statements*).
  - `src/Service/` — regras de negócio, autenticação, autorização RBAC, carregamento de ficheiros e sanitização de conteúdo.
  - `src/Http/` — controladores públicos e administrativos, pedido/resposta HTTP e *middlewares* de autenticação, permissões e CSRF.

### 2. Interatividade e Validação
- **JavaScript Funcional:**
  - Validação de formulários no cliente (`public/assets/js/form-validation.js`) com a API padrão *Constraint Validation*, intercetando submissões inválidas, validando correspondência de palavras-passe no registo e atualizando os erros em tempo real ao corrigir os campos.
  - Carregamento assíncrono de artigos (*Load More* via `fetch`), menu móvel acessível, pré-visualização de imagens, geração automática de *slugs*, confirmações de ações destrutivas e gestão da matriz de permissões (`public/assets/js/blog.js` e `public/assets/js/admin.js`).
- **Validação no Servidor:** todas as entradas são novamente validadas e sanitizadas em PHP antes de qualquer operação na base de dados.

### 3. Acessibilidade e Usabilidade
- Ligação de salto direto para o conteúdo principal (*skip link*).
- Navegação por teclado com indicador de foco visível (`:focus-visible` e anel de foco nos campos de formulário).
- Etiquetas `<label for="...">` explicitamente associadas a todos os campos de formulário.
- Estados de erro assinalados com `aria-invalid="true"`, `aria-describedby` e `role="alert"`, além de atributos `aria-expanded`, `aria-controls` e `aria-busy` nos elementos interativos.
- Mensagens de erro e confirmação claras e traduzidas nos três idiomas disponíveis.

### 4. Qualidade Técnica, Segurança e Normas W3C
- Estrutura HTML5 semântica (`<header>`, `<nav>`, `<main>`, `<article>`, `<aside>`, `<footer>`) e CSS3 organizado por variáveis de desenho (`tokens.css`, `public.css`, `admin.css`).
- Proteção contra **XSS** (escapamento sistemático nas vistas e filtragem HTML nos artigos), **SQL Injection** (PDO com parâmetros vinculados), **CSRF** (validação de token em todos os pedidos POST) e execução indevida de ficheiros carregados (restrição no Nginx em `/uploads/` e validação MIME por `finfo`).

---

## Estrutura de Ficheiros

```text
nosso_blog/
├── config/                 # Configurações da aplicação e definição de rotas
├── database/
│   ├── migrations/         # Esquema inicial da base de dados PostgreSQL
│   └── seeds/              # Dados iniciais (papéis, permissões, utilizadores e artigos)
├── docker/
│   ├── nginx/              # Configuração do servidor web Nginx
│   └── php/                # Dockerfile PHP 8.6-FPM e script de arranque
├── public/
│   ├── index.php           # Ponto de entrada único (Front Controller)
│   └── assets/
│       ├── css/            # Tokens de desenho, estilos públicos e do backoffice
│       ├── js/             # Scripts de interatividade e validação de formulários
│       └── images/         # Capas e avatares de exemplo
├── resources/
│   └── lang/               # Catálogos de tradução (pt-AO.php, en.php, fr.php)
├── src/                    # Código-fonte PHP orientado a objetos
├── templates/              # Vistas e layouts HTML5 (área pública, autenticação e admin)
├── ui/                     # Referências visuais do projeto
└── docker-compose.yml      # Orquestração dos serviços (web, php, db)
```

---

## Como Executar o Projeto

### Pré-requisitos
- [Docker](https://www.docker.com/) e Docker Compose instalados e em execução.

### Arranque com Docker
Na raiz do projeto, execute:

```bash
docker compose up -d --build
```

Este comando irá:
1. Construir a imagem **PHP 8.6-FPM Alpine** com as extensões necessárias (`pdo_pgsql`, `intl`, `gd`, `mbstring`).
2. Iniciar o servidor **PostgreSQL 17** e aguardar até estar disponível.
3. Iniciar o servidor **Nginx** na porta `80` (ou na porta definida na variável `APP_PORT`).
4. Executar automaticamente as migrações e os dados iniciais (*seeds*) na base de dados durante o arranque.

### Endereços de Acesso
- **Blog Público:** `http://localhost/`
- **Iniciar Sessão:** `http://localhost/login`
- **Painel Administrativo:** `http://localhost/admin`

### Contas Iniciais (Seed)

| Papel | E-mail | Palavra-passe |
| :--- | :--- | :--- |
| Administrador | `admin@nossoblog.test` | `Admin@2026!` |
| Editor | `editor@nossoblog.test` | `Editor@2026!` |
| Autor | `kiluanji@nossoblog.test` | `Author@2026!` |
| Leitor | `reader@nossoblog.test` | `Reader@2026!` |

### Parar os Contentores
Para parar o ambiente sem apagar os dados da base de dados:

```bash
docker compose down
```

Para parar e repor a base de dados do zero (removendo o volume `pg_data`):

```bash
docker compose down -v
```
