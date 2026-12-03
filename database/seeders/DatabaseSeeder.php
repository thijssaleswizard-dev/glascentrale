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

        // =========================================================================
        // 13. EXTRA DEMO-DATASET VOOR VOLLEDIG GEVULD DASHBOARD & ALLE PROCESSTAPPEN
        // =========================================================================

        $c5 = Customer::create([
            'robaws_id' => 'RBW-REL-1134',
            'name' => 'Woningcorporatie Lefier Groningen',
            'contact_person' => 'Dhr. M. Rozema',
            'email' => 'onderhoud@lefier.nl',
            'phone' => '050-3657100',
            'address' => 'Verlengde Hereweg 102',
            'postal_code' => '9722 AH',
            'city' => 'Groningen',
            'distance_km' => 23,
            'customer_type' => 'zakelijk',
            'synced_at' => now()->subDays(2),
        ]);

        $c6 = Customer::create([
            'robaws_id' => 'RBW-REL-1148',
            'name' => 'Hotel & Restaurant Onder de Linden',
            'contact_person' => 'Mevr. S. Brinkman',
            'email' => 'directie@onderdelinden-roden.nl',
            'phone' => '050-5019021',
            'address' => 'Brink 27',
            'postal_code' => '9301 JK',
            'city' => 'Roden',
            'distance_km' => 11,
            'customer_type' => 'zakelijk',
            'synced_at' => now()->subDays(4),
        ]);

        $c7 = Customer::create([
            'robaws_id' => 'RBW-REL-1162',
            'name' => 'Familie J. Vriesema',
            'contact_person' => 'Dhr. J. Vriesema',
            'email' => 'j.vriesema@kpnmail.nl',
            'phone' => '050-5348219',
            'address' => 'Rijksstraatweg 188',
            'postal_code' => '9752 BN',
            'city' => 'Haren',
            'distance_km' => 20,
            'customer_type' => 'particulier',
            'synced_at' => now()->subDays(8),
        ]);

        $c8 = Customer::create([
            'robaws_id' => 'RBW-REL-1179',
            'name' => 'VvE Hoornse Meer Zuid',
            'contact_person' => 'Mevr. E. Hoekstra',
            'email' => 'bestuur@vvehoornsemeer.nl',
            'phone' => '050-5260411',
            'address' => 'S.O.J. Palmelaan 114',
            'postal_code' => '9728 VJ',
            'city' => 'Groningen',
            'distance_km' => 21,
            'customer_type' => 'vve',
            'synced_at' => now()->subDays(3),
        ]);

        $c9 = Customer::create([
            'robaws_id' => 'RBW-REL-1191',
            'name' => 'Stichting Openbaar Onderwijs Assen',
            'contact_person' => 'Dhr. G. Wolters',
            'email' => 'huisvesting@onderwijsassen.nl',
            'phone' => '0592-340911',
            'address' => 'Vredeveldseweg 52',
            'postal_code' => '9404 CC',
            'city' => 'Assen',
            'distance_km' => 15,
            'customer_type' => 'zakelijk',
            'synced_at' => now()->subDays(7),
        ]);

        // Project 5: Volledig Gereed & Nacalculatie compleet (Stap 5: Gereed)
        $p5 = Project::create([
            'calculation_number' => 'GCN-2026-0124',
            'robaws_project_id' => 'RBW-PRJ-2026-0794',
            'robaws_offer_id' => 'RBW-OFF-2026-0349',
            'customer_id' => $c7->id,
            'title' => 'Villa Rijksstraatweg Haren — 10 ruiten HR++ & veiligheidsglas tuindeuren',
            'site_address' => 'Rijksstraatweg 188',
            'site_postal_code' => '9752 BN',
            'site_city' => 'Haren',
            'distance_km' => 20,
            'calculation_date' => now()->subDays(28),
            'status' => 'gereed',
            'object_type' => 'woning_oud',
            'wind_zone' => 'II',
            'building_height_m' => 8.40,
            'accessibility_notes' => 'Rondom vrijstaand, ruime oprit voor servicebus.',
            'required_equipment' => ['rolsteiger'],
            'price_list_id' => $priceListOld->id,
            'margin_pct' => 18.50,
            'agreed_execution_date' => now()->subDays(4),
            'work_package_generated_at' => now()->subDays(18),
            'work_package_locked_version' => 1,
            'calculation_duration_minutes' => 16,
            'manual_handovers_count' => 0,
            'notes' => 'Opgeleverd en afgetekend door klant. Nacalculatie toont positieve marge ondanks 1 uur extra kitwerk.',
            'created_by' => $hendrik->id,
        ]);

        ProjectElement::create([
            'project_id' => $p5->id,
            'element_code' => 'E-01',
            'facade_location' => 'Voorgevel',
            'floor_level' => 'Begane grond',
            'element_type' => 'raam',
            'existing_situation' => 'dubbel_oud',
            'removal_action' => 'isolatie_verwijderen',
            'new_solution' => 'glas_vervangen',
            'glass_type' => 'hrpp_std',
            'glazing_bead' => 'hardhout_afgelakt',
            'bottom_bead' => 'neuslat_alu',
            'cover_strip' => 'geen',
            'ventilation_grille' => 'ducotop_60',
            'quantity' => 6,
            'width_mm' => 1040,
            'height_mm' => 1380,
            'order_width_mm' => 1034,
            'order_height_mm' => 1374,
            'measurement_status' => 'bestelmaat_gecontroleerd',
            'measurement_confirmed_by' => 'Sanne de Vries',
            'measurement_confirmed_at' => now()->subDays(17),
        ]);

        ProjectElement::create([
            'project_id' => $p5->id,
            'element_code' => 'E-02',
            'facade_location' => 'Achtergevel',
            'floor_level' => 'Begane grond',
            'element_type' => 'schuifpui',
            'existing_situation' => 'dubbel_oud',
            'removal_action' => 'isolatie_verwijderen',
            'new_solution' => 'glas_vervangen',
            'glass_type' => 'hrpp_331_331',
            'glazing_bead' => 'hardhout_afgelakt',
            'bottom_bead' => 'neuslat_alu',
            'cover_strip' => 'geen',
            'ventilation_grille' => 'geen',
            'quantity' => 4,
            'width_mm' => 1120,
            'height_mm' => 2140,
            'order_width_mm' => 1114,
            'order_height_mm' => 2134,
            'measurement_status' => 'bestelmaat_gecontroleerd',
            'measurement_confirmed_by' => 'Sanne de Vries',
            'measurement_confirmed_at' => now()->subDays(17),
        ]);

        $engine->createVersionSnapshot($p5, 'Offerte v1 — Opdracht Fam. Vriesema', $hendrik->id, true);

        SupplierOrder::create([
            'order_number' => 'BST-2026-0074',
            'idempotency_key' => 'order:project-'.$p5->id.':agc-flat-glass-nederland:v1',
            'project_id' => $p5->id,
            'supplier_name' => 'AGC Flat Glass Nederland',
            'delivery_address' => 'Glas Centrale Noord Magazijn, Oosteind 14, Norg',
            'requested_delivery_date' => now()->subDays(7),
            'confirmed_delivery_date' => now()->subDays(7),
            'dispatch_channel' => 'leverancier_api',
            'status' => 'gereed_voor_uitvoering',
            'total_excl_vat' => 2890.00,
            'released_by' => 'Sanne de Vries',
            'released_at' => now()->subDays(16),
            'confirmation_notes' => 'Volledig geleverd en verwerkt tijdens montage.',
            'items_json' => [
                [
                    'element_code' => 'E-01',
                    'quantity' => 6,
                    'order_width_mm' => 1034,
                    'order_height_mm' => 1374,
                    'glass_type' => 'hrpp_std',
                    'glass_label' => CalculationRuleEngine::GLASS_TYPES['hrpp_std']['label'],
                    'ventilation_grille' => 'DucoTop 60 ZR',
                    'billing_area_m2' => 8.524,
                ],
                [
                    'element_code' => 'E-02',
                    'quantity' => 4,
                    'order_width_mm' => 1114,
                    'order_height_mm' => 2134,
                    'glass_type' => 'hrpp_331_331',
                    'glass_label' => CalculationRuleEngine::GLASS_TYPES['hrpp_331_331']['label'],
                    'ventilation_grille' => 'Geen',
                    'billing_area_m2' => 9.509,
                ],
            ],
        ]);

        $schedP5 = Schedule::create([
            'project_id' => $p5->id,
            'planned_date' => now()->subDays(4)->toDateString(),
            'start_time' => '07:30',
            'end_time' => '16:00',
            'estimated_hours' => 14.00,
            'travel_minutes' => 25,
            'status' => 'afgerond',
            'crew_user_ids' => [$ruben->id, $thomas->id],
            'resource_ids' => [$bus2->id, $rolsteiger->id],
            'material_ready_checked' => true,
            'notes' => 'Project volgens planning opgeleverd.',
            'planned_by' => $mark->id,
        ]);

        ExecutionLog::create([
            'project_id' => $p5->id,
            'schedule_id' => $schedP5->id,
            'user_id' => $ruben->id,
            'log_type' => 'uren',
            'work_date' => now()->subDays(4)->toDateString(),
            'hours' => 13.50,
            'description' => 'Alle 10 ruiten en DucoTop roosters gemonteerd en afgetimmerd met afgelakte hardhouten glaslatten.',
        ]);

        ExecutionLog::create([
            'project_id' => $p5->id,
            'schedule_id' => $schedP5->id,
            'user_id' => $ruben->id,
            'log_type' => 'gereedmelding',
            'work_date' => now()->subDays(4)->toDateString(),
            'hours' => 0.50,
            'customer_signature_name' => 'Dhr. J. Vriesema',
            'description' => 'Ruiten gereinigd, oude glasresten afgevoerd en werkbon digitaal ondertekend door opdrachtgever.',
        ]);

        // Project 6: Tweede Gereed project (Basisschool De Flint Assen)
        $p6 = Project::create([
            'calculation_number' => 'GCN-2026-0127',
            'robaws_project_id' => 'RBW-PRJ-2026-0802',
            'robaws_offer_id' => 'RBW-OFF-2026-0358',
            'customer_id' => $c9->id,
            'title' => 'Basisschool De Flint Assen — Doorvalveilig HR++ 33.1-15-33.1 leslokalen',
            'site_address' => 'Vredeveldseweg 52',
            'site_postal_code' => '9404 CC',
            'site_city' => 'Assen',
            'distance_km' => 15,
            'calculation_date' => now()->subDays(21),
            'status' => 'gereed',
            'object_type' => 'utiliteit',
            'wind_zone' => 'II',
            'building_height_m' => 4.50,
            'accessibility_notes' => 'Montage buiten schooltijden (woensdagmiddag), toegang via schoolplein.',
            'required_equipment' => ['zuignappenset'],
            'price_list_id' => $priceListActive->id,
            'margin_pct' => 19.00,
            'agreed_execution_date' => now()->subDays(2),
            'work_package_generated_at' => now()->subDays(12),
            'work_package_locked_version' => 1,
            'calculation_duration_minutes' => 12,
            'manual_handovers_count' => 0,
            'notes' => 'NEN 3569 veiligheidsbeglazing schoolgebouw compleet opgeleverd.',
            'created_by' => $hendrik->id,
        ]);

        ProjectElement::create([
            'project_id' => $p6->id,
            'element_code' => 'E-01',
            'facade_location' => 'Zijgevel links',
            'floor_level' => 'Begane grond',
            'element_type' => 'kozijn',
            'existing_situation' => 'dubbel_oud',
            'removal_action' => 'isolatie_verwijderen',
            'new_solution' => 'glas_vervangen',
            'glass_type' => 'hrpp_331_331',
            'glazing_bead' => 'meranti_gegrond',
            'bottom_bead' => 'neuslat_alu',
            'cover_strip' => 'geen',
            'ventilation_grille' => 'geen',
            'quantity' => 5,
            'width_mm' => 1480,
            'height_mm' => 1620,
            'order_width_mm' => 1474,
            'order_height_mm' => 1614,
            'measurement_status' => 'bestelmaat_gecontroleerd',
            'measurement_confirmed_by' => 'Sanne de Vries',
            'measurement_confirmed_at' => now()->subDays(11),
        ]);

        $engine->createVersionSnapshot($p6, 'Offerte v1 — Akkoord Stichting Openbaar Onderwijs', $hendrik->id, true);

        SupplierOrder::create([
            'order_number' => 'BST-2026-0078',
            'idempotency_key' => 'order:project-'.$p6->id.':saint-gobain-building-glass:v1',
            'project_id' => $p6->id,
            'supplier_name' => 'Saint-Gobain Building Glass',
            'delivery_address' => 'Glas Centrale Noord Magazijn, Oosteind 14, Norg',
            'requested_delivery_date' => now()->subDays(4),
            'confirmed_delivery_date' => now()->subDays(4),
            'dispatch_channel' => 'leverancier_api',
            'status' => 'compleet',
            'total_excl_vat' => 1945.00,
            'released_by' => 'Sanne de Vries',
            'released_at' => now()->subDays(10),
            'confirmation_notes' => 'Compleet geleverd op bok #08.',
            'items_json' => [
                [
                    'element_code' => 'E-01',
                    'quantity' => 5,
                    'order_width_mm' => 1474,
                    'order_height_mm' => 1614,
                    'glass_type' => 'hrpp_331_331',
                    'glass_label' => CalculationRuleEngine::GLASS_TYPES['hrpp_331_331']['label'],
                    'ventilation_grille' => 'Geen',
                    'billing_area_m2' => 11.895,
                ],
            ],
        ]);

        ExecutionLog::create([
            'project_id' => $p6->id,
            'user_id' => $bram->id,
            'log_type' => 'gereedmelding',
            'work_date' => now()->subDays(2)->toDateString(),
            'hours' => 7.50,
            'customer_signature_name' => 'Dhr. G. Wolters (Conciërge)',
            'description' => '5 stuks veiligheidsruiten geplaatst en schoolplein schoon achtergelaten.',
        ]);

        // Project 7: Corporatieproject met Gedeeltelijke levering & Vrijgegeven bestelling
        $p7 = Project::create([
            'calculation_number' => 'GCN-2026-0135',
            'robaws_project_id' => 'RBW-PRJ-2026-0830',
            'robaws_offer_id' => 'RBW-OFF-2026-0388',
            'customer_id' => $c5->id,
            'title' => 'Lefier Korrewegwijk — Verduurzaming 12 portiekwoningen Triple glas HR+++',
            'site_address' => 'Oosterhamrikkade 66',
            'site_postal_code' => '9714 BG',
            'site_city' => 'Groningen',
            'distance_km' => 23,
            'calculation_date' => now()->subDays(14),
            'status' => 'besteld',
            'object_type' => 'woning_oud',
            'wind_zone' => 'II',
            'building_height_m' => 10.20,
            'accessibility_notes' => 'Steiger opgebouwd door hoofdaannemer; glasbokken plaatsen op afgesloten bouwplaats.',
            'required_equipment' => ['glaslift', 'zuignappenset'],
            'price_list_id' => $priceListActive->id,
            'margin_pct' => 16.50,
            'agreed_execution_date' => now()->addDays(4),
            'work_package_generated_at' => now()->subDays(6),
            'work_package_locked_version' => 2,
            'calculation_duration_minutes' => 19,
            'manual_handovers_count' => 0,
            'notes' => 'Deellevering 1 van 2 binnen; 2 ruiten worden vrijdag nageleverd door Pilkington.',
            'created_by' => $hendrik->id,
        ]);

        ProjectElement::create([
            'project_id' => $p7->id,
            'element_code' => 'E-01',
            'facade_location' => 'Voorgevel',
            'floor_level' => '1e verdieping',
            'element_type' => 'kozijn',
            'existing_situation' => 'dubbel_oud',
            'removal_action' => 'isolatie_verwijderen',
            'new_solution' => 'glas_vervangen',
            'glass_type' => 'hrppp_triple',
            'glazing_bead' => 'renovatieprofiel' === 'geen' ? 'meranti_gegrond' : 'meranti_gegrond',
            'bottom_bead' => 'neuslat_alu',
            'cover_strip' => 'renovatieprofiel',
            'ventilation_grille' => 'ducoline_17',
            'quantity' => 12,
            'width_mm' => 1280,
            'height_mm' => 1520,
            'order_width_mm' => 1274,
            'order_height_mm' => 1514,
            'measurement_status' => 'bestelmaat_gecontroleerd',
            'measurement_confirmed_by' => 'Sanne de Vries',
            'measurement_confirmed_at' => now()->subDays(5),
        ]);

        $engine->createVersionSnapshot($p7, 'Offerte v1 — Basiscalculatie HR++', $hendrik->id, false);
        $engine->createVersionSnapshot($p7, 'Offerte v2 — Upgrade naar Triple glas HR+++ (Goedgekeurd)', $hendrik->id, true);

        SupplierOrder::create([
            'order_number' => 'BST-2026-0086',
            'idempotency_key' => 'order:project-'.$p7->id.':pilkington-nederland:v2',
            'project_id' => $p7->id,
            'supplier_name' => 'Pilkington Nederland',
            'delivery_address' => 'Bouwplaats Oosterhamrikkade 66, Groningen (Bok Lefier #3)',
            'requested_delivery_date' => now()->addDays(1),
            'confirmed_delivery_date' => now()->addDays(2),
            'dispatch_channel' => 'leverancier_api',
            'status' => 'gedeeltelijk_geleverd',
            'total_excl_vat' => 4290.00,
            'released_by' => 'Sanne de Vries',
            'released_at' => now()->subDays(5),
            'confirmation_notes' => '10 van 12 Triple ruiten geleverd; 2 ruiten in nalevering wegens ovenplanning.',
            'discrepancy_notes' => 'Let op: 2 stuks E-01 volgen 1 werkdag later — definitieve planning pas vrijgeven na compleetmelding.',
            'items_json' => [
                [
                    'element_code' => 'E-01',
                    'quantity' => 12,
                    'order_width_mm' => 1274,
                    'order_height_mm' => 1514,
                    'glass_type' => 'hrppp_triple',
                    'glass_label' => CalculationRuleEngine::GLASS_TYPES['hrppp_triple']['label'],
                    'ventilation_grille' => 'DucoLine 17 ZR',
                    'billing_area_m2' => 23.146,
                ],
            ],
        ]);

        SupplierOrder::create([
            'order_number' => 'BST-2026-0091',
            'idempotency_key' => 'order:project-'.$p7->id.':duco-ventilatie-sun-control:v2',
            'project_id' => $p7->id,
            'supplier_name' => 'Duco Ventilatie & Sun Control',
            'delivery_address' => 'Glas Centrale Noord Magazijn, Oosteind 14, Norg',
            'requested_delivery_date' => now()->addDays(2),
            'confirmed_delivery_date' => null,
            'dispatch_channel' => 'email_pdf',
            'status' => 'vrijgegeven',
            'total_excl_vat' => 1368.00,
            'released_by' => 'Sanne de Vries',
            'released_at' => now()->subDays(2),
            'confirmation_notes' => '12× DucoLine 17 ZR op maat besteld (RAL 9010). Wacht op orderbevestiging leverancier.',
            'items_json' => [
                [
                    'element_code' => 'E-01',
                    'quantity' => 12,
                    'order_width_mm' => 1274,
                    'order_height_mm' => 1514,
                    'glass_type' => 'hrppp_triple',
                    'glass_label' => 'DucoLine 17 ZR Roosterset (RAL 9010)',
                    'ventilation_grille' => 'DucoLine 17 ZR',
                    'billing_area_m2' => 23.146,
                ],
            ],
        ]);

        // Project 8: Werkvoorbereiding met klaarstaand Bestelvoorstel (Hotel Onder de Linden Roden)
        $p8 = Project::create([
            'calculation_number' => 'GCN-2026-0139',
            'robaws_project_id' => 'RBW-PRJ-2026-0849',
            'robaws_offer_id' => 'RBW-OFF-2026-0404',
            'customer_id' => $c6->id,
            'title' => 'Hotel Onder de Linden Roden — Serre & entree zonwerend veiligheidsglas',
            'site_address' => 'Brink 27',
            'site_postal_code' => '9301 JK',
            'site_city' => 'Roden',
            'distance_km' => 11,
            'calculation_date' => now()->subDays(7),
            'status' => 'werkvoorbereiding',
            'object_type' => 'utiliteit',
            'wind_zone' => 'II',
            'building_height_m' => 5.50,
            'accessibility_notes' => 'Terraszijde aan de Brink vrijhouden tussen 07:30 en 12:00 uur.',
            'required_equipment' => ['glaslift', 'zuignappenset'],
            'price_list_id' => $priceListActive->id,
            'margin_pct' => 19.50,
            'agreed_execution_date' => now()->addDays(9),
            'work_package_generated_at' => now()->subDays(2),
            'work_package_locked_version' => 1,
            'calculation_duration_minutes' => 14,
            'manual_handovers_count' => 0,
            'notes' => 'Alle bestelmaten gecontroleerd door Sanne; bestelvoorstel BST-2026-0094 staat klaar voor vrijgave.',
            'created_by' => $hendrik->id,
        ]);

        ProjectElement::create([
            'project_id' => $p8->id,
            'element_code' => 'E-01',
            'facade_location' => 'Voorgevel',
            'floor_level' => 'Begane grond',
            'element_type' => 'schuifpui',
            'existing_situation' => 'dubbel_oud',
            'removal_action' => 'isolatie_verwijderen',
            'new_solution' => 'glas_vervangen',
            'glass_type' => 'hrpp_zonwerend',
            'glazing_bead' => 'hardhout_afgelakt',
            'bottom_bead' => 'neuslat_alu',
            'cover_strip' => 'geen',
            'ventilation_grille' => 'geen',
            'quantity' => 4,
            'width_mm' => 1350,
            'height_mm' => 2250,
            'order_width_mm' => 1344,
            'order_height_mm' => 2244,
            'measurement_status' => 'bestelmaat_gecontroleerd',
            'measurement_confirmed_by' => 'Sanne de Vries',
            'measurement_confirmed_at' => now()->subDay(),
        ]);

        $engine->createVersionSnapshot($p8, 'Offerte v1 — Opdracht Hotel Onder de Linden', $hendrik->id, true);

        SupplierOrder::create([
            'order_number' => 'BST-2026-0094',
            'idempotency_key' => 'order:project-'.$p8->id.':agc-flat-glass-nederland:v1',
            'project_id' => $p8->id,
            'supplier_name' => 'AGC Flat Glass Nederland',
            'delivery_address' => 'Glas Centrale Noord Magazijn, Oosteind 14, Norg',
            'requested_delivery_date' => now()->addDays(6),
            'confirmed_delivery_date' => null,
            'dispatch_channel' => 'leverancier_api',
            'status' => 'voorstel',
            'total_excl_vat' => 2480.00,
            'released_by' => null,
            'released_at' => null,
            'confirmation_notes' => 'Automatisch gegenereerd bestelvoorstel o.b.v. gecontroleerde bestelmaten.',
            'items_json' => [
                [
                    'element_code' => 'E-01',
                    'quantity' => 4,
                    'order_width_mm' => 1344,
                    'order_height_mm' => 2244,
                    'glass_type' => 'hrpp_zonwerend',
                    'glass_label' => CalculationRuleEngine::GLASS_TYPES['hrpp_zonwerend']['label'],
                    'ventilation_grille' => 'Geen',
                    'billing_area_m2' => 12.064,
                ],
            ],
        ]);

        // Project 9: Tweede project VANDAAG in uitvoering (VvE Hoornse Meer Zuid)
        $p9 = Project::create([
            'calculation_number' => 'GCN-2026-0141',
            'robaws_project_id' => 'RBW-PRJ-2026-0855',
            'robaws_offer_id' => 'RBW-OFF-2026-0410',
            'customer_id' => $c8->id,
            'title' => 'VvE Hoornse Meer — Vervanging 8 lekke isolatieruiten + suskasten',
            'site_address' => 'S.O.J. Palmelaan 114',
            'site_postal_code' => '9728 VJ',
            'site_city' => 'Groningen',
            'distance_km' => 21,
            'calculation_date' => now()->subDays(11),
            'status' => 'in_uitvoering',
            'object_type' => 'woning_oud',
            'wind_zone' => 'II',
            'building_height_m' => 9.50,
            'accessibility_notes' => 'Steiger aan waterzijde; sleutel algemene entree bij huismeester op nr. 102.',
            'required_equipment' => ['rolsteiger'],
            'price_list_id' => $priceListActive->id,
            'margin_pct' => 18.00,
            'agreed_execution_date' => now(),
            'work_package_generated_at' => now()->subDays(8),
            'work_package_locked_version' => 1,
            'calculation_duration_minutes' => 15,
            'manual_handovers_count' => 0,
            'notes' => 'Ploeg 2 (Ruben & Thomas) vandaag bezig op 1e woonlaag.',
            'created_by' => $hendrik->id,
        ]);

        ProjectElement::create([
            'project_id' => $p9->id,
            'element_code' => 'E-01',
            'facade_location' => 'Achtergevel',
            'floor_level' => '1e verdieping',
            'element_type' => 'raam',
            'existing_situation' => 'hr_plus',
            'removal_action' => 'isolatie_verwijderen',
            'new_solution' => 'glas_vervangen',
            'glass_type' => 'hrpp_331',
            'glazing_bead' => 'meranti_gegrond',
            'bottom_bead' => 'neuslat_alu',
            'cover_strip' => 'geen',
            'ventilation_grille' => 'suskast',
            'quantity' => 8,
            'width_mm' => 980,
            'height_mm' => 1420,
            'order_width_mm' => 974,
            'order_height_mm' => 1414,
            'measurement_status' => 'bestelmaat_gecontroleerd',
            'measurement_confirmed_by' => 'Sanne de Vries',
            'measurement_confirmed_at' => now()->subDays(7),
        ]);

        $engine->createVersionSnapshot($p9, 'Offerte v1 — Akkoord VvE Hoornse Meer', $hendrik->id, true);

        SupplierOrder::create([
            'order_number' => 'BST-2026-0084',
            'idempotency_key' => 'order:project-'.$p9->id.':saint-gobain-building-glass:v1',
            'project_id' => $p9->id,
            'supplier_name' => 'Saint-Gobain Building Glass',
            'delivery_address' => 'Glas Centrale Noord Magazijn, Oosteind 14, Norg',
            'requested_delivery_date' => now()->subDay(),
            'confirmed_delivery_date' => now()->subDay(),
            'dispatch_channel' => 'leverancier_api',
            'status' => 'gereed_voor_uitvoering',
            'total_excl_vat' => 2310.00,
            'released_by' => 'Sanne de Vries',
            'released_at' => now()->subDays(7),
            'confirmation_notes' => 'Compleet geladen in Servicebus 2 (VW Crafter).',
            'items_json' => [
                [
                    'element_code' => 'E-01',
                    'quantity' => 8,
                    'order_width_mm' => 974,
                    'order_height_mm' => 1414,
                    'glass_type' => 'hrpp_331',
                    'glass_label' => CalculationRuleEngine::GLASS_TYPES['hrpp_331']['label'],
                    'ventilation_grille' => 'Geluidswerende Suskast',
                    'billing_area_m2' => 11.018,
                ],
            ],
        ]);

        Schedule::create([
            'project_id' => $p9->id,
            'planned_date' => now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '16:30',
            'estimated_hours' => 12.00,
            'travel_minutes' => 26,
            'status' => 'in_uitvoering',
            'crew_user_ids' => [$ruben->id, $thomas->id],
            'resource_ids' => [$bus2->id, $rolsteiger->id],
            'material_ready_checked' => true,
            'notes' => 'Appartementen 114-A t/m 114-D tussen 08:00 en 16:30.',
            'planned_by' => $mark->id,
        ]);

        Schedule::create([
            'project_id' => $p8->id,
            'planned_date' => now()->addDays(9)->toDateString(),
            'start_time' => '07:30',
            'end_time' => '15:30',
            'estimated_hours' => 10.00,
            'travel_minutes' => 16,
            'status' => 'voorlopig',
            'crew_user_ids' => [$klaas->id, $bram->id],
            'resource_ids' => [$bus1->id, $glaslift->id],
            'material_ready_checked' => false,
            'notes' => 'Voorlopig ingepland op gewenste uitvoeringsdatum Hotel Onder de Linden.',
            'planned_by' => $mark->id,
        ]);

        // Project 10: Binnengekomen AI-aanvraag gekoppeld aan eigen projectdossier (Bouwbedrijf Kooi)
        $c10 = Customer::create([
            'robaws_id' => 'RBW-REL-1204',
            'name' => 'Bouwbedrijf Kooi',
            'contact_person' => 'Dhr. P. Kooi',
            'email' => 'calculatie@bouwbedrijfkooi.nl',
            'phone' => '050-3148800',
            'address' => 'Hereweg 92',
            'postal_code' => '9725 AG',
            'city' => 'Groningen',
            'distance_km' => 22,
            'customer_type' => 'zakelijk',
            'synced_at' => now()->subHours(3),
        ]);

        $p10 = Project::create([
            'calculation_number' => 'GCN-2026-0143',
            'customer_id' => $c10->id,
            'title' => 'Aanvraag Hereweg 92 — 7 ruiten (voorzetraam & HR++)',
            'site_address' => 'Hereweg 92',
            'site_postal_code' => '9725 AG',
            'site_city' => 'Groningen',
            'distance_km' => 22,
            'calculation_date' => now()->toDateString(),
            'status' => 'aanvraag',
            'object_type' => 'woning_oud',
            'wind_zone' => 'II',
            'building_height_m' => 7.00,
            'price_list_id' => $priceListActive->id,
            'margin_pct' => 18.00,
            'calculation_duration_minutes' => 6,
            'notes' => 'Binnengekomen e-mailaanvraag — AI-voorstel staat klaar voor controle binnen dit projectdossier.',
            'created_by' => $hendrik->id,
        ]);

        // Extra AI-Extracties netjes gekoppeld aan hun bijbehorende project!
        AiExtraction::create([
            'project_id' => $p10->id,
            'supplier_order_id' => null,
            'type' => 'aanvraag_uitlezen',
            'source_label' => 'E-mail aanvraag Bouwbedrijf Kooi — 7 ruiten Hereweg Groningen',
            'raw_input' => "Van: P. Kooi (Bouwbedrijf Kooi)\nAdres: Hereweg 92, 9725 AG Groningen\n\nGraag offerte voor bestaande woning:\n- Voorgevel begane grond: 3 stuks kozijn 880x560 mm glas-in-lood behouden (voorzetraam)\n- Voorgevel 1e verdieping: 4 stuks raam 1140x1380 mm enkel glas vervangen door HR++ met ventilatierooster",
            'extracted_json' => [
                'customer_name' => ['value' => 'Bouwbedrijf Kooi', 'source' => 'Regel 1: Van: P. Kooi (Bouwbedrijf Kooi)'],
                'site_address' => ['value' => 'Hereweg 92', 'source' => 'Regel 2: Adres: Hereweg 92'],
                'site_postal_code' => ['value' => '9725 AG', 'source' => 'Regel 2: 9725 AG Groningen'],
                'site_city' => ['value' => 'Groningen', 'source' => 'Regel 2: 9725 AG Groningen'],
                'object_type' => ['value' => 'woning_oud', 'source' => 'Regel 4: bestaande woning (9% BTW arbeid)'],
                'building_height_m' => ['value' => null, 'source' => 'Niet vermeld in e-mail'],
                'elements' => [
                    [
                        'element_code' => 'E-01',
                        'facade_location' => 'Voorgevel',
                        'floor_level' => 'Begane grond',
                        'element_type' => 'kozijn',
                        'existing_situation' => 'enkel_glas',
                        'removal_action' => 'geen',
                        'new_solution' => 'voorzetraam',
                        'glass_type' => 'voorzet_enkel_4',
                        'quantity' => 3,
                        'width_mm' => 880,
                        'height_mm' => 560,
                        'source_excerpt' => 'Voorgevel begane grond: 3 stuks kozijn 880x560 mm glas-in-lood behouden (voorzetraam)',
                    ],
                    [
                        'element_code' => 'E-02',
                        'facade_location' => 'Voorgevel',
                        'floor_level' => '1e verdieping',
                        'element_type' => 'raam',
                        'existing_situation' => 'enkel_glas',
                        'removal_action' => 'enkel_verwijderen',
                        'new_solution' => 'glas_vervangen',
                        'glass_type' => 'hrpp_std',
                        'quantity' => 4,
                        'width_mm' => 1140,
                        'height_mm' => 1380,
                        'source_excerpt' => 'Voorgevel 1e verdieping: 4 stuks raam 1140x1380 mm enkel glas vervangen door HR++ met ventilatierooster',
                    ],
                ],
            ],
            'missing_fields_json' => [
                [
                    'field' => 'Gebouwhoogte (m) & Windlastgebied',
                    'message' => 'Gebouwhoogte ontbreekt in e-mail — verplicht te bevestigen door calculator voor windlast- en veiligheidsglascontrole (§3).',
                ],
            ],
            'status' => 'te_beoordelen',
        ]);

        AiExtraction::create([
            'project_id' => $p1->id,
            'supplier_order_id' => null,
            'type' => 'fotomaat_schatting',
            'source_label' => 'Opnamefoto zijgevel Brinkstraat 19 — Referentielat 1000 mm',
            'raw_input' => 'Foto-analyse o.b.v. referentielat 1000 mm (425 px): ruit 375 × 545 px',
            'extracted_json' => [
                'reference_object' => 'Referentielat 1000 mm',
                'estimated_width_mm' => 882,
                'estimated_height_mm' => 1282,
                'uncertainty_mm' => 15,
                'rule_notice' => 'Zichtbaar gemarkeerd als Indicatieve fotomaat (§6) — wordt nooit automatisch definitieve bestelmaat.',
            ],
            'status' => 'te_beoordelen',
        ]);

        AiExtraction::create([
            'project_id' => $p4->id,
            'supplier_order_id' => null,
            'type' => 'aanvraag_uitlezen',
            'source_label' => 'Bestektekst & Tekening Stichting Monumentenzorg Assen (Kerkbrink 6)',
            'raw_input' => 'Monumentenzorg Drenthe — Kerkbrink 6 Assen. 3x raam voorgevel 580x920mm monumentenglas.',
            'extracted_json' => [
                'customer_name' => ['value' => 'Stichting Monumentenzorg Drenthe', 'source' => 'Kopregel bestek'],
                'site_address' => ['value' => 'Kerkbrink 6', 'source' => 'Locatieveld'],
                'site_postal_code' => ['value' => '9401 EZ', 'source' => 'Locatieveld'],
                'site_city' => ['value' => 'Assen', 'source' => 'Locatieveld'],
                'object_type' => ['value' => 'monument', 'source' => 'Rijksmonument 9% BTW arbeid'],
                'building_height_m' => ['value' => 8.0, 'source' => 'Geveltekening K-02'],
                'elements' => [],
            ],
            'corrections_json' => [
                'building_height_m' => [
                    'ai_voorstel' => '7.5',
                    'medewerker_correctie' => '8.0',
                ],
                'object_type' => [
                    'ai_voorstel' => 'woning_oud',
                    'medewerker_correctie' => 'monument',
                ],
            ],
            'status' => 'bevestigd',
            'reviewed_by' => $hendrik->id,
            'reviewed_at' => now()->subDays(5),
        ]);

        // Extra Robaws Sync Logs
        RobawsSyncLog::create([
            'idempotency_key' => 'robaws:project:project-'.$p5->id.':v1',
            'entity_type' => 'project',
            'entity_id' => $p5->id,
            'project_id' => $p5->id,
            'direction' => 'naar_robaws',
            'robaws_reference' => $p5->robaws_project_id,
            'status' => 'gesynchroniseerd',
            'attempts' => 1,
            'payload_json' => ['endpoint' => 'POST /api/v2/projects', 'calculation_number' => $p5->calculation_number],
            'synced_at' => now()->subDays(18),
        ]);

        RobawsSyncLog::create([
            'idempotency_key' => 'robaws:inkoop:project-'.$p7->id.':v2',
            'entity_type' => 'inkoop',
            'entity_id' => $p7->id,
            'project_id' => $p7->id,
            'direction' => 'naar_robaws',
            'robaws_reference' => 'RBW-PO-2026-0312',
            'status' => 'gesynchroniseerd',
            'attempts' => 1,
            'payload_json' => ['endpoint' => 'POST /api/v2/purchase-orders', 'order_number' => 'BST-2026-0086'],
            'synced_at' => now()->subDays(5),
        ]);

        RobawsSyncLog::create([
            'idempotency_key' => 'robaws:uren:project-'.$p5->id.':oplevering',
            'entity_type' => 'uren',
            'entity_id' => $p5->id,
            'project_id' => $p5->id,
            'direction' => 'naar_robaws',
            'robaws_reference' => 'RBW-WO-2026-1190',
            'status' => 'gesynchroniseerd',
            'attempts' => 1,
            'payload_json' => ['endpoint' => 'POST /api/v2/work-orders', 'hours' => 14.0],
            'synced_at' => now()->subDays(4),
        ]);

        // Extra Audit Logs
        AuditLog::create([
            'project_id' => $p7->id,
            'user_id' => $hendrik->id,
            'user_name' => $hendrik->name,
            'user_role' => $hendrik->roleLabel(),
            'action' => 'offerteversie_vastgelegd',
            'entity_type' => 'CalculationVersion',
            'summary' => 'Offerteversie v2 (Triple glas HR+++) vastgelegd en goedgekeurd voor Lefier Korrewegwijk; v1 blijft ongewijzigd bewaard.',
            'source' => 'gebruiker',
        ]);

        AuditLog::create([
            'project_id' => $p4->id,
            'user_id' => $hendrik->id,
            'user_name' => $hendrik->name,
            'user_role' => $hendrik->roleLabel(),
            'action' => 'ai_correctie_geregistreerd',
            'entity_type' => 'AiExtraction',
            'summary' => 'AI-uitlezing bestek Kerkbrink 6 gecontroleerd: gebouwhoogte gecorrigeerd van 7,5m naar 8,0m en objecttype naar Monument (9% BTW arbeid).',
            'source' => 'ai_bevestigd',
        ]);

        AuditLog::create([
            'project_id' => $p5->id,
            'user_id' => $ruben->id,
            'user_name' => $ruben->name,
            'user_role' => $ruben->roleLabel(),
            'action' => 'project_gereedgemeld',
            'entity_type' => 'ExecutionLog',
            'summary' => 'Project GCN-2026-0124 (Villa Rijksstraatweg Haren) gereedgemeld met handtekening Dhr. J. Vriesema en gesynchroniseerd naar nacalculatie.',
            'source' => 'gebruiker',
        ]);
    }
}
