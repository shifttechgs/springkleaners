<?php

namespace App\Http\Middleware;

use App\Support\Prices;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Fills {price:…} placeholders in every page with the live Admin prices (see App\Support\Prices). */
class FillPrices
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response instanceof StreamedResponse || $response instanceof BinaryFileResponse) {
            return $response;
        }

        $content = $response->getContent();
        if (is_string($content) && str_contains($content, '{price:')) {
            $response->setContent(Prices::fill($content));
            $response->headers->remove('Content-Length');
        }

        return $response;
    }
}
