# Clínica Vet — Front-end consumindo a API (Trabalho 3)

Cópia do site do Trabalho 2, adaptada para **não acessar o banco de dados**: todas as telas
buscam e gravam os dados pela API do Trabalho 3 (pasta [`../api`](../api)), usando o token do
Laravel Sanctum. O site original do T2, na raiz do repositório, não foi alterado.

Serve como exemplo de um "sistema de terceiros" conectado à API, que é o cenário do enunciado,
e permite testar a API pelo navegador, sem Insomnia ou Postman.

## Como funciona

```
Navegador ──► frontend (PHP, sessão) ──HTTP + JSON──► api (Laravel) ──► MySQL
               guarda o token na sessão   Authorization: Bearer <token>
```

| No T2 | Neste front-end |
|---|---|
| `Database` + PDO acessam o MySQL | `ApiClient` faz requisições HTTP (cURL) para a API |
| Repositórios executam SQL | Repositórios chamam as rotas da API e devolvem as mesmas entidades |
| Validators conferem os dados | A API valida; os erros 422 voltam para o formulário, campo a campo |
| Login confere a senha com `password_verify` | Login chama `POST /api/login` e guarda o token na sessão |
| Logout destrói a sessão | Logout chama `POST /api/logout` (revoga o token) e destrói a sessão |

Views, entidades, rotas e o layout com Bootstrap são os mesmos do T2.

Situações tratadas:

- **Token expirado ou revogado (401):** a sessão é encerrada e o usuário volta ao login com o aviso "Sua sessão expirou".
- **Sem permissão (403):** mostra a página 403, igual ao T2.
- **API fora do ar:** o login mostra "Não foi possível conectar à API"; nas demais telas aparece a página 500 com o mesmo aviso.

## Requisitos

- PHP 8.1+ com a extensão `curl`
- Composer
- A API do Trabalho 3 instalada e rodando (veja [api/README.md](../api/README.md))

## Instalação

```bash
cd frontend
composer install
cp config/config.example.php config/config.php
```

Em `config/config.php`, confira o endereço da API (padrão `http://127.0.0.1:8000/api`).

## Executando

Em um terminal, suba a API:

```bash
cd api
php artisan serve
```

Em outro terminal, suba o front-end numa porta diferente:

```bash
cd frontend
php -S localhost:8080 -t public
```

Acesse `http://localhost:8080` e entre com um dos usuários de teste da API
(senha `senha1234`): `admin@clinica.test`, `atendente@clinica.test`, `vet@clinica.test`.

## Telas

| Tela | Rotas da API usadas |
|---|---|
| Login / Sair | `POST /api/login`, `POST /api/logout` |
| Usuários (só admin): listar, cadastrar, editar, ativar/inativar | `GET/POST/PUT /api/usuarios` |
| Tutores: listar, cadastrar, editar | `GET/POST/PUT /api/tutores` |
| Animais: listar, cadastrar, editar | `GET/POST/PUT /api/animais`, `GET /api/tutores` |
| Consultas: listar com filtros, agendar, editar | `GET/POST/PUT /api/consultas`, `GET /api/veterinarios`, `GET /api/animais` |

As telas mantêm as funcionalidades do T2, que não tinha exclusão. As rotas `DELETE` da API
são testadas pela coleção do Insomnia e pelos testes automatizados.
