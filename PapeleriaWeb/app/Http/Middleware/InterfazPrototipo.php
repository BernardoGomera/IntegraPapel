<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
class InterfazPrototipo {
    public function handle(Request $request, Closure $next) {
        $response = $next($request);
        if (!$response instanceof JsonResponse || $response->getStatusCode() !== 200 || $request->expectsJson() || $request->boolean('json')) return $response;
        $name = $request->route()->getName();
        if (!str_starts_with($name ?? '', 'prototipo.')) return $response;
        $module = substr($name, 10);
        $data = $response->getData(true);
        return response()->view('ui.admin', compact('module','data'));
    }
}
