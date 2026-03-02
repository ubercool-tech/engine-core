<?php

namespace Engine\Component\Engine\Exception\Collection;

class CollectionIntegrityException extends CollectionException
{
    protected $message = 'При инициализации коллекции использование named-arguments для элементов запрещено';
}