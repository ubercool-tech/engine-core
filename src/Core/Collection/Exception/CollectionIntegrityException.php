<?php

namespace Engine\Core\Collection\Exception;

class CollectionIntegrityException extends CollectionException
{
    protected $message = 'При инициализации коллекции использование named-arguments для элементов запрещено';
}