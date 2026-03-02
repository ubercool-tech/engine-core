<?php

namespace Engine\Component\Api\Enum;

enum RequestMethodEnum
{
    case GET;
    case POST;
    case PUT;
    case DELETE;
    case OPTIONS;
    case PATCH;

    case HEAD;
}
