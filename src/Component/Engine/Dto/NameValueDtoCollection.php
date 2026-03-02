<?php

namespace Engine\Component\Engine\Dto;

use Engine\Component\Engine\Abstract\AbstractCollection;

class NameValueDtoCollection extends AbstractCollection
{
    public function __construct(
        NameValueDto ...$elements
    ) {
        parent::__construct(...$elements);
    }
}
