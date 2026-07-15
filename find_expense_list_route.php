<?php
$lines = file('app/Config/Routes.php');
foreach ($lines as $num => $line) {
    if (stripos($line, 'expense-list') !== false) {
        echo ($num + 1) . ": " . $line;
    }
}
