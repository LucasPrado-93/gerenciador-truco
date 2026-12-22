<?php
// Regras do campeonato em mata-mata. Não conhece HTML: as páginas só chamam estes métodos.
class Campeonato
{
    public function __construct(private PDO $pdo)
    {
    }

    public function torneios(): array
    {
        return $this->pdo->query('SELECT * FROM tournaments ORDER BY id DESC')->fetchAll();
    }

    public function torneio(int $id): ?array
    {
        return $this->consultar('SELECT * FROM tournaments WHERE id = ?', [$id])[0] ?? null;
    }

    public function criarTorneio(string $nome): int
    {
        $this->executar('INSERT INTO tournaments (name) VALUES (?)', [$this->texto($nome, 100, 'nome do torneio')]);
        return (int) $this->pdo->lastInsertId();
    }

    public function excluirTorneio(int $id): void
    {
        $this->executar('DELETE FROM tournaments WHERE id = ?', [$id]);
    }

    public function times(int $torneio): array
    {
        return $this->consultar('SELECT * FROM teams WHERE tournament_id = ? ORDER BY id', [$torneio]);
    }

    public function criarTime(int $torneio, string $nome, string $jogadores = ''): int
    {
        $this->exigirNaoIniciado($torneio);
        $nome = $this->texto($nome, 100, 'nome do time');
        if ($this->consultar('SELECT id FROM teams WHERE tournament_id = ? AND name = ?', [$torneio, $nome])) {
            throw new DomainException('Já existe um time com esse nome neste torneio.');
        }
        $this->executar(
            'INSERT INTO teams (tournament_id, name, players) VALUES (?, ?, ?)',
            [$torneio, $nome, mb_substr(trim($jogadores), 0, 200)]
        );
        return (int) $this->pdo->lastInsertId();
    }

    public function excluirTime(int $torneio, int $time): void
    {
        $this->exigirNaoIniciado($torneio);
        $this->executar('DELETE FROM teams WHERE id = ? AND tournament_id = ?', [$time, $torneio]);
    }

    /**
     * Sorteia a primeira fase. Se o número de times não for 2, 4, 8, 16...,
     * alguns folgam na primeira fase para que nenhuma fase seguinte fique ímpar.
     */
    public function sortear(int $torneio): void
    {
        $this->exigirNaoIniciado($torneio);
        $times = array_column($this->times($torneio), 'id');
        if (count($times) < 2) {
            throw new DomainException('Cadastre pelo menos dois times antes do sorteio.');
        }
        shuffle($times);

        $vagas = 2;
        while ($vagas < count($times)) {
            $vagas *= 2;
        }
        $partidas = intdiv($vagas, 2);
        $folgas = $vagas - count($times);

        $jogos = [];
        for ($i = 0; $i < $partidas; $i++) {
            // Espalha as folgas pela chave, em vez de juntar todas no mesmo lado.
            $folga = intdiv(($i + 1) * $folgas, $partidas) > intdiv($i * $folgas, $partidas);
            $jogos[] = [array_pop($times), $folga ? null : array_pop($times)];
        }
        $this->gravarFase($torneio, 1, $jogos);
    }

    /** Partidas agrupadas por fase: [1 => [...], 2 => [...]]. */
    public function fases(int $torneio): array
    {
        $linhas = $this->consultar(
            'SELECT m.*, a.name AS team1, b.name AS team2
               FROM matches m
               JOIN teams a ON a.id = m.team1_id
               LEFT JOIN teams b ON b.id = m.team2_id
              WHERE m.tournament_id = ?
              ORDER BY m.round, m.position',
            [$torneio]
        );
        $fases = [];
        foreach ($linhas as $linha) {
            $fases[(int) $linha['round']][] = $linha;
        }
        return $fases;
    }

    public function registrarVencedor(int $torneio, int $partida, int $vencedor): void
    {
        $fases = $this->fases($torneio);
        foreach (end($fases) ?: [] as $jogo) {
            if ((int) $jogo['id'] !== $partida) {
                continue;
            }
            if ($jogo['team2_id'] === null) {
                throw new DomainException('Este time folgou e já está classificado.');
            }
            if (!in_array($vencedor, [(int) $jogo['team1_id'], (int) $jogo['team2_id']], true)) {
                throw new DomainException('O vencedor precisa ser um dos dois times da partida.');
            }
            $this->executar('UPDATE matches SET winner_id = ? WHERE id = ?', [$vencedor, $partida]);
            return;
        }
        throw new DomainException('Só dá para lançar resultado de partidas da fase atual.');
    }

    public function podeAvancar(int $torneio): bool
    {
        $fases = $this->fases($torneio);
        $atual = end($fases) ?: [];
        return count($atual) > 1 && !in_array(null, array_column($atual, 'winner_id'), true);
    }

    public function avancarFase(int $torneio): void
    {
        if (!$this->podeAvancar($torneio)) {
            throw new DomainException('Lance o resultado de todas as partidas antes de avançar.');
        }
        $fases = $this->fases($torneio);
        $vencedores = array_column(end($fases), 'winner_id');
        $this->gravarFase($torneio, array_key_last($fases) + 1, array_chunk($vencedores, 2));
    }

    /** Campeão, vice e semifinalistas, ou null enquanto a final não terminou. */
    public function podio(int $torneio): ?array
    {
        $fases = $this->fases($torneio);
        $final = end($fases) ?: [];
        if (count($final) !== 1 || $final[0]['winner_id'] === null) {
            return null;
        }
        $semifinal = $fases[array_key_last($fases) - 1] ?? [];
        return [
            'campeao'  => self::nome($final[0], true),
            'vice'     => self::nome($final[0], false),
            'terceiro' => array_values(array_filter(array_map(fn ($j) => self::nome($j, false), $semifinal))),
        ];
    }

    private static function nome(array $jogo, bool $vencedor): ?string
    {
        $time1Venceu = (int) $jogo['winner_id'] === (int) $jogo['team1_id'];
        return $time1Venceu === $vencedor ? $jogo['team1'] : $jogo['team2'];
    }

    private function gravarFase(int $torneio, int $fase, array $jogos): void
    {
        $this->pdo->beginTransaction();
        try {
            foreach ($jogos as $posicao => [$time1, $time2]) {
                $this->executar(
                    'INSERT INTO matches (tournament_id, round, position, team1_id, team2_id, winner_id)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [$torneio, $fase, $posicao, $time1, $time2, $time2 === null ? $time1 : null]
                );
            }
            $this->pdo->commit();
        } catch (Throwable $erro) {
            $this->pdo->rollBack();
            throw $erro;
        }
    }

    private function exigirNaoIniciado(int $torneio): void
    {
        if (!$this->torneio($torneio)) {
            throw new DomainException('Torneio não encontrado.');
        }
        if ($this->fases($torneio)) {
            throw new DomainException('O campeonato já começou: não dá mais para mudar os times.');
        }
    }

    private function texto(string $valor, int $limite, string $campo): string
    {
        $valor = trim($valor);
        if ($valor === '' || mb_strlen($valor) > $limite) {
            throw new DomainException("Preencha o $campo (até $limite letras).");
        }
        return $valor;
    }

    private function consultar(string $sql, array $valores): array
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($valores);
        return $consulta->fetchAll();
    }

    private function executar(string $sql, array $valores): void
    {
        $this->pdo->prepare($sql)->execute($valores);
    }
}
