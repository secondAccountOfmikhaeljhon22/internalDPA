<?php

declare(strict_types=1);

namespace App;

final class Pagination
{
    /**
     * @return array{options:list<int>, per_page:int}
     */
    public static function resolvePageSize(int $total, int $requestedPerPage): array
    {
        $options = [5, 10, 20];
        $perPage = in_array($requestedPerPage, $options, true) ? $requestedPerPage : 10;

        if ($requestedPerPage >= 30 && $requestedPerPage % 10 === 0) {
            $validRequestedSize = true;
            for ($size = 30; $size <= $requestedPerPage; $size += 10) {
                if ($total < $size - 10) {
                    $validRequestedSize = false;
                    break;
                }
                $options[] = $size;
            }

            if ($validRequestedSize) {
                $perPage = $requestedPerPage;
            } else {
                $options = [5, 10, 20];
            }
        }

        if ($perPage >= 20 && $total >= $perPage) {
            $options[] = $perPage + 10;
        }

        return [
            'options' => $options,
            'per_page' => $perPage,
        ];
    }
}
