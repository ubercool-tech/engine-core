<?php

namespace Engine\Component\Api\Enum;

enum ResponseCodeEnum: int
{
    case PROCESSING = 102;
    case OK = 200;
    case CREATED = 201;
    case ACCEPTED = 202;
    case NO_CONTENT = 204;
    case MOVED_PERMANENTLY = 301;
    case FOUND = 302;
    case NOT_MODIFIED = 304;
    case USE_PROXY = 305;
    case TEMPORARY_REDIRECT = 307;
    case PERMANENT_REDIRECT = 308;

    case BAD_REQUEST = 400;
    case UNAUTHORIZED = 401;
    case PAYMENT_REQUIRED = 402;
    case FORBIDDEN = 403;
    case NOT_FOUND = 404;
    case METHOD_NOT_ALLOWED = 405;
    case NOT_ACCEPTABLE = 406;
    case REQUEST_TIMEOUT = 408;
    case CONFLICT = 409;
    case GONE = 410;
    case UNSUPPORTED_MEDIA_TYPE = 415;
    case UNPROCESSABLE_ENTITY = 422;
    case LOCKED = 423;
    case FAILED_DEPENDENCY = 424;
    case TOO_MANY_REQUESTS = 429;

    case INTERNAL_SERVER_ERROR = 500;

    public function getMessage(): string
    {
        return match($this) {
            self::PROCESSING => 'В обработке',
            self::OK => 'Успех',
            self::CREATED => 'Создано',
            self::ACCEPTED => 'Принято',
            self::NO_CONTENT => 'Нет содержимого',
            self::MOVED_PERMANENTLY => 'Перемещено навсегда',
            self::FOUND => 'Найдено',
            self::NOT_MODIFIED => 'Не изменялось',
            self::USE_PROXY => 'Используйте прокси',
            self::TEMPORARY_REDIRECT => 'Временное перенаправление',
            self::PERMANENT_REDIRECT => 'Постоянное перенаправление',
            self::BAD_REQUEST => 'Неверный запрос',
            self::UNAUTHORIZED => 'Требуется авторизация',
            self::PAYMENT_REQUIRED => 'Требуется оплата',
            self::FORBIDDEN => 'Доступ запрещён',
            self::NOT_FOUND => 'Не найдено',
            self::METHOD_NOT_ALLOWED => 'Метод не разрешён',
            self::NOT_ACCEPTABLE => 'Неприемлемо',
            self::REQUEST_TIMEOUT => 'Время запроса истекло',
            self::CONFLICT => 'Конфликт',
            self::GONE => 'Удалено',
            self::UNSUPPORTED_MEDIA_TYPE => 'Неподдерживаемый тип данных',
            self::UNPROCESSABLE_ENTITY => 'Необрабатываемый объект',
            self::LOCKED => 'Заблокировано',
            self::FAILED_DEPENDENCY => 'Ошибка зависимости',
            self::TOO_MANY_REQUESTS => 'Слишком много запросов',
            self::INTERNAL_SERVER_ERROR => 'Внутренняя ошибка сервера',
        };
    }
}
