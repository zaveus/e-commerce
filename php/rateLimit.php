<?php

function allowRequest($dbConnect, $scope, $maxAttempts) {
    $stmt = $dbConnect->prepare("
        INSERT INTO rate_limits (
            scope,
            attempts,
            window_started
        )
        VALUES (:scope, 1, CURRENT_TIMESTAMP)

        ON CONFLICT (scope) DO UPDATE SET

            attempts = CASE
                WHEN rate_limits.window_started
                    <= CURRENT_TIMESTAMP - INTERVAL '10 minutes'
                THEN 1
                ELSE rate_limits.attempts + 1
            END,

            window_started = CASE
                WHEN rate_limits.window_started
                    <= CURRENT_TIMESTAMP - INTERVAL '10 minutes'
                THEN CURRENT_TIMESTAMP
                ELSE rate_limits.window_started
            END

        WHERE
            rate_limits.window_started
                <= CURRENT_TIMESTAMP - INTERVAL '10 minutes'
            OR rate_limits.attempts < :max_attempts

        RETURNING attempts
    ");

    $stmt->execute([
        'scope' => $scope,
        'max_attempts' => $maxAttempts
    ]);

    return $stmt->fetchColumn() !== false;
}