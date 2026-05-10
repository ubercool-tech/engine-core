<?php

namespace Engine\Core\Dto;

use Engine\Core\Collection\AbstractCollection;
use Engine\Core\Collection\Exception\CollectionIntegrityException;

/** @extends AbstractCollection<NameValueDto> */
class NameValueDtoCollection extends AbstractCollection
{
    /**
     * @param NameValueDto ...$elements
     *
     * @throws CollectionIntegrityException
     */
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
