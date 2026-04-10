<?php

namespace Engine\Component\Api\Enum;

enum ContentTypeEnum: string
{
    case form = 'application/x-www-form-urlencoded';
    case json = 'application/json';
    case xml = 'application/xml';
    case text = 'text/plain';
    case html = 'text/html';
    case undefined = 'undefined';
}
