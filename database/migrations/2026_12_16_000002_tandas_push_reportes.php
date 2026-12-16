<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->text('endpoint');
            $t->char('endpoint_hash', 64)->unique(); $t->string('public_key'); $t->string('auth_token'); $t->timestamps();
        });
        Schema::create('report_issues', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained(); $t->string('folio', 30)->unique(); $t->string('type', 20);
            $t->date('from_date'); $t->date('to_date'); $t->longText('payload'); $t->char('checksum', 64); $t->timestamps();
        });
        Schema::table('savings_groups', fn (Blueprint $t) => $t->uuid('slug')->unique());
        Schema::table('savings_contributions', fn (Blueprint $t) => $t->timestamp('reminded_at')->nullable());
        Schema::table('campaigns', fn (Blueprint $t) => $t->timestamp('reminded_at')->nullable());
        Schema::table('payment_requests', function (Blueprint $t) {
            $t->unsignedBigInteger('campaign_id')->nullable()->change();
            $t->foreignId('savings_contribution_id')->nullable()->constrained();
        });
    }

    public function down(): void
    {
        Schema::table('payment_requests', fn (Blueprint $t) => $t->dropConstrainedForeignId('savings_contribution_id'));
        Schema::table('campaigns', fn (Blueprint $t) => $t->dropColumn('reminded_at'));
        Schema::table('savings_contributions', fn (Blueprint $t) => $t->dropColumn('reminded_at'));
        Schema::table('savings_groups', fn (Blueprint $t) => $t->dropColumn('slug'));
        Schema::dropIfExists('report_issues');
        Schema::dropIfExists('push_subscriptions');
    }
};
