<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Notification;

class NotificationController extends UtilisateurBaseController
{
    private const PAGE_SIZE = 30;

    private Notification $notificationModel;

    public function __construct(
        \flight\Engine $app,
        \flight\database\SimplePdo $db,
        \flight\Session $session,
        \App\Utils\CsrfToken $csrfToken,
        \App\Utils\FormToken $formToken
    ) {
        parent::__construct($app, $db, $session, $csrfToken, $formToken);
        $this->notificationModel = new Notification($db);
    }

    public function index(): void
    {
        $utilisateurId = $this->utilisateurId();
        $total = $this->notificationModel->compterPour($utilisateurId);
        $nombrePages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(
            max(1, $this->readInt($this->app->request()->query['page'] ?? 1, 1)),
            $nombrePages
        );

        $this->render('notifications/index', 'Notifications', 'notifications', [
            'notifications' => $this->notificationModel->listerPour(
                $utilisateurId,
                self::PAGE_SIZE,
                ($page - 1) * self::PAGE_SIZE
            ),
            'types' => Notification::types(),
            'page' => $page,
            'nombre_pages' => $nombrePages,
            'liens_pages' => $this->paginationLinks($page, $nombrePages),
        ]);
    }

    /**
     * @param string|int $id
     */
    public function marquerLue($id): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        $notificationId = filter_var($id, FILTER_VALIDATE_INT);
        if (!is_int($notificationId) || $notificationId <= 0) {
            $this->app->halt(404, 'Notification introuvable.');
            return;
        }

        if ($this->notificationModel->marquerLue($notificationId, $this->utilisateurId())) {
            $this->success('La notification a été marquée comme lue.');
        }

        $this->app->redirect($this->applicationPath('notifications'));
    }

    public function toutMarquerLues(): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }

        $nombre = $this->notificationModel->marquerToutesLues($this->utilisateurId());
        $this->success(
            $nombre > 0
                ? 'Toutes les notifications ont été marquées comme lues.'
                : 'Aucune notification non lue à marquer.'
        );
        $this->app->redirect($this->applicationPath('notifications'));
    }

    /**
     * @return array<int, array{number: int, query: string}>
     */
    private function paginationLinks(int $page, int $nombrePages): array
    {
        $links = [];
        for ($number = max(1, $page - 2); $number <= min($nombrePages, $page + 2); $number++) {
            $links[] = ['number' => $number, 'query' => http_build_query(['page' => $number])];
        }

        return $links;
    }
}
