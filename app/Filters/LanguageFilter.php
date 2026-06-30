<?php
// app/Filters/LanguageFilter.php
namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

class LanguageFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $lang = $session->get('lang') ?? 'en';

        $request->setLocale($lang);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
