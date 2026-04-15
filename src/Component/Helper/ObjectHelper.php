<?php

namespace Engine\Component\Helper;

use DateTimeInterface;
use Engine\Component\Engine\Abstract\AbstractCollection;
use ReflectionObject;
use ReflectionException;

class ObjectHelper
{
    /**
     * @param $object
     *
     * @return array
     */
    public static function getArrayWithSnakeCaseKeys($object): array
    {
        $objectReflection = new ReflectionObject($object);
        $objectProperties = $objectReflection->getProperties();
        $array = [];
        foreach ($objectProperties as $objectProperty) {
            $propertyName = $objectProperty->getName();
            preg_match_all('!([A-Z][A-Z0-9]*(?=$|[A-Z][a-z0-9])|[A-Za-z][a-z0-9]+)!', $propertyName, $matches);
            $ret = $matches[0];
            foreach ($ret as &$match) {
                $match = $match == strtoupper($match) ? strtolower($match) : lcfirst($match);
            }
            $array[implode('_', $ret)] = $object->{$propertyName};
        }

        return $array;
    }

    /**
     * @param mixed $object
     *
     * @return array
     */
    public static function getAsArray(mixed $object): array
    {
        if (is_array($object)) {
            return $object;
        }

        if (!is_object($object)) {
            return [];
        }
        $result = [];

        $reflection = new ReflectionObject($object);

        foreach ($reflection->getProperties() as $property) {
            $name = $property->name;
            $value = null;

            if ($property->isPublic()) {
                $value = $object->{$name};

            } else {
                try {
                    $methodName = 'get' . ucfirst($name);
                    $reflection->getMethod($methodName);
                } catch (ReflectionException $exception) {
                    continue;
                }
                $value = $object->$methodName();
            }

            if ($value === null) {
                continue;
            }

            if ($value instanceof DateTimeInterface) {
                $value = $value->format('Y-m-d H:i:s');
            }

            if ($object instanceof AbstractCollection) {
                return !$object->isEmpty()
                    ? array_map(static fn($item) => self::getAsArray($item), $object->getElements())
                    : [];
            }

            $result[$name] = is_object($value)
                ? self::getAsArray($value)
                : (is_array($value)
                    ? array_map(
                        static fn($item) => is_object($item)
                            ? self::getAsArray($item)
                            : $item,
                        $value
                    )
                    : $value
                );
        }

        return $result;
    }
}
