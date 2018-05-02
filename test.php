<?php

$now = new DateTime();
$now = $now->format('Y-m-d');
echo date('n', strtotime($now));