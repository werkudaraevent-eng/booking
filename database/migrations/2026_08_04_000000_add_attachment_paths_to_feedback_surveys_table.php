<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('feedback_surveys')) {
            return;
        }

        $needsVisitPhoto = ! Schema::hasColumn('feedback_surveys', 'visit_photo_path');
        $needsBusinessCard = ! Schema::hasColumn('feedback_surveys', 'business_card_path');

        if (! $needsVisitPhoto && ! $needsBusinessCard) {
            return;
        }

        Schema::table('feedback_surveys', function (Blueprint $table) use ($needsVisitPhoto, $needsBusinessCard) {
            if ($needsVisitPhoto) {
                $table->string('visit_photo_path')->nullable()->after('has_documentation');
            }

            if ($needsBusinessCard) {
                $table->string('business_card_path')->nullable()->after('has_business_card');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('feedback_surveys')) {
            return;
        }

        $columns = collect(['visit_photo_path', 'business_card_path'])
            ->filter(fn (string $column) => Schema::hasColumn('feedback_surveys', $column))
            ->all();

        if ($columns !== []) {
            Schema::table('feedback_surveys', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }
};
