<?php
// Rode com: php tests/campeonato_test.php
// Usa SQLite em memória, ou o banco de TRUCO_DSN se a variável estiver definida.
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/Campeonato.php';

if (!getenv('TRUCO_DSN')) {
    putenv('TRUCO_DSN=sqlite::memory:');
}
$pdo = conectar();
criarTabelas($pdo);
$c = new Campeonato($pdo);

function confere(bool $ok, string $descricao): void
{
    if (!$ok) {
        fwrite(STDERR, "FALHOU: $descricao\n");
        exit(1);
    }
}

function recusa(callable $acao, string $descricao): void
{
    try {
        $acao();
    } catch (DomainException) {
        return;
    }
    confere(false, $descricao);
}

function novoTorneio(Campeonato $c, int $times): int
{
    $id = $c->criarTorneio("Copa de $times times");
    for ($i = 1; $i <= $times; $i++) {
        $c->criarTime($id, "Time $i");
    }
    return $id;
}

// De 2 a 33 times: todo time joga ou folga uma vez na 1ª fase, e sai um campeão.
for ($n = 2; $n <= 33; $n++) {
    $id = novoTorneio($c, $n);
    $c->sortear($id);
    $fase1 = $c->fases($id)[1];
    $sorteados = array_filter(array_merge(array_column($fase1, 'team1_id'), array_column($fase1, 'team2_id')));
    confere(count($sorteados) === $n && count(array_unique($sorteados)) === $n, "$n times: todos entram uma vez");

    $disputadas = 0;
    do {
        $fases = $c->fases($id);
        foreach (end($fases) as $jogo) {
            if ($jogo['team2_id'] === null) {
                confere(array_key_last($fases) === 1, "$n times: folga só na 1ª fase");
                continue;
            }
            $lados = [(int) $jogo['team1_id'], (int) $jogo['team2_id']];
            $c->registrarVencedor($id, (int) $jogo['id'], $lados[array_rand($lados)]);
            $disputadas++;
        }
        $avanca = $c->podeAvancar($id);
        if ($avanca) {
            $c->avancarFase($id);
        }
    } while ($avanca);
    confere($disputadas === $n - 1, "$n times: mata-mata tem n-1 partidas");
    $podio = $c->podio($id);
    confere($podio !== null && $podio['campeao'] !== $podio['vice'], "$n times: tem campeão e vice");
}

// Recusas
$a = novoTorneio($c, 4);
recusa(fn () => $c->criarTime($a, 'Time 1'), 'nome repetido');
recusa(fn () => $c->criarTime($a, '   '), 'nome vazio');
recusa(fn () => $c->avancarFase($a), 'avançar antes do sorteio');
$c->sortear($a);
recusa(fn () => $c->sortear($a), 'sortear duas vezes');
recusa(fn () => $c->criarTime($a, 'Atrasado'), 'time depois do sorteio');
recusa(fn () => $c->avancarFase($a), 'avançar sem resultados');
[$j1, $j2] = $c->fases($a)[1];
recusa(fn () => $c->registrarVencedor($a, (int) $j1['id'], (int) $j2['team1_id']), 'vencedor de outra partida');
$c->registrarVencedor($a, (int) $j1['id'], (int) $j1['team1_id']);
$c->registrarVencedor($a, (int) $j1['id'], (int) $j1['team2_id']); // correção
$c->registrarVencedor($a, (int) $j2['id'], (int) $j2['team1_id']);
$c->avancarFase($a);
recusa(fn () => $c->registrarVencedor($a, (int) $j1['id'], (int) $j1['team1_id']), 'mudar fase encerrada');
confere($c->fases($a)[2][0]['team1_id'] == $j1['team2_id'], 'vale o resultado corrigido');
confere($c->podio($a) === null, 'sem pódio antes da final');

// Torneios não se misturam, e excluir um não mexe no outro.
$b = novoTorneio($c, 2);
confere($c->fases($b) === [], 'torneio novo começa sem partidas');
$c->excluirTorneio($b);
confere($c->times($b) === [] && count($c->times($a)) === 4, 'exclusão só do torneio certo');

echo "ok: todos os testes passaram\n";
