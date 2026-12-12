<?php
$query = $_GET;
header('Location: galeria.php' . ($query ? '?' . http_build_query($query) : ''), true, 302);
exit;
