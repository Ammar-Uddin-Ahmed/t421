<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Board tooling (Wave 2, first group): scholar accounts and identity checks (F-094), board resolutions, approved
 * sources, religious content with versions and scholar approvals (F-063, F-039), the madhhab gate (F-058A), the
 * depiction rule (F-099), error reports and corrections (F-066), the scholar question queue (F-061) and an
 * append-only audit log. Everything starts empty: no religious content is added by the software (ground rule 3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scholar_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('display_name', 150);
            $table->string('madhhab', 20)->nullable(); // hanafi | shafii | maliki | hanbali | jafari | none
            $table->json('specialisations'); // quran, tafsir, hadith, fiqh, aqidah, seerah, tajweed, arabic, comparative
            $table->text('qualifications');
            $table->string('institution', 200)->nullable();
            $table->json('languages')->nullable();
            $table->string('verification_status', 20)->default('pending'); // pending | verified | rejected | suspended
            $table->string('verification_evidence', 500)->nullable(); // where the checked documents are kept
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_note')->nullable();
            $table->string('board_role', 20)->nullable(); // member | chair
            $table->boolean('publish_profile')->default(false); // shown on the websites once verified
            $table->timestamps();
        });

        Schema::create('board_resolutions', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->string('kind', 30); // sources | content_policy | charter | other
            $table->string('title', 200);
            $table->text('summary');
            $table->date('decided_on');
            $table->json('votes'); // {"for": [scholar_profile_id...], "against": [...], "abstain": [...]}
            $table->string('minutes_reference', 300);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('content_sources', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 30); // quran_text | translation | tafsir | hadith_collection | recitation_audio | book | other
            $table->string('name', 200);
            $table->string('author', 200)->nullable();
            $table->string('edition', 120)->nullable();
            $table->string('language', 10)->nullable();
            $table->string('licence_name', 150)->nullable();
            $table->string('licence_url', 300)->nullable();
            $table->string('licence_reference', 300)->nullable(); // where the written permission is kept
            $table->timestamp('licence_confirmed_at')->nullable();
            $table->text('attribution');
            $table->char('checksum', 64)->nullable(); // SHA-256 of the imported file
            $table->foreignId('board_resolution_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('proposed'); // proposed | approved | withdrawn
            $table->timestamps();
        });

        Schema::create('content_items', function (Blueprint $table) {
            $table->id();
            $table->string('area', 40)->index(); // App\Enums\ContentArea
            $table->string('app', 10)->nullable(); // quran | pro | null (both)
            $table->string('title_en', 200);
            $table->string('title_ar', 200)->nullable();
            $table->json('body'); // {"en": "...", "ar": "..."} plus area-specific fields
            $table->foreignId('content_source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source_locator', 200)->nullable(); // e.g. a collection and number, or a surah:ayah range
            $table->string('hadith_grade', 40)->nullable();
            $table->string('grading_authority', 150)->nullable();
            $table->json('schools')->nullable(); // madhhabs this item shows
            $table->string('audience', 20)->default('all'); // all | kids | teens | adults
            $table->string('depicts', 20)->default('none'); // none | prophet | companion | other_person
            $table->string('status', 30)->default('draft')->index(); // draft | in_review | changes_requested | approved | published | withdrawn
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_demo')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->text('withdrawn_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('content_item_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->string('change_note', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['content_item_id', 'version']);
        });

        Schema::create('content_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->foreignId('scholar_profile_id')->constrained()->cascadeOnDelete();
            $table->string('decision', 20); // approve | changes | reject
            $table->text('note')->nullable();
            $table->string('school', 20)->nullable(); // the madhhab the scholar speaks for in this review
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['content_item_id', 'version', 'scholar_profile_id']);
        });

        Schema::create('content_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('content_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 30); // wording | source | translation | grading | other
            $table->text('note');
            $table->string('status', 20)->default('open'); // open | accepted | rejected
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->text('resolution')->nullable();
            $table->timestamps();
        });

        Schema::create('scholar_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asker_id')->constrained('users')->cascadeOnDelete();
            $table->string('app', 10)->nullable();
            $table->string('area', 40)->nullable();
            $table->string('language', 5)->default('en');
            $table->text('question');
            $table->string('status', 20)->default('open')->index(); // open | assigned | answered | declined
            $table->foreignId('scholar_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->text('answer')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->text('declined_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('subject_type', 80);
            $table->unsignedBigInteger('subject_id');
            $table->json('details')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'scholar_questions', 'content_reports', 'content_approvals', 'content_item_versions', 'content_items', 'content_sources', 'board_resolutions', 'scholar_profiles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
