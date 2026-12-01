# Testes HTTP — Insomnia

Coleção com **39 requisições** cobrindo login, tutores, animais e consultas:
casos de sucesso e casos de erro (validação 422, conflito 409, não encontrado 404 e sem token 401).

- Arquivo: `clinica-vet-insomnia.json` (exportação do Insomnia, formato v4)
- Cliente usado: [Insomnia](https://insomnia.rest)

## Antes de testar

Os testes usam os IDs dos dados de exemplo, então comece com o banco recém-criado:

```bash
cd api
php artisan migrate:fresh --seed
php artisan serve
```

> `migrate:fresh` apaga e recria todas as tabelas. Rode de novo sempre que quiser repetir a coleção do zero
> (algumas requisições excluem ou alteram registros).

## Como importar

1. Abra o Insomnia e clique em **Import** (ou menu **Application → Import**).
2. Escolha **File** e selecione `api/tests-http/clinica-vet-insomnia.json`.
3. A coleção **Clínica Vet API (T3)** aparece com as pastas *0. Autenticação*, *1. Tutores*, *2. Animais* e *3. Consultas*.

## Como usar

1. Rode primeiro **0. Autenticação → 01. Login**. O token da resposta é usado automaticamente
   por todas as outras requisições (variável `token` do ambiente).
2. Rode as requisições na ordem em que aparecem: cada uma tem na descrição o resultado esperado.

Se a API não estiver em `http://localhost:8000`, altere `base_url` em **Base Environment**
(ícone de engrenagem ao lado do nome do ambiente).

Se o token não for preenchido sozinho, copie o `data.token` da resposta do login e cole no lugar
do valor de `token` em **Base Environment**.

## Dados de exemplo (seeders)

| Tabela | IDs | Observação |
|---|---|---|
| Usuários | 1 admin, 2 atendente, 3 e 4 veterinários | senha de todos: `senha1234` |
| Tutores | 1 João, 2 Maria, 3 Carlos, 4 Fernanda | Carlos (3) não tem animais |
| Animais | 1 Rex, 2 Mimi, 3 Thor, 4 Pipoca, 5 Luna, 6 Bob | Pipoca (4) não tem consultas |
| Consultas | 1 a 3 agendadas, 4 e 5 realizadas, 6 cancelada | datas relativas ao dia do seed |

## Lista de testes

Todas as rotas, exceto o login, enviam `Authorization: Bearer <token>` e `Accept: application/json`.
Base: `http://localhost:8000/api`.

### 0. Autenticação

| # | Requisição | Método e rota | Corpo (JSON) | Esperado |
|---|---|---|---|---|
| 1 | Login (gera o token) | `POST /login` | `{"email": "atendente@clinica.test", "password": "senha1234"}` | 200 com `data.token` |
| 2 | Listar tutores SEM token | `GET /tutores` | — | 401 Não autenticado |

### 1. Tutores

| # | Requisição | Método e rota | Corpo (JSON) | Esperado |
|---|---|---|---|---|
| 1 | Listar tutores | `GET /tutores` | — | 200, 4 tutores com `animais_count` |
| 2 | Filtrar por nome | `GET /tutores?nome=Maria` | — | 200, só Maria Oliveira |
| 3 | Mostrar tutor com seus animais | `GET /tutores/1` | — | 200, João da Silva com Rex e Mimi |
| 4 | Criar tutor (válido) | `POST /tutores` | `{"nome": "Ana Souza", "cpf": "321.654.987-91", "telefone": "(42) 99876-5432", "cep": "84015-110", "logradouro": "Rua Balduíno Taques", "numero": "300", "complemento": "Sala 2", "bairro": "Centro", "cidade": "Ponta Grossa", "estado": "pr"}` | 201; CPF salvo como `32165498791` e UF `PR` |
| 5 | Criar com CPF inválido | `POST /tutores` | `{"nome": "Ana Souza", "cpf": "111.111.111-11", "telefone": "(42) 99876-5432", "cep": "84015-110", "logradouro": "Rua Balduíno Taques", "numero": "300", "complemento": "Sala 2", "bairro": "Centro", "cidade": "Ponta Grossa", "estado": "pr"}` | 422, `errors.cpf`: CPF inválido. |
| 6 | Criar com CPF repetido | `POST /tutores` | `{"nome": "Ana Souza", "cpf": "529.982.247-25", "telefone": "(42) 99876-5432", "cep": "84015-110", "logradouro": "Rua Balduíno Taques", "numero": "300", "complemento": "Sala 2", "bairro": "Centro", "cidade": "Ponta Grossa", "estado": "pr"}` | 422, `errors.cpf`: já existe tutor com esse CPF |
| 7 | Criar sem os campos obrigatórios | `POST /tutores` | `{}` | 422, erros em nome, cpf, cep, logradouro, numero, bairro, cidade e estado |
| 8 | Criar com UF e CEP inválidos | `POST /tutores` | `{"nome": "Ana Souza", "cpf": "741.852.963-55", "telefone": "(42) 99876-5432", "cep": "123", "logradouro": "Rua Balduíno Taques", "numero": "300", "complemento": "Sala 2", "bairro": "Centro", "cidade": "Ponta Grossa", "estado": "XX"}` | 422, erros em estado e cep |
| 9 | Atualizar telefone (parcial) | `PUT /tutores/1` | `{"telefone": "(42) 98765-4321"}` | 200, só o telefone muda |
| 10 | Excluir tutor que tem animais | `DELETE /tutores/1` | — | 409, tutor possui animais |
| 11 | Excluir tutor sem animais | `DELETE /tutores/3` | — | 200, Carlos Pereira excluído |
| 12 | Mostrar tutor inexistente | `GET /tutores/999` | — | 404 Recurso não encontrado. |

### 2. Animais

| # | Requisição | Método e rota | Corpo (JSON) | Esperado |
|---|---|---|---|---|
| 1 | Listar animais | `GET /animais` | — | 200, 6 animais com o tutor de cada um |
| 2 | Filtrar por espécie | `GET /animais?especie=Gato` | — | 200, Mimi e Luna |
| 3 | Mostrar animal com consultas | `GET /animais/3` | — | 200, Thor com tutor e histórico de consultas |
| 4 | Criar animal (válido) | `POST /animais` | `{"tutor_id": 2, "nome": "Nina", "especie": "Cachorro", "raca": "Poodle", "data_nascimento": "2024-02-10", "peso": 6.4}` | 201, com `idade` calculada |
| 5 | Criar com peso negativo | `POST /animais` | `{"tutor_id": 2, "nome": "Nina", "especie": "Cachorro", "raca": "Poodle", "data_nascimento": "2024-02-10", "peso": -3}` | 422, `errors.peso`: maior que zero |
| 6 | Criar com nascimento no futuro | `POST /animais` | `{"tutor_id": 2, "nome": "Nina", "especie": "Cachorro", "raca": "Poodle", "data_nascimento": "2099-01-01", "peso": 6.4}` | 422, `errors.data_nascimento`: não pode ser no futuro |
| 7 | Criar com tutor inexistente | `POST /animais` | `{"tutor_id": 999, "nome": "Nina", "especie": "Cachorro", "raca": "Poodle", "data_nascimento": "2024-02-10", "peso": 6.4}` | 422, `errors.tutor_id`: Tutor não encontrado. |
| 8 | Atualizar peso (parcial) | `PUT /animais/1` | `{"peso": 19.2}` | 200, peso `19.20` |
| 9 | Excluir animal que tem consultas | `DELETE /animais/3` | — | 409, animal possui consultas |
| 10 | Excluir animal sem consultas | `DELETE /animais/4` | — | 200, Pipoca excluído |

### 3. Consultas

| # | Requisição | Método e rota | Corpo (JSON) | Esperado |
|---|---|---|---|---|
| 1 | Listar consultas | `GET /consultas` | — | 200, 6 consultas com animal, tutor e veterinário |
| 2 | Filtrar por status | `GET /consultas?status=agendada` | — | 200, só as agendadas |
| 3 | Filtrar por veterinário e período | `GET /consultas?veterinario_id=3&data_inicio=2020-01-01&data_fim=2035-12-31` | — | 200, consultas do Dr. Carlos |
| 4 | Mostrar consulta | `GET /consultas/1` | — | 200 |
| 5 | Agendar consulta (válida) | `POST /consultas` | `{"animal_id": 1, "veterinario_id": 3, "data_hora": "2030-01-10 10:00", "observacoes": "Consulta de rotina."}` | 201, status `agendada` |
| 6 | Agendar no MESMO horário e veterinário | `POST /consultas` | `{"animal_id": 1, "veterinario_id": 3, "data_hora": "2030-01-10 10:00", "observacoes": "Consulta de rotina."}` | 422, `errors.data_hora`: veterinário já tem consulta nesse horário |
| 7 | Mesmo horário com OUTRO veterinário | `POST /consultas` | `{"animal_id": 1, "veterinario_id": 4, "data_hora": "2030-01-10 10:00", "observacoes": "Consulta de rotina."}` | 201 (sem conflito) |
| 8 | Agendar no passado | `POST /consultas` | `{"animal_id": 1, "veterinario_id": 3, "data_hora": "2020-01-10 10:00", "observacoes": "Consulta de rotina."}` | 422, agendada não pode ser no passado |
| 9 | Usuário que não é veterinário | `POST /consultas` | `{"animal_id": 1, "veterinario_id": 2, "data_hora": "2030-01-11 10:00", "observacoes": "Consulta de rotina."}` | 422, `errors.veterinario_id` |
| 10 | Data em formato errado | `POST /consultas` | `{"animal_id": 1, "veterinario_id": 3, "data_hora": "10/01/2030 10h", "observacoes": "Consulta de rotina."}` | 422, `errors.data_hora`: use AAAA-MM-DD HH:MM |
| 11 | Marcar como realizada | `PUT /consultas/1` | `{"status": "realizada", "observacoes": "Vacina aplicada."}` | 200, status `realizada` |
| 12 | Cancelar consulta | `PUT /consultas/2` | `{"status": "cancelada"}` | 200, status `cancelada` |
| 13 | Status inválido | `PUT /consultas/3` | `{"status": "adiada"}` | 422, `errors.status` |
| 14 | Excluir consulta | `DELETE /consultas/6` | — | 200 |
| 15 | Mostrar consulta inexistente | `GET /consultas/999` | — | 404 |

## Testes automatizados (PHPUnit)

Os mesmos cenários também são testados em PHP, sem precisar do Insomnia:

```bash
php artisan test --filter="Tutor|Animal|Consulta|RotasProtegidas"
```
