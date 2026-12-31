<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Every step checks the current state first, so it is safe to run again if it stops halfway.
    public function up(): void
    {
        // change_orders.project_id pointed at project_budgets, so no change order could ever be saved.
        $wrongKeys = DB::select(
            "SELECT CONSTRAINT_NAME AS name FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'change_orders' AND COLUMN_NAME = 'project_id'
               AND REFERENCED_TABLE_NAME IS NOT NULL AND REFERENCED_TABLE_NAME <> 'projects'"
        );
        foreach ($wrongKeys as $key) {
            DB::statement("ALTER TABLE change_orders DROP FOREIGN KEY `{$key->name}`");
        }

        $hasRightKey = DB::selectOne(
            "SELECT COUNT(*) AS c FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'change_orders' AND COLUMN_NAME = 'project_id'
               AND REFERENCED_TABLE_NAME = 'projects'"
        )->c > 0;
        if (! $hasRightKey) {
            Schema::table('change_orders', function (Blueprint $table) {
                $table->foreign('project_id')->references('id')->on('projects')->cascadeOnDelete();
            });
        }

        // Rejecting a change order writes these two columns, which never existed.
        Schema::table('change_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('change_orders', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable();
            }
            if (! Schema::hasColumn('change_orders', 'rejected_at')) {
                $table->timestamp('rejected_at')->nullable();
            }
        });

        // "approved" and "rejected" were not allowed values, so an RFI could not be approved or rejected.
        DB::statement(
            "ALTER TABLE rfis MODIFY `status` ENUM('pending','under_review','responded','approved','rejected','closed')
             NOT NULL DEFAULT 'pending'"
        );

        // RFI numbers restart at 1 on each project, so they only need to be unique within the project.
        if (! Schema::hasIndex('rfis', 'rfis_project_id_rfi_number_unique')) {
            Schema::table('rfis', fn (Blueprint $table) => $table->unique(['project_id', 'rfi_number']));
        }
        if (Schema::hasIndex('rfis', 'rfi_number')) {
            Schema::table('rfis', fn (Blueprint $table) => $table->dropUnique('rfi_number'));
        }

        // Which reply an attachment came with (null = the original message, or an older attachment).
        if (! Schema::hasColumn('rfi_attachments', 'rfi_reply_id')) {
            Schema::table('rfi_attachments', fn (Blueprint $table) => $table->unsignedBigInteger('rfi_reply_id')->nullable()->index());
        }
        if (! Schema::hasColumn('submittal_attachments', 'submittal_reply_id')) {
            Schema::table('submittal_attachments', fn (Blueprint $table) => $table->unsignedBigInteger('submittal_reply_id')->nullable()->index());
        }

        // Second document sent along with the signed payment application.
        Schema::table('payment_applications', function (Blueprint $table) {
            if (! Schema::hasColumn('payment_applications', 'supporting_document_path')) {
                $table->string('supporting_document_path')->nullable();
            }
            if (! Schema::hasColumn('payment_applications', 'supporting_document_name')) {
                $table->string('supporting_document_name')->nullable();
            }
        });

        if (! Schema::hasTable('project_photos')) {
            Schema::create('project_photos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained()->cascadeOnDelete();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('file_path');
                $table->string('caption')->nullable();
                $table->date('taken_on')->nullable();
                $table->timestamps();
            });
        }

        // Email signature: phone number only (the logo is added by the email template).
        DB::table('site_settings')->updateOrInsert(
            ['key' => 'email_signature'],
            ['value' => '757-216-9361', 'updated_at' => now()]
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('project_photos');
        Schema::table('payment_applications', fn (Blueprint $table) => $table->dropColumn(['supporting_document_path', 'supporting_document_name']));
        Schema::table('submittal_attachments', fn (Blueprint $table) => $table->dropColumn('submittal_reply_id'));
        Schema::table('rfi_attachments', fn (Blueprint $table) => $table->dropColumn('rfi_reply_id'));
        Schema::table('change_orders', fn (Blueprint $table) => $table->dropColumn(['rejection_reason', 'rejected_at']));
    }
};
