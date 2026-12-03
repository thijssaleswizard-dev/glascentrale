<?php

namespace Tests\Feature;

use App\Models\AiExtraction;
use App\Models\PriceList;
use App\Models\Project;
use App\Models\RobawsSyncLog;
use App\Models\SupplierOrder;
use App\Services\AiAssistantService;
use App\Services\CalculationRuleEngine;
use App\Services\PlanningService;
use App\Services\RobawsSyncService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GlasCentralePrototypeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_alle_hoofdschermen_laden_succesvol(): void
    {
        $project = Project::firstOrFail();
        $order = SupplierOrder::firstOrFail();

        $routes = [
            route('dashboard'),
            route('projects.index'),
            route('projects.show', ['project' => $project, 'tab' => 'calculatie']),
            route('projects.show', ['project' => $project, 'tab' => 'werkvoorbereiding']),
            route('projects.show', ['project' => $project, 'tab' => 'bestellingen']),
            route('projects.show', ['project' => $project, 'tab' => 'planning']),
            route('projects.show', ['project' => $project, 'tab' => 'uitvoering']),
            route('projects.show', ['project' => $project, 'tab' => 'robaws']),
            route('projects.print-offer', $project),
            route('orders.index'),
            route('orders.show', $order),
            route('orders.print', $order),
            route('orders.csv', $order),
            route('planning.index'),
            route('execution.index'),
            route('ai.index'),
            route('robaws.index'),
            route('settings.index'),
            route('settings.export-csv'),
        ];

        foreach ($routes as $url) {
            $response = $this->get($url);
            $response->assertStatus(200);
        }
    }

    public function test_keuzeregels_kozijn_en_raam_zonder_glas_verwijderen(): void
    {
        $engine = app(CalculationRuleEngine::class);
        $project = Project::firstOrFail();

        // Exact voorbeeld uit §3: Kozijn + Geen glas verwijderen -> alléén Voorzetraam
        $this->assertSame(['voorzetraam'], $engine->allowedSolutions('kozijn', 'geen'));

        // Exact voorbeeld uit §3: Raam + Geen glas verwijderen -> Voorzetraam en Nieuw uitzetraam
        $this->assertSame(['voorzetraam', 'nieuw_uitzetraam'], $engine->allowedSolutions('raam', 'geen'));

        // Ongeldige combinatie blokkeren (Kozijn + Geen verwijderen + Nieuw uitzetraam)
        $this->expectException(ValidationException::class);
        $engine->validateCombination($project, [
            'element_type' => 'kozijn',
            'removal_action' => 'geen',
            'new_solution' => 'nieuw_uitzetraam',
            'glass_type' => 'hrpp_std',
            'floor_level' => 'Begane grond',
            'width_mm' => 900,
            'height_mm' => 1100,
        ]);
    }

    public function test_werkelijke_en_factuuroppervlakte_minimum_065_m2_isolatieglas(): void
    {
        $engine = app(CalculationRuleEngine::class);
        $project = Project::with('priceList')->firstOrFail();

        $element = $project->elements()->create([
            'element_code' => 'E-99',
            'facade_location' => 'Voorgevel',
            'floor_level' => 'Begane grond',
            'element_type' => 'raam',
            'existing_situation' => 'enkel_glas',
            'removal_action' => 'enkel_verwijderen',
            'new_solution' => 'glas_vervangen',
            'glass_type' => 'hrpp_std',
            'glazing_bead' => 'meranti_gegrond',
            'bottom_bead' => 'neuslat_alu',
            'cover_strip' => 'geen',
            'ventilation_grille' => 'geen',
            'quantity' => 2,
            'width_mm' => 600,
            'height_mm' => 800, // 0,480 m² per ruit -> 0,960 m² werkelijk, maar 2 * 0,650 = 1,300 m² factuur!
            'measurement_status' => 'calculatiemaat',
        ]);

        $calc = $engine->calculateElement($project, $element);

        $this->assertEquals(0.960, $calc['actual_area_m2']);
        $this->assertEquals(1.300, $calc['billing_area_m2']);
        $this->assertTrue($calc['min_billing_applied']);
    }

    public function test_btw_splitsing_en_offerteversie_reproduceerbaarheid_na_prijswijziging(): void
    {
        $engine = app(CalculationRuleEngine::class);
        $woningProject = Project::where('object_type', 'woning_oud')->firstOrFail();
        $utiliteitProject = Project::where('object_type', 'utiliteit')->firstOrFail();

        $woningTotals = $engine->recalculateProject($woningProject, false);
        $utilTotals = $engine->recalculateProject($utiliteitProject, false);

        $this->assertGreaterThan(0, $woningTotals['vat_9_amount']);
        $this->assertEquals(0.0, $utilTotals['vat_9_amount']);
        $this->assertGreaterThan(0, $utilTotals['vat_21_amount']);

        // Sla huidige offerteversie op
        $v1 = $woningProject->versions()->firstOrFail();
        $originalTotal = (float) $v1->total_incl_vat;

        // Maak en activeer een duurdere prijslijst (+15%)
        $this->post(route('settings.price-lists.store'), [
            'code' => 'PL-2027-TEST',
            'name' => 'Prijslijst 2027 Test (+15%)',
            'effective_from' => '2027-01-01',
            'labor_hourly_rate' => 85.00,
            'travel_km_rate' => 1.10,
            'callout_fee' => 55.00,
            'default_margin_pct' => 20.0,
            'min_billing_area_m2' => 0.65,
            'glass_price_adjustment_pct' => 15.0,
            'activate_immediately' => 1,
        ])->assertRedirect();

        $this->assertTrue(PriceList::where('code', 'PL-2027-TEST')->first()->is_active);

        // Bestaande offerteversie v1 MOET exact hetzelfde totaalbedrag behouden!
        $this->assertEquals($originalTotal, (float) $v1->fresh()->total_incl_vat);
    }

    public function test_bestelling_geblokkeerd_bij_fotomaat_en_idempotent_na_bevestiging(): void
    {
        // Project 1 bevat indicatieve fotomaat E-03 -> bestelling moet geblokkeerd worden!
        $project = Project::where('calculation_number', 'GCN-2026-0142')->firstOrFail();

        $this->post(route('orders.generate', $project))
            ->assertSessionHasErrors('order');

        $this->assertEquals(0, $project->supplierOrders()->count());

        // Bevestig alle definitieve bestelmaten
        foreach ($project->elements as $el) {
            $this->post(route('projects.elements.confirm-measurement', [$project, $el]), [
                'order_width_mm' => $el->width_mm - 6,
                'order_height_mm' => $el->height_mm - 6,
            ])->assertRedirect();
        }

        // Eerste keer genereren -> maakt leveranciersbestellingen aan
        $this->post(route('orders.generate', $project))
            ->assertSessionHasNoErrors();

        $countAfterFirst = $project->supplierOrders()->count();
        $this->assertGreaterThan(0, $countAfterFirst);

        // Tweede keer genereren -> IDEMPOTENCY voorkomt dubbele bestellingen!
        $this->post(route('orders.generate', $project))
            ->assertSessionHasNoErrors();

        $this->assertEquals($countAfterFirst, $project->supplierOrders()->count());
    }

    public function test_planning_blokkeert_bij_onvolledig_materiaal_en_geeft_alternatieven(): void
    {
        $planning = app(PlanningService::class);
        $project = Project::where('calculation_number', 'GCN-2026-0138')->firstOrFail(); // bestelling staat op 'bevestigd', nog niet compleet

        $eval = $planning->evaluateSchedule(
            $project,
            now()->toDateString(),
            [5], // Klaas (vandaag ook al gepland op GCN-2026-0131!)
            [1], // BUS-01 (vandaag bezet!)
            'definitief'
        );

        $this->assertFalse($eval['can_save_definitive']);
        $conflictTypes = collect($eval['conflicts'])->pluck('type')->all();
        $this->assertContains('materiaal', $conflictTypes);
        $this->assertContains('dubbele_inzet_personeel', $conflictTypes);
        $this->assertContains('dubbele_inzet_materieel', $conflictTypes);
        $this->assertNotEmpty($eval['alternatives']);
    }

    public function test_robaws_foutsimulatie_en_idempotente_herverwerking(): void
    {
        $robaws = app(RobawsSyncService::class);
        $project = Project::where('calculation_number', 'GCN-2026-0142')->firstOrFail();

        $failedLog = $robaws->syncProjectEntity($project, 'project', true);
        $this->assertSame('fout', $failedLog->status);

        $beforeCount = RobawsSyncLog::where('project_id', $project->id)->where('entity_type', 'project')->count();
        $this->assertEquals(1, $beforeCount);

        $retried = $robaws->retryLog($failedLog);
        $this->assertSame('gesynchroniseerd', $retried->status);
        $this->assertNotNull($retried->robaws_reference);

        // Nogmaals aanroepen mag geen dubbele record opleveren
        $duplicateCall = $robaws->syncProjectEntity($project, 'project', false);
        $this->assertEquals($retried->id, $duplicateCall->id);
        $this->assertEquals(1, RobawsSyncLog::where('project_id', $project->id)->where('entity_type', 'project')->count());
    }

    public function test_ai_aanvraag_uitlezen_en_bevestiging_vergelijken_detecteert_afwijkingen(): void
    {
        $ai = app(AiAssistantService::class);

        $inquiry = $ai->parseInquiry(
            "Klant: Familie Bakker\nAdres: Hereweg 44, 9725 AD Groningen\n2 stuks kozijn 900x500 mm niet verwijderen voorzetraam",
            'Test e-mail'
        );

        $this->assertNotEmpty($inquiry->extracted_json['elements']);
        $this->assertNotEmpty($inquiry->missing_fields_json); // Gebouwhoogte ontbreekt

        $order = SupplierOrder::where('order_number', 'BST-2026-0089')->firstOrFail();
        $check = $ai->compareOrderConfirmation(
            $order,
            "Bevestiging\nE-01: 6 stuks 1184x1472 mm HR++ 33.1-15-4\nE-02: 4 stuks 854x2000 mm HR++ 4-15-4",
            'Test bevestiging'
        );

        $this->assertNotEmpty($check->discrepancies_json);
    }

    public function test_monteur_app_registreert_uren_meerwerk_en_gereedmelding_in_nacalculatie(): void
    {
        $project = Project::where('calculation_number', 'GCN-2026-0131')->firstOrFail();

        $this->post(route('execution.log.store', $project), [
            'log_type' => 'gereedmelding',
            'work_date' => now()->toDateString(),
            'hours' => 2.5,
            'description' => 'Laatste ruit geplaatst, schoon opgeleverd met klant.',
            'customer_signature_name' => 'Ing. R. Kooistra',
        ])->assertRedirect();

        $this->assertSame('gereed', $project->fresh()->status);
        $this->assertDatabaseHas('execution_logs', [
            'project_id' => $project->id,
            'log_type' => 'gereedmelding',
            'customer_signature_name' => 'Ing. R. Kooistra',
        ]);
    }

    public function test_herbevestiging_verplicht_na_wijziging_elementtype_of_verwijderen(): void
    {
        $project = Project::where('calculation_number', 'GCN-2026-0142')->firstOrFail();
        $element = $project->elements()->where('element_code', 'E-01')->firstOrFail();

        // Wijzig van Kozijn -> Raam (met Geen verwijderen -> Nieuw uitzetraam)
        $this->put(route('projects.elements.update', [$project, $element]), [
            'element_type' => 'raam',
            'removal_action' => 'geen',
            'new_solution' => 'nieuw_uitzetraam',
            'glass_type' => 'hrpp_std',
            'glazing_bead' => 'hardhout_afgelakt',
            'bottom_bead' => 'neuslat_alu',
            'cover_strip' => 'geen',
            'ventilation_grille' => 'ducotop_60',
            'quantity' => 2,
            'width_mm' => 920,
            'height_mm' => 540,
        ])->assertRedirect();

        $this->assertTrue($element->fresh()->requires_reconfirmation);

        // Herbevestig afhankelijke keuzes
        $this->post(route('projects.elements.reconfirm', [$project, $element]))->assertRedirect();
        $this->assertFalse($element->fresh()->requires_reconfirmation);
    }

    public function test_prijslijst_normen_en_btw_regels_zijn_beheerbaar_zonder_oude_versies_aan_te_tasten(): void
    {
        $priceList = PriceList::current();
        $project = Project::where('price_list_id', $priceList->id)->firstOrFail();
        $version = $project->versions()->firstOrFail();
        $frozenTotal = (float) $version->total_incl_vat;

        $rates = $priceList->rates_json;
        $rates['glass']['hrpp_std'] = 145.00;

        $this->put(route('settings.price-lists.update', $priceList), [
            'labor_hourly_rate' => 74.00,
            'travel_km_rate' => 0.95,
            'callout_fee' => 50.00,
            'default_margin_pct' => 19.5,
            'min_billing_area_m2' => 0.65,
            'glass' => $rates['glass'],
            'glazing_bead' => $rates['glazing_bead'],
            'ventilation_grille' => $rates['ventilation_grille'],
            'removal_hours' => $rates['removal_hours'],
            'equipment' => $rates['equipment'],
            'vat_rules' => [
                'woning_oud' => ['labor' => 9, 'material' => 21],
                'woning_nieuw' => ['labor' => 21, 'material' => 21],
                'utiliteit' => ['labor' => 21, 'material' => 21],
                'monument' => ['labor' => 9, 'material' => 21],
            ],
        ])->assertRedirect();

        $this->assertEquals(74.00, (float) $priceList->fresh()->labor_hourly_rate);
        $this->assertEquals(145.00, (float) $priceList->fresh()->rates_json['glass']['hrpp_std']);
        $this->assertEquals($frozenTotal, (float) $version->fresh()->total_incl_vat);
    }

    public function test_volledige_offerte_keten_loopt_synchroon_met_robaws_en_csv_export(): void
    {
        // 1. Inline AI Aanvraag-scanner -> koppelt direct aan eigen aanvraagdossier
        $this->from(route('projects.index'))->post(route('ai.parse-inquiry'), [
            'inline' => 1,
            'source_label' => 'E-mail Familie Dijkstra',
            'raw_input' => "Van: Familie Dijkstra\nVerlengde Hereweg 88, 9722 AG Groningen\n2 stuks raam 880 x 1420 mm enkel glas vervangen door HR++",
        ])->assertRedirect();

        $extraction = AiExtraction::where('source_label', 'E-mail Familie Dijkstra')->firstOrFail();
        $this->assertNotNull($extraction->project_id);

        $this->post(route('ai.confirm-inquiry', $extraction), [
            'customer_name' => 'Familie Dijkstra',
            'site_address' => 'Verlengde Hereweg 88',
            'site_postal_code' => '9722 AG',
            'site_city' => 'Groningen',
            'object_type' => 'woning_oud',
            'wind_zone' => 'II',
            'building_height_m' => 6.5,
        ])->assertRedirect();

        $project = Project::whereHas('customer', fn ($q) => $q->where('name', 'Familie Dijkstra'))->firstOrFail();

        // Voeg ook een indicatieve fotomaat toe via JSON fotomaat-assistent
        $photoJson = $this->postJson(route('ai.estimate-photo'), [
            'project_id' => $project->id,
            'reference_object' => 'Deurkozijn',
            'reference_real_mm' => 930,
            'reference_pixels' => 620,
            'pane_width_pixels' => 500,
            'pane_height_pixels' => 700,
        ])->assertOk()->json();

        $this->post(route('projects.elements.store', $project), [
            'facade_location' => 'Zijgevel links',
            'floor_level' => 'Begane grond',
            'element_type' => 'kozijn',
            'existing_situation' => 'enkel_glas',
            'removal_action' => 'geen',
            'new_solution' => 'voorzetraam',
            'glass_type' => 'voorzet_enkel_4',
            'glazing_bead' => 'alu_kliklijst',
            'bottom_bead' => 'geen',
            'cover_strip' => 'geen',
            'ventilation_grille' => 'geen',
            'quantity' => 1,
            'width_mm' => $photoJson['estimated_width_mm'],
            'height_mm' => $photoJson['estimated_height_mm'],
            'measurement_status' => 'indicatief_foto',
        ])->assertRedirect();

        // 2. Opdracht & Werkpakket starten -> synchroniseert automatisch offerte & project naar Robaws
        $this->post(route('projects.work-package.generate', $project))->assertRedirect();
        $project->refresh();
        $this->assertNotNull($project->robaws_offer_id);
        $this->assertNotNull($project->robaws_project_id);

        // Batch-bevestiging bevestigt calculatiematen maar laat fotomaat bewust geblokkeerd!
        $this->post(route('projects.elements.confirm-all-measurements', $project))->assertRedirect();
        $this->assertFalse($project->fresh()->allOrderMeasurementsConfirmed());

        // Bevestig nu fysiek de fotomaat
        $photoElement = $project->elements()->where('measurement_status', 'indicatief_foto')->firstOrFail();
        $this->post(route('projects.elements.confirm-measurement', [$project, $photoElement]), [
            'order_width_mm' => $photoElement->width_mm - 4,
            'order_height_mm' => $photoElement->height_mm - 4,
        ])->assertRedirect();
        $this->assertTrue($project->fresh()->allOrderMeasurementsConfirmed());

        // 3. Bestelvoorstel -> CSV export -> Vrijgave (synchroniseert inkoop naar Robaws) -> Compleet
        $this->post(route('orders.generate', $project))->assertSessionHasNoErrors();
        $orders = $project->supplierOrders()->get();
        $this->assertNotEmpty($orders);

        foreach ($orders as $order) {
            $this->get(route('orders.csv', $order))->assertOk();
            $this->post(route('orders.release', $order), [
                'dispatch_channel' => 'csv_export',
                'requested_delivery_date' => now()->addDays(5)->toDateString(),
            ])->assertSessionHasNoErrors();
            $this->put(route('orders.update-status', $order), [
                'status' => 'compleet',
                'confirmed_delivery_date' => now()->addDays(5)->toDateString(),
            ])->assertSessionHasNoErrors();
        }

        $this->assertDatabaseHas('robaws_sync_logs', [
            'project_id' => $project->id,
            'entity_type' => 'inkoop',
            'status' => 'gesynchroniseerd',
        ]);

        // 4 & 5. Definitief inplannen vanuit dossier + Gereedmelding -> Nacalculatie & Robaws uren synchroon!
        $freeDate = now()->addDays(10);
        if ($freeDate->isWeekend()) {
            $freeDate->addDays(2);
        }

        $this->post(route('planning.store'), [
            'return_to' => 'project',
            'project_id' => $project->id,
            'planned_date' => $freeDate->toDateString(),
            'start_time' => '07:30',
            'end_time' => '16:00',
            'estimated_hours' => 4.0,
            'crew_user_ids' => [5],
            'resource_ids' => [1],
            'status' => 'definitief',
        ])->assertSessionHasNoErrors();

        $this->post(route('execution.log.store', $project), [
            'return_to' => 'project',
            'log_type' => 'gereedmelding',
            'work_date' => $freeDate->toDateString(),
            'hours' => 3.5,
            'description' => 'Vloeiend geplaatst en opgeleverd.',
            'customer_signature_name' => 'J. Dijkstra',
        ])->assertRedirect(route('projects.show', ['project' => $project, 'tab' => 'uitvoering']));

        $this->assertSame('gereed', $project->fresh()->status);
        $this->assertDatabaseHas('robaws_sync_logs', [
            'project_id' => $project->id,
            'entity_type' => 'uren',
            'status' => 'gesynchroniseerd',
        ]);
    }
}
