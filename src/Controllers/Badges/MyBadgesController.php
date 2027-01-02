<?php

declare(strict_types=1);

namespace src\Controllers\Badges;

use src\Controllers\Core\ViewBaseController;
use src\Models\User\User;
use src\Services\Badges\BadgesService;
use src\Utils\Uri\SimpleRouter;

/**
 * Badges in a user context (progress).
 */
class MyBadgesController extends ViewBaseController
{
    private readonly BadgesService $badgeService;

    public function __construct()
    {
        parent::__construct();
        $this->badgeService = new BadgesService();
    }

    /**
     * Render the list of badges with the given user's progress.
     *
     * @param int|null $userId
     */
    public function index($userId = null): void
    {
        $userId = (int) ($userId ?? ($this->loggedUser ? $this->loggedUser->getUserId() : 0));

        $user = $userId > 0 ? User::fromUserIdFactory($userId) : null;
        if ($user === null) {
            SimpleRouter::redirect(SimpleRouter::getLink('Badges.Badges'));
            return;
        }

        $progressMap = $this->badgeService->getUserBadgesProgress($userId);
        $categories = $this->badgeService->findAllActiveBadgesGroupedByCategory($userId);

        $result = [];
        foreach ($categories as $category) {
            $badges = [];
            foreach (($category['badges'] ?? []) as $badge) {
                $badgeId = (int) ($badge['id'] ?? 0);
                $progress = $progressMap[$badgeId] ?? null;
                $levelId = $progress !== null ? (int) ($progress['level_id'] ?? 0) : 0;

                $levels = $this->badgeService->findLevels($badgeId);
                $levelsCount = count($levels);
                $currVal = $progress !== null ? (int) ($progress['curr_val'] ?? 0) : 0;

                $levelState = $this->badgeService->resolveLevelProgress($levels, $levelId, $currVal, $progress);
                $currentLevel = $levelState['level'];
                $levelName = (string) ($currentLevel['name'] ?? '');
                $levelPicture = null;
                if ($progress !== null && $currentLevel !== null && ! empty($currentLevel['picture'])) {
                    $levelPicture = (string) $currentLevel['picture'];
                }
                $prevVal = $levelState['prevVal'];
                $nextVal = $levelState['nextVal'];
                $isMaxLevel = $levelState['isMaxLevel'];

                $ringStyle = $this->badgeService->getBadgeRingStyle($levelId, $levelsCount);
                $shortDesc = $this->badgeService->getShortDescription($badgeId, $currVal, $levelId, $progress);
                $levelRoman = $levelId >= 0 ? $this->badgeService->toRoman($levelId + 1) : '';

                $badges[] = [
                    'id' => $badgeId,
                    'name' => (string) ($badge['name'] ?? ''),
                    'picture' => $levelPicture !== null ? $levelPicture : (string) ($badge['picture'] ?? ''),
                    'levelId' => $levelId,
                    'levelsCount' => $levelsCount,
                    'ringColorClass' => $ringStyle['colorClass'],
                    'ringThickness' => $ringStyle['thickness'],
                    'currVal' => $currVal,
                    'nextVal' => $nextVal,
                    'isMaxLevel' => $isMaxLevel,
                    'ringPercent' => $this->badgeService->getBadgeProgressPercent($currVal, $prevVal, $nextVal, $isMaxLevel),
                    'levelName' => $levelName,
                    'levelRoman' => $levelRoman,
                    'levelDate' => $progress !== null ? (string) ($progress['level_date'] ?? '') : '',
                    'shortDesc' => $shortDesc ?? '',
                ];
            }

            $result[] = [
                'id' => (int) ($category['id'] ?? 0),
                'name' => (string) ($category['name'] ?? ''),
                'badges' => $badges,
            ];
        }

        $this->view->setVar('title', 'My Badges');
        $this->view->setVar('userId', $userId);
        $this->view->setVar('username', $user->getUserName());
        $this->view->setVar('categories', $result);
        $this->view->setTemplate('badges/indexUserBadge');
        $this->view->buildView();
    }

    /**
     * Render a single badge with the given user's progress.
     *
     * @param int|string $badgeId
     * @param int|null $userId
     */
    public function badge($badgeId, $userId = null): void
    {
        $badgeId = (int) $badgeId;
        $userId = (int) ($userId ?? ($this->loggedUser ? $this->loggedUser->getUserId() : 0));

        $badge = $this->badgeService->findBadgeById($badgeId);
        if ($badge === null) {
            SimpleRouter::redirect(SimpleRouter::getLink('Badges.MyBadges'));
            return;
        }

        $user = $userId > 0 ? User::fromUserIdFactory($userId) : null;
        if ($user === null) {
            SimpleRouter::redirect(SimpleRouter::getLink('Badges.Badges'));
            return;
        }

        $isOcteam = $this->loggedUser !== null && $this->loggedUser->hasOcTeamRole();
        if (empty($badge['active']) && ! $isOcteam) {
            SimpleRouter::redirect(SimpleRouter::getLink('Badges.MyBadges'));
            return;
        }

        $progress = $this->badgeService->getUserBadgeProgress($badgeId, $userId);
        $levelId = $progress !== null ? (int) ($progress['level_id'] ?? 0) : 0;
        $currVal = $progress !== null ? (int) ($progress['curr_val'] ?? 0) : 0;

        $levels = $this->badgeService->findLevels($badgeId);
        $levelsCount = count($levels);

        $levelState = $this->badgeService->resolveLevelProgress($levels, $levelId, $currVal, $progress);
        $currentLevel = $levelState['level'];
        $levelName = (string) ($currentLevel['name'] ?? '');
        $prevVal = $levelState['prevVal'];
        $nextVal = $levelState['nextVal'];
        $isMaxLevel = $levelState['isMaxLevel'];
        $levelPicture = null;
        if ($currentLevel !== null && ! empty($currentLevel['picture'])) {
            $levelPicture = (string) $currentLevel['picture'];
        }
        if ($levelPicture === null && ! empty($badge['picture'])) {
            $levelPicture = (string) $badge['picture'];
        }

        $ringStyle = $this->badgeService->getBadgeRingStyle($levelId, $levelsCount);
        $colorClass = $ringStyle['colorClass'];
        $ringPercent = $this->badgeService->getBadgeProgressPercent($currVal, $prevVal, $nextVal, $isMaxLevel);

        $requestedLang = isset($_GET['desclang']) ? (string) $_GET['desclang'] : null;
        $badgeDescription = $this->badgeService->getDescription($badgeId, $requestedLang);

        $this->view->loadJQuery();
        $this->view->loadJQueryUI();

        $this->view->setVar('title', 'My Badges - badge');
        $this->view->setVar('badge', $badge);
        $this->view->setVar('badgeId', $badgeId);
        $this->view->setVar('userId', $userId);
        $this->view->setVar('levelId', $levelId);
        $this->view->setVar('username', $user->getUserName());
        $this->view->setVar('badgePicture', $levelPicture);
        $levelRoman = $levelId >= 0 ? $this->badgeService->toRoman($levelId + 1) : '';

        $this->view->setVar('colorClass', $colorClass);
        $this->view->setVar('ringColorClass', $ringStyle['colorClass']);
        $this->view->setVar('ringThickness', $ringStyle['thickness']);
        $this->view->setVar('ringPercent', $ringPercent);
        $this->view->setVar('levelName', $levelName);
        $this->view->setVar('levelRoman', $levelRoman);
        $this->view->setVar('nextVal', $nextVal);
        $this->view->setVar('isMaxLevel', $isMaxLevel);
        $this->view->setVar('progress', $progress);
        $this->view->setVar('shortDesc', $this->badgeService->getShortDescription($badgeId, $currVal, $levelId, $progress));

        $popupBadgeId = isset($_POST['badgesPopupFor']) ? (int) $_POST['badgesPopupFor'] : 0;
        $this->view->setVar('showBadgePopup', $popupBadgeId === $badgeId);
        $this->view->setVar('activeCount', $this->badgeService->getBadgeStats($badgeId, $userId)['activeCount']);
        $this->view->setVar('badgeImages', $this->badgeService->findBadgeImages($badgeId));
        $this->view->setVar('levels', $this->badgeService->enrichLevelsWithRanges($levels, $progress));
        $this->view->setVar('recommendedCaches', $this->badgeService->findRecommendedCaches($badgeId));
        $this->view->setVar('titledCaches', $this->badgeService->findTitledCaches($badgeId));
        $this->view->setVar('badgeDescription', $badgeDescription);
        $this->view->setVar('badgeOwners', $this->badgeService->getBadgeOwners($badgeId));
        $this->view->setTemplate('badges/showUserBadge');
        $this->view->buildView();
    }

    public function isCallableFromRouter(string $actionName): bool
    {
        return in_array($actionName, ['index', 'badge'], true);
    }
}
