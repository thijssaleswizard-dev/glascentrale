<?php

namespace Database\Seeders;

use App\Models\AiExtraction;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\EmployeeLeave;
use App\Models\ExecutionLog;
use App\Models\FleetResource;
use App\Models\PriceList;
use App\Models\Project;
use App\Models\ProjectElement;
use App\Models\RobawsSyncLog;
use App\Models\Schedule;
use App\Models\SupplierOrder;
use App\Models\User;
use App\Services\CalculationRuleEngine;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $engine = app(CalculationRuleEngine::class);

        // 1. Medewerkers & Rollen (Glas Centrale Noord — Groningen / Norg)
        $janPeter = User::create([
            'name' => 'Jan Peter Santing',
            'email' => 'jpsanting@glascentralenoord.nl',
            'password' => bcrypt('prototype'),
            'role' => 'directie',
            'phone' => '0592-612830',
            'skills' => ['Directie', 'Calculatie', 'VCA-VOL'],
            'hourly_cost_rate' => 75.00,
            'avatar_initials' => 'JS',
        ]);

        $hendrik = User::create([
            'name' => 'Hendrik Boer',
            'email' => 'h.boer@glascentralenoord.nl',
            'password' => bcrypt('prototype'),
            'role' => 'calculator',
            'phone' => '06-21489320',
            'skills' => ['Calculatie', 'Opname', 'Monumentenglas'],
            'hourly_cost_rate' => 58.00,
            'avatar_initials' => 'HB',
        ]);

        $sanne = User::create([
            'name' => 'Sanne de Vries',
            'email' => 's.devries@glascentralenoord.nl',
            'password' => bcrypt('prototype'),
            'role' => 'werkvoorbereider',
            'phone' => '06-39104821',
            'skills' => ['Werkvoorbereiding', 'Inkoop', 'Robaws'],
            'hourly_cost_rate' => 56.00,
            'avatar_initials' => 'SV',
        ]);

        $mark = User::create([
            'name' => 'Mark Kuiper',
            'email' => 'm.kuiper@glascentralenoord.nl',
            'password' => bcrypt('prototype'),
            'role' => 'planner',
            'phone' => '06-48120399',
            'skills' => ['Planning', 'Logistiek', 'VCA-VOL'],
            'hourly_cost_rate' => 56.00,
            'avatar_initials' => 'MK',
        ]);

        $klaas = User::create([
            'name' => 'Klaas Dijkstra',
            'email' => 'k.dijkstra@glascentralenoord.nl',
            'password' => bcrypt('prototype'),
            'role' => 'monteur',
            'phone' => '06-52019488',
            'skills' => ['HR++ Beglazing', 'Hoogwerker', 'Glaslift', 'VCA-VOL'],
            'hourly_cost_rate' => 52.50,
            'avatar_initials' => 'KD',
        ]);

        $ruben = User::create([
            'name' => 'Ruben Bakker',
            'email' => 'r.bakker@glascentralenoord.nl',
            'password' => bcrypt('prototype'),
            'role' => 'monteur',
            'phone' => '06-19482011',
            'skills' => ['HR++ Beglazing', 'Monumentenglas', 'VCA-VOL'],
            'hourly_cost_rate' => 51.00,
            'avatar_initials' => 'RB',
        ]);

        $thomas = User::create([
            'name' => 'Thomas Veenstra',
            'email' => 't.veenstra@glascentralenoord.nl',
            'password' => bcrypt('prototype'),
            'role' => 'monteur',
            'phone' => '06-81726354',
            'skills' => ['HR++ Beglazing', 'Hoogwerker'],
            'hourly_cost_rate' => 48.50,
            'avatar_initials' => 'TV',
        ]);

        $bram = User::create([
            'name' => 'Bram Hoving',
            'email' => 'b.hoving@glascentralenoord.nl',
            'password' => bcrypt('prototype'),
            'role' => 'monteur',
            'phone' => '06-77201933',
            'skills' => ['HR++ Beglazing', 'Glaslift', 'Monumentenglas'],
            'hourly_cost_rate' => 50.00,
            'avatar_initials' => 'BH',
        ]);

        // 2. Voertuigen & Materieel
        $bus1 = FleetResource::create([
            'code' => 'BUS-01',
            'name' => 'Servicebus 1 — Mercedes Sprinter (Glasresteel)',
            'type' => 'voertuig',
            'license_plate' => 'V-412-GN',
            'capacity_note' => 'Tot 2200 mm ruitlengte, binnen- en buitenresteel',
        ]);

        $bus2 = FleetResource::create([
            'code' => 'BUS-02',
            'name' => 'Servicebus 2 — VW Crafter (Glasresteel)',
            'type' => 'voertuig',
            'license_plate' => 'V-889-GN',
            'capacity_note' => 'Tot 2500 mm ruitlengte, incl. kleine rolsteiger',
        ]);

        $bakwagen = FleetResource::create([
            'code' => 'VRW-03',
            'name' => 'Bakwagen met Kraan & Zwaar Glasresteel',
            'type' => 'voertuig',
            'license_plate' => 'B-104-DR',
            'capacity_note' => 'Grote ruiten & VvE projecten tot 3200 mm',
        ]);

        $rolsteiger = FleetResource::create([
            'code' => 'MAT-01',
            'name' => 'Rolsteiger Aluminium (werkhoogte 8,2 m)',
            'type' => 'materieel',
            'capacity_note' => 'NEN 2718 gekeurd',
        ]);

        $glaslift = FleetResource::create([
            'code' => 'MAT-02',
            'name' => 'Smartlift SL 408 Glaslift',
            'type' => 'materieel',
            'capacity_note' => 'Max. 430 kg vacuüm hijsvermogen',
        ]);

        $hoogwerker = FleetResource::create([
            'code' => 'MAT-03',
            'name' => 'Spinhoogwerker 15 m (elektrisch)',
            'type' => 'materieel',
            'capacity_note' => 'Hoogwerker certificaat vereist',
        ]);

        // 3. Prijslijsten met ingangsdatum (Sectie 3: reproduceerbare offertes!)
        $priceListOld = PriceList::create([
            'code' => 'PL-2026-Q1',
            'name' => 'Prijslijst 2026 Voorjaar (historisch)',
            'effective_from' => '2026-01-01',
            'is_active' => false,
            'labor_hourly_rate' => 65.00,
            'travel_km_rate' => 0.80,
            'callout_fee' => 42.50,
            'default_margin_pct' => 17.50,
            'min_billing_area_m2' => 0.650,
            'notes' => 'Geldig t/m 31 augustus 2026. Bestaande offertes op deze prijslijst behouden hun oorspronkelijke tarieven.',
            'rates_json' => [
                'glass' => [
                    'hrpp_std' => 118.00,
                    'hrpp_331' => 148.00,
                    'hrpp_331_331' => 176.00,
                    'hrpp_442_wind' => 205.00,
                    'hrpp_zonwerend' => 218.00,
                    'hrppp_triple' => 182.00,
                    'monument_vacuum' => 335.00,
                    'voorzet_enkel_4' => 92.00,
                    'voorzet_gelaagd_331' => 126.00,
                ],
                'glazing_bead' => [
                    'meranti_gegrond' => 9.50,
                    'hardhout_afgelakt' => 14.25,
                    'alu_kliklijst' => 16.50,
                    'geen' => 0.00,
                ],
                'bottom_bead' => [
                    'neuslat_alu' => 18.50,
                    'standaard_onderlat' => 11.00,
                    'geen' => 0.00,
                ],
                'cover_strip' => [
                    'geen' => 0.00,
                    'opdeklat_22x45' => 12.50,
                    'renovatieprofiel' => 19.00,
                ],
                'ventilation_grille' => [
                    'geen' => 0.00,
                    'ducotop_60' => 94.00,
                    'ducoline_17' => 108.00,
                    'suskast' => 175.00,
                ],
                'solution_surcharge' => [
                    'voorzetraam' => 42.00,
                    'nieuw_uitzetraam' => 235.00,
                    'glas_vervangen' => 0.00,
                    'renovatie_vleugel' => 165.00,
                ],
                'removal_hours' => [
                    'geen' => 0.00,
                    'enkel_verwijderen' => 0.35,
                    'isolatie_verwijderen' => 0.50,
                    'stopverf_uitkappen' => 0.85,
                ],
                'equipment' => [
                    'rolsteiger' => 145.00,
                    'hoogwerker' => 385.00,
                    'glaslift' => 225.00,
                    'zuignappenset' => 55.00,
                ],
            ],
            'vat_rules_json' => [
                'woning_oud' => ['labor' => 9, 'material' => 21],
                'woning_nieuw' => ['labor' => 21, 'material' => 21],
                'utiliteit' => ['labor' => 21, 'material' => 21],
                'monument' => ['labor' => 9, 'material' => 21],
            ],
        ]);

        $priceListActive = PriceList::create([
            'code' => 'PL-2026-Q4',
            'name' => 'Prijslijst 2026 Najaar (Actief)',
            'effective_from' => '2026-09-01',
            'is_active' => true,
            'labor_hourly_rate' => 68.50,
            'travel_km_rate' => 0.85,
            'callout_fee' => 45.00,
            'default_margin_pct' => 18.00,
            'min_billing_area_m2' => 0.650,
            'notes' => 'Actuele leveranciersprijzen incl. energietoeslag isolatieglas (min. factuuroppervlakte 0,65 m² per ruit).',
            'rates_json' => [
                'glass' => [
                    'hrpp_std' => 126.00,
                    'hrpp_331' => 158.00,
                    'hrpp_331_331' => 188.00,
                    'hrpp_442_wind' => 218.00,
                    'hrpp_zonwerend' => 232.00,
                    'hrppp_triple' => 195.00,
                    'monument_vacuum' => 355.00,
                    'voorzet_enkel_4' => 98.00,
                    'voorzet_gelaagd_331' => 134.00,
                ],
                'glazing_bead' => [
                    'meranti_gegrond' => 10.25,
                    'hardhout_afgelakt' => 15.50,
                    'alu_kliklijst' => 17.75,
                    'geen' => 0.00,
                ],
                'bottom_bead' => [
                    'neuslat_alu' => 19.80,
                    'standaard_onderlat' => 11.75,
                    'geen' => 0.00,
                ],
                'cover_strip' => [
                    'geen' => 0.00,
                    'opdeklat_22x45' => 13.50,
                    'renovatieprofiel' => 20.50,
                ],
                'ventilation_grille' => [
                    'geen' => 0.00,
                    'ducotop_60' => 98.00,
                    'ducoline_17' => 114.00,
                    'suskast' => 185.00,
                ],
                'solution_surcharge' => [
                    'voorzetraam' => 45.00,
                    'nieuw_uitzetraam' => 250.00,
                    'glas_vervangen' => 0.00,
                    'renovatie_vleugel' => 175.00,
                ],
                'removal_hours' => [
                    'geen' => 0.00,
                    'enkel_verwijderen' => 0.35,
                    'isolatie_verwijderen' => 0.50,
                    'stopverf_uitkappen' => 0.85,
                ],
                'equipment' => [
                    'rolsteiger' => 155.00,
                    'hoogwerker' => 410.00,
                    'glaslift' => 240.00,
                    'zuignappenset' => 60.00,
                ],
            ],
            'vat_rules_json' => [
                'woning_oud' => ['labor' => 9, 'material' => 21],
                'woning_nieuw' => ['labor' => 21, 'material' => 21],
                'utiliteit' => ['labor' => 21, 'material' => 21],
                'monument' => ['labor' => 9, 'material' => 21],
            ],
        ]);

        // 4. Klanten (gekoppeld aan Robaws)
        $c1 = Customer::create([
            'robaws_id' => 'RBW-REL-1042',
            'name' => 'VvE Oosterpoort Résidence',
            'contact_person' => 'Dhr. P. van der Wal',
            'email' => 'beheer@oosterpoort-vve.nl',
            'phone' => '050-3184420',
            'address' => 'Meeuwerderweg 84',
            'postal_code' => '9724 EX',
            'city' => 'Groningen',
            'distance_km' => 24,
            'customer_type' => 'vve',
            'synced_at' => now()->subDays(3),
        ]);

        $c2 = Customer::create([
            'robaws_id' => 'RBW-REL-1088',
            'name' => 'Familie H. Mulder',
            'contact_person' => 'Mevr. A. Mulder-Bos',
            'email' => 'a.mulder@ziggo.nl',
            'phone' => '0592-614022',
            'address' => 'Brinkstraat 19',
            'postal_code' => '9331 AA',
            'city' => 'Norg',
            'distance_km' => 4,
            'customer_type' => 'particulier',
            'synced_at' => now()->subDays(6),
        ]);

        $c3 = Customer::create([
            'robaws_id' => 'RBW-REL-1105',
            'name' => 'Noordelijke Bouw & Beheer B.V.',
            'contact_person' => 'Ing. R. Kooistra',
            'email' => 'r.kooistra@noordelijkebouw.nl',
            'phone' => '050-5719900',
            'address' => 'Helperpark 274',
            'postal_code' => '9723 ZA',
            'city' => 'Groningen',
            'distance_km' => 22,
            'customer_type' => 'zakelijk',
            'synced_at' => now()->subDays(1),
        ]);

        $c4 = Customer::create([
            'robaws_id' => 'RBW-REL-1119',
            'name' => 'Stichting Monumentenzorg Drenthe',
            'contact_person' => 'Mevr. L. Alberts',
            'email' => 'projecten@monumentendrenthe.nl',
            'phone' => '0592-312090',
            'address' => 'Kerkbrink 6',
            'postal_code' => '9401 EZ',
            'city' => 'Assen',
            'distance_km' => 14,
            'customer_type' => 'zakelijk',
            'synced_at' => now()->subDays(5),
        ]);

        // 5. Project 1: In Calculatie / Opname (toont alle keuzeregels, 0,65m² minimum, fotomaat & AI)
        $p1 = Project::create([
            'calculation_number' => 'GCN-2026-0142',
            'robaws_offer_id' => 'RBW-OFF-2026-0412',
            'customer_id' => $c2->id,
            'title' => 'Verduurzaming jaren-30 woning Brinkstraat (HR++ & Voorzetraam)',
            'site_address' => 'Brinkstraat 19',
            'site_postal_code' => '9331 AA',
            'site_city' => 'Norg',
            'distance_km' => 4,
            'calculation_date' => now()->subDays(2),
            'status' => 'calculatie',
            'object_type' => 'woning_oud',
            'wind_zone' => 'II',
            'building_height_m' => 7.20,
            'accessibility_notes' => 'Voorgevel goed bereikbaar vanaf oprit; 1e verdieping rolsteiger nodig.',
            'required_equipment' => ['rolsteiger'],
            'price_list_id' => $priceListActive->id,
            'margin_pct' => 18.00,
            'calculation_duration_minutes' => 18,
            'manual_handovers_count' => 0,
            'notes' => 'Bestaande woning uit 1936: 9% BTW op arbeid, 21% BTW op glas en materialen. Glas-in-lood bovenlicht behouden via voorzetraam.',
            'created_by' => $hendrik->id,
        ]);

        ProjectElement::create([
            'project_id' => $p1->id,
            'element_code' => 'E-01',
            'facade_location' => 'Voorgevel',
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
            'quantity' => 2,
            'width_mm' => 920,
            'height_mm' => 540,
            'measurement_status' => 'calculatiemaat',
            'mounting_method' => 'Voorzetraam binnenzijde vóór bestaand glas-in-lood',
            'photo_reference_note' => 'Bovenlicht glas-in-lood — geen glas verwijderen (alleen Voorzetraam toegestaan)',
        ]);

        ProjectElement::create([
            'project_id' => $p1->id,
            'element_code' => 'E-02',
            'facade_location' => 'Voorgevel',
            'floor_level' => 'Begane grond',
            'element_type' => 'raam',
            'existing_situation' => 'enkel_glas',
            'removal_action' => 'stopverf_uitkappen',
            'new_solution' => 'glas_vervangen',
            'glass_type' => 'hrpp_std',
            'glazing_bead' => 'meranti_gegrond',
            'bottom_bead' => 'neuslat_alu',
            'cover_strip' => 'opdeklat_22x45',
            'ventilation_grille' => 'ducotop_60',
            'quantity' => 2,
            'width_mm' => 620,
            'height_mm' => 780, // 0,484 m² werkelijk -> 0,650 m² factuuroppervlakte!
            'measurement_status' => 'calculatiemaat',
            'mounting_method' => 'Stopverf uitkappen, opdeklat voor sponningverdieping, HR++ met DucoTop rooster',
        ]);

        ProjectElement::create([
            'project_id' => $p1->id,
            'element_code' => 'E-03',
            'facade_location' => 'Achtergevel',
            'floor_level' => 'Begane grond',
            'element_type' => 'deur',
            'existing_situation' => 'dubbel_oud',
            'removal_action' => 'isolatie_verwijderen',
            'new_solution' => 'glas_vervangen',
            'glass_type' => 'hrpp_331_331',
            'glazing_bead' => 'hardhout_afgelakt',
            'bottom_bead' => 'neuslat_alu',
            'cover_strip' => 'geen',
            'ventilation_grille' => 'geen',
            'quantity' => 2,
            'width_mm' => 740,
            'height_mm' => 1960,
            'measurement_status' => 'indicatief_foto',
            'photo_reference_note' => 'Foto-schatting o.b.v. deurbreedte referentie (±15mm) — fysiek inmeten vóór bestelling!',
            'ai_source_excerpt' => 'Foto opname achtertuin (referentie kozijnstijl 1000mm)',
            'ai_confidence' => 84,
            'ai_confirmed' => true,
        ]);

        $engine->createVersionSnapshot($p1, 'Offerte v1 — Eerste opname (PL-2026-Q4)', $hendrik->id, false);

        // 6. Project 2: Werkvoorbereiding & Besteld (met definitieve bestelmaten & 1 leveranciersbevestiging met afwijking!)
        $p2 = Project::create([
            'calculation_number' => 'GCN-2026-0138',
            'robaws_project_id' => 'RBW-PRJ-2026-0841',
            'robaws_offer_id' => 'RBW-OFF-2026-0398',
            'customer_id' => $c1->id,
            'title' => 'VvE Oosterpoort — Vervanging 14 ruiten voor- en achtergevel HR++',
            'site_address' => 'Meeuwerderweg 84',
            'site_postal_code' => '9724 EX',
            'site_city' => 'Groningen',
            'distance_km' => 24,
            'calculation_date' => now()->subDays(16),
            'status' => 'besteld',
            'object_type' => 'woning_oud',
            'wind_zone' => 'II',
            'building_height_m' => 11.50,
            'accessibility_notes' => 'Binnenterrein toegankelijk voor spinhoogwerker; voorgevel parkeervergunning geregeld door VvE.',
            'required_equipment' => ['hoogwerker', 'zuignappenset'],
            'price_list_id' => $priceListOld->id, // Oude prijslijst om prijsbehoud te demonstreren!
            'margin_pct' => 17.50,
            'agreed_execution_date' => now()->addDays(6),
            'work_package_generated_at' => now()->subDays(7),
            'work_package_locked_version' => 1,
            'calculation_duration_minutes' => 22,
            'manual_handovers_count' => 0,
            'notes' => 'Offerte goedgekeurd onder historische prijslijst PL-2026-Q1. Prijsverhoging Q4 heeft géén effect op deze offerteversie.',
            'created_by' => $hendrik->id,
        ]);

        $p2e1 = ProjectElement::create([
            'project_id' => $p2->id,
            'element_code' => 'E-01',
            'facade_location' => 'Voorgevel',
            'floor_level' => '1e verdieping',
            'element_type' => 'kozijn',
            'existing_situation' => 'dubbel_oud',
            'removal_action' => 'isolatie_verwijderen',
            'new_solution' => 'glas_vervangen',
            'glass_type' => 'hrpp_331',
            'glazing_bead' => 'meranti_gegrond',
            'bottom_bead' => 'neuslat_alu',
            'cover_strip' => 'geen',
            'ventilation_grille' => 'ducotop_60',
            'quantity' => 6,
            'width_mm' => 1190,
            'height_mm' => 1480,
            'order_width_mm' => 1184,
            'order_height_mm' => 1472,
            'measurement_status' => 'bestelmaat_gecontroleerd',
            'measurement_confirmed_by' => 'Sanne de Vries',
            'measurement_confirmed_at' => now()->subDays(6),
        ]);

        $p2e2 = ProjectElement::create([
            'project_id' => $p2->id,
            'element_code' => 'E-02',
            'facade_location' => 'Achtergevel',
            'floor_level' => '2e verdieping',
            'element_type' => 'deur',
            'existing_situation' => 'dubbel_oud',
            'removal_action' => 'isolatie_verwijderen',
            'new_solution' => 'glas_vervangen',
            'glass_type' => 'hrpp_331_331',
            'glazing_bead' => 'hardhout_afgelakt',
            'bottom_bead' => 'neuslat_alu',
            'cover_strip' => 'geen',
            'ventilation_grille' => 'geen',
            'quantity' => 4,
            'width_mm' => 860,
            'height_mm' => 2040,
            'order_width_mm' => 854,
            'order_height_mm' => 2032,
            'measurement_status' => 'bestelmaat_gecontroleerd',
            'measurement_confirmed_by' => 'Sanne de Vries',
            'measurement_confirmed_at' => now()->subDays(6),
        ]);

        $engine->createVersionSnapshot($p2, 'Offerte v1 — Goedgekeurd door VvE (PL-2026-Q1 vergrendeld)', $hendrik->id, true);

        $order1 = SupplierOrder::create([
            'order_number' => 'BST-2026-0089',
            'idempotency_key' => 'order:project-'.$p2->id.':saint-gobain-building-glass:v1',
            'project_id' => $p2->id,
            'supplier_name' => 'Saint-Gobain Building Glass',
            'delivery_address' => 'Glas Centrale Noord Magazijn, Oosteind 14, Norg (Bok: VvE Oosterpoort)',
            'requested_delivery_date' => now()->addDays(3),
            'confirmed_delivery_date' => now()->addDays(4),
            'dispatch_channel' => 'leverancier_api',
            'status' => 'bevestigd',
            'total_excl_vat' => 3180.50,
            'released_by' => 'Sanne de Vries',
            'released_at' => now()->subDays(5),
            'confirmation_notes' => 'Orderbevestiging SG-884120 ontvangen; let op: leverdatum +1 dag verschoven.',
            'items_json' => [
                [
                    'element_code' => 'E-01',
                    'quantity' => 6,
                    'order_width_mm' => 1184,
                    'order_height_mm' => 1472,
                    'glass_type' => 'hrpp_331',
                    'glass_label' => CalculationRuleEngine::GLASS_TYPES['hrpp_331']['label'],
                    'ventilation_grille' => 'DucoTop 60 ZR',
                    'billing_area_m2' => $p2e1->fresh()->billing_area_m2,
                ],
                [
                    'element_code' => 'E-02',
                    'quantity' => 4,
                    'order_width_mm' => 854,
                    'order_height_mm' => 2032,
                    'glass_type' => 'hrpp_331_331',
                    'glass_label' => CalculationRuleEngine::GLASS_TYPES['hrpp_331_331']['label'],
                    'ventilation_grille' => 'Geen',
                    'billing_area_m2' => $p2e2->fresh()->billing_area_m2,
                ],
            ],
        ]);

        // Voorlopige planning (want materiaal nog niet compleet!)
        Schedule::create([
            'project_id' => $p2->id,
            'planned_date' => now()->addDays(5)->isWeekend() ? now()->addDays(7) : now()->addDays(5),
            'start_time' => '07:30',
            'end_time' => '16:30',
            'estimated_hours' => 16.00,
            'travel_minutes' => 30,
            'status' => 'voorlopig',
            'crew_user_ids' => [$klaas->id, $thomas->id],
            'resource_ids' => [$bakwagen->id, $hoogwerker->id],
            'material_ready_checked' => false,
            'notes' => 'Voorlopige reservering — wordt definitief zodra Saint-Gobain levering compleet binnen is.',
            'planned_by' => $mark->id,
        ]);

        // 7. Project 3: Materiaal Compleet & Ingepland / In Uitvoering (Monteur App + Nacalculatie demo!)
        $p3 = Project::create([
            'calculation_number' => 'GCN-2026-0131',
            'robaws_project_id' => 'RBW-PRJ-2026-0815',
            'robaws_offer_id' => 'RBW-OFF-2026-0371',
            'customer_id' => $c3->id,
            'title' => 'Kantoorpand Helperpark — Zonwerend veiligheidsglas 2e verdieping',
            'site_address' => 'Helperpark 274',
            'site_postal_code' => '9723 ZA',
            'site_city' => 'Groningen',
            'distance_km' => 22,
            'calculation_date' => now()->subDays(24),
            'status' => 'in_uitvoering',
            'object_type' => 'utiliteit',
            'wind_zone' => 'I',
            'building_height_m' => 13.80,
            'accessibility_notes' => 'Laden/lossen via expeditie achterzijde. Smartlift glaslift via goederenlift naar 2e verdieping.',
            'required_equipment' => ['glaslift', 'zuignappenset'],
            'price_list_id' => $priceListActive->id,
            'margin_pct' => 20.00,
            'agreed_execution_date' => now(),
            'work_package_generated_at' => now()->subDays(14),
            'work_package_locked_version' => 1,
            'calculation_duration_minutes' => 15,
            'manual_handovers_count' => 0,
            'notes' => 'Utiliteitspand: 21% BTW op arbeid én materiaal. Zware windlast + hoogte vereist zonwerend 44.2 veiligheidsglas.',
            'created_by' => $hendrik->id,
        ]);

        ProjectElement::create([
            'project_id' => $p3->id,
            'element_code' => 'E-01',
            'facade_location' => 'Voorgevel',
            'floor_level' => '2e verdieping',
            'element_type' => 'kozijn',
            'existing_situation' => 'hr_plus',
            'removal_action' => 'isolatie_verwijderen',
            'new_solution' => 'glas_vervangen',
            'glass_type' => 'hrpp_zonwerend',
            'glazing_bead' => 'alu_kliklijst',
            'bottom_bead' => 'geen',
            'cover_strip' => 'geen',
            'ventilation_grille' => 'geen',
            'quantity' => 4,
            'width_mm' => 1420,
            'height_mm' => 1850,
            'order_width_mm' => 1416,
            'order_height_mm' => 1844,
            'measurement_status' => 'bestelmaat_gecontroleerd',
            'measurement_confirmed_by' => 'Sanne de Vries',
            'measurement_confirmed_at' => now()->subDays(13),
        ]);

        $engine->createVersionSnapshot($p3, 'Offerte v1 — Definitieve opdracht', $hendrik->id, true);

        SupplierOrder::create([
            'order_number' => 'BST-2026-0082',
            'idempotency_key' => 'order:project-'.$p3->id.':pilkington-nederland:v1',
            'project_id' => $p3->id,
            'supplier_name' => 'Pilkington Nederland',
            'delivery_address' => 'Glas Centrale Noord Magazijn, Oosteind 14, Norg',
            'requested_delivery_date' => now()->subDays(2),
            'confirmed_delivery_date' => now()->subDays(2),
            'dispatch_channel' => 'email_pdf',
            'status' => 'gereed_voor_uitvoering',
            'total_excl_vat' => 2740.00,
            'released_by' => 'Sanne de Vries',
            'released_at' => now()->subDays(12),
            'confirmation_notes' => 'Compleet ontvangen op bok #14, gecontroleerd op ruitmaat en coating zonder schade.',
            'items_json' => [
                [
                    'element_code' => 'E-01',
                    'quantity' => 4,
                    'order_width_mm' => 1416,
                    'order_height_mm' => 1844,
                    'glass_type' => 'hrpp_zonwerend',
                    'glass_label' => CalculationRuleEngine::GLASS_TYPES['hrpp_zonwerend']['label'],
                    'ventilation_grille' => 'Geen',
                    'billing_area_m2' => 10.445,
                ],
            ],
        ]);

        $schedToday = Schedule::create([
            'project_id' => $p3->id,
            'planned_date' => now()->toDateString(),
            'start_time' => '07:30',
            'end_time' => '16:00',
            'estimated_hours' => 11.50,
            'travel_minutes' => 28,
            'status' => 'in_uitvoering',
            'crew_user_ids' => [$klaas->id, $bram->id],
            'resource_ids' => [$bus1->id, $glaslift->id],
            'material_ready_checked' => true,
            'notes' => 'Melden bij receptie Helperpark. Goederenlift gereserveerd t/m 15:00.',
            'planned_by' => $mark->id,
        ]);

        ExecutionLog::create([
            'project_id' => $p3->id,
            'schedule_id' => $schedToday->id,
            'user_id' => $klaas->id,
            'log_type' => 'uren',
            'work_date' => now()->toDateString(),
            'hours' => 5.50,
            'description' => 'Oude ruiten E-01 (3 van 4 stuks) gedemonteerd met Smartlift en nieuwe zonwerende HR++ ruiten geplaatst.',
        ]);

        ExecutionLog::create([
            'project_id' => $p3->id,
            'schedule_id' => $schedToday->id,
            'user_id' => $bram->id,
            'log_type' => 'materiaal',
            'work_date' => now()->toDateString(),
            'material_description' => '6x Zwaluw Hybriseal 2PS beglazingskit + 1 rol celband 4x9mm',
            'material_cost' => 84.50,
            'description' => 'Extra kitverbruik door diepere aluminium sponning.',
        ]);

        ExecutionLog::create([
            'project_id' => $p3->id,
            'schedule_id' => $schedToday->id,
            'user_id' => $klaas->id,
            'log_type' => 'meerwerk',
            'work_date' => now()->toDateString(),
            'hours' => 1.50,
            'extra_work_amount' => 165.00,
            'description' => 'Vervangen van 2 verroeste aluminium klemprofielen in hoekstijl op verzoek facilitair beheerder.',
        ]);

        // 8. Project 4: Monumentaal pand (Opdracht — klaar voor werkvoorbereiding / bestelvoorstel genereren!)
        $p4 = Project::create([
            'calculation_number' => 'GCN-2026-0140',
            'robaws_project_id' => 'RBW-PRJ-2026-0852',
            'robaws_offer_id' => 'RBW-OFF-2026-0409',
            'customer_id' => $c4->id,
            'title' => 'Monumentaal hoekpand Kerkbrink — Fineo vacuümglas & nieuw uitzetraam',
            'site_address' => 'Kerkbrink 6',
            'site_postal_code' => '9401 EZ',
            'site_city' => 'Assen',
            'distance_km' => 14,
            'calculation_date' => now()->subDays(5),
            'status' => 'werkvoorbereiding',
            'object_type' => 'monument',
            'wind_zone' => 'II',
            'building_height_m' => 8.00,
            'accessibility_notes' => 'Binnenstad Assen — alleen laden/lossen vóór 11:00 uur. Rolsteiger in overleg met gemeente.',
            'required_equipment' => ['rolsteiger'],
            'price_list_id' => $priceListActive->id,
            'margin_pct' => 19.00,
            'agreed_execution_date' => now()->addDays(12),
            'work_package_generated_at' => now()->subDays(1),
            'work_package_locked_version' => 1,
            'calculation_duration_minutes' => 16,
            'manual_handovers_count' => 0,
            'notes' => 'Rijksmonument: 1 element is al gecontroleerd ingemeten, 1 element staat nog op calculatiemaat om blokkering bestelvoorstel te tonen.',
            'created_by' => $hendrik->id,
        ]);

        ProjectElement::create([
            'project_id' => $p4->id,
            'element_code' => 'E-01',
            'facade_location' => 'Voorgevel',
            'floor_level' => 'Begane grond',
            'element_type' => 'raam',
            'existing_situation' => 'enkel_glas',
            'removal_action' => 'stopverf_uitkappen',
            'new_solution' => 'glas_vervangen',
            'glass_type' => 'monument_vacuum',
            'glazing_bead' => 'hardhout_afgelakt',
            'bottom_bead' => 'standaard_onderlat',
            'cover_strip' => 'geen',
            'ventilation_grille' => 'geen',
            'quantity' => 3,
            'width_mm' => 580,
            'height_mm' => 920, // 0,534 m² -> 0,650 m² factuuroppervlakte!
            'order_width_mm' => 576,
            'order_height_mm' => 916,
            'measurement_status' => 'bestelmaat_gecontroleerd',
            'measurement_confirmed_by' => 'Sanne de Vries',
            'measurement_confirmed_at' => now()->subHours(18),
        ]);

        ProjectElement::create([
            'project_id' => $p4->id,
            'element_code' => 'E-02',
            'facade_location' => 'Zijgevel links',
            'floor_level' => '1e verdieping',
            'element_type' => 'raam',
            'existing_situation' => 'geen_glas',
            'removal_action' => 'geen',
            'new_solution' => 'nieuw_uitzetraam', // Exacte voorbeeldregel: Raam + Geen verwijderen -> Nieuw uitzetraam!
            'glass_type' => 'hrpp_std',
            'glazing_bead' => 'hardhout_afgelakt',
            'bottom_bead' => 'neuslat_alu',
            'cover_strip' => 'geen',
            'ventilation_grille' => 'ducotop_60',
            'quantity' => 1,
            'width_mm' => 780,
            'height_mm' => 1050,
            'measurement_status' => 'calculatiemaat',
        ]);

        $engine->createVersionSnapshot($p4, 'Offerte v1 — Opdracht Stichting Monumentenzorg', $hendrik->id, true);

        // 9. Verlofregistratie (voor conflictdetectie in Personeelsplanning!)
        EmployeeLeave::create([
            'user_id' => $ruben->id,
            'start_date' => now()->addDays(1)->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'reason' => 'Verlof (aangevraagd)',
        ]);

        EmployeeLeave::create([
            'user_id' => $thomas->id,
            'start_date' => now()->addDays(4)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
            'reason' => 'Cursus VCA-VOL herhaling',
        ]);

        // 10. Robaws Synchronisatie Logs (inclusief 1 gesimuleerde storing klaar om te herverwerken!)
        RobawsSyncLog::create([
            'idempotency_key' => 'robaws:offerte:project-'.$p2->id.':v1',
            'entity_type' => 'offerte',
            'entity_id' => $p2->id,
            'project_id' => $p2->id,
            'direction' => 'naar_robaws',
            'robaws_reference' => $p2->robaws_offer_id,
            'status' => 'gesynchroniseerd',
            'attempts' => 1,
            'payload_json' => ['endpoint' => 'POST /api/v2/offers', 'calculation_number' => $p2->calculation_number, 'version' => 1],
            'synced_at' => now()->subDays(15),
        ]);

        RobawsSyncLog::create([
            'idempotency_key' => 'robaws:project:project-'.$p3->id.':v1',
            'entity_type' => 'project',
            'entity_id' => $p3->id,
            'project_id' => $p3->id,
            'direction' => 'naar_robaws',
            'robaws_reference' => $p3->robaws_project_id,
            'status' => 'gesynchroniseerd',
            'attempts' => 1,
            'payload_json' => ['endpoint' => 'POST /api/v2/projects', 'calculation_number' => $p3->calculation_number],
            'synced_at' => now()->subDays(14),
        ]);

        RobawsSyncLog::create([
            'idempotency_key' => 'robaws:uren:project-'.$p3->id.':dag-1',
            'entity_type' => 'uren',
            'entity_id' => $p3->id,
            'project_id' => $p3->id,
            'direction' => 'naar_robaws',
            'robaws_reference' => null,
            'status' => 'fout',
            'attempts' => 2,
            'error_message' => 'HTTP 429 Rate Limit — Robaws API tijdelijk overbelast. Veilig te herverwerken zonder dubbele urenboeking (idempotency-sleutel actief).',
            'payload_json' => ['endpoint' => 'POST /api/v2/work-orders/time-entries', 'project' => $p3->robaws_project_id, 'hours' => 7.0],
        ]);

        // 11. Voorbeeld AI-extractie (openstaand ter menselijke beoordeling)
        AiExtraction::create([
            'project_id' => $p2->id,
            'supplier_order_id' => $order1->id,
            'type' => 'bevestiging_vergelijken',
            'source_label' => 'Orderbevestiging SG-884120.pdf (Saint-Gobain)',
            'raw_input' => "Orderbevestiging SG-884120\nReferentie: GCN-2026-0138 / BST-2026-0089\nBevestigde leverdatum: ".now()->addDays(4)->format('Y-m-d')."\nE-01: 6 stuks 1184x1472 mm HR++ 33.1-15-4 + DucoTop 60\nE-02: 4 stuks 854x2022 mm HR++ 33.1-15-33.1",
            'extracted_json' => [
                'order_number' => $order1->order_number,
                'supplier_name' => $order1->supplier_name,
                'confirmed_delivery_date' => now()->addDays(4)->format('Y-m-d'),
                'total_items_checked' => 2,
                'all_match' => false,
            ],
            'discrepancies_json' => [
                [
                    'scope' => 'Leverdatum',
                    'severity' => 'waarschuwing',
                    'ordered' => now()->addDays(3)->format('Y-m-d'),
                    'confirmed' => now()->addDays(4)->format('Y-m-d'),
                    'message' => 'Leverdatum is 1 dag LATER bevestigd — controleer marge t.o.v. voorlopige planning.',
                ],
                [
                    'scope' => 'Maatvoering E-02',
                    'severity' => 'kritiek',
                    'ordered' => '854 × 2032 mm',
                    'confirmed' => '854 × 2022 mm',
                    'message' => 'MAATAFWIJKING bij E-02: leverancier bevestigt hoogte 2022 mm i.p.v. bestelde 2032 mm (-10 mm)! Direct reclameren vóór productie.',
                ],
            ],
            'status' => 'te_beoordelen',
        ]);

        // 12. Wijzigingshistorie (Audit Logs)
        AuditLog::create([
            'project_id' => $p1->id,
            'user_id' => $hendrik->id,
            'user_name' => $hendrik->name,
            'user_role' => $hendrik->roleLabel(),
            'action' => 'fotomaat_opgenomen',
            'entity_type' => 'ProjectElement',
            'summary' => 'Element E-03 opgenomen met indicatieve fotomaat (740×1960 mm, ±15mm) — bestelvrijgave automatisch geblokkeerd tot fysieke inmeting.',
            'source' => 'ai_bevestigd',
        ]);

        AuditLog::create([
            'project_id' => $p2->id,
            'user_id' => $sanne->id,
            'user_name' => $sanne->name,
            'user_role' => $sanne->roleLabel(),
            'action' => 'bestelling_vrijgegeven',
            'entity_type' => 'SupplierOrder',
            'entity_id' => $order1->id,
            'summary' => 'Bestelling BST-2026-0089 (Saint-Gobain Building Glass) gecontroleerd en vrijgegeven na bevestiging van alle bestelmaten.',
            'source' => 'gebruiker',
        ]);

        AuditLog::create([
            'project_id' => $p3->id,
            'user_id' => $klaas->id,
            'user_name' => $klaas->name,
            'user_role' => $klaas->roleLabel(),
            'action' => 'meerwerk_geregistreerd',
            'entity_type' => 'ExecutionLog',
            'summary' => 'Meerwerk (€ 165,00 / 1,5 uur) geregistreerd op locatie Helperpark 274 via Uitvoering (Werkpakket).',
            'source' => 'gebruiker',
        ]);
    }
}
