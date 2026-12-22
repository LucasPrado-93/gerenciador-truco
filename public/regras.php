<?php
require __DIR__ . '/../src/pagina.php';
topo('Regras');
?>
<h1 class="h3">Regras do truco limpo</h1>
<p>No truco limpo saem do baralho as cartas 4, 5, 6, 7, 8, 9 e 10. Sobram 24 cartas: Q, J, K, A, 2 e 3 de cada naipe. Vence quem fizer 12 pontos primeiro.</p>
<table class="table bg-white">
  <thead><tr><th>Pedido</th><th>A mão passa a valer</th></tr></thead>
  <tbody>
    <tr><td>Truco</td><td>3 pontos</td></tr>
    <tr><td>Seis</td><td>6 pontos</td></tr>
    <tr><td>Nove</td><td>9 pontos</td></tr>
    <tr><td>Doze</td><td>12 pontos, o jogo inteiro</td></tr>
  </tbody>
</table>
<?php rodape();
