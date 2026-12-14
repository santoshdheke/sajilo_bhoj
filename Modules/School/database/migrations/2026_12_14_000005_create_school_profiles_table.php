<?php

use App\Support\Databases;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'school';

    /** School-only details of a company (Modules\School\Models\SchoolProfile), one row per school. */
    public function up(): void
    {
        Schema::create('school_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained(Databases::common('companies'))->cascadeOnDelete();
            $table->string('pan_number', 9)->nullable();
            $table->string('registration_number', 50)->nullable();
            $table->string('principal_name')->nullable();
            $table->unsignedSmallInteger('established_year')->nullable(); // B.S.
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_profiles');
    }
};
