<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Each uploaded document now belongs to one traveler of the application.
     * Applications sent before this had one set of documents: they become the
     * first traveler's (the person who applied).
     */
    public function up(): void
    {
        Schema::table('visa_application_documents', function (Blueprint $table) {
            $table->foreignId('visa_applicant_id')->nullable()->after('visa_application_id')->constrained()->cascadeOnDelete();
        });

        DB::table('visa_applications')->orderBy('id')->each(function (object $application): void {
            $applicantId = DB::table('visa_applicants')->insertGetId([
                'visa_application_id' => $application->id,
                'position' => 1,
                'name' => mb_substr((string) $application->name, 0, 100),
                'email' => $application->email,
                'phone' => $application->phone,
                'created_at' => $application->created_at,
                'updated_at' => $application->created_at,
            ]);

            DB::table('visa_application_documents')
                ->where('visa_application_id', $application->id)
                ->update(['visa_applicant_id' => $applicantId]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('visa_application_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('visa_applicant_id');
        });
    }
};
