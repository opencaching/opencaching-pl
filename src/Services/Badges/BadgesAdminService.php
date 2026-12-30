<?php

namespace src\Services\Badges;

use RuntimeException;
use src\Enums\BadgeSortEnum;
use src\Models\Badges\BadgesRepository;

/**
 * Service for badge admin operations.
 */
class BadgesAdminService
{
    private BadgesRepository $repository;

    /**
     * __construct.
     * @param BadgesRepository|null $repository
     */
    public function __construct(?BadgesRepository $repository = null)
    {
        $this->repository = $repository ?? new BadgesRepository();
    }

    /**
     * getBadges.
     * @param string $search
     * @param BadgeSortEnum $sort
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getBadges(string $search, BadgeSortEnum $sort, int $page, int $perPage): array
    {
        $total = $this->repository->countBadgesAdmin($search);
        $items = $this->repository->findAllBadgesAdmin($search, $sort->sqlOrder(), $page, $perPage);

        return [
            'items' => $items,
            'total' => $total,
        ];
    }

    /**
     * getBadge.
     * @param int $id
     * @return array|null
     */
    public function getBadge(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        return $this->repository->findBadgeById($id);
    }

    /**
     * getBadgeLevels.
     * @param int $id
     * @return array
     */
    public function getBadgeLevels(int $id): array
    {
        if ($id <= 0) {
            return [];
        }

        return $this->repository->findLevelsRaw($id);
    }

    /**
     * getCategories.
     * @return array
     */
    public function getCategories(): array
    {
        return $this->repository->findAllCategories();
    }

    /**
     * updateBadgePicture.
     * @param int $badgeId
     * @param string $picture
     * @return void
     */
    public function updateBadgePicture(int $badgeId, string $picture): void
    {
        $this->repository->updateBadgePicture($badgeId, $picture);
    }

    /**
     * updateLevelPicture.
     * @param int $badgeId
     * @param int $level
     * @param string $picture
     * @return void
     */
    public function updateLevelPicture(int $badgeId, int $level, string $picture): void
    {
        $this->repository->updateLevelPicture($badgeId, $level, $picture);
    }

    /**
     * deleteBadgeImage.
     * @param int $badgeId
     * @return void
     */
    public function deleteBadgeImage(int $badgeId): void
    {
        $picture = $this->repository->deleteBadgeImage($badgeId);
        if ($picture === null) {
            return;
        }

        $dynBase = rtrim(\src\Models\OcConfig\OcConfig::getDynFilesPath(true), '/');
        $badgesDir = $dynBase . '/images/uploads/badges/main';

        $relative = ltrim($picture, '/');
        $fullPath = $dynBase . '/' . $relative;

        $realBase = realpath($badgesDir);
        $realFile = realpath($fullPath);

        if ($realBase !== false && $realFile !== false && strpos($realFile, $realBase . DIRECTORY_SEPARATOR) === 0) {
            if (is_file($realFile)) {
                @unlink($realFile);
            }
        }
    }

    /**
     * deleteLevelImage.
     * @param int $badgeId
     * @param int $level
     * @return void
     */
    public function deleteLevelImage(int $badgeId, int $level): void
    {
        $picture = $this->repository->deleteLevelImage($badgeId, $level);
        if ($picture === null) {
            return;
        }

        // Only delete files located in the dynamic files directory, under badges/.
        $dynBase = rtrim(\src\Models\OcConfig\OcConfig::getDynFilesPath(true), '/');
        $badgesDir = $dynBase . '/images/uploads/badges/levels';

        $relative = ltrim($picture, '/');
        // strip leading "images/" or similar? assume stored relative to dyn base or web root
        $fullPath = $dynBase . '/' . $relative;

        $realBase = realpath($badgesDir);
        $realFile = realpath($fullPath);

        if ($realBase !== false && $realFile !== false && strpos($realFile, $realBase . DIRECTORY_SEPARATOR) === 0) {
            if (is_file($realFile)) {
                @unlink($realFile);
            }
        }
    }

    /**
     * saveLevelNames.
     * @param int $badgeId
     * @param array $names
     * @return void
     */
    public function saveLevelNames(int $badgeId, array $names): void
    {
        foreach ($names as $level => $name) {
            $trimmed = trim((string) $name);
            if (mb_strlen($trimmed) > 30) {
                throw new RuntimeException('form_error_field_too_long', 400);
            }
            $this->repository->saveLevelName($badgeId, (int) $level, $trimmed);
        }
    }

    /**
     * @param array{name:string,category_id:int,sequence:int,active:int,long_name?:string,visible_in_map?:int,display_restricted?:int,is_obtainable?:int,show_positions_list?:int,show_positions_map?:int} $data
     * @return array{errors:array<string,string>,id:int}
     */
    public function saveBadge(int $id, array $data): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        $categoryId = (int) ($data['category_id'] ?? 0);
        $sequence = (int) ($data['sequence'] ?? 0);
        $active = array_key_exists('active', $data) ? (!empty($data['active']) ? 1 : 0) : null;
        $longName = array_key_exists('long_name', $data) ? trim((string) $data['long_name']) : null;
        $visibleInMap = array_key_exists('visible_in_map', $data) ? (!empty($data['visible_in_map']) ? 1 : 0) : null;
        $displayRestricted = array_key_exists('display_restricted', $data) ? (!empty($data['display_restricted']) ? 1 : 0) : null;
        $isObtainable = array_key_exists('is_obtainable', $data) ? (!empty($data['is_obtainable']) ? 1 : 0) : null;
        $showPositionsList = array_key_exists('show_positions_list', $data) ? (!empty($data['show_positions_list']) ? 1 : 0) : null;
        $showPositionsMap = array_key_exists('show_positions_map', $data) ? (!empty($data['show_positions_map']) ? 1 : 0) : null;

        $existing = null;
        if ($id > 0) {
            $existing = $this->repository->findBadgeById($id);
            if ($name === '') {
                $name = trim((string) ($existing['name'] ?? ''));
            }
            if ($categoryId === 0) {
                $categoryId = (int) ($existing['category_id'] ?? 0);
            }
            if ($active === null) {
                $active = (int) ($existing['active'] ?? 0);
            }
            if ($longName === null) {
                $longName = trim((string) ($existing['long_name'] ?? ''));
            }
            if ($visibleInMap === null) {
                $visibleInMap = (int) ($existing['visible_in_map'] ?? 0);
            }
            if ($displayRestricted === null) {
                $displayRestricted = (int) ($existing['display_restricted'] ?? 0);
            }
            if ($isObtainable === null) {
                $isObtainable = (int) ($existing['is_obtainable'] ?? 0);
            }
            if ($showPositionsList === null) {
                $showPositionsList = (int) ($existing['show_positions_list'] ?? 0);
            }
            if ($showPositionsMap === null) {
                $showPositionsMap = (int) ($existing['show_positions_map'] ?? 0);
            }
        }

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'form_error_field_is_required';
        } elseif (mb_strlen($name) > 30) {
            $errors['name'] = 'form_error_field_too_long';
        }
        if ($sequence < 1 || $sequence > 100000) {
            $errors['sequence'] = 'sequence_out_of_range';
        }
        if ($categoryId <= 0) {
            $errors['category_id'] = 'form_error_field_is_required';
        }
        if ($longName !== null && mb_strlen($longName) > 255) {
            $errors['long_name'] = 'form_error_field_too_long';
        }

        if ($errors !== []) {
            return ['errors' => $errors, 'id' => $id];
        }

        if ($active === null) {
            $active = 0;
        }
        if ($longName === null) {
            $longName = '';
        }
        if ($visibleInMap === null) {
            $visibleInMap = 0;
        }
        if ($displayRestricted === null) {
            $displayRestricted = 0;
        }
        if ($isObtainable === null) {
            $isObtainable = 0;
        }
        if ($showPositionsList === null) {
            $showPositionsList = 0;
        }
        if ($showPositionsMap === null) {
            $showPositionsMap = 0;
        }

        $this->repository->saveBadgeBasic(
            $id,
            $name,
            $categoryId,
            $sequence,
            $active,
            $longName,
            $visibleInMap,
            $displayRestricted,
            $isObtainable,
            $showPositionsList,
            $showPositionsMap
        );

        return ['errors' => [], 'id' => $id];
    }
}
