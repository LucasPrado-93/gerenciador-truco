<?php
require __DIR__ . '/../src/pagina.php';
$campeonato = new Campeonato(conectar());
$id = (int) ($_GET['id'] ?? 0);
$torneio = $campeonato->torneio($id);
if (!$torneio) {
    http_response_code(404);
    topo('Não encontrado');
    echo '<p>Torneio não encontrado. <a href="index.php">Ver torneios</a></p>';
    rodape();
    exit;
}
$fases = $campeonato->fases($id);
$times = $campeonato->times($id);
$podio = $campeonato->podio($id);
$campos = campoToken() . '<input type="hidden" name="torneio" value="' . $id . '">';
topo($torneio['name']);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0"><?= e($torneio['name']) ?></h1>
  <a class="btn btn-outline-success" href="chaveamento.php?id=<?= $id ?>">Ver chaveamento</a>
</div>

<?php if ($podio): ?>
  <div class="alert alert-success">
    <p class="h4">🏆 Campeão: <?= e($podio['campeao']) ?></p>
    <p class="mb-0">Vice: <?= e($podio['vice']) ?><?php if ($podio['terceiro']): ?>. Semifinalistas: <?= e(implode(' e ', $podio['terceiro'])) ?><?php endif; ?></p>
  </div>
<?php endif; ?>

<?php if (!$fases): ?>
  <form action="acoes.php" method="post" class="row g-2 mb-3">
    <?= $campos ?>
    <input type="hidden" name="acao" value="criar_time">
    <div class="col-md"><input class="form-control" name="nome" maxlength="100" required aria-label="Nome do time" placeholder="Nome do time"></div>
    <div class="col-md"><input class="form-control" name="jogadores" maxlength="200" aria-label="Jogadores" placeholder="Jogadores (opcional)"></div>
    <div class="col-md-auto"><button class="btn btn-success w-100">Adicionar time</button></div>
  </form>
  <ul class="list-group mb-3">
    <?php foreach ($times as $t): ?>
      <li class="list-group-item d-flex justify-content-between align-items-center">
        <span><?= e($t['name']) ?> <small class="text-muted"><?= e($t['players']) ?></small></span>
        <form action="acoes.php" method="post">
          <?= $campos ?>
          <input type="hidden" name="acao" value="excluir_time">
          <input type="hidden" name="time" value="<?= (int) $t['id'] ?>">
          <button class="btn btn-sm btn-outline-danger">Remover</button>
        </form>
      </li>
    <?php endforeach; ?>
  </ul>
  <form action="acoes.php" method="post">
    <?= $campos ?>
    <input type="hidden" name="acao" value="sortear">
    <button class="btn btn-warning" <?= count($times) < 2 ? 'disabled' : '' ?>>Sortear partidas (<?= count($times) ?> times)</button>
  </form>
<?php endif; ?>

<?php foreach (array_reverse($fases, true) as $numero => $jogos): $atual = $numero === array_key_last($fases); ?>
  <section class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h2 class="h5 mb-0"><?= e(nomeDaFase(count($jogos))) ?></h2>
      <?php if ($atual && $campeonato->podeAvancar($id)): ?>
        <form action="acoes.php" method="post">
          <?= $campos ?>
          <input type="hidden" name="acao" value="avancar">
          <button class="btn btn-sm btn-success">Avançar fase</button>
        </form>
      <?php endif; ?>
    </div>
    <ul class="list-group list-group-flush">
      <?php foreach ($jogos as $j): ?>
        <li class="list-group-item">
          <?php if ($j['team2_id'] === null): ?>
            <?= e($j['team1']) ?> <span class="badge text-bg-secondary">folga</span>
          <?php else: ?>
            <form action="acoes.php" method="post" class="d-flex flex-wrap gap-2 align-items-center">
              <?= $campos ?>
              <input type="hidden" name="acao" value="vencedor">
              <input type="hidden" name="partida" value="<?= (int) $j['id'] ?>">
              <?php foreach (['team1', 'team2'] as $i => $lado): $venceu = $j['winner_id'] !== null && (int) $j['winner_id'] === (int) $j["{$lado}_id"]; ?>
                <?php if ($i): ?><span>x</span><?php endif; ?>
                <button name="vencedor" value="<?= (int) $j["{$lado}_id"] ?>" <?= $atual ? '' : 'disabled' ?>
                  class="btn <?= $venceu ? 'btn-success' : 'btn-outline-secondary' ?>"><?= e($j[$lado]) ?><?= $venceu ? ' ✓' : '' ?></button>
              <?php endforeach; ?>
            </form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php endforeach; ?>
<?php if ($fases && !$podio): ?><p class="text-muted">Toque no time que venceu. Dá para corrigir até avançar de fase.</p><?php endif; ?>
<?php rodape();
