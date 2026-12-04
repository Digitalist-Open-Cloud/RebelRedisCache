<?php

namespace Piwik\Plugins\RebelRedisCache\tests\Integration;

use Matomo\Cache\Backend\Chained;
use Matomo\Cache\Backend\Redis;
use Piwik\Config;
use Piwik\Plugins\RebelRedisCache\BackendFactory;
use Piwik\Tests\Framework\TestCase\IntegrationTestCase;

/**
 * @group RebelRedisCache
 * @group Plugins
 */
class BackendFactoryTest extends IntegrationTestCase
{
    private const DATABASE = 13;
    private const OTHER_DATABASE = 12;

    public function setUp(): void
    {
        parent::setUp();

        if (!extension_loaded('redis')) {
            $this->markTestSkipped('The redis extension is not loaded.');
        }

        $config = Config::getInstance();
        $config->RedisCache = ['timeout' => 2, 'database' => self::DATABASE] + $config->RedisCache;

        try {
            $this->connect()->flushDB();
        } catch (\RedisException $e) {
            $this->markTestSkipped('There is no Redis server: ' . $e->getMessage());
        }
    }

    public function testAnEntryIsReadBackFromTheConfiguredDatabase()
    {
        $this->build()->doSave('entry', 'value');

        $this->assertSame('value', $this->build()->doFetch('entry'));
        $this->assertSame(1, $this->connect()->dbSize());
    }

    public function testTheConnectionIsUsedAgain()
    {
        $backend = $this->build();
        $connection = $backend->getRedis()->client('id');
        unset($backend);

        $this->assertSame($connection, $this->build()->getRedis()->client('id'));
    }

    public function testAConnectionLeftInAnotherDatabaseIsNotUsedAsItIs()
    {
        $backend = $this->build();
        $connection = $backend->getRedis()->client('id');
        $backend->getRedis()->select(self::OTHER_DATABASE);
        $backend->getRedis()->del('entry');
        unset($backend);

        $backend = $this->build();
        $backend->doSave('entry', 'value');

        $this->assertSame($connection, $backend->getRedis()->client('id'));
        $this->assertSame(1, $this->connect()->dbSize());
        $this->assertSame(0, $this->connect(self::OTHER_DATABASE)->exists('entry'));
    }

    public function testAChainOfBackendsEndsInRedis()
    {
        Config::getInstance()->ChainedCache = ['backends' => ['array', 'redis']];

        $backend = BackendFactory::build('chained');
        $backend->doSave('entry', 'value');

        $this->assertInstanceOf(Chained::class, $backend);
        $this->assertSame(1, $this->connect()->dbSize());
    }

    public function testItSaysSoWhenRedisIsNotConfigured()
    {
        Config::getInstance()->RedisCache = ['host' => '', 'port' => 0];

        $this->expectException(\InvalidArgumentException::class);
        BackendFactory::build('redis');
    }

    private function build(): Redis
    {
        $backend = BackendFactory::build('redis');
        $this->assertInstanceOf(Redis::class, $backend);

        return $backend;
    }

    /**
     * A connection of its own, to look at the server without the code under test.
     */
    private function connect(int $database = self::DATABASE): \Redis
    {
        $options = Config::getInstance()->RedisCache;
        $redis = new \Redis();
        $redis->connect($options['host'], (int) $options['port'], 2);
        if (!empty($options['password'])) {
            $redis->auth($options['password']);
        }
        $redis->select($database);

        return $redis;
    }
}
