<?php
// Recebe todos os formulários. Só aceita POST com o token da sessão (proteção contra CSRF).
require __DIR__ . '/../src/pagina.php';

$token = $_POST['token'] ?? '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($token) || !hash_equals($_SESSION['token'], $token)) {
    http_response_code(403);
    exit('Pedido inválido. Volte, atualize a página e tente de novo.');
}

$campo = fn (string $nome): string => is_string($_POST[$nome] ?? null) ? $_POST[$nome] : '';
$campeonato = new Campeonato(conectar());
$torneio = (int) $campo('torneio');
$acao = $campo('acao');

try {
    match ($acao) {
        'criar_torneio'   => $torneio = $campeonato->criarTorneio($campo('nome')),
        'excluir_torneio' => $campeonato->excluirTorneio($torneio),
        'criar_time'      => $campeonato->criarTime($torneio, $campo('nome'), $campo('jogadores')),
        'excluir_time'    => $campeonato->excluirTime($torneio, (int) $campo('time')),
        'sortear'         => $campeonato->sortear($torneio),
        'vencedor'        => $campeonato->registrarVencedor($torneio, (int) $campo('partida'), (int) $campo('vencedor')),
        'avancar'         => $campeonato->avancarFase($torneio),
        default           => throw new DomainException('Ação desconhecida.'),
    };
} catch (DomainException $erro) {
    $_SESSION['aviso'] = $erro->getMessage();
}

header('Location: ' . ($acao === 'excluir_torneio' || !$torneio ? 'index.php' : "torneio.php?id=$torneio"));
