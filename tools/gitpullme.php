<?php
// Set the path to the script
$scriptPath = '/var/www/appism/src/update.sh';

// Execute the script
$output = shell_exec("bash $scriptPath 2>&1");

// Display the output
echo "<pre>$output</pre>";
?>
