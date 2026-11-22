<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('calculator')->after('email');
            $table->string('phone')->nullable()->after('role');
            $table->json('skills')->nullable()->after('phone');
            $table->decimal('hourly_cost_rate', 8, 2)->default(52.50)->after('skills');
            $table->boolean('is_available')->default(true)->after('hourly_cost_rate');
            $table->string('avatar_initials', 4)->nullable()->after('is_available');
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('robaws_id')->nullable()->unique();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address');
            $table->string('postal_code', 12);
            $table->string('city');
            $table->unsignedInteger('distance_km')->default(15);
            $table->string('customer_type')->default('particulier'); // particulier, zakelijk, vve, woningcorporatie
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('price_lists', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->date('effective_from');
            $table->boolean('is_active')->default(false);
            $table->decimal('labor_hourly_rate', 8, 2)->default(68.50);
            $table->decimal('travel_km_rate', 8, 2)->default(0.85);
            $table->decimal('callout_fee', 8, 2)->default(45.00);
            $table->decimal('default_margin_pct', 5, 2)->default(18.00);
            $table->decimal('min_billing_area_m2', 5, 3)->default(0.650);
            $table->json('rates_json');
            $table->json('vat_rules_json');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('calculation_number')->unique();
            $table->string('robaws_project_id')->nullable();
            $table->string('robaws_offer_id')->nullable();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('site_address');
            $table->string('site_postal_code', 12);
            $table->string('site_city');
            $table->unsignedInteger('distance_km')->default(15);
            $table->date('calculation_date');
            $table->string('status')->default('aanvraag');
            // aanvraag, calculatie, offerte_verstuurd, opdracht, werkvoorbereiding, besteld, ingepland, in_uitvoering, gereed
            $table->string('object_type')->default('woning_oud');
            // woning_oud, woning_nieuw, utiliteit, monument
            $table->string('wind_zone', 8)->default('II'); // I, II, III
            $table->decimal('building_height_m', 5, 2)->default(6.50);
            $table->text('accessibility_notes')->nullable();
            $table->json('required_equipment')->nullable();
            $table->foreignId('price_list_id')->constrained();
            $table->decimal('margin_pct', 5, 2)->default(18.00);
            $table->unsignedInteger('active_version_number')->default(1);
            $table->date('agreed_execution_date')->nullable();
            $table->timestamp('work_package_generated_at')->nullable();
            $table->unsignedInteger('work_package_locked_version')->nullable();
            $table->unsignedInteger('calculation_duration_minutes')->nullable();
            $table->unsignedInteger('manual_handovers_count')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('project_elements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('element_code', 16);
            $table->string('facade_location')->default('Voorgevel');
            $table->string('floor_level')->default('Begane grond');
            $table->string('element_type')->default('raam'); // kozijn, raam, deur, schuifpui
            $table->string('existing_situation')->default('enkel_glas'); // enkel_glas, dubbel_oud, hr_plus, geen_glas
            $table->string('removal_action')->default('enkel_verwijderen'); // geen, enkel_verwijderen, isolatie_verwijderen, stopverf_uitkappen
            $table->string('new_solution')->default('glas_vervangen'); // voorzetraam, nieuw_uitzetraam, glas_vervangen, renovatie_vleugel
            $table->string('glass_type')->default('hrpp_std');
            $table->string('glazing_bead')->default('meranti_gegrond');
            $table->string('bottom_bead')->default('neuslat_alu');
            $table->string('cover_strip')->default('geen');
            $table->string('ventilation_grille')->default('geen');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('width_mm');
            $table->unsignedInteger('height_mm');
            $table->unsignedInteger('order_width_mm')->nullable();
            $table->unsignedInteger('order_height_mm')->nullable();
            $table->string('measurement_status')->default('calculatiemaat');
            // indicatief_foto, calculatiemaat, bestelmaat_gecontroleerd
            $table->string('measurement_confirmed_by')->nullable();
            $table->timestamp('measurement_confirmed_at')->nullable();
            $table->boolean('requires_reconfirmation')->default(false);
            $table->string('reconfirmation_reason')->nullable();
            $table->boolean('safety_glass_required')->default(false);
            $table->string('safety_reason')->nullable();
            $table->string('mounting_method')->default('Droog beglazen met glasband & kit');
            $table->string('supplier_name')->default('Saint-Gobain Building Glass');
            $table->string('photo_reference_note')->nullable();
            $table->string('photo_path')->nullable();
            $table->text('ai_source_excerpt')->nullable();
            $table->unsignedTinyInteger('ai_confidence')->nullable();
            $table->boolean('ai_confirmed')->default(true);
            $table->decimal('actual_area_m2', 8, 3)->default(0);
            $table->decimal('billing_area_m2', 8, 3)->default(0);
            $table->decimal('material_cost', 10, 2)->default(0);
            $table->decimal('labor_hours', 6, 2)->default(0);
            $table->decimal('labor_cost', 10, 2)->default(0);
            $table->decimal('line_total_excl_vat', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('calculation_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->foreignId('price_list_id')->constrained();
            $table->string('price_list_code');
            $table->string('label');
            $table->boolean('is_approved')->default(false);
            $table->timestamp('approved_at')->nullable();
            $table->json('snapshot_json');
            $table->decimal('total_actual_m2', 8, 3)->default(0);
            $table->decimal('total_billing_m2', 8, 3)->default(0);
            $table->decimal('total_hours', 8, 2)->default(0);
            $table->decimal('subtotal_material', 10, 2)->default(0);
            $table->decimal('subtotal_labor', 10, 2)->default(0);
            $table->decimal('subtotal_travel_equipment', 10, 2)->default(0);
            $table->decimal('margin_amount', 10, 2)->default(0);
            $table->decimal('total_excl_vat', 10, 2)->default(0);
            $table->decimal('vat_9_amount', 10, 2)->default(0);
            $table->decimal('vat_21_amount', 10, 2)->default(0);
            $table->decimal('total_incl_vat', 10, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['project_id', 'version_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calculation_versions');
        Schema::dropIfExists('project_elements');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('price_lists');
        Schema::dropIfExists('customers');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'phone', 'skills', 'hourly_cost_rate', 'is_available', 'avatar_initials']);
        });
    }
};
