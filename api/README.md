# Clínica Vet — API (Trabalho 3)

API REST em Laravel 13 para que sistemas de terceiros se conectem à Clínica Vet.
Todas as respostas são em JSON e as rotas (exceto o login) exigem token de acesso
gerado pelo Laravel Sanctum.

## Requisitos

- **PHP 8.4 ou superior**, com as extensões `pdo_mysql`, `mbstring`, `openssl` e `pdo_sqlite`
  (esta última só para os testes automatizados). As dependências travadas no `composer.lock`
  (Laravel 13.45 e Symfony 8) não instalam em PHP 8.3.
- Composer 2
- MySQL 8 (ou MariaDB 10.6+)
- Um cliente HTTP para os testes manuais. Usamos o **Insomnia**; veja [tests-http/README.md](tests-http/README.md).

## Instalação

```bash
git clone https://github.com/andreylima0794/clinica-vet-php.git
cd clinica-vet-php/api
composer install
cp .env.example .env
php artisan key:generate
```

No Windows (PowerShell ou CMD), use `copy .env.example .env` no lugar do `cp`.

Crie o banco no MySQL:

```sql
CREATE DATABASE clinica_vet_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Ajuste no `.env` o usuário e a senha do MySQL (`DB_USERNAME` e `DB_PASSWORD`) e rode:

```bash
php artisan migrate --seed
php artisan serve
```

A API fica disponível em `http://localhost:8000/api`. Abrir `http://localhost:8000` no navegador
mostra apenas uma mensagem em JSON indicando onde a API está: o projeto não tem telas HTML.

Para recriar o banco do zero com os dados de exemplo: `php artisan migrate:fresh --seed`.

### Configurações do `.env`

| Variável | Para que serve | Padrão |
|---|---|---|
| `DB_DATABASE` | Nome do banco | `clinica_vet_api` |
| `DB_USERNAME` / `DB_PASSWORD` | Acesso ao MySQL | `root` / vazio |
| `SANCTUM_EXPIRATION` | Validade do token, em minutos (0 = sem expiração) | `480` (8 horas) |

## Dados de exemplo

Criados pelo `php artisan migrate --seed`. A senha de todos os usuários é `senha1234`.

| E-mail | Perfil |
|---|---|
| `admin@clinica.test` | admin |
| `atendente@clinica.test` | atendente |
| `vet@clinica.test` | veterinario |
| `vet2@clinica.test` | veterinario |

Também são criados 4 tutores, 6 animais e 6 consultas. A lista com os IDs está em
[tests-http/README.md](tests-http/README.md#dados-de-exemplo-seeders).

## Como autenticar

1. Faça `POST /api/login` com e-mail e senha:
   ```json
   { "email": "admin@clinica.test", "password": "senha1234" }
   ```
2. Copie o `data.token` da resposta.
3. Envie em todas as outras requisições os cabeçalhos:
   ```
   Authorization: Bearer <token>
   Accept: application/json
   ```

## Padrão de resposta

```json
{ "status": "success", "message": "Usuário criado com sucesso.", "data": { } }
{ "status": "error", "message": "Dados inválidos.", "errors": { "email": ["Este e-mail já está cadastrado."] } }
```

| Código | Quando |
|---|---|
| 200 / 201 | Sucesso / registro criado |
| 401 | Sem token, token inválido/expirado/revogado ou credenciais inválidas |
| 403 | Autenticado, mas sem permissão (perfil) ou usuário inativo |
| 404 | Registro ou rota inexistente |
| 405 | Método HTTP não aceito na rota |
| 409 | Exclusão bloqueada por registros dependentes (tutor com animais, animal com consultas) |
| 422 | Dados inválidos |
| 429 | Mais de 5 tentativas de login por minuto |
| 500 | Erro interno (detalhes só no log, nunca na resposta) |

## Rotas

Todas com o prefixo `/api`. Exceto o login, todas exigem o token.

### Autenticação

| Método | Rota | Descrição | Acesso |
|---|---|---|---|
| POST | `/login` | Gera o token | Público |
| GET | `/me` | Usuário dono do token | Autenticado |
| POST | `/logout` | Revoga o token atual | Autenticado |

### Usuários

| Método | Rota | Descrição | Acesso |
|---|---|---|---|
| GET | `/usuarios?nome=&perfil=&ativo=` | Lista com filtros | admin |
| POST | `/usuarios` | Cria | admin |
| GET | `/usuarios/{id}` | Mostra um | admin |
| PUT | `/usuarios/{id}` | Atualiza (parcial) | admin |
| DELETE | `/usuarios/{id}` | Remove (exclusão lógica) | admin |
| GET | `/veterinarios` | Veterinários ativos (para agendar consultas) | Autenticado |

Campos: `name`, `email`, `password`, `password_confirmation`, `perfil` (`admin`, `atendente` ou
`veterinario`) e `ativo` (opcional, padrão `true`). Senha com no mínimo 8 caracteres, letras e números.

### Tutores

| Método | Rota | Descrição | Acesso |
|---|---|---|---|
| GET | `/tutores?nome=&cpf=` | Lista com filtros e a quantidade de animais (`animais_count`) | Autenticado |
| POST | `/tutores` | Cria | Autenticado |
| GET | `/tutores/{id}` | Mostra um, com os animais | Autenticado |
| PUT | `/tutores/{id}` | Atualiza (parcial) | Autenticado |
| DELETE | `/tutores/{id}` | Remove (409 se tiver animais) | Autenticado |

Campos: `nome`, `cpf` (validado pelos dígitos verificadores, único), `telefone` (opcional), `cep`,
`logradouro`, `numero`, `complemento` (opcional), `bairro`, `cidade` e `estado` (sigla da UF).
O CPF é gravado só com números, o CEP como `00000-000` e a UF em maiúsculas.

### Animais

| Método | Rota | Descrição | Acesso |
|---|---|---|---|
| GET | `/animais?nome=&especie=&tutor_id=` | Lista com filtros e o tutor de cada animal | Autenticado |
| POST | `/animais` | Cria | Autenticado |
| GET | `/animais/{id}` | Mostra um, com o tutor e o histórico de consultas | Autenticado |
| PUT | `/animais/{id}` | Atualiza (parcial) | Autenticado |
| DELETE | `/animais/{id}` | Remove (409 se tiver consultas) | Autenticado |

Campos: `tutor_id`, `nome`, `especie`, `raca` (opcional), `data_nascimento` (opcional, `AAAA-MM-DD`,
não pode ser futura) e `peso` (opcional, maior que zero). A resposta traz a `idade` calculada.

### Consultas

| Método | Rota | Descrição | Acesso |
|---|---|---|---|
| GET | `/consultas?status=&veterinario_id=&animal_id=&data_inicio=&data_fim=` | Lista com filtros, com animal, tutor e veterinário | Autenticado |
| POST | `/consultas` | Agenda | Autenticado |
| GET | `/consultas/{id}` | Mostra uma | Autenticado |
| PUT | `/consultas/{id}` | Atualiza (parcial), inclusive para marcar como realizada ou cancelada | Autenticado |
| DELETE | `/consultas/{id}` | Remove | Autenticado |

Campos: `animal_id`, `veterinario_id` (usuário com perfil veterinario e ativo), `data_hora`
(`AAAA-MM-DD HH:MM`), `status` (`agendada`, `realizada` ou `cancelada`; padrão `agendada`) e
`observacoes` (opcional). Regras: uma consulta agendada não pode ficar no passado, e o mesmo
veterinário não pode ter duas consultas não canceladas no mesmo horário.

## Testes

### Cliente HTTP (Insomnia)

A coleção exportada está em [`tests-http/clinica-vet-insomnia.json`](tests-http/clinica-vet-insomnia.json),
com 56 requisições de sucesso e de erro para todas as rotas. Como importar, a ordem de execução e a
lista completa de testes (rota, dados enviados e resultado esperado) estão em
[tests-http/README.md](tests-http/README.md).

### Testes automatizados (PHPUnit)

Os testes usam SQLite em memória e não alteram o banco MySQL:

```bash
php artisan test
```

São 57 testes em `tests/Feature/`, cobrindo login, logout, token expirado, limite de tentativas,
permissões por perfil (401/403), CRUD e validações de usuários, tutores, animais e consultas (422),
conflito de horário, bloqueios de exclusão (409), exclusão lógica, filtros inválidos (422) e o formato padrão dos erros.

## Estrutura principal

```
routes/api.php                     todas as rotas da API
routes/web.php                     só a raiz "/", que responde em JSON
app/Http/Controllers/Api/          AuthController, UsuarioController, TutorController,
                                   AnimalController, ConsultaController
app/Http/Requests/                 validações (Form Requests) por recurso
app/Http/Middleware/VerificaPerfil restringe rotas por perfil (perfil:admin)
app/Rules/Cpf.php                  regra de validação de CPF
app/Models/                        User, Tutor, Animal, Consulta (relacionamentos e casts)
app/Traits/ApiResponse.php         padrão de resposta JSON
bootstrap/app.php                  tratamento global de erros em JSON e alias do middleware
config/sanctum.php                 validade do token
database/migrations/               estrutura do banco
database/seeders/                  dados de exemplo
tests/Feature/                     testes automatizados
tests-http/                        coleção do Insomnia e lista de testes
```
