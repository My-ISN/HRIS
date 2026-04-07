<?php
$content = file_get_contents('app/Views/erp/staff_roles/dialog_role.php');
// Hapus tag php
$content = preg_replace('/<\?php(.*?)\?>/s', '', $content);
$content = preg_replace('/<\?=(.*?)\?>/s', '""', $content);

preg_match_all('/<script>(.*?)<\/script>/s', $content, $matches);

foreach($matches[1] as $idx => $script) {
    file_put_contents('tmp_script_'.$idx.'.js', $script);
    echo "Checking script $idx...\n";
    $output = shell_exec('node -c tmp_script_'.$idx.'.js 2>&1');
    echo $output;
}
echo "Done.\n";
