<?php

declare(strict_types=1);

namespace Alexw\RedisCache\Tests\unit;

use Alexw\RedisCache\TaggedCache;
use Alexw\RedisCache\Tests\ArrayCache;
use PHPUnit\Framework\TestCase;

final class TaggedCacheTest extends TestCase
{
    private function make(): TaggedCache
    {
        return new TaggedCache(new ArrayCache(), defaultTtl: 60);
    }

    public function testSetAndGet(): void
    {
        $cache = $this->make();
        $cache->set('user:42', ['name' => 'Alex'], tags: ['users']);

        $this->assertSame(['name' => 'Alex'], $cache->get('user:42', tags: ['users']));
    }

    public function testMissReturnsDefault(): void
    {
        $cache = $this->make();
        $this->assertNull($cache->get('missing', tags: ['users']));
        $this->assertSame('fallback', $cache->get('missing', tags: ['users'], default: 'fallback'));
    }

    public function testHas(): void
    {
        $cache = $this->make();
        $cache->set('k', 'v', tags: ['t']);

        $this->assertTrue($cache->has('k', tags: ['t']));
        $this->assertFalse($cache->has('k', tags: ['other']));
    }

    public function testClearByTagInvalidatesEntry(): void
    {
        $cache = $this->make();
        $cache->set('product:1', 'data', tags: ['catalog']);

        $cache->clearByTag('catalog');

        $this->assertNull($cache->get('product:1', tags: ['catalog']));
    }

    public function testClearByTagDoesNotAffectOtherTags(): void
    {
        $cache = $this->make();
        $cache->set('product:1', 'catalog-data', tags: ['catalog']);
        $cache->set('user:1',    'user-data',    tags: ['users']);

        $cache->clearByTag('catalog');

        $this->assertNull($cache->get('product:1', tags: ['catalog']));
        $this->assertSame('user-data', $cache->get('user:1', tags: ['users']));
    }

    public function testMultipleTagsAllMustMatch(): void
    {
        $cache = $this->make();
        $cache->set('item', 'value', tags: ['catalog', 'section:5']);

        // Fetching with same tags — hit
        $this->assertSame('value', $cache->get('item', tags: ['catalog', 'section:5']));

        // Fetching with only one tag — different versioned key → miss
        $this->assertNull($cache->get('item', tags: ['catalog']));
    }

    public function testClearOneOfMultipleTagsInvalidates(): void
    {
        $cache = $this->make();
        $cache->set('item', 'value', tags: ['catalog', 'section:5']);

        $cache->clearByTag('catalog');

        $this->assertNull($cache->get('item', tags: ['catalog', 'section:5']));
    }

    public function testTagsAreSortedForConsistency(): void
    {
        $cache = $this->make();
        $cache->set('item', 'value', tags: ['b', 'a']);

        // Different order — should hit the same key
        $this->assertSame('value', $cache->get('item', tags: ['a', 'b']));
    }

    public function testNoTagsUsesSimpleKey(): void
    {
        $cache = $this->make();
        $cache->set('plain', 'value');

        $this->assertSame('value', $cache->get('plain'));
    }

    public function testClearByTagMultipleTimes(): void
    {
        $cache = $this->make();

        $cache->set('item', 'v1', tags: ['catalog']);
        $cache->clearByTag('catalog');
        $cache->set('item', 'v2', tags: ['catalog']);

        $this->assertSame('v2', $cache->get('item', tags: ['catalog']));

        $cache->clearByTag('catalog');

        $this->assertNull($cache->get('item', tags: ['catalog']));
    }
}
