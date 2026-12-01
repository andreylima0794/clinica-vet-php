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
