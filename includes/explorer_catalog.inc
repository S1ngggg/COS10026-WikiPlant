<?php
/**
 * Read-only catalogue helpers shared by Explore and Plants Management.
 *
 * All values originate from the plant table.  Presentation pages should use
 * these helpers instead of maintaining a second hard-coded catalogue.
 */

if (!function_exists('explorer_catalog_escape')) {
    function explorer_catalog_escape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('explorer_catalog_slug')) {
    function explorer_catalog_slug(string $value, string $fallback): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');

        return $slug !== '' ? $slug : $fallback;
    }
}

if (!function_exists('explorer_catalog_photo_path')) {
    /** Allows only a local catalogue image path to be rendered in public pages. */
    function explorer_catalog_photo_path($value): string
    {
        $path = trim((string) $value);

        return preg_match('#^(?:images|uploads)/[A-Za-z0-9._/-]+$#', $path) === 1
            ? $path
            : '';
    }
}

if (!function_exists('explorer_catalog_load')) {
    /** Returns all complete plant records grouped by family and genus. */
    function explorer_catalog_load(mysqli $conn): array
    {
        $sql = "SELECT plant_id,
                       COALESCE(NULLIF(common_name, ''), NULLIF(plant_name, ''), 'Unnamed plant') AS common_name,
                       scientific_name,
                       NULLIF(TRIM(family), '') AS family,
                       NULLIF(TRIM(genus), '') AS genus,
                       COALESCE(NULLIF(description, ''), NULLIF(comments, ''), '') AS description,
                       photo_path,
                       plant_category,
                       other_category,
                       observation_location,
                       native_range
                FROM plant
                ORDER BY family ASC, genus ASC, common_name ASC, plant_id ASC";

        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            throw new RuntimeException('Unable to prepare plant catalogue query.');
        }

        try {
            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException('Unable to load the plant catalogue.');
            }

            $result = mysqli_stmt_get_result($stmt);
            if ($result === false) {
                throw new RuntimeException('Unable to read the plant catalogue.');
            }

            $families = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $family = trim((string) ($row['family'] ?? ''));
                $genus = trim((string) ($row['genus'] ?? ''));
                $family = $family !== '' ? $family : 'Unclassified';
                $genus = $genus !== '' ? $genus : 'Unclassified';

                $familyKey = explorer_catalog_slug($family, 'unclassified');
                $genusKey = explorer_catalog_slug($genus, 'unclassified');

                if (!isset($families[$familyKey])) {
                    $families[$familyKey] = [
                        'id' => 'family-' . $familyKey,
                        'name' => $family,
                        'genera' => [],
                    ];
                }

                if (!isset($families[$familyKey]['genera'][$genusKey])) {
                    $families[$familyKey]['genera'][$genusKey] = [
                        'id' => 'genus-' . $genusKey,
                        'name' => $genus,
                        'plants' => [],
                    ];
                }

                $row['plant_id'] = (int) $row['plant_id'];
                $row['id'] = 'plant-' . $row['plant_id'];
                $families[$familyKey]['genera'][$genusKey]['plants'][] = $row;
            }

            mysqli_free_result($result);
            foreach ($families as &$familyData) {
                $familyData['genera'] = array_values($familyData['genera']);
            }
            unset($familyData);

            return array_values($families);
        } finally {
            mysqli_stmt_close($stmt);
        }
    }
}

if (!function_exists('explorer_catalog_count')) {
    function explorer_catalog_count(array $families): array
    {
        $genera = 0;
        $plants = 0;
        foreach ($families as $family) {
            $genera += count($family['genera']);
            foreach ($family['genera'] as $genus) {
                $plants += count($genus['plants']);
            }
        }

        return ['families' => count($families), 'genera' => $genera, 'plants' => $plants];
    }
}

if (!function_exists('explorer_catalog_map')) {
    /** Chooses the most accurate available location for a public map. */
    function explorer_catalog_map(array $plant): array
    {
        $nativeRange = trim((string) ($plant['native_range'] ?? ''));
        if ($nativeRange !== '') {
            return [
                'label' => 'Native range',
                'location' => $nativeRange,
                'query' => $nativeRange,
            ];
        }

        $observationLocation = trim((string) ($plant['observation_location'] ?? ''));
        if ($observationLocation !== '') {
            return [
                'label' => 'Observation location',
                'location' => $observationLocation,
                'query' => $observationLocation,
            ];
        }

        return [
            'label' => 'Location pending verification',
            'location' => 'Worldwide view',
            'query' => 'World',
        ];
    }
}

if (!function_exists('explorer_catalog_search')) {
    /** Searches public plant fields with a prepared statement. */
    function explorer_catalog_search(mysqli $conn, string $searchTerm, int $limit = 30): array
    {
        $limit = max(1, min($limit, 100));
        $sql = "SELECT plant_id, scientific_name,
                       COALESCE(NULLIF(common_name, ''), plant_name) AS common_name,
                       family, genus,
                       COALESCE(NULLIF(description, ''), comments) AS description,
                       photo_path, plant_category, other_category,
                       COALESCE(NULLIF(comments, ''), description) AS comments
                FROM plant
                WHERE scientific_name LIKE ? OR common_name LIKE ? OR plant_name LIKE ?
                   OR family LIKE ? OR genus LIKE ?
                ORDER BY common_name ASC
                LIMIT {$limit}";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            throw new RuntimeException('Unable to prepare plant search.');
        }

        try {
            // Treat backslash, % and _ as normal characters, not LIKE wildcards.
            $escapedTerm = str_replace(
                ['\\', '%', '_'],
                ['\\\\', '\\%', '\\_'],
                $searchTerm
            );
            $keyword = '%' . $escapedTerm . '%';
            if (!mysqli_stmt_bind_param($stmt, 'sssss', $keyword, $keyword, $keyword, $keyword, $keyword) || !mysqli_stmt_execute($stmt)) {
                throw new RuntimeException('Unable to search plants.');
            }
            $result = mysqli_stmt_get_result($stmt);
            if ($result === false) {
                throw new RuntimeException('Unable to read plant search results.');
            }
            $plants = mysqli_fetch_all($result, MYSQLI_ASSOC);
            mysqli_free_result($result);
            return $plants;
        } finally {
            mysqli_stmt_close($stmt);
        }
    }
}
