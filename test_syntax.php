<?php
$file = 'officer/savings.php';
$output = shell_exec('c:\\php\\php.exe -l ' . escapeshellarg($file) . ' 2>&1');
echo "<pre>$output</pre>";
?>
