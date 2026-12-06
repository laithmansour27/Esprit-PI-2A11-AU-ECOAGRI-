<?php

require_once __DIR__ . '/impl/FarmTimelineImpl.php';

class FarmTimeline
{
    public static function forUser(
        int $userId,
        string $role,
        ?int $parcelFilter = null,
        ?array $preloaded = null
    ): array {
        return farm_timeline_for_user($userId, $role, $parcelFilter, $preloaded);
    }
}
