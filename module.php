<?php

declare(strict_types=1);

namespace Mitalteli\Webtrees;

use Fisharebest\Webtrees\Services\ModuleService;
use Mitalteli\Webtrees\Chart\EnhancedFamilyBookChart\EnhancedFamilyBookChartModule;

require __DIR__ . '/src/FamilyBookChartEnhancedModule.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'Mitalteli\\Webtrees\\Chart\\EnhancedFamilyBookChart\\';
    $baseDir = __DIR__ . '/src/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

$moduleService = EnhancedFamilyBookChartModule::getClass(ModuleService::class);
return new EnhancedFamilyBookChartModule($moduleService);   
