# Arena Society — Gestão de Quadras Esportivas

Projeto integrador Back-End desenvolvido em Laravel para administrar times, catálogo de produtos e serviços e reservas de quadras. A aplicação inclui painel web em Blade e API protegida com Laravel Sanctum.

**Integrantes:** Pietro, F. Scalfi e Murilo
**Projeto Laravel:** [`arena-society/`](arena-society/)

## 1. Estrutura do Projeto

O código da aplicação está na pasta `arena-society/`. As principais partes seguem a organização padrão do Laravel:

- `app/Models/` — modelos `Time`, `Produto`, `Agendamento` e `User`.
- `app/Http/Controllers/` — controladores do painel e da API.
- `app/Http/Requests/` — validação dos formulários e reservas.
- `app/Http/Resources/` — formato das respostas da API.
- `database/migrations/` — tabelas, relacionamentos e ajustes dos nomes do domínio.
- `database/seeders/` — dados de demonstração e conta administrativa local.
- `resources/views/` — páginas Blade do login e painel.
- `routes/web.php` e `routes/api.php` — rotas do site e da API.

## 2. Preparação do Ambiente

Requisitos: PHP 8.3 ou superior, Composer, Node.js e PostgreSQL 16 ou superior.

No terminal, entre na pasta da aplicação e instale as dependências:

```bash
cd arena-society
composer install
npm install
```

Crie o arquivo de ambiente. No Windows PowerShell, use `Copy-Item`:

```powershell
Copy-Item .env.example .env
```

Configure no `.env` a conexão do PostgreSQL (`DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD`) e defina uma senha local para `SENHA_ADMIN_SEMEADURA`. Gere a chave da aplicação:

```bash
php artisan key:generate
```

O `.env` contém configurações privadas e não deve ser enviado ao Git.

## 3. Modelos e Banco de Dados

O domínio da aplicação usa nomes em português: `times`, `produtos`, `agendamentos` e `itens_agendamento`. As migrations criam as tabelas e seus relacionamentos; o seeder adiciona dados de demonstração e a conta administrativa.

Para criar as tabelas e inserir os dados iniciais:

```bash
php artisan migrate --seed
```

O usuário de demonstração é `admin@arenasociety.com` e a senha local padrão é `admin102030` (configurada em `SENHA_ADMIN_SEMEADURA`). Altere essa senha antes de usar o sistema fora do ambiente local.

## 4. Controladores e Validação

Os controladores recebem as requisições e coordenam as ações da aplicação. As regras de validação ficam em Form Requests, como `SalvarTimeRequest`, `SalvarProdutoRequest` e `SalvarAgendamentoRequest`.

O agendamento valida disponibilidade da quadra e estoque dos itens; o valor da locação é calculado automaticamente conforme a duração da reserva.

## 5. Rotas do Site e da API

As rotas web ficam em `routes/web.php`. O painel exige login; a tela de acesso está em `/login`.

A API fica em `routes/api.php`. O login (`POST /api/login`) retorna um token Sanctum. As demais rotas da API exigem esse token no cabeçalho `Authorization: Bearer <token>`.

| Método | Endpoint | Ação |
|---|---|---|
| POST | `/api/login` | Entrar e obter token |
| GET, POST | `/api/times` | Listar ou cadastrar times |
| GET, PUT/PATCH, DELETE | `/api/times/{time}` | Consultar, atualizar ou excluir time |
| GET, POST | `/api/produtos` | Listar ou cadastrar itens do catálogo |
| GET, PUT/PATCH, DELETE | `/api/produtos/{produto}` | Consultar, atualizar ou excluir item |
| GET, POST | `/api/agendamentos` | Listar ou criar reservas |
| GET, DELETE | `/api/agendamentos/{agendamento}` | Consultar ou cancelar reserva |
| PATCH | `/api/agendamentos/{agendamento}/status` | Atualizar status da reserva |
| POST | `/api/logout` | Revogar o token atual |

## 6. Interface Blade

As páginas estão em `resources/views/`. O painel permite cadastrar, editar, buscar e excluir times e itens do catálogo, além de criar, editar e cancelar reservas. A edição permite alterar time, quadra, data, horário, duração, status, extras e observações; o total e o estoque são recalculados ao salvar. Cancelar remove a reserva e devolve os itens de estoque. Os formulários usam proteção CSRF e validação no servidor.

## 7. Inicialização e Inspeção

Compile os arquivos de interface e inicie o servidor local:

```bash
npm run build
php artisan serve
```

Acesse `http://127.0.0.1:8000/login` para entrar e `http://127.0.0.1:8000` para abrir o painel. Para conferir as rotas e informações da aplicação, use:

```bash
php artisan route:list
php artisan about
```

## 8. Roteiro de Verificação

1. Abra `/login` e confira as instruções da conta de demonstração.
2. Entre usando `admin@arenasociety.com` e a senha local `admin102030`.
3. No painel, confira os dados iniciais e cadastre um time ou item do catálogo.
4. Crie uma reserva futura e confira o cálculo da locação e dos itens adicionais.
5. Tente reservar o mesmo horário e quadra para conferir a validação de conflito.
6. Confira as rotas da API com `php artisan route:list`.
7. Importe [`arena-society/postman/Arena-Society.postman_collection.json`](arena-society/postman/Arena-Society.postman_collection.json), informe a senha local na variável `password` e faça login para testar as chamadas autenticadas.

Para detalhes de regras, exemplos de requisição e configuração da API, consulte o [README da aplicação](arena-society/README.md).
