# Gerenciador de campeonato de truco

Sistema em PHP e MySQL para organizar um campeonato de truco em mata-mata: cadastra os times, sorteia as partidas, registra os vencedores e mostra o chaveamento ao vivo.

## O que ele faz

- Vários torneios, cada um com seus times e resultados
- Sorteio com qualquer número de times: quando não fecha a chave, alguns folgam na primeira fase
- Lançamento do vencedor com um toque, com correção até a fase ser encerrada
- Página de chaveamento para telão ou celular, atualizada a cada 5 segundos
- Campeão, vice e semifinalistas no fim
- Regras do truco limpo

## Tecnologias

PHP 8 (PDO, sem framework) · MySQL ou MariaDB · Bootstrap 5 · JavaScript

## Rodar no computador

Precisa de PHP 8.1 ou mais novo, com `pdo_mysql` e `mbstring`, e de um banco vazio chamado `truco`.

```bash
export TRUCO_USER=seu_usuario
export TRUCO_PASS=sua_senha
php instalar.php
php -S localhost:8000 -t public
```

No Windows (PowerShell), use `$env:TRUCO_USER = "seu_usuario"` no lugar do `export`.

Para outro servidor ou nome de banco, defina também `TRUCO_DSN`, por exemplo `mysql:host=localhost;dbname=outro;charset=utf8mb4`. Depois abra http://localhost:8000.

## Testes

```bash
php tests/campeonato_test.php
```

Simulam campeonatos inteiros de 2 a 33 times e conferem as situações que devem ser recusadas, como avançar sem todos os resultados. Usam SQLite em memória (`pdo_sqlite`), então não precisam do MySQL.

## Como o código está dividido

| Arquivo | Função |
|---|---|
| `src/Campeonato.php` | Regras do campeonato, separadas das telas |
| `src/db.php` | Conexão e criação das tabelas |
| `src/pagina.php` | Sessão, topo e funções usadas nas telas |
| `public/` | Telas e recebimento dos formulários |
| `schema.sql` | Tabelas do banco |

## Limite conhecido

Não tem login: quem abre o endereço consegue lançar resultados. Foi pensado para rodar no computador do organizador. Para colocar na internet, é preciso proteger as telas de administração.

## Sobre o projeto

A primeira versão é de 2025. Em dezembro de 2026 revisei o código com apoio de inteligência artificial (Claude Code): corrigi o sorteio com número ímpar de times, separei os torneios, protegi os formulários e escrevi os testes.
