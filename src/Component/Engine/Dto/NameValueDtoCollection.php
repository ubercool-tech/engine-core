<?php

namespace Engine\Component\Engine\Dto;

use Engine\Component\Engine\Abstract\AbstractCollection;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;

class NameValueDtoCollection extends AbstractCollection
{
    public function __construct(
        NameValueDto ...$elements
    ) {
        parent::__construct(...$elements);
    }

    /**
     * @param array $array
     *
     * @return NameValueDtoCollection
     *
     * @throws CollectionIntegrityException
     */
    public static function fromArray(array $array): NameValueDtoCollection
    {
        $nameValueDtoArray = [];
        if (!empty($array)) {
            foreach ($array as $key => $value) {
                $nameValueDtoArray[] = new NameValueDto(name: $key, value: $value);
            }
        }

        return new self(...$nameValueDtoArray);
    }
}
