<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $owner = fn (Blueprint $t, string $col = 'user_id') => $t->foreignId($col)->constrained('users');

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('phone', 10)->nullable();
            $t->string('password');
            $t->string('photo_path')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->string('name', 40)->unique(); $t->timestamps(); });
        Schema::create('permissions', function (Blueprint $t) { $t->id(); $t->string('name', 60)->unique(); $t->timestamps(); });
        Schema::create('role_user', function (Blueprint $t) {
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['role_id', 'user_id']);
        });
        Schema::create('permission_role', function (Blueprint $t) {
            $t->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->primary(['permission_id', 'role_id']);
        });
        Schema::create('institutions', function (Blueprint $t) { $t->id(); $t->string('name')->unique(); $t->timestamps(); });
        Schema::create('student_profiles', function (Blueprint $t) use ($owner) {
            $t->id();
            $owner($t); $t->unique('user_id');
            $t->foreignId('institution_id')->constrained();
            $t->string('enrollment', 40)->nullable();
            $t->string('origin_city', 80);
            $t->string('study_city', 80);
            $t->enum('verification', ['pendiente', 'verificado', 'rechazado'])->default('pendiente')->index();
            $t->timestamps();
        });
        Schema::create('campaign_categories', function (Blueprint $t) { $t->id(); $t->string('name', 60)->unique(); $t->timestamps(); });
        Schema::create('campaigns', function (Blueprint $t) use ($owner) {
            $t->id();
            $owner($t);
            $t->foreignId('campaign_category_id')->constrained();
            $t->uuid('slug')->unique();
            $t->string('title', 120);
            $t->text('description');
            $t->string('cover_path')->nullable();
            $t->decimal('goal_amount', 12, 2);
            $t->decimal('collected_amount', 12, 2)->default(0);
            $t->decimal('min_amount', 12, 2)->default(1);
            $t->date('starts_at');
            $t->date('ends_at')->index();
            $t->string('pey_bank_account_id', 40)->nullable();
            $t->enum('status', ['pendiente', 'activa', 'rechazada', 'cerrada'])->default('pendiente')->index();
            $t->timestamps();
        });
        Schema::create('campaign_updates', function (Blueprint $t) {
            $t->id(); $t->foreignId('campaign_id')->constrained(); $t->text('body'); $t->timestamps();
        });
        Schema::create('payment_requests', function (Blueprint $t) use ($owner) {
            $t->id();
            $t->uuid('reference')->unique();
            $t->uuid('idempotency_key')->unique();
            $owner($t);
            $t->foreignId('campaign_id')->constrained();
            $t->decimal('amount', 12, 2);
            $t->enum('channel', ['qr', 'push']);
            $t->string('provider_id', 64)->nullable()->unique();
            $t->mediumText('qr_image')->nullable();
            $t->enum('status', ['creando', 'pendiente', 'pagada', 'error', 'expirada'])->default('creando')->index();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
        });
        Schema::create('payment_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_request_id')->constrained();
            $t->string('provider_transaction_id', 64)->unique(); // evita acreditar dos veces
            $t->decimal('amount', 12, 2);
            $t->enum('confirmed_by', ['webhook', 'consulta']);
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });
        Schema::create('payment_webhooks', function (Blueprint $t) {
            $t->id();
            $t->string('webhook_id', 100)->unique();
            $t->string('type', 60);
            $t->json('payload');
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('campaign_contributions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('campaign_id')->constrained();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->foreignId('payment_transaction_id')->nullable()->unique()->constrained();
            $t->string('contributor_name', 80);
            $t->decimal('amount', 12, 2);
            $t->enum('source', ['pey', 'importado'])->default('pey');
            $t->timestamps();
        });
        Schema::create('savings_groups', function (Blueprint $t) use ($owner) {
            $t->id(); $owner($t); $t->string('name', 120); $t->decimal('goal_amount', 12, 2);
            $t->unsignedSmallInteger('members_count'); $t->unsignedSmallInteger('every_days');
            $t->decimal('quota_amount', 12, 2); $t->date('starts_at'); $t->text('rules');
            $t->enum('status', ['abierta', 'activa', 'terminada', 'cancelada'])->default('abierta')->index();
            $t->timestamps();
        });
        Schema::create('savings_group_members', function (Blueprint $t) use ($owner) {
            $t->id(); $t->foreignId('savings_group_id')->constrained(); $owner($t);
            $t->timestamp('consented_at')->nullable(); $t->timestamps();
            $t->unique(['savings_group_id', 'user_id']);
        });
        Schema::create('savings_schedules', function (Blueprint $t) {
            $t->id(); $t->foreignId('savings_group_id')->constrained(); $t->unsignedSmallInteger('round');
            $t->date('due_at')->index(); $t->timestamps(); $t->unique(['savings_group_id', 'round']);
        });
        Schema::create('savings_contributions', function (Blueprint $t) {
            $t->id(); $t->foreignId('savings_schedule_id')->constrained(); $t->foreignId('savings_group_member_id')->constrained();
            $t->foreignId('payment_transaction_id')->nullable()->unique()->constrained();
            $t->decimal('amount', 12, 2); $t->enum('status', ['pendiente', 'pagada', 'atrasada'])->default('pendiente'); $t->timestamps();
            $t->unique(['savings_schedule_id', 'savings_group_member_id'], 'savings_once');
        });
        Schema::create('notifications', function (Blueprint $t) use ($owner) {
            $t->id(); $owner($t); $t->string('message'); $t->string('url')->nullable(); $t->timestamp('read_at')->nullable(); $t->timestamps();
        });
        Schema::create('documents', function (Blueprint $t) use ($owner) {
            $t->id(); $owner($t); $t->foreignId('campaign_id')->nullable()->constrained();
            $t->string('kind', 30); $t->string('path'); $t->string('original_name'); $t->timestamps();
        });
        Schema::create('reports', function (Blueprint $t) use ($owner) {
            $t->id(); $owner($t); $t->foreignId('campaign_id')->nullable()->constrained(); $t->text('body');
            $t->enum('status', ['abierto', 'resuelto'])->default('abierto'); $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['reports', 'documents', 'notifications', 'savings_contributions', 'savings_schedules', 'savings_group_members',
            'savings_groups', 'campaign_contributions', 'payment_webhooks', 'payment_transactions', 'payment_requests',
            'campaign_updates', 'campaigns', 'campaign_categories', 'student_profiles', 'institutions', 'permission_role',
            'role_user', 'permissions', 'roles', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
