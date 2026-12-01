# Clínica Vet — API (Trabalho 3)

API REST em Laravel 13 para que sistemas de terceiros se conectem à Clínica Vet.
Todas as respostas são em JSON e as rotas (exceto o login) exigem token de acesso
gerado pelo Laravel Sanctum.

## Requisitos

- PHP 8.3 ou superior, com as extensões `pdo_mysql`, `mbstring`, `openssl` e `sqlite3` (esta última só para os testes automatizados)
- Composer 2
- MySQL 8 (ou MariaDB 10.6+)
- Um cliente HTTP: Insomnia, Postman ou Thunder Client

## Instalação

```bash
git clone https://github.com/andreylima0794/clinica-vet-php.git
cd clinica-vet-php/api
composer install
cp .env.example .env
php artisan key:generate
```

Crie o banco no MySQL:

```sql
CREATE DATABASE clinica_vet_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Ajuste no `.env` o usuário e a senha do MySQL (`DB_USERNAME` e `DB_PASSWORD`) e rode:

```bash
php artisan migrate --seed
php artisan serve
```

A API fica disponível em `http://localhost:8000/api`.

### Configurações do `.env`

| Variável | Para que serve | Padrão |
|---|---|---|
| `DB_DATABASE` | Nome do banco | `clinica_vet_api` |
| `DB_USERNAME` / `DB_PASSWORD` | Acesso ao MySQL | `root` / vazio |
| `SANCTUM_EXPIRATION` | Validade do token, em minutos | `480` (8 horas) |

## Usuários de teste

Criados pelo `php artisan migrate --seed`. A senha de todos é `senha1234`.

| E-mail | Perfil |
|---|---|
| `admin@clinica.test` | admin |
| `atendente@clinica.test` | atendente |
| `vet@clinica.test` | veterinario |
| `vet2@clinica.test` | veterinario |

## Como autenticar

1. Faça `POST /api/login` com e-mail e senha:
   ```json
   { "email": "admin@clinica.test", "password": "senha1234" }
   ```
2. Copie o `token` da resposta.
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
| 401 | Sem token, token inválido/expirado ou credenciais inválidas |
| 403 | Autenticado, mas sem permissão (perfil) ou usuário inativo |
| 404 | Registro ou rota inexistente |
| 422 | Dados inválidos |
| 429 | Mais de 5 tentativas de login por minuto |

## Rotas

### Autenticação

| Método | Rota | Descrição | Acesso |
|---|---|---|---|
| POST | `/api/login` | Gera o token | Público |
| GET | `/api/me` | Usuário dono do token | Autenticado |
| POST | `/api/logout` | Revoga o token atual | Autenticado |

### Usuários

| Método | Rota | Descrição | Acesso |
|---|---|---|---|
| GET | `/api/usuarios?nome=&perfil=&ativo=` | Lista com filtros | admin |
| POST | `/api/usuarios` | Cria | admin |
| GET | `/api/usuarios/{id}` | Mostra um | admin |
| PUT | `/api/usuarios/{id}` | Atualiza (parcial) | admin |
| DELETE | `/api/usuarios/{id}` | Remove (exclusão lógica) | admin |
| GET | `/api/veterinarios` | Veterinários ativos | Autenticado |

Campos de `POST /api/usuarios`: `name`, `email`, `password`, `password_confirmation`,
`perfil` (`admin`, `atendente` ou `veterinario`) e `ativo` (opcional).

### Tutores, animais e consultas

Em desenvolvimento na frente do Davi (branch `Davi`). As rotas ficarão dentro do grupo
protegido por token em `routes/api.php`.

## Testes automatizados

Os testes usam SQLite em memória e não alteram o banco MySQL:

```bash
php artisan test
```

Cobrem login, logout, token expirado, limite de tentativas, permissões por perfil (401/403),
validações (422), exclusão lógica e o formato padrão dos erros.

## Estrutura principal

```
app/Http/Controllers/Api/   AuthController, UsuarioController
app/Http/Requests/          validações (Form Requests)
app/Http/Middleware/        VerificaPerfil (perfil:admin)
app/Models/                 User (+ models do domínio)
app/Traits/ApiResponse.php  padrão de resposta JSON
bootstrap/app.php           tratamento global de erros em JSON
database/migrations/        estrutura do banco
database/seeders/           usuários de teste
routes/api.php              rotas da API
tests/Feature/              testes automatizados
```
