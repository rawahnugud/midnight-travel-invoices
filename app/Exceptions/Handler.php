<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->renderable(function (HttpException $e, $request) {
            if ($e->getPrevious() instanceof TokenMismatchException
                && $request->isMethod('post') && $request->is('login') && ! $request->expectsJson()) {
                return redirect()->route('login', ['expired' => 1], 303);
            }
        });

        $this->reportable(function (Throwable $e) {
            //
        });
    }
}
