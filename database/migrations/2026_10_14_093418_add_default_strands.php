<?php

use Database\Seeders\StrandSeeder;
use Illuminate\Database\Migrations\Migration;

// Registration needs at least one strand to choose from. The seeder that adds
// the standard strands does not run on every host, so make sure they exist
// whenever migrations run. StrandSeeder only inserts into an empty table.
return new class extends Migration
{
    public function up(): void
    {
        (new StrandSeeder)->run();
    }

    public function down(): void
    {
        // Strands may already be in use by alumni records; leave them in place.
    }
};
