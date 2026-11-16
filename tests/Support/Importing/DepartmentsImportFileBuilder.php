<?php

declare(strict_types=1);

namespace Tests\Support\Importing;

/** @extends FileBuilder<array<string, string>> */
class DepartmentsImportFileBuilder extends FileBuilder
{
    public function definition(): array
    {
        return [
            'name' => '',
            'parent_department' => '',
            'import_key' => '',
            'parent_import_key' => '',
        ];
    }
}
