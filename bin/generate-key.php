<?php
declare(strict_types=1);

// Prints a new APP_KEY for .env. Keep it safe: it encrypts ID numbers and bank account numbers.
echo 'APP_KEY=base64:' . base64_encode(random_bytes(32)) . PHP_EOL;
