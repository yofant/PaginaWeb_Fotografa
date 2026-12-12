<?php
$eventoId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$eventoId) {
    header('Location: galeria.php', true, 302);
    exit;
}

$parametros = ['evento' => $eventoId];
if (isset($_GET['subcarpeta_id'])) {
    $parametros['subcarpeta_id'] = $_GET['subcarpeta_id'];
}
header('Location: galeria.php?' . http_build_query($parametros), true, 302);
exit;
