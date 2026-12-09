<?php

namespace App\Routes;

class Route
{
    /**
     * Routes enregistrées dans leur ordre de déclaration.
     *
     * @var list<array{url: string, controller: string, method: string}>
     */
    private static $routes = [];

    /**
     * Compare le chemin demandé à une route et récupère ses paramètres.
     *
     * @param string $pattern Route déclarée, par exemple /shops/{id}.
     * @param string $path Chemin demandé, par exemple /shops/42.
     * @return list<string>|null Les valeurs capturées dans l'ordre du chemin.
     *     Un tableau vide indique une route sans paramètres qui correspond.
     *     Null indique que le chemin ne correspond pas à la route.
     */
    private static function matchPath(string $pattern, string $path): ?array
    {
        $expectedSegments = explode('/', $pattern);
        $actualSegments = explode('/', $path);

        if (count($expectedSegments) !== count($actualSegments)) {
            return null;
        }

        $parameters = [];

        foreach ($expectedSegments as $index => $expected) {
            $actual = $actualSegments[$index];

            if (preg_match('/^\{[a-zA-Z_][a-zA-Z0-9_]*\}$/', $expected)) {
                if ($actual === '') {
                    return null;
                }

                $parameters[] = $actual;
            } elseif ($expected !== $actual) {
                return null;
            }
        }

        return $parameters;
    }

    /**
     * Enregistre une route qui répond aux requêtes GET.
     *
     * @param string $url Chemin de la route, par exemple /shops/{id}.
     * @param string $controller Action à appeler, au format Classe@méthode.
     */
    static public function get(string $url, string $controller): void
    {
        self::$routes[] = ['url' => $url, 'controller' => $controller, 'method' => 'GET'];
    }

    /**
     * Enregistre une route qui répond aux requêtes POST.
     *
     * @param string $url Chemin de la route, par exemple /shops/{id}.
     * @param string $controller Action à appeler, au format Classe@méthode.
     */
    static public function post(string $url, string $controller): void
    {
        self::$routes[] = ['url' => $url, 'controller' => $controller, 'method' => 'POST'];
    }

    /**
     * Envoie une réponse d'erreur en JSON pour l'API ou en HTML pour le site.
     *
     * @param int $status Code HTTP à renvoyer, par exemple 404.
     * @param string $message Message à afficher ou à renvoyer en JSON.
     * @param string $urlPath Chemin demandé, sans les paramètres de requête.
     */
    private static function respondWithError(
        int $status,
        string $message,
        string $urlPath
    ): void {
        http_response_code($status);

        $apiPath = BASE . '/api';

        if ($urlPath === $apiPath || str_starts_with($urlPath, $apiPath . '/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
            return;
        }

        \App\Providers\View::render('error', [
            'status' => $status,
            'message' => $message,
        ]);
    }

    /**
     * Trouve la route qui correspond au chemin et à la méthode HTTP,
     * puis appelle l'action du contrôleur.
     *
     * Transmet d'abord les paramètres du chemin dans leur ordre d'apparition,
     * puis les données du formulaire pour un POST et enfin les paramètres de
     * requête si l'URL en contient.
     *
     * Affiche la vue d'erreur avec un statut 404 si aucune route ne correspond
     * ou si la méthode demandée est absente du contrôleur.
     */
    static public function dispatch()
    {
        $url = $_SERVER['REQUEST_URI'];
        $urlSegments = explode('?', $url);
        $urlPath = $urlSegments[0];
        $method = $_SERVER['REQUEST_METHOD'];
        try {
            foreach (self::$routes as $route) {
                $routeParams = self::matchPath(BASE . $route['url'], $urlPath);
                if ($routeParams !== null && $route['method'] === $method) {
                    $controllerSegments = explode('@', $route['controller']);
                    $controllerName = 'App\\Controllers\\' . $controllerSegments[0];
                    $methodName = $controllerSegments[1];
                    $controllerInstance = new $controllerName();

                    if (!method_exists($controllerInstance, $methodName)) {
                        self::respondWithError(404, 'Page introuvable.', $urlPath);
                        return;
                    }


                    $arguments = $routeParams;

                    if ($method === 'POST') {
                        $arguments[] = $_POST;
                    }

                    if (isset($urlSegments[1])) {
                        parse_str($urlSegments[1], $queryParams);
                        $arguments[] = $queryParams;
                    }

                    $controllerInstance->$methodName(...$arguments);
                    return;
                }
            }
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());

            self::respondWithError(
                500,
                'Une erreur est survenue. Réessayez dans quelques instants.',
                $urlPath
            );

            return;
        }
        self::respondWithError(404, 'Page introuvable.', $urlPath);
        return;
    }
}
