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

        // Debug:
        log_message('debug', 'Language set: ' . $lang);
        // or
        die('Filter hit with lang: ' . $lang);

        $request->setLocale($lang);
        // service('request')->setLocale($lang); // important
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
