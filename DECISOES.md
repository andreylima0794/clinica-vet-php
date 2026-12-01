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
