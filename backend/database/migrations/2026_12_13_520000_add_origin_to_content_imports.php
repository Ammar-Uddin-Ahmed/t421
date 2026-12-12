<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hadith imports can come from an uploaded file or straight from the HadeethEnc API (hadeethenc.com: Arabic, English and
 * Urdu, with grade, references and an explanation). origin says which; options keeps what was asked for (the category
 * and how many).
 *
 * Grades and attributions are copied as the source writes them, and HadeethEnc's can be a sentence ("An-Nawawi said: This
 * is an authentic Hadith"), so content_items.hadith_grade and grading_authority get room for that.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_imports', function (Blueprint $table) {
            $table->string('origin', 20)->default('file')->after('uploaded_by'); // file | hadeethenc
            $table->json('options')->nullable()->after('origin');
        });
        Schema::table('content_items', function (Blueprint $table) {
            $table->string('hadith_grade', 255)->nullable()->change();
            $table->string('grading_authority', 500)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('content_items', function (Blueprint $table) {
            $table->string('hadith_grade', 40)->nullable()->change();
            $table->string('grading_authority', 150)->nullable()->change();
        });
        Schema::table('content_imports', function (Blueprint $table) {
            $table->dropColumn(['origin', 'options']);
        });
    }
};
