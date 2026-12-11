<?php

declare(strict_types=1);

use EugeneErg\TelegramBotApiClient\Symfony\Tests\App\TestKernel;
use Symfony\Component\Filesystem\Filesystem;

require \dirname(__DIR__) . '/vendor/autoload.php';

// each test kernel compiles its own container; the run's containers are removed at its end
register_shutdown_function(static fn() => (new Filesystem())->remove(TestKernel::cacheRoot()));
