<?php

namespace App\Exceptions;

use Throwable;
use TypeError;
use ErrorException;
use App\Smart\SmartApp;
use Illuminate\Http\Response;
use InvalidArgumentException;
use Illuminate\Support\Facades\App;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\ErrorHandler\Error\FatalError;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Illuminate\Auth\AuthenticationException;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

     /**
     * This return Tudurich app error instead of exception error
     * when resource route does not exist
     * @param mixed $request
     * @param Throwable $exception
     *
     * @return [type]
     */
    public function render($request, \Throwable $exception)
    {
        if ($exception instanceof AuthenticationException) {
            // If the request is an API route, return JSON
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Unauthenticated: Missing or invalid token.'
                ], 401);
            }
        }

        return parent::render($request, $exception);
    }


    protected function unauthenticated($request, AuthenticationException $exception)
    {
        if ($request->is('api/*')) {
            return response()->json([
                'message' => 'Unauthenticated: Missing or invalid token.'
            ], 401);
        }

        return redirect()->guest(route('login'));
    }
}
