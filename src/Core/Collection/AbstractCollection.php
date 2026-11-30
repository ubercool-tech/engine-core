<?php

namespace Engine\Core\Collection;

use ArrayAccess;
use ArrayIterator;
use Countable;
use DateTimeInterface;
use Engine\Core\Collection\Exception\CollectionIntegrityException;
use Engine\Core\Collection\Exception\CollectionTypeException;
use InvalidArgumentException;
use IteratorAggregate;
use Traversable;

/**
 * @template T
 *
 * @implements ArrayAccess<int, T>
 * @implements IteratorAggregate<int, T>
 */
abstract class AbstractCollection implements ArrayAccess, IteratorAggregate, Countable
{
    /** @var T[] */
    protected array $elements = [];

    /**
     * @param T ...$elements
     *
     * @throws CollectionIntegrityException
     */
    public function __construct(mixed ...$elements)
    {
        $this->initElements($elements);
    }

    /**
     * @param array $elements
     *
     * @return void
     *
     * @throws CollectionIntegrityException
     */
    final protected function initElements(array $elements): void
    {
        foreach (array_keys($elements) as $key) {
            if (!is_int($key)) {
                throw new CollectionIntegrityException();
            }
        }

        $this->elements = $elements;
    }

    /**
     * @return bool
     */
    public function isEmpty(): bool
    {
        return count($this->elements) === 0;
    }

    /**
     * @return array
     */
    public function getElements(): array
    {
        return $this->elements;
    }

    /**
     * @return T|null
     */
    public function first(): mixed
    {
        return $this->elements[0] ?? null;
    }

    /**
     * @return T|null
     */
    public function last(): mixed
    {
        return end($this->elements) ?? null;
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->elements[$offset]);
    }

    /**
     * @return T|null
     */
    public function offsetGet(mixed $offset): mixed
    {
        return $this->elements[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
    }

    public function offsetUnset(mixed $offset): void
    {
    }

    /**
     * @return Traversable<int, T>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->elements);
    }

    /**
     * @return int
     */
    public function count(): int
    {
        return count($this->elements);
    }

    /**
     * Getting a single collection element by key value
     *
     * @param string $key
     * @param mixed $value
     *
     * @return T|null
     */
    public function getElementBy(string $key, mixed $value): mixed
    {
        foreach ($this->elements as $element) {
            if ($value instanceof DateTimeInterface) {
                if (
                    isset($element->{$key})
                    && ($element->{$key}->getTimestamp() === $value->getTimestamp())
                ) {
                    return $element;
                }
                continue;
            }

            $getterMethodName = null;
            if (
                !$this->isEmpty()
                && method_exists($element, 'get' . ucfirst($key))
                && is_callable([$element, 'get' . ucfirst($key)])
            ) {
                $getterMethodName = 'get' . ucfirst($key);
            }

            $resolvedValue = $getterMethodName
                ? $element->$getterMethodName()
                : ($element->{$key} ?? null);

            if ($resolvedValue === $value) {
                return $element;
            }
        }

        return null;
    }

    /**
     * Getting a collection element key by key value
     *
     * @param string $key
     * @param mixed $value
     *
     * @return T|null
     */
    public function getElementKeyBy(string $key, mixed $value): mixed
    {
        foreach ($this->elements as $elementKey => $element) {
            if ($value instanceof DateTimeInterface) {
                if (
                    isset($element->{$key})
                    && ($element->{$key}->getTimestamp() === $value->getTimestamp())
                ) {
                    return $element;
                }
                continue;
            }

            if (
                isset($element->{$key})
                && ($element->{$key} === $value)
            ) {
                return $elementKey;
            }
        }

        return null;
    }

    /**
     * Filtering collection by element values
     *
     * @param array<string, mixed> $filter
     *
     * @return static
     *
     * @throws CollectionIntegrityException
     */
    public function filter(array $filter): static
    {
        $collectionElements = $this->elements;

        foreach ($filter as $filterKey => $filterValue) {

            if (is_int($filterKey)) {
                throw new InvalidArgumentException('Filter must be associative array');
            }

            $getter = 'get' . ucfirst($filterKey);

            $collectionElements = array_filter(
                $collectionElements,
                function ($element) use ($filterKey, $filterValue, $getter) {
                    $value = null;

                    if (is_callable([$element, $getter])) {
                        $value = $element->$getter();
                    } elseif (isset($element->{$filterKey})) {
                        $value = $element->{$filterKey};
                    } else {
                        return false;
                    }

                    if ($filterValue instanceof DateTimeInterface) {
                        return $value instanceof DateTimeInterface
                            && $value->getTimestamp() === $filterValue->getTimestamp();
                    }

                    if (is_array($filterValue)) {
                        return in_array($value, $filterValue, true);
                    }

                    return $value === $filterValue;
                }
            );
        }

        return new static(...$collectionElements);
    }

    /**
     * Indexing by int|string key field inside collection elements
     * Values will contain a collection of merged elements
     * A specified NULL value will be converted to (int) 0
     *
     * @param string $key
     *
     * @return array
     * @throws CollectionTypeException
     */
    public function indexBy(string $key): array
    {
        $firstElement = $this->first();

        if ($firstElement === null) {
            return [];
        }

        if (!in_array(gettype($firstElement->{$key}), ['integer', 'string', 'NULL'])) {
            throw new CollectionTypeException(
                'Поддерживаются только (int), (string) и (null) ключи'
            );
        }

        $array = [];

        foreach ($this->elements as $element) {
            $index = $element->{$key};
            $array[($index ?? 0)][] = $element;
        }

        $indexedCollections = [];
        foreach ($array as $keyIndex => $elements) {
            $indexedCollections[$keyIndex] = new $this(...$elements);
        }

        return $indexedCollections;
    }

    /**
     * Merge N collections of the same type into one
     *
     * @param AbstractCollection ...$collections
     *
     * @return self
     * @throws CollectionTypeException
     */
    public function mergeWith(AbstractCollection ...$collections): static
    {
        $newElements = $this->elements;
        foreach ($collections as $collection) {
            if (get_class($this) !== get_class($collection)) {
                throw new CollectionTypeException(
                    'Объединяемые коллекции должны иметь одинаковый тип: ' . get_class($this)
                );
            }
            $newElements = array_merge($newElements, $collection->getElements());
        }

        return new $this(...$newElements);
    }

    /**
     * Get unique values by collection element key as a one-dimensional array
     *
     * @param string $columnName
     *
     * @return array
     */
    public function getUniqueColumnValues(string $columnName): array
    {
        if (empty($this->elements)) {
            return [];
        }

        $getterMethodName = null;
        if (
            method_exists($this->elements[0], 'get' . ucfirst($columnName))
            && is_callable([$this->elements[0], 'get' . ucfirst($columnName)])
        ) {
            $getterMethodName = 'get' . ucfirst($columnName);
        }
        $result = [];
        foreach ($this->elements as $element) {
            /**
             * Uniqueness check
             */
            if ($getterMethodName) {
                $result[$element->$getterMethodName()] = true;
            } else {
                $result[$element->{$columnName}] = true;
            }
        }

        return array_keys($result);
    }
}
