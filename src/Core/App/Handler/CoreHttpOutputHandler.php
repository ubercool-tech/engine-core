<?php

namespace Engine\Core\App\Handler;

use Engine\Api\Enum\ResponseCodeEnum;
use Engine\Core\App\Contract\OutputHandlerInterface;
use Engine\Core\Dto\WebAppResponseDto;
use Engine\Helper\ObjectHelper;

class CoreHttpOutputHandler implements OutputHandlerInterface
{
    /**
     * @param mixed $response
     *
     * @return void
     */
    public function outputResponse(mixed $response): void
    {
        if ($response instanceof WebAppResponseDto) {
            if ($response->redirectPath) {
                header('Location: ' . $response->redirectPath);
            }
            if ($response->code !== ResponseCodeEnum::OK->value) {
                header('HTTP/1.0 ' . $response->code, true, $response->code);
            }

            if (is_array($response->body) || is_object($response->body)) {
                $response = $response->body;
            }
        }

        if (is_array($response) || is_object($response)) {
            header('Content-type: application/json');
            if (is_object($response)) {
                $response = ObjectHelper::getAsArray($response);
            }
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
        }
    }
}
