<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Notification;
use App\Utils\CsrfToken;
use App\Utils\FormToken;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

abstract class UtilisateurBaseController
{
    protected Engine $app;
    protected SimplePdo $db;
    protected Session $session;
    protected CsrfToken $csrfToken;
    protected FormToken $formToken;

    /**
     * @var array<int, array{key: string, label: string, path: string, icon: string}>
     */
    private const MENU = [
        ['key' => 'dashboard', 'label' => 'Tableau de bord', 'path' => 'dashboard', 'icon' => '⌂'],
        ['key' => 'souvenirs', 'label' => 'Mes souvenirs', 'path' => 'souvenirs', 'icon' => '▤'],
        ['key' => 'categories', 'label' => 'Mes catégories', 'path' => 'categories', 'icon' => '▣'],
        ['key' => 'favoris', 'label' => 'Mes favoris', 'path' => 'favoris', 'icon' => '♥'],
        ['key' => 'corbeille', 'label' => 'Corbeille', 'path' => 'corbeille', 'icon' => '♲'],
        ['key' => 'boutique', 'label' => 'Boutique', 'path' => 'boutique', 'icon' => '▣'],
        ['key' => 'panier', 'label' => 'Mon panier', 'path' => 'panier', 'icon' => '▢'],
        ['key' => 'commandes', 'label' => 'Mes commandes', 'path' => 'mes-commandes', 'icon' => '▤'],
        ['key' => 'historique', 'label' => 'Historique', 'path' => 'historique', 'icon' => '◷'],
        ['key' => 'profil', 'label' => 'Mon profil', 'path' => 'profil', 'icon' => '●'],
        ['key' => 'parametres', 'label' => 'Paramètres', 'path' => 'parametres', 'icon' => '⚙'],
    ];

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        CsrfToken $csrfToken,
        FormToken $formToken
    ) {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->csrfToken = $csrfToken;
        $this->formToken = $formToken;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function render(
        string $view,
        string $title,
        string $activeSection,
        array $data = []
    ): void {
        $utilisateur = $this->session->get('utilisateur');
        $notificationModel = new Notification($this->db);
        $this->app->render('utilisateur/' . $view, array_merge([
            'title' => $title . ' — My Memories',
            'active_section' => $activeSection,
            'menu_items' => self::MENU,
            'utilisateur' => is_array($utilisateur) ? $utilisateur : [],
            'csrf_token' => $this->csrfToken->generate(),
            'success' => $this->consumeMessage('user_success'),
            'error' => $this->consumeMessage('user_error'),
            'notifications_non_lues' => $notificationModel->compterNonLues($this->utilisateurId()),
        ], $data));
    }

    protected function utilisateurId(): int
    {
        $utilisateur = $this->session->get('utilisateur');
        $id = is_array($utilisateur)
            ? filter_var($utilisateur['id'] ?? null, FILTER_VALIDATE_INT)
            : false;

        return is_int($id) && $id > 0 ? $id : 0;
    }

    /**
     * @return array<string, mixed>
     */
    protected function utilisateur(): array
    {
        $utilisateur = $this->session->get('utilisateur');

        return is_array($utilisateur) ? $utilisateur : [];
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

    protected function verifyFormToken(string $form): bool
    {
        $candidate = $this->app->request()->data['form_token'] ?? null;
        if ($this->formToken->consume($form, $candidate)) {
            return true;
        }

        $this->app->halt(
            403,
            'Ce formulaire a déjà été envoyé ou a expiré. Rechargez la page.'
        );
        return false;
    }

    protected function success(string $message): void
    {
        $this->session->set('user_success', $message);
    }

    protected function failure(string $message): void
    {
        $this->session->set('user_error', $message);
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
    protected function readInt($value, int $default = 0): int
    {
        $integer = filter_var($value, FILTER_VALIDATE_INT);

        return is_int($integer) ? $integer : $default;
    }

    /**
     * @param mixed $value
     */
    protected function readString($value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
