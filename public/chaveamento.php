<?php
// Página para o público (telão ou celular). Atualiza sozinha a cada 5 segundos.
require __DIR__ . '/../src/pagina.php';
$campeonato = new Campeonato(conectar());
$id = (int) ($_GET['id'] ?? 0);
$torneio = $campeonato->torneio($id);
if (!$torneio) {
    http_response_code(404);
}
$fases = $campeonato->fases($id);
$podio = $campeonato->podio($id);
topo($torneio ? 'Chaveamento' : 'Não encontrado');
?>
<h1 class="h3 mb-3"><?= e($torneio['name'] ?? 'Torneio não encontrado') ?></h1>
<div id="chaveamento">
  <?php if ($podio): ?><p class="h4 text-success">🏆 Campeão: <?= e($podio['campeao']) ?></p><?php endif; ?>
  <?php if ($torneio && !$fases): ?><p class="text-muted">As partidas ainda não foram sorteadas.</p><?php endif; ?>
  <div class="chave">
    <?php foreach ($fases as $jogos): ?>
      <section class="fase">
        <h2><?= e(nomeDaFase(count($jogos))) ?></h2>
        <div class="jogos">
        <?php foreach ($jogos as $j): ?>
          <div class="jogo">
            <?php foreach (['team1', 'team2'] as $lado): ?>
              <?php if ($j["{$lado}_id"] === null): ?>
                <div class="folga">folga</div>
              <?php else: ?>
                <div class="<?= $j['winner_id'] !== null && (int) $j['winner_id'] === (int) $j["{$lado}_id"] ? 'venceu' : '' ?>"><?= e($j[$lado]) ?></div>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  </div>
</div>
<script>
  setInterval(async () => {
    try {
      const resposta = await fetch(location.href);
      if (!resposta.ok) return;
      const pagina = new DOMParser().parseFromString(await resposta.text(), 'text/html');
      document.getElementById('chaveamento').replaceWith(pagina.getElementById('chaveamento'));
    } catch { /* sem rede: tenta de novo na próxima volta */ }
  }, 5000);
</script>
<?php rodape();
