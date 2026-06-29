<?php namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

class Throttle implements FilterInterface
{
        /**
         * This is a demo implementation of using the Throttler class
         * to implement rate limiting for your application.
         *
         * @param RequestInterface|\CodeIgniter\HTTP\IncomingRequest $request
         * @param array|null                                         $arguments
         *
         * @return mixed
         */
        public function before(RequestInterface $request, $arguments = null)
        {
                $throttler = Services::throttler();

                // Buat key unik gabungan dari IP Address + Path URI agar tidak memblokir rute lain
                $ip = $request->getIPAddress();
                $path = $request->getUri()->getPath();
                $key = md5($ip . $path);

                // Default limit: 20 request per menit jika tidak ditentukan di route/filter config
                $limit     = isset($arguments[0]) ? (int) $arguments[0] : 20;
                $timeframe = isset($arguments[1]) ? (int) $arguments[1] : MINUTE;

                if ($throttler->check($key, $limit, $timeframe) === false)
                {
                        // Jika request berupa AJAX atau mengarah ke API, kembalikan respons JSON
                        if ($request->isAJAX() || strpos($path, 'api') !== false || strpos($path, 'webhook') !== false)
                        {
                                return Services::response()
                                        ->setStatusCode(429)
                                        ->setJSON([
                                                'error'   => 'Too Many Requests',
                                                'message' => 'Anda terlalu cepat mengirim permintaan. Silakan tunggu sebentar.'
                                        ]);
                        }

                        // Untuk request web biasa, kembalikan halaman error HTML
                        return Services::response()
                                ->setStatusCode(429)
                                ->setBody('<div style="text-align:center; margin-top:100px; font-family:sans-serif;">
                                    <h1>429 Too Many Requests</h1>
                                    <p>Anda melakukan terlalu banyak permintaan dalam waktu singkat. Silakan tunggu beberapa saat lalu muat ulang halaman.</p>
                                </div>');
                }
        }

        //--------------------------------------------------------------------

        /**
         * We don't have anything to do here.
         *
         * @param RequestInterface|\CodeIgniter\HTTP\IncomingRequest $request
         * @param ResponseInterface|\CodeIgniter\HTTP\Response       $response
         * @param array|null                                         $arguments
         *
         * @return mixed
         */
        public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
        {
        }
}