<?php

declare(strict_types=1);

namespace src\Controllers\Badges;

use src\Controllers\Core\ViewBaseController;
use src\Controllers\MainMapController;
use src\Services\Badges\BadgePositionsService;
use src\Utils\Uri\SimpleRouter;

/**
 * Map of badge positions.
 */
class BadgePositionsMapController extends ViewBaseController
{
    private readonly BadgePositionsService $service;

    public function __construct()
    {
        parent::__construct();
        $this->redirectNotLoggedUsers();
        $this->service = new BadgePositionsService();
    }

    /**
     * Check if an action is callable from the router.
     *
     * @param string $actionName Action name.
     * @return bool
     */
    public function isCallableFromRouter(string $actionName): bool
    {
        return in_array($actionName, ['index'], true);
    }

    /**
     * Show map of badge positions.
     *
     * @param int|null $badgeId Badge id.
     */
    public function index($badgeId = null)
    {
        if ($badgeId === null) {
            SimpleRouter::redirect(SimpleRouter::getLink('Badges.Badges'));
            return;
        }

        $badgeId = (int) $badgeId;
        if ($badgeId <= 0) {
            SimpleRouter::redirect(SimpleRouter::getLink('Badges.Badges'));
            return;
        }

        $badge = $this->service->findBadge($badgeId);
        if ($badge === null) {
            SimpleRouter::redirect(SimpleRouter::getLink('Badges.Badges'));
            return;
        }

        if (empty($badge['show_positions_map'])) {
            SimpleRouter::redirect(SimpleRouter::getLink('Badges.Badges', 'show', $badgeId));
            return;
        }

        $belongingQuery = trim((string) ($badge['belonging_query'] ?? ''));
        if ($belongingQuery === '' || strtolower($belongingQuery) === 'all') {
            SimpleRouter::redirect(SimpleRouter::getLink('Badges.Badges', 'show', $badgeId));
            return;
        }

        $mapData = $this->service->prepareMapData($belongingQuery);
        if ($mapData === null) {
            SimpleRouter::redirect(SimpleRouter::getLink('Badges.Badges', 'show', $badgeId));
            return;
        }

        SimpleRouter::redirect(
            SimpleRouter::getLink(MainMapController::class, 'fullscreen')
            . '?searchdata=' . urlencode($mapData['hash'])
            . '&bbox=' . urlencode($mapData['bbox'])
        );
    }

}