<?php
$db = mysqli_connect('localhost', 'root', '', 'hris');
$res = mysqli_query($db, 'DESCRIBE ci_invoices');
while($row = mysqli_fetch_assoc($res)) {
    echo $row['Field'] . " (" . $row['Type'] . ")\n";
}
