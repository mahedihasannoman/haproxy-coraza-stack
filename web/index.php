<?php
echo "<h1>HAProxy → Coraza → NGINX → PHP</h1>";
echo "<p>Request time: " . date( 'Y-m-d H:i:s' ) . "</p>";
echo "<p>Your IP: " . $_SERVER['REMOTE_ADDR'] . "</p>";

echo "<pre>";
print_r( $_SERVER );
echo "</pre>";
