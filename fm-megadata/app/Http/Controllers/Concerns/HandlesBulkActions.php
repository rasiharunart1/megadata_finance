<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/**
 * Validasi input ids[] untuk aksi bulk (select / select-all di halaman index).
 * Batas 500 baris per aksi agar tetap aman untuk request web.
 */
trait HandlesBulkActions
{
    /**
     * @return array<int, int>
     */
    protected function validateBulkIds(Request $request): array
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['required', 'integer'],
        ]);

        return array_values(array_unique(array_map('intval', $validated['ids'])));
    }
}
