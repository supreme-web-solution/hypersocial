<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_contexts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('brand_name', 200)->nullable();
            $table->string('category', 64)->nullable();
            $table->text('audience')->nullable();
            $table->longText('description')->nullable();
            $table->json('bullet_points')->nullable();
            $table->json('keywords')->nullable();
            $table->string('cta_label', 120)->nullable();
            $table->string('cta_url', 2048)->nullable();
            $table->text('extra_context')->nullable();
            $table->json('social_account_map')->nullable();
            $table->timestamps();

            $table->unique('user_id');
        });

        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 32)->index();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('platform_username')->nullable();
            $table->string('platform_user_id')->nullable();
            $table->string('zernio_account_id')->nullable()->index();
            $table->unsignedInteger('daily_post_limit')->default(50);
            $table->unsignedInteger('posts_today')->default(0);
            $table->date('posts_today_reset_on')->nullable();
            $table->timestamp('last_post_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'platform']);
        });

        Schema::create('promotion_posts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200)->nullable();
            $table->string('topic', 255)->nullable();
            $table->string('content_type', 24)->index();
            $table->json('platforms')->nullable();
            $table->string('publish_mode', 24)->default('approve_first')->index();
            $table->string('status', 24)->default('draft')->index();
            $table->string('cta_url', 2048)->nullable();
            $table->string('cta_label', 120)->nullable();
            $table->longText('text_body')->nullable();
            $table->string('email_subject', 255)->nullable();
            $table->longText('email_body')->nullable();
            $table->json('hashtags')->nullable();
            $table->foreignId('primary_asset_id')->nullable()->index();
            $table->timestamp('scheduled_for')->nullable()->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->string('timezone', 64)->default('UTC');
            $table->text('last_error')->nullable();
            $table->json('generation_context')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'scheduled_for']);
        });

        Schema::create('promotion_assets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('promotion_post_id')->constrained('promotion_posts')->cascadeOnDelete();
            $table->string('asset_type', 24)->index();
            $table->string('provider', 32)->nullable();
            $table->string('status', 24)->default('pending')->index();
            $table->text('source_prompt')->nullable();
            $table->string('remote_id', 191)->nullable()->index();
            $table->string('url', 2048)->nullable();
            $table->string('thumbnail_url', 2048)->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['promotion_post_id', 'status']);
        });

        Schema::table('promotion_posts', function (Blueprint $table) {
            $table->foreign('primary_asset_id')
                ->references('id')
                ->on('promotion_assets')
                ->nullOnDelete();
        });

        Schema::create('promotion_topic_suggestions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('topic', 255);
            $table->string('angle', 255)->nullable();
            $table->string('status', 24)->default('suggested')->index();
            $table->unsignedSmallInteger('score')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('promotion_schedule_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('post_id')->constrained('promotion_posts')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('from_time')->nullable();
            $table->timestamp('to_time')->nullable();
            $table->string('action', 24)->index();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['post_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_schedule_events');
        Schema::dropIfExists('promotion_topic_suggestions');

        Schema::table('promotion_posts', function (Blueprint $table) {
            $table->dropForeign(['primary_asset_id']);
        });

        Schema::dropIfExists('promotion_assets');
        Schema::dropIfExists('promotion_posts');
        Schema::dropIfExists('social_accounts');
        Schema::dropIfExists('post_contexts');
    }
};
