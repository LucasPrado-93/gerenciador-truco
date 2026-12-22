<?php
require __DIR__ . '/../src/pagina.php';
$torneios = (new Campeonato(conectar()))->torneios();
topo('Torneios');
?>
<h1 class="h3 mb-3">Torneios</h1>
<form action="acoes.php" method="post" class="row g-2 mb-4">
  <?= campoToken() ?>
  <input type="hidden" name="acao" value="criar_torneio">
  <div class="col-sm"><input class="form-control" name="nome" maxlength="100" required aria-label="Nome do torneio" placeholder="Nome do torneio"></div>
  <div class="col-sm-auto"><button class="btn btn-success w-100">Criar torneio</button></div>
</form>

<?php if (!$torneios): ?>
  <p class="text-muted">Nenhum torneio ainda. Crie o primeiro acima.</p>
<?php endif; ?>
<ul class="list-group">
  <?php foreach ($torneios as $t): ?>
    <li class="list-group-item d-flex justify-content-between align-items-center">
      <a href="torneio.php?id=<?= (int) $t['id'] ?>"><?= e($t['name']) ?></a>
      <form action="acoes.php" method="post" onsubmit="return confirm('Excluir este torneio e todos os resultados?')">
        <?= campoToken() ?>
        <input type="hidden" name="acao" value="excluir_torneio">
        <input type="hidden" name="torneio" value="<?= (int) $t['id'] ?>">
        <button class="btn btn-sm btn-outline-danger">Excluir</button>
      </form>
    </li>
  <?php endforeach; ?>
</ul>
<?php rodape();
