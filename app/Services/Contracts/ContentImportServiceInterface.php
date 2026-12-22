<?php

namespace App\Services\Contracts;

interface ContentImportServiceInterface
{
    public function import(string $kind, string $path, ?string $format, bool $publish): int;
}
