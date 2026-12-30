<?php

declare(strict_types=1);

namespace src\Models\Badges;

use src\Utils\Database\OcDb;
use src\Utils\Debug\Debug;

/**
 * Database access for badges.
 */
class BadgesRepository
{
    private readonly OcDb $db;

    /**
     * Constructor.
     *
     * @param OcDb|null $db Database connection (defaults to a new OcDb instance).
     */
    public function __construct(?OcDb $db = null)
    {
        $this->db = $db ?? OcDb::instance();
    }

    /**
     * Read a single badge category by its id.
     *
     * @return array<string, mixed>|null
     * @param int $id
     */
    public function findCategoryById(int $id): ?array
    {
        $statement = $this->db->multiVariableQuery(
            'SELECT `id`, `name`, `sequence`, `active`, `sort_desc`
             FROM `badge_categories`
             WHERE `id` = :1
             LIMIT 1',
            $id
        );
        $row = $this->db->dbResultFetchOneRowOnly($statement);
        return is_array($row) ? $row : null;
    }

    /**
     * Insert or update a badge category.
     *
     * @return int The category id.
     * @param int $id
     * @param string $name
     * @param int $sequence
     * @param int $active
     * @param int $sortDesc
     */
    public function saveCategory(int $id, string $name, int $sequence, int $active, int $sortDesc): int
    {
        if ($id <= 0) {
            return 0;
        }

        $this->db->multiVariableQuery(
            'UPDATE `badge_categories`
             SET `name` = :1, `sequence` = :2, `active` = :3, `sort_desc` = :4
             WHERE `id` = :5',
            $name,
            $sequence,
            $active,
            $sortDesc,
            $id
        );

        return $id;
    }

    /**
     * Read badge categories for the admin panel (with search, sort and pagination).
     *
     * @return array<int, array<string, mixed>>
     * @param string|null $name
     * @param int|null $id
     * @param string $sortSqlOrder
     * @param int $page
     * @param int $perPage
     */
    public function findAllCategoriesAdmin(?string $name, ?int $id, string $sortSqlOrder, int $page, int $perPage): array
    {
        $conditions = [];
        $params = [];
        $paramIndex = 1;
        if ($id !== null && $id > 0) {
            $conditions[] = '`id` = :' . $paramIndex;
            $params[] = $id;
            $paramIndex++;
        }
        if ($name !== null && $name !== '') {
            $conditions[] = '`name` LIKE :' . $paramIndex;
            $params[] = '%' . $name . '%';
            $paramIndex++;
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $orderBy = $sortSqlOrder;
        $offset = ($page - 1) * $perPage;
        $query = 'SELECT `id`, `name`, `sequence`, `active`, `sort_desc`
                  FROM `badge_categories`
                  ' . $where . '
                  ORDER BY ' . $orderBy . '
                  LIMIT ' . $offset . ', ' . $perPage;
        $statement = $this->db->multiVariableQuery($query, ...$params);
        return $this->db->dbResultFetchAll($statement);
    }

    /**
     * Count badge categories matching the search filter.
     * @param string|null $name
     * @param int|null $id
     * @return int
     */
    public function countCategoriesAdmin(?string $name, ?int $id): int
    {
        $conditions = [];
        $params = [];
        $paramIndex = 1;
        if ($id !== null && $id > 0) {
            $conditions[] = '`id` = :' . $paramIndex;
            $params[] = $id;
            $paramIndex++;
        }
        if ($name !== null && $name !== '') {
            $conditions[] = '`name` LIKE :' . $paramIndex;
            $params[] = '%' . $name . '%';
            $paramIndex++;
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $query = 'SELECT COUNT(*) AS `cnt` FROM `badge_categories` ' . $where;
        $statement = $this->db->multiVariableQuery($query, ...$params);
        $row = $this->db->dbResultFetchOneRowOnly($statement);
        return is_array($row) ? (int) ($row['cnt'] ?? 0) : 0;
    }

    /**
     * Read all active badge categories in their configured order.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findAllCategories(): array
    {
        $statement = $this->db->simpleQuery(
            'SELECT `id`, `name`, `sort_desc`
             FROM `badge_categories`
             WHERE `active` = 1
             ORDER BY `sequence` ASC'
        );

        return $this->db->dbResultFetchAll($statement);
    }

    /**
     * Read available description languages for a badge.
     *
     * @return array<int, string>
     * @param int $badgeId
     */
    public function findAvailableDescriptionLanguages(int $badgeId): array
    {
        $statement = $this->db->multiVariableQuery(
            'SELECT `language` FROM `badges_description` WHERE `id_badge` = :1',
            $badgeId
        );

        $rows = $this->db->dbResultFetchAll($statement);
        $langs = [];

        foreach ($rows as $row) {
            $langs[] = (string) $row['language'];
        }

        return $langs;
    }

    /**
     * Read a badge description for a specific language.
     *
     * @return array<string, mixed>|null
     * @param int $badgeId
     * @param string $language
     */
    public function findDescription(int $badgeId, string $language): ?array
    {
        $statement = $this->db->multiVariableQuery(
            'SELECT * FROM `badges_description` WHERE `id_badge` = :1 AND `language` = :2 LIMIT 1',
            $badgeId,
            $language
        );

        $row = $this->db->dbResultFetchOneRowOnly($statement);

        return is_array($row) ? $row : null;
    }

    /**
     * Read the main picture of a badge.
     *
     * @param int $badgeId
     * @return string|null
     */
    public function findBadgePicture(int $badgeId): ?string
    {
        $badge = $this->findBadgeById($badgeId);

        if (!is_array($badge) || empty($badge['picture'])) {
            return null;
        }

        return (string) $badge['picture'];
    }

    /**
     * Read pictures from badge levels (raw, ordered by level ascending).
     *
     * @return array<int, string>
     * @param int $badgeId
     */
    public function findBadgeLevelPictures(int $badgeId): array
    {
        $statement = $this->db->multiVariableQuery(
            'SELECT `picture`
             FROM `badge_levels`
             WHERE `badge_id` = :1
               AND `picture` IS NOT NULL
               AND `picture` <> \'\'
             ORDER BY `level` ASC',
            $badgeId
        );

        $rows = $this->db->dbResultFetchAll($statement);

        $pictures = [];
        foreach ($rows as $row) {
            $pictures[] = (string) $row['picture'];
        }

        return $pictures;
    }

    /**
     * Read a single badge by its id.
     *
     * @return array<string, mixed>|null
     * @param int $badgeId
     * @param string $picture
     */
    public function updateBadgePicture(int $badgeId, string $picture): void
    {
        $this->db->multiVariableQuery(
            'UPDATE `badges` SET `picture` = :1 WHERE `id` = :2',
            $picture,
            $badgeId
        );
    }

    /**
     * Clear the picture of a badge and return the previous path.
     *
     * @return string|null Previous picture path, or null if none.
     * @param int $badgeId
     */
    public function deleteBadgeImage(int $badgeId): ?string
    {
        $statement = $this->db->multiVariableQuery(
            'SELECT `picture` FROM `badges` WHERE `id` = :1 LIMIT 1',
            $badgeId
        );
        $row = $this->db->dbResultFetchOneRowOnly($statement);
        $picture = is_array($row) ? (string) ($row['picture'] ?? '') : '';

        $this->db->multiVariableQuery(
            'UPDATE `badges` SET `picture` = \'\' WHERE `id` = :1',
            $badgeId
        );

        return $picture !== '' ? $picture : null;
    }

    /**
     * Update the picture of a badge level.
     *
     * @param int    $badgeId Badge id.
     * @param int    $level   Level number.
     * @param string $picture Relative picture path.
     * @return void
     */
    public function updateLevelPicture(int $badgeId, int $level, string $picture): void
    {
        $this->db->multiVariableQuery(
            'UPDATE `badge_levels` SET `picture` = :1 WHERE `badge_id` = :2 AND `level` = :3',
            $picture,
            $badgeId,
            $level
        );
    }

    /**
     * Read a short description type by its id.
     *
     * @param int $typeId Type id.
     * @return array<string, mixed>|null
     */
    public function findShortDescriptionType(int $typeId): ?array
    {
        $statement = $this->db->multiVariableQuery(
            'SELECT `translation_key`
             FROM `badges_short_description_types`
             WHERE `id` = :1
             LIMIT 1',
            $typeId
        );
        $row = $this->db->dbResultFetchOneRowOnly($statement);
        return is_array($row) ? $row : null;
    }

    /**
     * Read a badge by its id.
     *
     * @param int $badgeId Badge id.
     * @return array<string, mixed>|null
     */
    public function findBadgeById(int $badgeId): ?array
    {
        $statement = $this->db->multiVariableQuery(
            'SELECT `id`, `name`, `long_name`, `category_id`, `sequence`,
                    `picture`, `trigger_type`, `short_description`, `short_description_type`, `description`,
                    `cfg_period_threshold`, `cfg_show_positions`,
                    `active`, `visible_in_map`, `display_restricted`,
                    `graphic_author`, `description_author`, `attendant`,
                    `belonging_query`, `gained_query`,
                    `count_query`, `recommended_query`, `titled_query`,
                    `show_positions_list`, `show_positions_map`, `level_presentation_mode`,
                    `can_edit`, `is_obtainable`
             FROM `badges`
             WHERE `id` = :1
             LIMIT 1',
            $badgeId
        );

        $row = $this->db->dbResultFetchOneRowOnly($statement);

        return is_array($row) ? $row : null;
    }

    /**
     * Read distinct owner ids of a badge.
     *
     * One person may hold several owner roles (keeper, description author,
     * graphic author), so DISTINCT is used to avoid duplicates.
     *
     * @return array<int, int>
     * @param int $badgeId
     */
    public function findDistinctOwnerIds(int $badgeId): array
    {
        $statement = $this->db->multiVariableQuery(
            'SELECT DISTINCT `id_owner`
             FROM `badges_owners`
             WHERE `id_badge` = :1',
            $badgeId
        );

        $rows = $this->db->dbResultFetchAll($statement);
        $ids = [];

        foreach ($rows as $row) {
            $ids[] = (int) $row['id_owner'];
        }

        return $ids;
    }

    /**
     * Check whether the given user is an owner of the badge.
     * @param int $badgeId
     * @param int $userId
     * @return bool
     */
    public function isOwner(int $badgeId, int $userId): bool
    {
        return in_array($userId, $this->findDistinctOwnerIds($badgeId), true);
    }

    /**
     * Read badge owners (raw rows joined with user and owner type).
     *
     * Returns one row per (badge, owner, type) assignment, ordered by
     * owner type and position. Repository only reads data.
     *
     * @return array<int, array<string, mixed>>
     * @param int $badgeId
     */
    public function findBadgeOwners(int $badgeId): array
    {
        $statement = $this->db->multiVariableQuery(
            'SELECT `bo`.`id_owner` AS `id_owner`,
                    `bo`.`id_owner_type` AS `id_owner_type`,
                    `bo`.`position` AS `position`,
                    `u`.`username` AS `username`,
                    `bot`.`translation_key` AS `translation_key`
             FROM `badges_owners` AS `bo`
             LEFT JOIN `user` AS `u` ON `u`.`user_id` = `bo`.`id_owner`
             LEFT JOIN `badges_owners_types` AS `bot` ON `bot`.`id` = `bo`.`id_owner_type`
             WHERE `bo`.`id_badge` = :1
             ORDER BY `bo`.`id_owner_type` ASC, `bo`.`position` ASC',
            $badgeId
        );

        return $this->db->dbResultFetchAll($statement);
    }

    /**
     * Read all cache positions that belong to a badge.
     *
     * `belonging_query` always returns cache ids (as `badge_position_id`).
     *
     * @return array<int, int>
     * @param int $badgeId
     */
    public function findBadgePositions(int $badgeId): array
    {
        $badge = $this->findBadgeById($badgeId);
        if ($badge === null) {
            return [];
        }

        $query = trim($badge['belonging_query'] ?? '');
        if ($query === '' || strtolower($query) === 'all') {
            return [];
        }

        try {
            $statement = $this->db->simpleQuery($query);
            $rows = $this->db->dbResultFetchAll($statement);
        } catch (\Throwable $e) {
            Debug::errorLog('BadgesRepository::findBadgePositions failed for badge ' . $badgeId . ': ' . $e->getMessage());

            return [];
        }

        $ids = [];
        foreach ($rows as $row) {
            $ids[] = (int) ($row['badge_position_id'] ?? reset($row));
        }

        return array_values(array_unique($ids));
    }

    /**
     * Count active caches among the badge's positions.
     *
     * @param int $badgeId
     * @return int
     */
    public function countActiveBadgePositions(int $badgeId): int
    {
        $badge = $this->findBadgeById($badgeId);
        if ($badge === null) {
            return 0;
        }

        $query = trim($badge['count_query'] ?? '');
        if ($query === '' || strtolower($query) === 'all') {
            return 0;
        }

        try {
            $statement = $this->db->simpleQuery($query);
            $row = $this->db->dbResultFetchOneRowOnly($statement);
        } catch (\Throwable $e) {
            Debug::errorLog('BadgesRepository::countActiveBadgePositions failed for badge ' . $badgeId . ': ' . $e->getMessage());

            return 0;
        }

        if (is_array($row)) {
            if (isset($row['cnt'])) {
                return (int) $row['cnt'];
            }
            // Fallback: first column value.
            $first = reset($row);
            if (is_numeric($first)) {
                return (int) $first;
            }
        }

        return 0;
    }

    /**
     * Read caches gained by a user for a badge.
     *
     * `gained_query` always filters by `:1` (user id) and returns position rows.
     *
     * @return array<int, array<string, mixed>>
     * @param int $badgeId
     * @param int $userId
     */
    public function findGainedPositions(int $badgeId, int $userId): array
    {
        $badge = $this->findBadgeById($badgeId);
        if ($badge === null) {
            return [];
        }

        $query = trim($badge['gained_query'] ?? '');
        if ($query === '' || strtolower($query) === 'all') {
            return [];
        }

        try {
            $statement = $this->db->multiVariableQuery($query, $userId);

            return $this->db->dbResultFetchAll($statement);
        } catch (\Throwable $e) {
            Debug::errorLog('BadgesRepository::findGainedPositions failed for badge ' . $badgeId . ': ' . $e->getMessage());

            return [];
        }
    }

    /**
     * Read levels of a badge, sorted by level ascending.
     *
     * @return array<int, array<string, mixed>>
     * @param int $badgeId
     */
    public function findLevels(int $badgeId): array
    {
        $statement = $this->db->multiVariableQuery(
            'SELECT `badge_levels`.`level` AS `level`,
                    `badge_levels`.`name` AS `name`,
                    `badge_levels`.`threshold` AS `threshold`,
                    `badge_levels`.`picture` AS `picture`,
                    `gain`.`counter` AS `gain_counter`,
                    `gain`.`last_date` AS `gain_last_date`
             FROM `badge_levels`
             LEFT OUTER JOIN (
                 SELECT `level_id`, COUNT(*) AS `counter`, MAX(`level_date`) AS `last_date`
                 FROM `badge_user`
                 WHERE `badge_id` = :1
                 GROUP BY `level_id`
             ) AS `gain` ON `gain`.`level_id` = `badge_levels`.`level`
             WHERE `badge_levels`.`badge_id` = :1
             ORDER BY `badge_levels`.`level` ASC',
            $badgeId
        );

        return $this->db->dbResultFetchAll($statement);
    }

    /**
     * Read recommended caches for a badge.
     *
     * Uses `recommended_query` (must return `cache_id` and `cache_name`).
     * Returns [] if the query is empty or fails (error is logged).
     *
     * @return array<int, array<string, mixed>>
     * @param int $badgeId
     */
    public function findRecommendedCaches(int $badgeId): array
    {
        return $this->runBadgeQuery($badgeId, 'recommended_query', 'BadgesRepository::findRecommendedCaches');
    }

    /**
     * Read caches of the week for a badge.
     *
     * Uses `titled_query` (must return `cache_id` and `cache_name`).
     * Returns [] if the query is empty or fails (error is logged).
     *
     * @return array<int, array<string, mixed>>
     * @param int $badgeId
     */
    public function findTitledCaches(int $badgeId): array
    {
        return $this->runBadgeQuery($badgeId, 'titled_query', 'BadgesRepository::findTitledCaches');
    }

    /**
     * Execute a badge SQL query stored in a column. Returns [] on empty/error.
     *
     * @return array<int, array<string, mixed>>
     * @param int $badgeId
     * @param string $column
     * @param string $context
     */
    private function runBadgeQuery(int $badgeId, string $column, string $context): array
    {
        $badge = $this->findBadgeById($badgeId);
        if ($badge === null) {
            return [];
        }

        $query = trim($badge[$column] ?? '');
        if ($query === '' || strtolower($query) === 'all') {
            return [];
        }

        try {
            $statement = $this->db->simpleQuery($query);

            return $this->db->dbResultFetchAll($statement);
        } catch (\Throwable $e) {
            Debug::errorLog($context . ' failed for badge ' . $badgeId . ': ' . $e->getMessage());

            return [];
        }
    }

    /**
     * Insert a new badge_user progress row.
     * @param int $badgeId
     * @param int $userId
     * @param int $currVal
     * @param int $levelId
     * @param string $levelDate
     * @param int $prevVal
     * @param int $nextVal
     * @return void
     */
    public function insertUserBadgeProgress(int $badgeId, int $userId, int $currVal, int $levelId, string $levelDate, int $prevVal, int $nextVal): void
    {
        $this->db->multiVariableQuery(
            'INSERT INTO `badge_user`
             (`user_id`, `badge_id`, `level_id`, `level_date`, `curr_val`, `prev_val`, `next_val`, `description`)
             VALUES (:1, :2, :3, :4, :5, :6, :7, "")',
            $userId,
            $badgeId,
            $levelId,
            $levelDate,
            $currVal,
            $prevVal,
            $nextVal
        );
    }

    /**
     * Update an existing badge_user progress row.
     * @param int $badgeId
     * @param int $userId
     * @param int $currVal
     * @param int $levelId
     * @param string|null $levelDate
     * @param int $prevVal
     * @param int $nextVal
     * @return void
     */
    public function updateUserBadgeProgress(int $badgeId, int $userId, int $currVal, int $levelId, ?string $levelDate, int $prevVal, int $nextVal): void
    {
        $this->db->multiVariableQuery(
            'UPDATE `badge_user`
             SET `curr_val` = :1,
                 `level_id` = :2,
                 `level_date` = COALESCE(:3, `level_date`),
                 `prev_val` = :4,
                 `next_val` = :5
             WHERE `badge_id` = :6 AND `user_id` = :7',
            $currVal,
            $levelId,
            $levelDate,
            $prevVal,
            $nextVal,
            $badgeId,
            $userId
        );
    }

    /**
     * Read a user's progress row for a badge.
     *
     * @param int $badgeId Badge id.
     * @param int $userId  User id.
     * @return array<string, mixed>|null
     */
    public function findUserBadgeProgress(int $badgeId, int $userId): ?array
    {
        $statement = $this->db->multiVariableQuery(
            'SELECT `level_id`, `curr_val`, `prev_val`, `next_val`, `level_date`
             FROM `badge_user`
             WHERE `badge_id` = :1
               AND `user_id` = :2
             LIMIT 1',
            $badgeId,
            $userId
        );
        $row = $this->db->dbResultFetchOneRowOnly($statement);
        return is_array($row) ? $row : null;
    }

    /**
     * Read progress rows for all badges of a user.
     *
     * @return array<int, array<string, mixed>> keyed by badge_id
     * @param int $userId
     */
    public function findUserBadgesProgress(int $userId): array
    {
        $statement = $this->db->multiVariableQuery(
            'SELECT `badge_id`, `level_id`, `curr_val`, `prev_val`, `next_val`, `level_date`
             FROM `badge_user`
             WHERE `user_id` = :1',
            $userId
        );
        $rows = $this->db->dbResultFetchAll($statement);

        $result = [];
        foreach ($rows as $row) {
            $result[(int) ($row['badge_id'] ?? 0)] = $row;
        }
        return $result;
    }

    /**
     * Read users who gained a given level of a badge, paginated.
     *
     * @param int $badgeId Badge id.
     * @param int $level   Level number.
     * @param int $page    Page number.
     * @param int $perPage Items per page.
     * @return array{badgeId:int,level:int,page:int,perPage:int,total:int,users:array<int,array<string,mixed>>}
     */
    public function findBadgeLevelGainers(int $badgeId, int $level, int $page = 1, int $perPage = 20): array
    {
        if ($page < 1) {
            $page = 1;
        }
        if ($perPage < 1) {
            $perPage = 20;
        }
        $offset = ($page - 1) * $perPage;

        $countStatement = $this->db->multiVariableQuery(
            'SELECT COUNT(*) AS `cnt`
             FROM `badge_user`
             WHERE `badge_id` = :1
               AND `level_id` = :2',
            $badgeId,
            $level
        );
        $countRow = $this->db->dbResultFetchOneRowOnly($countStatement);
        $total = is_array($countRow) ? (int) ($countRow['cnt'] ?? 0) : 0;

        $statement = $this->db->multiVariableQuery(
            'SELECT `bu`.`user_id` AS `user_id`,
                    `u`.`username` AS `username`,
                    `bu`.`curr_val` AS `curr_val`,
                    `bu`.`level_date` AS `level_date`
             FROM `badge_user` AS `bu`
             JOIN `user` AS `u` ON `u`.`user_id` = `bu`.`user_id`
             WHERE `bu`.`badge_id` = :1
               AND `bu`.`level_id` = :2
             ORDER BY `bu`.`curr_val` DESC, `bu`.`level_date` DESC
             LIMIT ' . $offset . ', ' . $perPage,
            $badgeId,
            $level
        );
        $rows = $this->db->dbResultFetchAll($statement);

        $users = [];
        foreach ($rows as $row) {
            $users[] = [
                'userId' => (int) ($row['user_id'] ?? 0),
                'username' => (string) ($row['username'] ?? ''),
                'currVal' => (int) ($row['curr_val'] ?? 0),
                'levelDate' => !empty($row['level_date'])
                    ? date('d-m-Y', strtotime((string) $row['level_date']))
                    : '',
            ];
        }

        return [
            'badgeId' => $badgeId,
            'level' => $level,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'users' => $users,
        ];
    }

    /**
     * Clear the picture of a badge level and return the previous path.
     *
     * @return string|null Previous picture path, or null if none.
     * @param int $badgeId
     * @param int $level
     */
    public function deleteLevelImage(int $badgeId, int $level): ?string
    {
        $statement = $this->db->multiVariableQuery(
            'SELECT `picture` FROM `badge_levels` WHERE `badge_id` = :1 AND `level` = :2 LIMIT 1',
            $badgeId,
            $level
        );
        $row = $this->db->dbResultFetchOneRowOnly($statement);
        $picture = is_array($row) ? (string) ($row['picture'] ?? '') : '';

        $this->db->multiVariableQuery(
            'UPDATE `badge_levels` SET `picture` = NULL WHERE `badge_id` = :1 AND `level` = :2',
            $badgeId,
            $level
        );

        return $picture !== '' ? $picture : null;
    }

    /**
     * Update the name of a badge level.
     * @param int $badgeId
     * @param int $level
     * @param string $name
     * @return void
     */
    public function saveLevelName(int $badgeId, int $level, string $name): void
    {
        $this->db->multiVariableQuery(
            'UPDATE `badge_levels` SET `name` = :1 WHERE `badge_id` = :2 AND `level` = :3',
            $name,
            $badgeId,
            $level
        );
    }

    /**
     * Read raw levels of a badge (without gain aggregates).
     *
     * @return array<int, array<string, mixed>>
     * @param int $badgeId
     */
    public function findLevelsRaw(int $badgeId): array
    {
        $statement = $this->db->multiVariableQuery(
            'SELECT `level`, `name`, `threshold`, `picture`
             FROM `badge_levels`
             WHERE `badge_id` = :1
             ORDER BY `level` ASC',
            $badgeId
        );
        return $this->db->dbResultFetchAll($statement);
    }

    /**
     * Update basic fields of a badge.
     * @param int $id
     * @param string $name
     * @param int $categoryId
     * @param int $sequence
     * @param int $active
     * @return void
     */
    public function saveBadgeBasic(int $id, string $name, int $categoryId, int $sequence, int $active, string $longName = '', int $visibleInMap = 0, int $displayRestricted = 0, int $isObtainable = 0, int $showPositionsList = 0, int $showPositionsMap = 0): void
    {
        if ($id > 0) {
            $this->db->multiVariableQuery(
                'UPDATE `badges` SET `name` = :1, `category_id` = :2, `sequence` = :3, `active` = :4,
                    `long_name` = :5, `visible_in_map` = :6, `display_restricted` = :7,
                    `is_obtainable` = :8, `show_positions_list` = :9, `show_positions_map` = :10
                WHERE `id` = :11',
                $name,
                $categoryId,
                $sequence,
                $active,
                $longName,
                $visibleInMap,
                $displayRestricted,
                $isObtainable,
                $showPositionsList,
                $showPositionsMap,
                $id
            );
        }
    }

    /**
     * Read badges for the admin panel (with search, sort and pagination).
     *
     * @return array<int, array<string, mixed>>
     * @param string $search
     * @param string $sortSqlOrder
     * @param int $page
     * @param int $perPage
     */
    public function findAllBadgesAdmin(string $search, string $sortSqlOrder, int $page, int $perPage): array
    {
        $where = '';
        $params = [];
        if ($search !== '') {
            if (ctype_digit($search)) {
                $where = 'WHERE `b`.`id` = :1';
                $params[] = (int) $search;
            } else {
                $where = 'WHERE `b`.`name` LIKE :1';
                $params[] = '%' . $search . '%';
            }
        }
        $orderBy = $sortSqlOrder;
        $offset = ($page - 1) * $perPage;
        $query = 'SELECT `b`.`id` AS `id`,
                         `b`.`name` AS `name`,
                         `b`.`category_id` AS `category_id`,
                         `bc`.`name` AS `category_name`,
                         `b`.`sequence` AS `sequence`,
                         `b`.`active` AS `active`,
                         `b`.`can_edit` AS `can_edit`
                  FROM `badges` AS `b`
                  LEFT JOIN `badge_categories` AS `bc` ON `bc`.`id` = `b`.`category_id`
                  ' . $where . '
                  ORDER BY ' . $orderBy . '
                  LIMIT ' . $offset . ', ' . $perPage;
        $statement = $this->db->multiVariableQuery($query, ...$params);
        return $this->db->dbResultFetchAll($statement);
    }

    /**
     * Count badges matching the search filter.
     * @param string $search
     * @return int
     */
    public function countBadgesAdmin(string $search): int
    {
        $where = '';
        $params = [];
        if ($search !== '') {
            if (ctype_digit($search)) {
                $where = 'WHERE `id` = :1';
                $params[] = (int) $search;
            } else {
                $where = 'WHERE `name` LIKE :1';
                $params[] = '%' . $search . '%';
            }
        }
        $query = 'SELECT COUNT(*) AS `cnt` FROM `badges` ' . $where;
        $statement = $this->db->multiVariableQuery($query, ...$params);
        $row = $this->db->dbResultFetchOneRowOnly($statement);
        return is_array($row) ? (int) ($row['cnt'] ?? 0) : 0;
    }

    /**
     * Read active badges for a given category.
     *
     * Only badges with `active = 1` are returned. The sort direction is taken
     * from the category (`sort_desc`: 0 = ascending, 1 = descending).
     * When $userId is given, only badges with a `badge_user` row for that
     * user and progress above zero are returned.
     *
     * @return array<int, array<string, mixed>>
     * @param int $categoryId
     * @param bool $sortDescending
     * @param int|null $userId
     */
    public function findBadgesByCategory(
        int $categoryId,
        bool $sortDescending = false,
        ?int $userId = null
    ): array {
        $orderBy = $sortDescending ? 'DESC' : 'ASC';
        $params = [$categoryId];
        $userCondition = '';

        if ($userId !== null) {
            $userCondition = ' AND EXISTS (
                SELECT 1
                FROM `badge_user` `bu`
                WHERE `bu`.`badge_id` = `badges`.`id`
                  AND `bu`.`user_id` = :2
                  AND `bu`.`curr_val` > 0
            )';
            $params[] = $userId;
        }

        $statement = $this->db->multiVariableQuery(
            'SELECT `id`, `name`, `long_name`, `category_id`, `sequence`,
                    `picture`, `trigger_type`, `short_description`,
                    `cfg_period_threshold`, `cfg_show_positions`,
                    `active`, `visible_in_map`, `display_restricted`
             FROM `badges`
             WHERE `category_id` = :1
               AND `active` = 1' . $userCondition . '
             ORDER BY `sequence` ' . $orderBy,
            ...$params
        );

        return $this->db->dbResultFetchAll($statement);
    }
}
