<?php
// Cria as tabelas. Rode uma vez: php instalar.php
require __DIR__ . '/src/db.php';
criarTabelas(conectar());
echo "Tabelas criadas.\n";
