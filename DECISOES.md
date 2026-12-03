# Registro de decisões — Trabalho 3 (API Laravel)

## 1. Objetivo

Este documento registra as decisões técnicas e de organização do Trabalho 3 da Clínica Vet:
a construção de uma API em Laravel, no mesmo tema dos Trabalhos 1 e 2, para que sistemas
de terceiros possam se conectar à clínica.

Cada decisão traz o que foi escolhido, as alternativas consideradas e o motivo da escolha.
Responsável pelas decisões: **Andrey Felipe de Lima**, com revisão da equipe.

### Ponto de partida

O projeto do T2 é um site em PHP puro: os controllers devolvem HTML, o login usa sessão
e as rotas aceitam apenas GET e POST. O T3 exige Laravel e respostas em JSON, então a API
foi construída do zero, reaproveitando do T2:

- a estrutura do banco (`schema.sql`), convertida em migrations;
- as regras de validação de tutor, animal e consulta, convertidas em Form Requests;
- os perfis de usuário (admin, atendente, veterinario) e os relacionamentos entre entidades.

## 2. Organização do trabalho

| Decisão | Alternativas | Motivo |
|---|---|---|
| Andrey: base do projeto, autenticação, usuários, erros e documentação. Davi: tutores, animais, consultas e testes HTTP | Dividir por camada (um faz models, outro controllers) | Cada integrante entrega um conjunto completo e consegue explicá-lo na apresentação |
| Frentes independentes: formato de resposta combinado antes e rotas do domínio sem autenticação até a integração | Davi aguardar a base do Andrey | Os dois trabalham em paralelo, sem bloqueio |
| Projeto Laravel na pasta `api/` do mesmo repositório | Repositório novo | T1, T2 e T3 ficam no mesmo histórico, mostrando a evolução |
| Uma branch por integrante (`Andrey`, `Davi`), integração por pull request na `main` | Todos commitando na `main` | O histórico mostra a contribuição de cada um |

## 3. Arquitetura

| Decisão | Alternativas | Motivo |
|---|---|---|
| MySQL, banco `clinica_vet_api` | SQLite (padrão do Laravel) | Coerência com T1/T2 e sem misturar dados com o T2 |
| Migrations no lugar do `schema.sql` | Importar SQL manualmente | Exigência do enunciado; banco criado com um comando |
| Rotas apenas em `routes/api.php`, com `apiResource` | Rotas escritas uma a uma | Gera as rotas de GET, POST, PUT e DELETE de forma padronizada |
| Validação com Form Requests | `$request->validate()` dentro do controller | Controller mais limpo; continua a ideia dos Validators por entidade do T2 |
| Resposta padrão `status`, `message`, `data`/`errors` (trait `ApiResponse`) | Cada controller responde de um jeito | Quem consome a API sempre sabe onde estão os dados e os erros |
| Tratamento global de erros em JSON (401, 403, 404, 422, 500) | Comportamento padrão do Laravel | Evita respostas em HTML e mantém o formato único |
| Tabela `users` padrão do Laravel, acrescida de `perfil` e `ativo` | Tabela `usuarios` em português | A autenticação do Laravel e o Sanctum esperam a tabela `users` |
| Relacionamentos Eloquent: Tutor → Animais → Consultas → Veterinário | Consultas SQL manuais | Permite devolver dados relacionados numa única resposta |

## 4. Segurança

| Decisão | Alternativas | Motivo |
|---|---|---|
| Autenticação por token com Laravel Sanctum | Sessão, como no T1/T2 | A API é usada por outros sistemas, sem navegador; cada requisição se identifica sozinha pelo cabeçalho `Authorization` |
| Senha com cast `hashed` e em `$hidden` | Hash manual no controller | A senha nunca é gravada em texto puro nem aparece no JSON |
| `$fillable` em todos os models | `$guarded = []` | Impede *mass assignment* (ex.: enviar `"perfil":"admin"` na requisição) |
| Sem rota `/register` pública; apenas admin cria usuários | Cadastro aberto | Numa clínica, quem concede acesso é o administrador |
| Middleware de perfil, respondendo 403 a quem não é admin | Verificação dentro de cada controller | A regra fica em um único lugar |
| Tokens com validade e revogados no logout | Token sem expiração | Limita o dano caso um token vaze |
| Mensagem genérica "Credenciais inválidas" no login | Informar se o erro foi no e-mail ou na senha | Não revela quais e-mails estão cadastrados |
| SoftDeletes em usuários | Exclusão definitiva | Veterinário com consultas não pode sumir do histórico |

## 5. Testes, entrega e registro contínuo

| Decisão | Alternativas | Motivo |
|---|---|---|
| Coleção de testes no Insomnia, exportada em `api/tests-http/` | Apenas testes manuais | Exigência do enunciado; qualquer pessoa importa e reproduz os testes |
| Testes automatizados da autenticação com `php artisan test` | Somente o cliente HTTP | Garante que login, 401 e 403 continuam funcionando a cada mudança |
| Seeder com usuário admin de teste | Criar o admin manualmente | A API fica utilizável logo após a instalação |
| Instalação validada em um clone limpo antes da entrega | Testar só na máquina de desenvolvimento | Confirma que a documentação é suficiente |
| Testes automatizados com SQLite em memória | Usar o MySQL também nos testes | Os testes rodam rápido e não apagam os dados do banco de desenvolvimento |

## 6. Decisões tomadas durante a implementação

| Decisão | Alternativas | Motivo |
|---|---|---|
| Laravel 13 (versão estável atual) | Versões anteriores | Suporte ativo e compatível com o PHP 8.5 do ambiente |
| Limite de 5 tentativas de login por minuto (resposta 429) | Sem limite | Dificulta ataques de força bruta contra senhas |
| Rotas de usuários em português (`/api/usuarios`) | `/api/users` | Mesmo padrão das rotas de tutores, animais e consultas |
| Rota `/api/veterinarios` liberada para qualquer usuário autenticado | Atendente pedir a lista ao admin | O agendamento de consultas precisa saber quais veterinários existem |
| Admin não pode excluir, inativar nem rebaixar a própria conta | Permitir | Evita que o sistema fique sem nenhum administrador |
| Inativar ou excluir um usuário revoga todos os tokens dele | Esperar o token expirar | O acesso é cortado imediatamente |
| Login de usuário inativo responde 403, só depois de a senha conferir | Mesma mensagem de credenciais inválidas | Informa o motivo apenas a quem provou ser o dono da conta |
| Senha com no mínimo 8 caracteres, contendo letras e números | Apenas tamanho mínimo | Senhas mais difíceis de adivinhar |
| JSON com acentos sem escape (`JSON_UNESCAPED_UNICODE`) | Padrão do PHP (`ã`) | Respostas legíveis no cliente HTTP e na apresentação |
| Exigir PHP 8.4+ no `composer.json` e na documentação | Regerar o `composer.lock` para PHP 8.3 | O lock já trava Laravel 13.45 e Symfony 8, que pedem PHP 8.4.1; declarar a versão certa evita que a instalação falhe sem explicação |
| Raiz `/` responde em JSON e a view `welcome` foi removida | Manter a página padrão do Laravel | O projeto é somente API: nenhuma rota devolve HTML |
| Coleção do Insomnia com uma pasta de usuários e sessão, usando um token de admin separado (`token_admin`) | Testar usuários só no PHPUnit | A lista de testes no cliente HTTP passa a cobrir todas as rotas, inclusive `/me`, `/logout` e o 403 por perfil |
| Validar os filtros das listagens (trait `ValidaFiltros`) | Usar os filtros como chegam na query string | Um filtro enviado como lista (ex.: `?nome[]=a`) causava erro 500; agora responde 422 no formato padrão, com a mensagem do filtro inválido |
| Front-end do T3 como cópia do site do T2 em `frontend/` | Alterar o site do T2 para usar a API | O T2 já foi entregue e avaliado; a cópia mantém o original intacto e mostra a API sendo usada por um sistema "de terceiros" |
| No front-end, trocar apenas a camada de dados (repositórios → `ApiClient`) | Reescrever as telas | Os repositórios do T2 já isolavam o acesso ao banco; trocando só essa camada, controllers, views e entidades ficaram praticamente iguais |
| Validação feita só pela API; o front-end mostra os erros 422 em cada campo | Manter também os Validators do T2 no front-end | Uma única fonte das regras: nada passa sem a validação da API, e as duas não ficam desatualizadas entre si |
| Token do Sanctum guardado na sessão PHP do front-end | Guardar o token num cookie do navegador | O token nunca chega ao navegador; o usuário só tem o cookie de sessão do front-end |
| Token expirado ou revogado (401) leva de volta ao login com aviso | Mostrar uma página de erro | O usuário entende o que aconteceu e só precisa entrar de novo |

## 7. Pendências conhecidas

| Ponto | Situação |
|---|---|
| Listagens sem paginação | Aceitável para o volume de uma clínica; seria trocar `get()` por `paginate()` |
| Conflito de horário verificado só na validação | Duas requisições simultâneas poderiam passar; um índice único não serve porque consultas canceladas liberam o horário |
| Tutores, animais e consultas liberados para qualquer perfil | Escolha do grupo: o atendente e o veterinário também trabalham com esses cadastros |

Novas decisões tomadas durante o desenvolvimento devem ser acrescentadas neste documento,
no mesmo formato (decisão, alternativas, motivo).
