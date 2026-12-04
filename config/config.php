<?php

use Piwik\Container\Container;
use Piwik\Exception\DI\NotFoundException;
use Piwik\Plugins\RebelRedisCache\BackendFactory;
use Piwik\SettingsPiwik;

return [
    'Matomo\Cache\Backend' => function (Container $c) {
        // Before Matomo is installed there may be no config and no writable tmp folder.
        if (!SettingsPiwik::isMatomoInstalled()) {
            return BackendFactory::build('array');
        }

        try {
            return BackendFactory::build($c->get('ini.Cache.backend'));
        } catch (NotFoundException $e) {
            return BackendFactory::build('chained');
        }
    },
];
