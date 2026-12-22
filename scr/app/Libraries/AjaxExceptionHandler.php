<?php

namespace App\Libraries;

use CodeIgniter\Debug\ExceptionHandler;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Security\Exceptions\SecurityException;
use Throwable;

class AjaxExceptionHandler implements ExceptionHandlerInterface
{
    public function __construct(private object $config) {}

    public function handle(Throwable $exception, RequestInterface $request, ResponseInterface $response, int $statusCode, int $exitCode): void
    {
        if ($exception instanceof SecurityException && $request->isAJAX()) {
            $response->setStatusCode(419, 'Authentication Timeout')->setJSON([
                'success' => false,
                'code' => 'csrf',
                'message' => 'Phiên bảo mật đã hết hạn. Vui lòng thử lại.',
                'csrf_token' => csrf_hash(),
            ]);
            $response->send();
            return;
        }

        (new ExceptionHandler($this->config))->handle($exception, $request, $response, $statusCode, $exitCode);
    }
}
