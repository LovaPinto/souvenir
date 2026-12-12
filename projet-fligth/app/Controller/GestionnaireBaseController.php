<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\CsrfToken;
use App\Utils\FormToken;
use flight\Engine;
use flight\Session;

/**
 * Shared helpers for manager screens: CSRF, one-time form tokens, flashes,
 * pagination and safe base-url building.
 */
abstract class GestionnaireBaseController
{
    protected Engine $app;

    protected Session $session;

    protected CsrfToken $csrfToken;

    protected FormToken $formToken;

    public function __construct(
        Engine $app,
        Session $session,
        CsrfToken $csrfToken,
        FormToken $formToken
    ) {
        $this->app = $app;
        $this->session = $session;
        $this->csrfToken = $csrfToken;
        $this->formToken = $formToken;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function render(
        string $view,
        string $heading,
        string $activeSection,
        array $data = []
    ): void {
        $utilisateur = $this->session->get('utilisateur');

        $this->app->render(
            'gestionnaire/' . $view,
            array_merge([
                'title' => $heading . ' — Espace gestionnaire',
                'heading' => $heading,
                'active_section' => $activeSection,
                'menu_items' => GestionnaireController::menuItems(),
                'utilisateur' => is_array($utilisateur) ? $utilisateur : [],
                'csrf_token' => $this->csrfToken->generate(),
                'success' => $this->consumeMessage('gestionnaire_success'),
                'error' => $this->consumeMessage('gestionnaire_error'),
            ], $data)
        );
    }

    protected function verifyCsrf(): bool
    {
        $request = $this->app->request();
        if ($this->csrfToken->isValid($request->data['csrf'] ?? null)) {
            return true;
        }

        $this->app->halt(403, 'Formulaire invalide. Rechargez la page et réessayez.');
        return false;
    }

    protected function verifyFormToken(string $form, bool $consume = true): bool
    {
        $request = $this->app->request();
        $candidate = $request->data['form_token'] ?? null;

        $valid = $consume
            ? $this->formToken->consume($form, $candidate)
            : $this->formToken->isValid($form, $candidate);

        if (!$valid) {
            $this->app->halt(
                403,
                'Ce formulaire a déjà été envoyé ou a expiré. Rechargez la page.'
            );
            return false;
        }

        return true;
    }

    protected function success(string $message): void
    {
        $this->session->set('gestionnaire_success', $message);
    }

    protected function failure(string $message): void
    {
        $this->session->set('gestionnaire_error', $message);
    }

    protected function consumeMessage(string $key): ?string
    {
        $message = $this->session->get($key);
        $this->session->delete($key);

        return is_string($message) ? $message : null;
    }

    protected function applicationPath(string $path): string
    {
        $baseUrl = rtrim((string) $this->app->get('flight.base_url'), '/');

        return $baseUrl . '/' . ltrim($path, '/');
    }

    /**
     * @param mixed $value
     */
    protected function readString($value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    /**
     * @param mixed $value
     */
    protected function readInt($value, int $default = 0): int
    {
        $integer = filter_var($value, FILTER_VALIDATE_INT);

        return is_int($integer) ? $integer : $default;
    }

    protected function utilisateurId(): int
    {
        $utilisateur = $this->session->get('utilisateur');
        if (!is_array($utilisateur)) {
            return 0;
        }

        $id = filter_var($utilisateur['id'] ?? null, FILTER_VALIDATE_INT);

        return is_int($id) ? $id : 0;
    }

    /**
     * @param array<string, mixed> $filters
     */
    protected function pageQuery(array $filters, int $page): string
    {
        $filters['page'] = $page;

        return http_build_query($filters);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array{number: int, query: string}>
     */
    protected function paginationLinks(
        int $page,
        int $nombrePages,
        array $filters
    ): array {
        $links = [];
        $first = max(1, $page - 2);
        $last = min($nombrePages, $page + 2);

        for ($number = $first; $number <= $last; $number++) {
            $links[] = [
                'number' => $number,
                'query' => $this->pageQuery($filters, $number),
            ];
        }

        return $links;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    protected function paginationData(int $page, int $parPage, int $total, array $filters): array
    {
        $nombrePages = max(1, (int) ceil($total / $parPage));
        $page = min(max(1, $page), $nombrePages);

        return [
            'page' => $page,
            'nombre_pages' => $nombrePages,
            'total' => $total,
            'liens_pages' => $this->paginationLinks($page, $nombrePages, $filters),
            'lien_precedent' => $page > 1
                ? $this->pageQuery($filters, $page - 1)
                : null,
            'lien_suivant' => $page < $nombrePages
                ? $this->pageQuery($filters, $page + 1)
                : null,
        ];
    }
}
