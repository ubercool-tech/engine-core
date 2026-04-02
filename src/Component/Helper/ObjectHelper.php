<?php

namespace Engine\Component\Helper;

use DateTimeInterface;
use ReflectionObject;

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
     * @param $object
     *
     * @return array
     */
    public static function getAsArray($object): array
    {
        $objectReflection = new ReflectionObject($object);
        $objectProperties = $objectReflection->getProperties();
        $array = [];
        foreach ($objectProperties as $objectProperty) {
            $propertyName = $objectProperty->getName();
            $array[$propertyName] = $object->{$propertyName};
        }

        return $array;
    }

    /**
     * @param $object
     *
     * @return array
     */
    public static function convertValueDatesToString($object): array
    {
        $result = [];
        foreach ($object as $key => $value) {
            if ($value instanceof DateTimeInterface) {
                $result[$key] = $value->format('Y-m-d H:i:s');
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }
}
