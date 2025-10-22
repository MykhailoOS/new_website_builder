<?php

declare(strict_types=1);

use JustSite\Core\Request;
use JustSite\Core\Response;
use JustSite\Core\Router;
use JustSite\Exceptions\HttpException;
use JustSite\Security\Csrf;
use JustSite\Security\Csp;
use JustSite\Services\CompileService;
use JustSite\Services\ComponentService;
use JustSite\Services\ProjectService;

$autoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload)) {
    require $autoload;
} else {
    spl_autoload_register(function (string $class): void {
        $prefix = 'JustSite\\';
        if (str_starts_with($class, $prefix)) {
            $path = __DIR__ . '/../app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (file_exists($path)) {
                require $path;
            }
        }
    });
}

Csrf::ensureSession();
Csrf::setCookie();
Csp::applyDefault(['frame-src' => "'self'", 'connect-src' => "'self'"]);

$request = Request::fromGlobals();
$action = $request->query('action', '');
$method = $request->method();

$router = new Router();
$compileService = new CompileService();
$componentService = new ComponentService();
$projectService = new ProjectService($componentService, $compileService);

$router->register('csrf.token', function () {
    return ['token' => Csrf::token()];
}, ['GET']);

$router->register('components.list', function (Request $req) use ($componentService) {
    $body = $req->json();
    $category = isset($body['category']) ? (string) $body['category'] : null;
    return ['items' => $componentService->list($category)];
});

$router->register('components.get', function (Request $req) use ($componentService) {
    $body = $req->json();
    $id = $body['id'] ?? null;
    if (!$id || !is_string($id)) {
        throw HttpException::badRequest('Component id is required');
    }
    return ['item' => $componentService->get($id)];
});

$router->register('compile', function (Request $req) use ($compileService) {
    $body = $req->json();
    $component = $body['component'] ?? null;
    $json = $body['json'] ?? [];
    $hbs = $body['hbs'] ?? null;
    $options = $body['options'] ?? [];
    if (!$component || !is_string($component)) {
        throw HttpException::badRequest('Component name required');
    }
    if (!$hbs || !is_string($hbs)) {
        throw HttpException::badRequest('HBS template required');
    }
    if (!is_array($json)) {
        throw HttpException::badRequest('JSON payload must be an object');
    }
    if (!is_array($options)) {
        throw HttpException::badRequest('Options payload must be an object');
    }
    return $compileService->compile($component, $json, $hbs, $options);
});

$router->register('projects.save', function (Request $req) use ($projectService) {
    $body = $req->json();
    return $projectService->save($body);
});

$router->register('projects.load', function (Request $req) use ($projectService) {
    $body = $req->json();
    $projectId = $body['projectId'] ?? null;
    if (!$projectId || !is_string($projectId)) {
        throw HttpException::badRequest('projectId is required');
    }
    return $projectService->load($projectId);
});

$router->register('projects.list', function () use ($projectService) {
    return ['items' => $projectService->list()];
});

$router->register('export.zip', function (Request $req) use ($projectService) {
    $body = $req->json();
    $projectId = $body['projectId'] ?? null;
    if (!$projectId || !is_string($projectId)) {
        throw HttpException::badRequest('projectId is required');
    }
    return $projectService->export($projectId);
});

try {
    if ($method !== 'GET') {
        Csrf::validate($request);
    }
    $result = $router->dispatch($action, $method, $request);
    Response::json(['ok' => true, 'data' => $result]);
} catch (HttpException $e) {
    Response::json(['ok' => false, 'error' => [
        'code' => $e->getStatus(),
        'message' => $e->getMessage(),
        'details' => $e->getDetails(),
    ]], $e->getStatus());
} catch (Throwable $e) {
    Response::json(['ok' => false, 'error' => [
        'code' => 500,
        'message' => 'Internal Server Error',
    ]], 500);
}
