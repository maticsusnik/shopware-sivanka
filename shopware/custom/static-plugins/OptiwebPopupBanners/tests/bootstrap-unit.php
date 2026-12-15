<?php declare(strict_types=1);

/**
 * No kernel, no database: `PopupBannerMatcher` is a pure class for exactly this.
 */

$autoload = __DIR__ . '/../../../../vendor/autoload.php';

if (!is_file($autoload)) {
    fwrite(STDERR, "Could not find the Shopware autoloader at {$autoload}.\n");
    exit(1);
}

/** @var Composer\Autoload\ClassLoader $loader */
$loader = require $autoload;

// Composer does not apply autoload-dev of a path package, so register this suite's namespace.
$loader->addPsr4('OptiwebPopupBanners\\Test\\', __DIR__);

return $loader;
