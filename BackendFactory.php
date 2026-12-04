<?php

namespace Piwik\Plugins\RebelRedisCache;

use Matomo\Cache\Backend;
use Matomo\Cache\Backend\Factory;
use Matomo\Cache\Backend\Redis;
use Piwik\Common;
use Piwik\Config;
use Piwik\Container\StaticContainer;

/**
 * Builds the backends of Matomo's cache as Matomo does, but with a connection to Redis that
 * stays open between the requests of a PHP process.
 */
class BackendFactory extends Factory
{
    public static function build(string $type): Backend
    {
        return (new self())->buildBackend($type, self::getOptions($type));
    }

    public function buildRedisCache($options)
    {
        if (empty($options['unix_socket']) && (empty($options['host']) || empty($options['port']))) {
            throw new \InvalidArgumentException('RedisCache is not configured. Please provide at least a host and a port');
        }

        $database = (int) ($options['database'] ?? 0);
        $timeout = (float) ($options['timeout'] ?? 0);
        // Given here, the password is sent again whenever the connection is opened anew.
        $context = empty($options['password']) ? [] : ['auth' => $options['password']];
        $persistentId = 'matomo-cache-' . $database;

        $redis = new \Redis();
        if (empty($options['unix_socket'])) {
            $redis->pconnect($options['host'], (int) $options['port'], $timeout, $persistentId, 0, 0, $context);
        } else {
            $redis->pconnect($options['unix_socket'], 0, $timeout, $persistentId, 0, 0, $context);
        }
        // A connection that was open already does not tell which database it was left in.
        $redis->select($database);

        $backend = new Redis();
        $backend->setRedis($redis);

        return $backend;
    }

    /**
     * The options of a backend, from the config, as Matomo's own Piwik\Cache reads them.
     */
    private static function getOptions(string $type): array
    {
        $options = (array) Config::getInstance()->{ucfirst($type) . 'Cache'};

        if ($type === 'file') {
            return ['directory' => StaticContainer::get('path.cache')];
        }

        if ($type === 'chained') {
            foreach ($options['backends'] as $backend) {
                $options[$backend] = self::getOptions($backend);
            }
        }

        if ($type === 'redis' && !empty($options['timeout'])) {
            $options['timeout'] = (float) Common::forceDotAsSeparatorForDecimalPoint($options['timeout']);
        }

        return $options;
    }
}
