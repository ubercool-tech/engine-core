<?php

namespace Engine\Core\Collection\Exception;

class CollectionIntegrityException extends CollectionException
{
    public $message = 'Unable to use named arguments while initializing collection elements';
}
