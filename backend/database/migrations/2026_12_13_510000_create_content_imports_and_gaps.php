<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Growing the approved content the AI tutor answers from (F-063, F-060).
 * - content_imports: one row per hadith file an admin uploads. A queued job reads it and makes one draft item per hadith
 *   from a licensed, board-approved collection (ground rule 3: the text comes from the source, never from the AI);
 *   scholars still approve each item. The counts and row errors stay here for the admin.
 * - content_gaps: questions the AI tutor could not answer from approved content, grouped by wording and site, so the
 *   board can see what to add next. No learner is linked to a row; the text has had personal data removed, and rows
 *   are deleted once nobody has asked for a year (lisan:purge-ai-data).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_source_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('app', 10)->nullable(); // quran | pro | null (both)
            $table->string('file_name', 255);
            $table->string('file_path', 255)->nullable(); // private disk; removed once the import has run
            $table->boolean('submit_for_review')->default(true);
            $table->string('status', 20)->default('queued')->index(); // queued | done | failed
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->json('row_errors')->nullable(); // [{row, reference, message}], first 200
            $table->string('error', 300)->nullable();
            $table->timestamps();
        });

        Schema::table('content_items', function (Blueprint $table) {
            $table->foreignId('content_import_id')->nullable()->after('content_source_id')->constrained()->nullOnDelete();
        });

        Schema::create('content_gaps', function (Blueprint $table) {
            $table->id();
            $table->string('app', 10)->nullable(); // the site the question was asked on
            $table->string('question', 300);
            $table->char('fingerprint', 40); // sha1 of the site and the normalised wording
            $table->unsignedInteger('times_asked')->default(1);
            $table->timestamp('first_asked_at');
            $table->timestamp('last_asked_at')->index();
            $table->string('status', 20)->default('open')->index(); // open | drafted | dismissed
            $table->foreignId('content_draft_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->unique('fingerprint');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_gaps');
        Schema::table('content_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('content_import_id');
        });
        Schema::dropIfExists('content_imports');
    }
};
