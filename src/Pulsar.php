<?php

declare(strict_types=1);

namespace Ramir1\LaravelPulsar;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use OverflowException;
use Ramir1\LaravelPulsar\Blocks\Block;
use Ramir1\LaravelPulsar\Blocks\Kv;
use Ramir1\LaravelPulsar\Blocks\Progress;
use Ramir1\LaravelPulsar\Blocks\Sparkline;
use Ramir1\LaravelPulsar\Blocks\Stat;
use Ramir1\LaravelPulsar\Blocks\Status;
use Ramir1\LaravelPulsar\Enums\State;

/**
 * Pulsar storage: the application writes check results here, the status endpoint reads them.
 *
 * Stored shape: ['meta' => [...], 'blocks' => [id => block array]] under one cache key.
 */
class Pulsar
{
    public const VERSION = '0.1';

    public const BLOCKS_LIMIT = 100;

    public const PREVIEW_LIMIT = 3;

    public const TITLE_LIMIT = 200;

    public const SUMMARY_LIMIT = 500;

    private const LOCK_SECONDS = 10;

    private const LOCK_WAIT_SECONDS = 5;

    public function __construct(
        private readonly CacheFactory $cache,
        private readonly Config $config,
    ) {}

    /**
     * Inserts or replaces a block by its id. A raw array must contain `id` and `view`
     * and is stored as is (e.g. for views this package has no class for).
     *
     * @param  Block|array<string, mixed>  $block
     */
    public function put(Block|array $block): static
    {
        $block = $block instanceof Block ? $block->toArray() : $this->rawBlock($block);

        $this->mutate(function (array $data) use ($block): array {
            $id = $block['id'];

            if (! isset($data['blocks'][$id]) && count($data['blocks']) >= self::BLOCKS_LIMIT) {
                throw new OverflowException('Pulsar accepts at most '.self::BLOCKS_LIMIT.' blocks.');
            }

            $data['blocks'][$id] = $block;

            return $data;
        });

        return $this;
    }

    public function stat(
        string|int $id,
        int|float $value,
        ?string $label = null,
        ?string $unit = null,
        ?string $delta = null,
        State|string|null $state = null,
    ): static {
        return $this->put(new Stat($id, $value, $label, $unit, $delta, $state));
    }

    public function progress(
        string|int $id,
        int|float $value,
        int|float $max = 100,
        ?string $label = null,
        ?string $unit = null,
        State|string|null $state = null,
    ): static {
        return $this->put(new Progress($id, $value, $max, $label, $unit, $state));
    }

    /**
     * @param  array<int, array<string, mixed>>  $items  each: name (required), state, text
     */
    public function status(string|int $id, array $items, ?string $label = null): static
    {
        return $this->put(new Status($id, $items, $label));
    }

    /**
     * @param  array<int|string, mixed>  $rows
     */
    public function kv(string|int $id, array $rows, ?string $label = null): static
    {
        return $this->put(new Kv($id, $rows, $label));
    }

    /**
     * @param  array<int, int|float>  $values
     */
    public function sparkline(
        string|int $id,
        array $values,
        ?string $current = null,
        ?string $label = null,
        State|string|null $state = null,
    ): static {
        return $this->put(new Sparkline($id, $values, $current, $label, $state));
    }

    /**
     * Appends a point to a sparkline block (creating it if needed), keeping the last 200 values.
     * The label falls back to the stored one; current and state are replaced.
     */
    public function push(
        string|int $id,
        int|float $value,
        ?string $current = null,
        ?string $label = null,
        State|string|null $state = null,
    ): static {
        $id = (string) $id;

        $this->mutate(function (array $data) use ($id, $value, $current, $label, $state): array {
            $existing = $data['blocks'][$id] ?? null;
            $isSparkline = is_array($existing) && ($existing['view'] ?? null) === 'sparkline';

            if ($existing === null && count($data['blocks']) >= self::BLOCKS_LIMIT) {
                throw new OverflowException('Pulsar accepts at most '.self::BLOCKS_LIMIT.' blocks.');
            }

            $values = $isSparkline ? (array) ($existing['values'] ?? []) : [];
            $values[] = $value;

            $data['blocks'][$id] = (new Sparkline(
                $id,
                $values,
                $current,
                $label ?? ($isSparkline ? ($existing['label'] ?? null) : null),
                $state,
            ))->toArray();

            return $data;
        });

        return $this;
    }

    public function state(State|string $state): static
    {
        $state = State::parse($state)->value;

        return $this->setMeta('state', $state);
    }

    public function title(?string $title): static
    {
        return $this->setMeta('title', $title === null ? null : mb_substr($title, 0, self::TITLE_LIMIT));
    }

    public function summary(?string $summary): static
    {
        return $this->setMeta('summary', $summary === null ? null : mb_substr($summary, 0, self::SUMMARY_LIMIT));
    }

    /**
     * Block ids shown on the Pulsar home card (up to 3; unknown ids are skipped on output).
     *
     * @param  array<int, string|int>  $ids
     */
    public function preview(array $ids): static
    {
        $ids = array_values(array_unique(array_map('strval', $ids)));

        return $this->setMeta('preview', $ids === [] ? null : $ids);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function block(string|int $id): ?array
    {
        return $this->read()['blocks'][(string) $id] ?? null;
    }

    public function forget(string|int $id): static
    {
        $this->mutate(function (array $data) use ($id): array {
            unset($data['blocks'][(string) $id]);

            return $data;
        });

        return $this;
    }

    public function flush(): static
    {
        if (! $this->enabled()) {
            return $this;
        }

        $this->store()->forget($this->key());

        return $this;
    }

    /**
     * The response body of the status endpoint (contract v0.1).
     *
     * @return array{pulsar: string, meta: array<string, mixed>, blocks: list<array<string, mixed>>}
     */
    public function payload(): array
    {
        $data = $this->read();
        $title = $this->defaultTitle();

        if ($data === null) {
            return [
                'pulsar' => self::VERSION,
                'meta' => $this->filterNull([
                    'state' => State::Warning->value,
                    'title' => $title,
                    'summary' => 'No data collected yet',
                ]),
                'blocks' => [],
            ];
        }

        $meta = $data['meta'];
        $blocks = array_slice($data['blocks'], 0, self::BLOCKS_LIMIT, true);

        $preview = array_values(array_filter(
            (array) ($meta['preview'] ?? []),
            static fn (string $id): bool => isset($blocks[$id]),
        ));

        return [
            'pulsar' => self::VERSION,
            'meta' => $this->filterNull([
                'state' => $meta['state'] ?? State::Ok->value,
                'title' => $meta['title'] ?? $title,
                'summary' => $meta['summary'] ?? null,
                'generated_at' => $meta['generated_at'] ?? null,
                'preview' => $preview === [] ? null : array_slice($preview, 0, self::PREVIEW_LIMIT),
            ]),
            'blocks' => array_values($blocks),
        ];
    }

    private function setMeta(string $field, mixed $value): static
    {
        $this->mutate(function (array $data) use ($field, $value): array {
            $data['meta'][$field] = $value;

            return $data;
        });

        return $this;
    }

    /**
     * Read-modify-write under a cache lock so concurrent checks do not lose each other's data.
     *
     * @param  callable(array{meta: array<string, mixed>, blocks: array<string, array<string, mixed>>}): array{meta: array<string, mixed>, blocks: array<string, array<string, mixed>>}  $callback
     */
    private function mutate(callable $callback): void
    {
        if (! $this->enabled()) {
            return;
        }

        $store = $this->store();

        $write = function () use ($store, $callback): void {
            $data = $callback($this->read() ?? ['meta' => [], 'blocks' => []]);
            $data['meta']['generated_at'] = Carbon::now('UTC')->format('Y-m-d\TH:i:s\Z');

            $store->put($this->key(), $data, $this->ttl());
        };

        $lockStore = $store->getStore();

        if ($lockStore instanceof LockProvider) {
            $lockStore->lock($this->key().':lock', self::LOCK_SECONDS)->block(self::LOCK_WAIT_SECONDS, $write);

            return;
        }

        $write();
    }

    /**
     * @return array{meta: array<string, mixed>, blocks: array<string, array<string, mixed>>}|null
     */
    private function read(): ?array
    {
        if (! $this->enabled()) {
            return null;
        }

        $data = $this->store()->get($this->key());

        if (! is_array($data)) {
            return null;
        }

        return [
            'meta' => is_array($data['meta'] ?? null) ? $data['meta'] : [],
            'blocks' => is_array($data['blocks'] ?? null) ? $data['blocks'] : [],
        ];
    }

    /**
     * @param  array<string, mixed>  $block
     * @return array<string, mixed>
     */
    private function rawBlock(array $block): array
    {
        $id = $block['id'] ?? null;

        if ((! is_string($id) && ! is_int($id)) || trim((string) $id) === '') {
            throw new InvalidArgumentException('Pulsar block requires a non-empty [id].');
        }

        if (! is_string($block['view'] ?? null) || $block['view'] === '') {
            throw new InvalidArgumentException('Pulsar block requires a [view].');
        }

        $block['id'] = mb_substr((string) $id, 0, Block::STRING_LIMIT);

        return $block;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function filterNull(array $values): array
    {
        return array_filter($values, static fn (mixed $value): bool => $value !== null);
    }

    private function enabled(): bool
    {
        return (bool) $this->config->get('pulsar.enabled', true);
    }

    private function store(): CacheRepository
    {
        return $this->cache->store($this->config->get('pulsar.cache.store'));
    }

    private function key(): string
    {
        return (string) $this->config->get('pulsar.cache.key', 'pulsar:payload');
    }

    private function ttl(): ?int
    {
        $ttl = $this->config->get('pulsar.cache.ttl');

        return $ttl === null ? null : (int) $ttl;
    }

    private function defaultTitle(): ?string
    {
        $title = $this->config->get('pulsar.title');

        return is_string($title) && $title !== '' ? mb_substr($title, 0, self::TITLE_LIMIT) : null;
    }
}
