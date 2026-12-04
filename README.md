# Rebel Redis Cache (for Matomo)

[![PHPCS check](https://github.com/Digitalist-Open-Cloud/RebelRedisCache/actions/workflows/phpcs.yaml/badge.svg)](https://github.com/Digitalist-Open-Cloud/RebelRedisCache/actions/workflows/phpcs.yaml)
[![Semgrep OSS scan](https://github.com/Digitalist-Open-Cloud/RebelRedisCache/actions/workflows/semgrep.yaml/badge.svg)](https://github.com/Digitalist-Open-Cloud/RebelRedisCache/actions/workflows/semgrep.yaml)
[![Test plugin with Matomo](https://github.com/Digitalist-Open-Cloud/RebelRedisCache/actions/workflows/matomo.yaml/badge.svg)](https://github.com/Digitalist-Open-Cloud/RebelRedisCache/actions/workflows/matomo.yaml)
[![PHPStan check](https://github.com/Digitalist-Open-Cloud/RebelRedisCache/actions/workflows/phpstan.yaml/badge.svg)](https://github.com/Digitalist-Open-Cloud/RebelRedisCache/actions/workflows/phpstan.yaml)

Keeps the connection to the Redis or Valkey server of Matomo's cache open between requests.

Matomo opens a new connection for every request, logs in and selects the database. With this
plugin each PHP worker opens the connection once and uses it for the requests that follow.

## Setup

Matomo's cache has to be in Redis or Valkey, in `config/config.ini.php`:

```ini
[Cache]
backend = chained

[ChainedCache]
backends[] = array
backends[] = redis

[RedisCache]
host = "<host>"
port = 6379
database = 14
```

Then activate the plugin:

```sh
./console plugin:activate RebelRedisCache
```

There is nothing to configure. The plugin reads the `[RedisCache]` section as Matomo does.

## What to expect

- Each PHP worker holds one connection for as long as it lives. The server has to allow as
  many clients as there are workers on all web servers together: php-fpm's `pm.max_children`
  times the number of servers, compared with `maxclients` of Redis or Valkey.
- A connection the server has closed is opened again, with the password.
- Commands run from the command line still connect each time, as a command is one PHP process.
- Other plugins that talk to Redis themselves, such as QueuedTracking, are not changed.
- The plugin does nothing while Matomo's development mode is on, because Matomo then caches
  in memory only.

## License

GPL v3 or later, see [LICENSE.md](LICENSE.md).
