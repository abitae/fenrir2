<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use Open9\Cpe\Version;

fwrite(STDOUT, Version::package() . ' ' . Version::string() . PHP_EOL);
