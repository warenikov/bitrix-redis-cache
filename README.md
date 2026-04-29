# alexw/redis-cache

Redis-кеш для PHP / 1С-Битрикс: PSR-16, теговая инвалидация, адаптер для стандартного кеша Битрикс.

## Установка

```bash
composer require alexw/redis-cache
```

## Быстрый старт

```php
use Alexw\RedisCache\Config;
use Alexw\RedisCache\RedisCache;
use Alexw\RedisCache\RedisConnection;

$cache = new RedisCache(
    new RedisConnection(new Config(host: '127.0.0.1', prefix: 'myapp:')),
    defaultTtl: 3600,
);

$cache->set('user:42', $userData, 600);
$value = $cache->get('user:42');
$cache->delete('user:42');
```

## Конфигурация

```php
new Config(
    host:       '127.0.0.1',
    port:       6379,
    db:         0,
    password:   null,
    prefix:     'myapp:',   // префикс всех ключей в Redis
    timeout:    2.0,
    defaultTtl: 3600,
);

// Или из массива (удобно из .settings.php)
Config::fromArray([
    'host'        => '127.0.0.1',
    'port'        => 6379,
    'prefix'      => 'bx:',
    'default_ttl' => 3600,
]);
```

## PSR-16 SimpleCache

`RedisCache` реализует `Psr\SimpleCache\CacheInterface`:

```php
$cache->get($key, $default);
$cache->set($key, $value, $ttl);      // TTL — int (секунды) или DateInterval
$cache->delete($key);
$cache->has($key);
$cache->clear();                       // flushdb текущей БД

$cache->getMultiple(['key1', 'key2']);
$cache->setMultiple(['key1' => $v1, 'key2' => $v2], $ttl);
$cache->deleteMultiple(['key1', 'key2']);
```

## Теговая инвалидация

Позволяет сбросить группу связанных записей одной командой.

```php
use Alexw\RedisCache\TaggedCache;

$tagged = new TaggedCache($cache, defaultTtl: 3600);

// Сохранение с тегами
$tagged->set('catalog:section:5',   $sectionData,  3600, tags: ['catalog', 'section_5']);
$tagged->set('catalog:element:100', $elementData,  3600, tags: ['catalog', 'element_100']);
$tagged->set('user:42',             $userData,      600, tags: ['users']);

// Чтение
$tagged->get('catalog:section:5', tags: ['catalog', 'section_5']);

// Сброс всего каталога — O(1), одна команда INCR в Redis
$tagged->clearByTag('catalog');

// После сброса — промах
$tagged->get('catalog:section:5', tags: ['catalog', 'section_5']); // null
```

### Как работает инвалидация

Используется версионная стратегия — без хранения списков ключей:

- Каждый тег имеет счётчик версии в Redis (`tv:catalog` → `3`)
- Реальный ключ включает версию: `d:catalog:section:5|catalog=3,section_5=1`
- `clearByTag('catalog')` → `INCR tv:catalog` → версия становится `4`
- При следующем `get` строится ключ с новой версией → промах
- Старые данные вытесняются по TTL автоматически

## Адаптер для Битрикс

Заменяет стандартный файловый кеш Битрикс на Redis без изменения кода.
Подключается через `/bitrix/.settings.php`:

```php
'cache' => [
    'value' => [
        'type' => [
            'php'  => \Alexw\RedisCache\Bitrix\CacheEngine::class,
            'html' => \Alexw\RedisCache\Bitrix\CacheEngine::class,
        ],
        'redis' => [
            'host'        => '127.0.0.1',
            'port'        => 6379,
            'db'          => 0,
            'password'    => null,
            'prefix'      => 'bx:',
            'default_ttl' => 3600,
        ],
    ],
],
```

После этого весь стандартный кеш Битрикс (`CPHPCache`, `Bitrix\Main\Data\Cache`)
автоматически пойдёт в Redis.

## Запуск тестов

```bash
composer install
./vendor/bin/phpunit
```

## Лицензия

MIT
