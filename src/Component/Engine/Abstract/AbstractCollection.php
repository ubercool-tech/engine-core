<?php

namespace Engine\Component\Engine\Abstract;

use ArrayAccess;
use Countable;
use DateTimeInterface;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;
use Engine\Component\Engine\Exception\Collection\CollectionTypeException;
use InvalidArgumentException;
use Iterator;

/**
 * @template T
 */
abstract class AbstractCollection implements ArrayAccess, Iterator, Countable
{
    private int $i = 0;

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

    /**
     * @param $offset
     *
     * @return bool
     */
    public function offsetExists($offset): bool {

        return isset($this->elements[$offset]);
    }

    /**
     * @param $offset
     *
     * @return T|null
     */
    public function offsetGet($offset): mixed {
        return $this->elements[$offset] ?? null;
    }

    /**
     * @param $offset
     *
     * @param $value
     *
     * @return void
     */
    public function offsetSet($offset, $value): void {}

    /**
     * @param $offset
     *
     * @return void
     */
    public function offsetUnset($offset): void {}

    /**
     * @return T|null
     */
    public function current(): mixed
    {
        return $this->elements[$this->i];
    }

    /**
     * @return void
     */
    public function next(): void
    {
        $this->i++;
    }

    /**
     * @return int
     */
    public function key(): int
    {
        return $this->i;
    }

    /**
     * @return bool
     */
    public function valid(): bool
    {
        return isset($this->elements[$this->i]);
    }

    /**
     * @return void
     */
    public function rewind(): void {
        $this->i = 0;
    }

    /**
     * @return int
     */
    public function count(): int
    {
        return count($this->elements);
    }

    /**
     * Получение одного элемента в коллекции по значению ключа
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
     * Получение ключа элемента в коллекции по значению ключа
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
     * Фильтрация коллекции по значениям внутри элементов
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
     * Индексация по int|string полю key внутри элементов коллекции
     * В значениях будет находиться коллекция объединенных элементов
     * Заданное значение NULL будет сконвертировано в (int) 0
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
     * Объединить N коллекций одного типа в одну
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
     * Получить уникальные значения по ключу элементов коллекции в виде одномерного массива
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
             * Проверка на уникальность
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
