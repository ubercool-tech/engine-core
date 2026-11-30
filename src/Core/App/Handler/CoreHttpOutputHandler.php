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
        $hasContentType = false;
        $isResponseDto = $response instanceof WebAppResponseDto;

        if ($isResponseDto) {
            foreach ($response->headers as $name => $values) {
                foreach ((array) $values as $index => $value) {
                    header($name . ': ' . $value, $index === 0 && strcasecmp($name, 'Set-Cookie') !== 0);
                    $hasContentType = $hasContentType || strcasecmp($name, 'Content-Type') === 0;
                }
            }

            if ($response->redirectPath) {
                header('Location: ' . $response->redirectPath);
            }
            if ($response->code !== ResponseCodeEnum::OK->value) {
                header('HTTP/1.0 ' . $response->code, true, $response->code);
            }

            $response = $response->body;
            if ($response === null) {
                return;
            }
            if (is_string($response)) {
                echo $response;

                return;
            }
        }

        if ($isResponseDto || is_array($response) || is_object($response)) {
            if (!$hasContentType) {
                header('Content-Type: application/json');
            }
            if (is_object($response)) {
                $response = ObjectHelper::getAsArray($response);
            }
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
        }
    }
}
