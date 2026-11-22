<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('idempotency_key')->unique();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('supplier_name');
            $table->string('delivery_address');
            $table->date('requested_delivery_date');
            $table->date('confirmed_delivery_date')->nullable();
            $table->string('dispatch_channel')->default('leverancier_api'); // leverancier_api, email_pdf
            $table->string('status')->default('voorstel');
            // voorstel, vrijgegeven, bevestigd, gedeeltelijk_geleverd, compleet, gereed_voor_uitvoering, afwijking
            $table->decimal('total_excl_vat', 10, 2)->default(0);
            $table->string('released_by')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->text('confirmation_notes')->nullable();
            $table->text('discrepancy_notes')->nullable();
            $table->json('items_json');
            $table->timestamps();
        });

        Schema::create('fleet_resources', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('type'); // voertuig, materieel
            $table->string('license_plate')->nullable();
            $table->string('capacity_note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->date('planned_date');
            $table->string('start_time', 8)->default('07:30');
            $table->string('end_time', 8)->default('16:00');
            $table->decimal('estimated_hours', 5, 2)->default(8.00);
            $table->unsignedInteger('travel_minutes')->default(25);
            $table->string('status')->default('voorlopig'); // voorlopig, definitief, in_uitvoering, afgerond
            $table->json('crew_user_ids');
            $table->json('resource_ids');
            $table->boolean('material_ready_checked')->default(false);
            $table->text('conflict_override_note')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('planned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('employee_leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('reason');
            $table->timestamps();
        });

        Schema::create('execution_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('log_type'); // uren, materiaal, meerwerk, afwijking, foto, gereedmelding
            $table->date('work_date');
            $table->decimal('hours', 5, 2)->nullable();
            $table->string('material_description')->nullable();
            $table->decimal('material_cost', 10, 2)->default(0);
            $table->decimal('extra_work_amount', 10, 2)->default(0);
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->string('customer_signature_name')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_extractions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supplier_order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type'); // aanvraag_uitlezen, bevestiging_vergelijken, fotomaat_schatting
            $table->string('source_label');
            $table->text('raw_input');
            $table->json('extracted_json');
            $table->json('missing_fields_json')->nullable();
            $table->json('discrepancies_json')->nullable();
            $table->json('corrections_json')->nullable();
            $table->string('status')->default('te_beoordelen'); // te_beoordelen, bevestigd, afgewezen
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('robaws_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key')->unique();
            $table->string('entity_type'); // klant, offerte, project, inkoop, uren, document
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('direction')->default('naar_robaws'); // naar_robaws, van_robaws
            $table->string('robaws_reference')->nullable();
            $table->string('status')->default('gesynchroniseerd'); // wachtrij, gesynchroniseerd, fout
            $table->unsignedInteger('attempts')->default(1);
            $table->text('error_message')->nullable();
            $table->json('payload_json');
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_name');
            $table->string('user_role');
            $table->string('action');
            $table->string('entity_type');
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('source')->default('gebruiker'); // gebruiker, ai_bevestigd, systeem, robaws_sync
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('summary');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('robaws_sync_logs');
        Schema::dropIfExists('ai_extractions');
        Schema::dropIfExists('execution_logs');
        Schema::dropIfExists('employee_leaves');
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('fleet_resources');
        Schema::dropIfExists('supplier_orders');
    }
};
