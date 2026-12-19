<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('username', 40)->unique();
            $table->string('password');
            $table->boolean('must_change_password')->default(true);
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->string('session_id', 100)->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->timestamp('password_changed_at')->nullable();
            $table->timestamps();
        });

        // Old password hashes, so the last few passwords cannot be reused.
        Schema::create('admin_password_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained()->cascadeOnDelete();
            $table->string('password');
            $table->timestamp('created_at')->nullable();
        });

        // One-time recovery codes (stored hashed) used instead of a reset e-mail.
        Schema::create('admin_recovery_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained()->cascadeOnDelete();
            $table->string('code_hash');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        // One row per website section; `data` is validated against config/cms.php.
        Schema::create('section_contents', function (Blueprint $table) {
            $table->id();
            $table->string('section', 40)->unique();
            $table->json('data');
            $table->foreignId('updated_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('section_revisions', function (Blueprint $table) {
            $table->id();
            $table->string('section', 40)->index();
            $table->json('data');
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('note', 120)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name', 80);
            $table->string('source', 20);
            $table->decimal('rating', 3, 1);
            $table->string('review_date', 20);
            $table->text('body');
            $table->boolean('is_visible')->default(true);
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('path', 191)->unique();   // relative to public/
            $table->string('original_name', 191)->nullable();
            $table->string('alt', 200)->nullable();
            $table->string('mime', 40);
            $table->unsignedInteger('size');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->boolean('is_builtin')->default(false); // shipped with the site
            $table->foreignId('uploaded_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });

        // Append-only audit trail (the model refuses updates and deletes).
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('username', 40)->nullable();
            $table->string('action', 40)->index();
            $table->string('module', 40)->index();
            $table->string('record_id', 64)->nullable();
            $table->json('old_value')->nullable();
            $table->json('new_value')->nullable();
            $table->string('status', 10)->default('success');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'media', 'reviews', 'section_revisions', 'section_contents', 'sessions',
                  'admin_recovery_codes', 'admin_password_histories', 'admins'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
