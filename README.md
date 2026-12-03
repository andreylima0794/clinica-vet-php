# Clínica Vet — Sistema de Gestão de Clínica Veterinária

Trabalhos 1, 2 e 3 da disciplina de PHP — UTFPR.

## Integrantes

| Nome | RA | Usuário nos commits |
|---|---|---|
| Andrey Felipe de Lima | 1554760 | Andrey Felipe de Lima |
| Davi | 2663910 | DMB29 |

## Trabalho 3 — API em Laravel

API REST, na pasta [`api/`](api/), para que sistemas de terceiros se conectem à Clínica Vet.
Usa o mesmo tema dos Trabalhos 1 e 2: usuários, tutores, animais e consultas.

- **Tecnologias:** PHP 8.4+, Laravel 13, Laravel Sanctum (tokens), MySQL, PHPUnit e Insomnia.
- **Instalação, configuração e rotas:** [api/README.md](api/README.md).
- **Testes no cliente HTTP (Insomnia):** coleção exportada em
  [api/tests-http/clinica-vet-insomnia.json](api/tests-http/clinica-vet-insomnia.json), com as
  instruções de importação e a lista de testes (rotas, dados e resultado esperado) em
  [api/tests-http/README.md](api/tests-http/README.md).
- **Testes automatizados:** `php artisan test` dentro de `api/` (57 testes).
- **Decisões técnicas:** registradas em [DECISOES.md](DECISOES.md), com as alternativas e o motivo de cada uma.
- **Front-end consumindo a API:** na pasta [`frontend/`](frontend/), uma cópia do site do T2 que não
  acessa o banco e faz tudo pela API, com o token do Sanctum. Permite testar a API pelo navegador.
  Instalação e funcionamento em [frontend/README.md](frontend/README.md). O site original do T2 não foi alterado.

### Como os requisitos foram atendidos

| Requisito | Onde está |
|---|---|
| Rotas exclusivamente para API | `api/routes/api.php` (o `routes/web.php` só responde JSON na raiz) |
| Controllers com validação na gravação e na atualização | `api/app/Http/Controllers/Api/` e `api/app/Http/Requests/` (Form Requests de Store e Update) |
| Models com relacionamentos e propriedades protegidas | `api/app/Models/` (`$fillable`, senha em `$hidden` e com hash, SoftDeletes) |
| Migrations | `api/database/migrations/` |
| POST, PUT, GET e DELETE | `Route::apiResource` para usuários, tutores, animais e consultas |
| Autenticação | Laravel Sanctum: `POST /api/login` gera o token, enviado no cabeçalho `Authorization: Bearer` |
| Padrão de resposta JSON | `api/app/Traits/ApiResponse.php` e tratamento global de erros em `api/bootstrap/app.php` |

### Atividades de cada integrante (T3)

| Integrante | Atividades desenvolvidas |
|---|---|
| Andrey | Criação e configuração do projeto Laravel; migration e model de usuários (perfil, ativo, senha protegida, soft delete); autenticação por token com Sanctum (login, logout, me, expiração e limite de tentativas); padrão de resposta JSON e tratamento global de erros; middleware de perfil; CRUD de usuários com validação; seeders de usuários; testes automatizados da autenticação e dos usuários; documentação da API e registro de decisões. |
| Davi | Migrations e models de tutores, animais e consultas com relacionamentos; regra personalizada de CPF; Form Requests de tutor, animal e consulta (inclusive conflito de horário do veterinário e consulta no passado); controllers com CRUD e filtros; seeders de tutores, animais e consultas; testes automatizados do domínio; coleção de testes do Insomnia. |

O trabalho foi feito em branches separadas (`Andrey` e `Davi`) e integrado na `main` por pull requests.

### Particularidades, limitações e bugs conhecidos

- **Versão do PHP:** é preciso PHP 8.4 ou superior. As dependências do `composer.lock` (Laravel 13.45 e
  Symfony 8) não instalam em PHP 8.3.
- **Permissões:** a gestão de usuários é exclusiva do perfil admin. Tutores, animais e consultas podem
  ser gerenciados por qualquer usuário autenticado (admin, atendente ou veterinário).
- **Sem paginação:** as listagens devolvem todos os registros que atendem aos filtros. Para o volume de
  uma clínica isso é suficiente, mas seria o próximo passo numa versão maior.
- **Conflito de horário:** é verificado na validação da requisição. Duas requisições exatamente
  simultâneas para o mesmo veterinário e horário poderiam passar, porque o banco não tem índice único
  para isso (consultas canceladas precisam poder repetir o horário).
- **Coleção do Insomnia:** usa os IDs dos dados de exemplo, então deve ser executada com o banco
  recém-criado (`php artisan migrate:fresh --seed`) e na ordem indicada. Em versões recentes do
  Insomnia a importação pode trazer o ambiente vazio ou trocar os IDs das requisições de login; os
  sintomas e a correção estão em [api/tests-http/README.md](api/tests-http/README.md#se-a-coleção-falhar-logo-após-importar).
- **Bugs conhecidos:** nenhum até a entrega. O único encontrado (horário duplicado não detectado no
  SQLite por causa do formato da data) foi corrigido no commit `13fb2e6`.

---

## Trabalhos 1 e 2 — Aplicação web em PHP puro

Aplicação web em PHP 8+ (sem framework), na raiz do repositório, para gestão de uma clínica
veterinária: cadastro de tutores, animais, consultas e usuários do sistema, com autenticação por
sessão e arquitetura MVC.

### Tecnologias
- PHP 8+
- MySQL / MariaDB
- Bootstrap 5 (via CDN)
- PDO com prepared statements
- Composer com autoload PSR-4
- Monolog para registro de erros

### Estrutura do projeto
```
public/         index.php (front controller), css/, js/
app/Controllers/
app/Entities/   Usuario, Tutor, Animal, Consulta (objetos de domínio com propriedades tipadas)
app/Repositories/ acesso ao banco via PDO, retornando entidades
app/Validators/ validação de formulário de cada entidade
app/Views/
app/Core/       Router, Database, Controller base, Repository base, Validator, Auth
config/         config.php (não versionado) baseado em config.example.php
database/       schema.sql, seed.sql
docs/           INSTALACAO.md
api/            Trabalho 3 (API em Laravel)
```

### Atividades de cada integrante (T1 e T2)

| Integrante | Atividades desenvolvidas |
|---|---|
| Andrey | Estrutura MVC (Router, Database, Controller base), autenticação com sessão, CRUD de usuários, controle de perfis, tratamento de erros, Monolog, URL transparente no Router e documentação de instalação. |
| Davi | **T1:** Validator, layout Bootstrap, CRUD de tutores, CRUD de animais, agendamento de consultas, filtros de listagem e mensagens de feedback.<br>**T2:** entidades OOP de Tutor, Animal e Consulta; repositórios com classe base abstrata; validação extraída dos controllers para classes por entidade; URL transparente nas rotas de tutores, animais e consultas. |

### Instalação
Veja [docs/INSTALACAO.md](docs/INSTALACAO.md).

### Relatório técnico
Veja [docs/RELATORIO_T2.pdf](docs/RELATORIO_T2.pdf) para a descrição das mudanças,
dos arquivos novos e da verificação dos requisitos do Trabalho 2. A versão editável
da documentação está em [docs/RELATORIO_T2.html](docs/RELATORIO_T2.html).
