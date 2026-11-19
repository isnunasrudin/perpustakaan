<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Buang parameter query yang kosong dari URL GET agar tautan tetap rapi.
 *
 * Contoh: /buku?q=&category_id=2&page=  ->  /buku?category_id=2
 */
class NormalizeEmptyQuery
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') || $request->query() === []) {
            return $next($request);
        }

        $filtered = $this->withoutEmptyValues($request->query());

        if ($filtered === $request->query()) {
            return $next($request);
        }

        return redirect()->to($request->url().($filtered === [] ? '' : '?'.http_build_query($filtered)));
    }

    /**
     * @param  array<mixed>  $values
     * @return array<mixed>
     */
    private function withoutEmptyValues(array $values): array
    {
        $result = [];

        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $nested = $this->withoutEmptyValues($value);

                if ($nested !== []) {
                    $result[$key] = $nested;
                }

                continue;
            }

            if ($value === null || $value === '') {
                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }
}
