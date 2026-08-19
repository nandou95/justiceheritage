<?php

namespace App\Filters;

use App\Libraries\ComplainantAuth;
use App\Libraries\QueryGuard;
use App\Libraries\SessionIdleTimeout;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ComplainantAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        QueryGuard::boot();

        $auth = new ComplainantAuth();
        if ($auth->isAuthenticated()) {
            if ($auth->isIdleExpired()) {
                $auth->logout();

                return SessionIdleTimeout::deny(
                    $request,
                    'login',
                    lang('Site.login_err_idle_timeout')
                );
            }

            if (SessionIdleTimeout::shouldTouch($request)) {
                $auth->touchLastActivity();
            }

            return null;
        }

        return SessionIdleTimeout::deny(
            $request,
            'login',
            lang('Site.login_err_required'),
            'unauthenticated'
        );
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
