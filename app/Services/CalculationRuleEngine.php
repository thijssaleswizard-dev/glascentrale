<?php

namespace App\Services;

use App\Models\CalculationVersion;
use App\Models\PriceList;
use App\Models\Project;
use App\Models\ProjectElement;
use Illuminate\Validation\ValidationException;

class CalculationRuleEngine
{
    public const ELEMENT_TYPES = [
        'kozijn' => 'Kozijn (vast)',
        'raam' => 'Raam (draaiend / uitzet)',
        'deur' => 'Deur / Balkondeur',
        'schuifpui' => 'Schuifpui',
    ];

    public const EXISTING_SITUATIONS = [
        'enkel_glas' => 'Enkel glas (bestaand)',
        'dubbel_oud' => 'Oud dubbel glas (voor 1995)',
        'hr_plus' => 'HR / HR+ isolatieglas',
        'geen_glas' => 'Geen glas aanwezig / nieuw',
    ];

    public const REMOVAL_ACTIONS = [
        'geen' => 'Geen glas verwijderen',
        'enkel_verwijderen' => 'Enkel glas verwijderen',
        'isolatie_verwijderen' => 'Isolatieglas verwijderen',
        'stopverf_uitkappen' => 'Stopverf uitkappen & enkel glas verwijderen',
    ];

    public const NEW_SOLUTIONS = [
        'voorzetraam' => 'Voorzetraam plaatsen',
        'nieuw_uitzetraam' => 'Nieuw uitzetraam plaatsen',
        'glas_vervangen' => 'Nieuw isolatieglas in bestaand kozijn/raam',
        'renovatie_vleugel' => 'Renovatievleugel / nieuw deurglas',
    ];

    public const GLASS_TYPES = [
        'hrpp_std' => [
            'label' => 'HR++ 4-15-4 (U=1,1) Standaard',
            'is_insulating' => true,
            'is_safety' => false,
            'min_wind_class' => 1,
            'supplier' => 'Saint-Gobain Building Glass',
        ],
        'hrpp_331' => [
            'label' => 'HR++ 33.1-15-4 (U=1,1) 1-zijdig Veiligheidsglas',
            'is_insulating' => true,
            'is_safety' => true,
            'min_wind_class' => 2,
            'supplier' => 'Saint-Gobain Building Glass',
        ],
        'hrpp_331_331' => [
            'label' => 'HR++ 33.1-15-33.1 (U=1,1) 2-zijdig Veiligheidsglas (NEN 3569)',
            'is_insulating' => true,
            'is_safety' => true,
            'min_wind_class' => 2,
            'supplier' => 'Saint-Gobain Building Glass',
        ],
        'hrpp_442_wind' => [
            'label' => 'HR++ 44.2-15-6 (U=1,1) Zware Windlast / Hoogbouw',
            'is_insulating' => true,
            'is_safety' => true,
            'min_wind_class' => 3,
            'supplier' => 'Pilkington Nederland',
        ],
        'hrpp_zonwerend' => [
            'label' => 'HR++ Zonwerend 6-15-44.2 (ZTA 0,36)',
            'is_insulating' => true,
            'is_safety' => true,
            'min_wind_class' => 3,
            'supplier' => 'Pilkington Nederland',
        ],
        'hrppp_triple' => [
            'label' => 'HR+++ Triple 4-15-4-15-4 (U=0,6)',
            'is_insulating' => true,
            'is_safety' => false,
            'min_wind_class' => 2,
            'supplier' => 'Saint-Gobain Building Glass',
        ],
        'monument_vacuum' => [
            'label' => 'Monumentenglas Fineo / Vacuüm HR++ (8,3 mm)',
            'is_insulating' => true,
            'is_safety' => true,
            'min_wind_class' => 2,
            'supplier' => 'AGC Glass Nederland',
        ],
        'voorzet_enkel_4' => [
            'label' => 'Voorzetraam 4 mm enkel glas in alu profiel',
            'is_insulating' => false,
            'is_safety' => false,
            'min_wind_class' => 1,
            'supplier' => 'Glasgroothandel Noord',
        ],
        'voorzet_gelaagd_331' => [
            'label' => 'Voorzetraam 33.1 gelaagd geluid-/veiligheidsglas',
            'is_insulating' => false,
            'is_safety' => true,
            'min_wind_class' => 2,
            'supplier' => 'Glasgroothandel Noord',
        ],
    ];

    public const GLAZING_BEADS = [
        'meranti_gegrond' => 'Meranti glaslatten 2x gegrond',
        'hardhout_afgelakt' => 'Hardhout glaslatten afgelakt (RAL)',
        'alu_kliklijst' => 'Aluminium kliklijst (voorzetraam / renovatie)',
        'geen' => 'Geen glaslatten (bestaand / niet van toepassing)',
    ];

    public const BOTTOM_BEADS = [
        'neuslat_alu' => 'Aluminium ventilerende neuslat',
        'standaard_onderlat' => 'Hardhout standaard onderlat',
        'geen' => 'Geen onderlat',
    ];

    public const COVER_STRIPS = [
        'geen' => 'Geen opdeklat',
        'opdeklat_22x45' => 'Opdeklat meranti 22x45 mm (sponningverdieping)',
        'renovatieprofiel' => 'Aluminium renovatie-opdekprofiel',
    ];

    public const VENTILATION_GRILLES = [
        'geen' => 'Geen ventilatierooster',
        'ducotop_60' => 'DucoTop 60 ZR (zelfregelend)',
        'ducoline_17' => 'DucoLine 17 ZR (kalf/glasplaatsing)',
        'suskast' => 'DucoMax Suskast (geluidswerend)',
    ];

    public const EQUIPMENT_OPTIONS = [
        'rolsteiger' => 'Rolsteiger (tot 8m)',
        'hoogwerker' => 'Hoogwerker (spin / schaar)',
        'glaslift' => 'Glaslift / Smartlift (zware ruiten)',
        'zuignappenset' => 'Vacuüm zuignappenset 400 kg',
    ];

    /**
     * Exacte deterministische keuzematrix conform Sectie 3 van de projectomschrijving.
     *
     * Voorbeeldregel uit document:
     * - Kozijn + Geen glas verwijderen => alléén Voorzetraam beschikbaar.
     * - Raam + Geen glas verwijderen => Voorzetraam en Nieuw uitzetraam beschikbaar.
     */
    public function allowedSolutions(string $elementType, string $removalAction): array
    {
        if ($removalAction === 'geen') {
            return match ($elementType) {
                'kozijn' => ['voorzetraam'],
                'raam' => ['voorzetraam', 'nieuw_uitzetraam'],
                'deur' => ['voorzetraam'],
                'schuifpui' => [], // Geblokkeerde combinatie!
                default => ['voorzetraam'],
            };
        }

        return match ($elementType) {
            'kozijn' => ['glas_vervangen'],
            'raam' => ['glas_vervangen', 'nieuw_uitzetraam'],
            'deur' => ['glas_vervangen', 'renovatie_vleugel'],
            'schuifpui' => ['glas_vervangen'],
            default => ['glas_vervangen'],
        };
    }

    /**
     * Afhankelijke defaults op basis van elementtype, verwijderen en nieuwe oplossing.
     */
    public function dependentDefaults(string $elementType, string $removalAction, ?string $newSolution = null): array
    {
        $allowed = $this->allowedSolutions($elementType, $removalAction);
        $solution = ($newSolution && in_array($newSolution, $allowed, true))
            ? $newSolution
            : ($allowed[0] ?? null);

        if ($solution === 'voorzetraam') {
            return [
                'new_solution' => 'voorzetraam',
                'glass_type' => $elementType === 'deur' ? 'voorzet_gelaagd_331' : 'voorzet_enkel_4',
                'glazing_bead' => 'alu_kliklijst',
                'bottom_bead' => 'geen',
                'cover_strip' => 'geen',
                'ventilation_grille' => 'geen',
                'mounting_method' => 'Voorzetraam schroef/klembevestiging met afdichtingsband',
            ];
        }

        if ($solution === 'nieuw_uitzetraam') {
            return [
                'new_solution' => 'nieuw_uitzetraam',
                'glass_type' => 'hrpp_std',
                'glazing_bead' => 'hardhout_afgelakt',
                'bottom_bead' => 'neuslat_alu',
                'cover_strip' => 'geen',
                'ventilation_grille' => 'ducotop_60',
                'mounting_method' => 'Nieuw uitzetraam afhangen incl. scharnieren & HR++ beglazing',
            ];
        }

        return [
            'new_solution' => $solution ?? 'glas_vervangen',
            'glass_type' => in_array($elementType, ['deur', 'schuifpui'], true) ? 'hrpp_331_331' : 'hrpp_std',
            'glazing_bead' => 'meranti_gegrond',
            'bottom_bead' => 'neuslat_alu',
            'cover_strip' => $removalAction === 'stopverf_uitkappen' ? 'opdeklat_22x45' : 'geen',
            'ventilation_grille' => 'geen',
            'mounting_method' => 'Droog beglazen conform NPR 3577 (glasband, steunblokjes & topafdichting)',
        ];
    }

    /**
     * Windlast-, hoogte- en veiligheidsbeglazing-controle (NEN 2608 / NEN 3569 tabel).
     */
    public function evaluateGlassCompliance(
        Project $project,
        string $elementType,
        string $floorLevel,
        int $widthMm,
        int $heightMm,
        string $glassType,
        string $newSolution
    ): array {
        $paneArea = ($widthMm / 1000) * ($heightMm / 1000);
        $windZone = $project->wind_zone;
        $heightM = (float) $project->building_height_m;
        $glassSpec = self::GLASS_TYPES[$glassType] ?? self::GLASS_TYPES['hrpp_std'];

        $safetyRequired = false;
        $reasons = [];
        $requiredWindClass = 1;

        // Veiligheidsbeglazing (NEN 3569)
        if (in_array($elementType, ['deur', 'schuifpui'], true)) {
            $safetyRequired = true;
            $reasons[] = 'Deur/schuifpui: letselbeveiliging vereist (NEN 3569 — gelaagd veiligheidsglas).';
        }

        if ($floorLevel !== 'Begane grond' && ($heightMm >= 1600 || $paneArea >= 2.2)) {
            $safetyRequired = true;
            $reasons[] = 'Verdieping met grote ruit/doorvalrisico: doorvalveilig gelaagd glas vereist.';
        }

        // Windlast & gebouwhoogte (NEN 2608 uitgangspunten)
        if ($windZone === 'I' && ($heightM >= 10 || $paneArea >= 2.0)) {
            $requiredWindClass = 3;
            $safetyRequired = true;
            $reasons[] = "Windlastgebied I + gebouwhoogte {$heightM}m: verzwaarde glasopbouw (klasse 3, min. 44.2-15-6) vereist.";
        } elseif (($windZone === 'I' || ($windZone === 'II' && $heightM >= 12)) && $paneArea >= 1.5) {
            $requiredWindClass = 2;
            $reasons[] = "Windlastgebied {$windZone} op {$heightM}m hoogte: verhoogde glasdikte/stijfheid (klasse 2) aanbevolen.";
        }

        $isCompliant = true;
        $blockingError = null;

        if ($safetyRequired && ! $glassSpec['is_safety']) {
            $isCompliant = false;
            $blockingError = 'Ongeldige glaskeuze: '.implode(' ', $reasons).' Kies een gelaagd veiligheidsglas (bijv. HR++ 33.1 of 44.2).';
        } elseif ($requiredWindClass > $glassSpec['min_wind_class']) {
            $isCompliant = false;
            $blockingError = 'Glasdikte voldoet niet aan windlasttabel: '.implode(' ', $reasons);
        }

        $recommendedGlass = $newSolution === 'voorzetraam'
            ? ($safetyRequired ? 'voorzet_gelaagd_331' : 'voorzet_enkel_4')
            : ($requiredWindClass >= 3 ? 'hrpp_442_wind' : ($safetyRequired ? 'hrpp_331_331' : 'hrpp_std'));

        return [
            'safety_required' => $safetyRequired,
            'required_wind_class' => $requiredWindClass,
            'is_compliant' => $isCompliant,
            'reasons' => $reasons,
            'blocking_error' => $blockingError,
            'recommended_glass' => $recommendedGlass,
        ];
    }

    /**
     * Valideer combinatie en gooi ValidationException bij ongeldige combinaties.
     */
    public function validateCombination(Project $project, array $data): array
    {
        $elementType = $data['element_type'];
        $removalAction = $data['removal_action'];
        $newSolution = $data['new_solution'];
        $glassType = $data['glass_type'];

        $allowed = $this->allowedSolutions($elementType, $removalAction);

        if (empty($allowed)) {
            throw ValidationException::withMessages([
                'removal_action' => 'Ongeldige combinatie geblokkeerd: bij '.(self::ELEMENT_TYPES[$elementType] ?? $elementType).' zonder glas te verwijderen is geen geldige plaatsing mogelijk.',
            ]);
        }

        if (! in_array($newSolution, $allowed, true)) {
            $allowedNames = collect($allowed)->map(fn ($k) => self::NEW_SOLUTIONS[$k] ?? $k)->implode(' of ');
            throw ValidationException::withMessages([
                'new_solution' => 'Ongeldige combinatie geblokkeerd (keuzeregel): bij '.(self::ELEMENT_TYPES[$elementType] ?? $elementType).' en "'.(self::REMOVAL_ACTIONS[$removalAction] ?? $removalAction).'" is alleen '.$allowedNames.' toegestaan.',
            ]);
        }

        if ($newSolution === 'voorzetraam' && ! str_starts_with($glassType, 'voorzet_')) {
            throw ValidationException::withMessages([
                'glass_type' => 'Bij een Voorzetraam moet een voorzetraam-glastype worden gekozen.',
            ]);
        }

        if ($newSolution !== 'voorzetraam' && str_starts_with($glassType, 'voorzet_')) {
            throw ValidationException::withMessages([
                'glass_type' => 'Voorzetraam-glas is alleen toegestaan bij de oplossing "Voorzetraam plaatsen".',
            ]);
        }

        $compliance = $this->evaluateGlassCompliance(
            $project,
            $elementType,
            $data['floor_level'] ?? 'Begane grond',
            (int) $data['width_mm'],
            (int) $data['height_mm'],
            $glassType,
            $newSolution
        );

        if (! $compliance['is_compliant'] && empty($data['allow_compliance_warning'])) {
            throw ValidationException::withMessages([
                'glass_type' => $compliance['blocking_error'],
            ]);
        }

        return $compliance;
    }

    /**
     * Bereken oppervlaktes (werkelijk vs factuur met 0,65 m² minimum), materiaal, arbeid & kosten voor één element.
     */
    public function calculateElement(Project $project, ProjectElement $element, ?PriceList $priceList = null): array
    {
        $priceList ??= $project->priceList;
        $rates = $priceList->rates_json;

        $widthM = $element->effectiveWidthMm() / 1000;
        $heightM = $element->effectiveHeightMm() / 1000;
        $qty = max(1, (int) $element->quantity);

        $paneActualM2 = $widthM * $heightM;
        $glassMeta = self::GLASS_TYPES[$element->glass_type] ?? self::GLASS_TYPES['hrpp_std'];
        $minBillingPane = $glassMeta['is_insulating']
            ? (float) $priceList->min_billing_area_m2
            : 0.500;

        $paneBillingM2 = max($paneActualM2, $minBillingPane);

        $actualAreaM2 = round($paneActualM2 * $qty, 3);
        $billingAreaM2 = round($paneBillingM2 * $qty, 3);

        $perimeterM = 2 * ($widthM + $heightM) * $qty;
        $widthTotalM = $widthM * $qty;

        // Materiaalkosten op basis van factuuroppervlakte en strekkende meters
        $glassRate = (float) ($rates['glass'][$element->glass_type] ?? 125.00);
        $beadRate = (float) ($rates['glazing_bead'][$element->glazing_bead] ?? 0.00);
        $bottomRate = (float) ($rates['bottom_bead'][$element->bottom_bead] ?? 0.00);
        $coverRate = (float) ($rates['cover_strip'][$element->cover_strip] ?? 0.00);
        $ventRate = (float) ($rates['ventilation_grille'][$element->ventilation_grille] ?? 0.00);
        $solutionExtraPerPane = (float) ($rates['solution_surcharge'][$element->new_solution] ?? 0.00);

        $glassCost = $billingAreaM2 * $glassRate;
        $beadsCost = $perimeterM * $beadRate;
        $bottomCost = $widthTotalM * $bottomRate;
        $coverCost = $perimeterM * $coverRate;
        $ventCost = $widthTotalM * $ventRate;
        $solutionCost = $qty * $solutionExtraPerPane;
        $consumablesCost = $qty * 14.50; // kit, glasband, steunblokjes

        $materialCost = round($glassCost + $beadsCost + $bottomCost + $coverCost + $ventCost + $solutionCost + $consumablesCost, 2);

        // Arbeidsnormen (uren per ruit + m² factor + verwijderen + verdiepingsfactor)
        $removalHoursPerPane = (float) ($rates['removal_hours'][$element->removal_action] ?? 0.35);
        $installBaseHours = 0.65 + ($paneActualM2 * 0.42);
        if ($element->new_solution === 'nieuw_uitzetraam') {
            $installBaseHours += 1.25;
        }
        if ($element->ventilation_grille !== 'geen') {
            $installBaseHours += 0.35;
        }
        $floorFactor = match ($element->floor_level) {
            '1e verdieping' => 1.12,
            '2e verdieping' => 1.25,
            '3e verdieping+' => 1.40,
            default => 1.00,
        };

        $laborHours = round(($removalHoursPerPane + $installBaseHours) * $qty * $floorFactor, 2);
        $laborCost = round($laborHours * (float) $priceList->labor_hourly_rate, 2);

        $compliance = $this->evaluateGlassCompliance(
            $project,
            $element->element_type,
            $element->floor_level,
            $element->effectiveWidthMm(),
            $element->effectiveHeightMm(),
            $element->glass_type,
            $element->new_solution
        );

        return [
            'actual_area_m2' => $actualAreaM2,
            'billing_area_m2' => $billingAreaM2,
            'min_billing_applied' => $paneActualM2 < $minBillingPane,
            'min_billing_pane_m2' => $minBillingPane,
            'material_cost' => $materialCost,
            'labor_hours' => $laborHours,
            'labor_cost' => $laborCost,
            'line_total_excl_vat' => round($materialCost + $laborCost, 2),
            'safety_glass_required' => $compliance['safety_required'],
            'safety_reason' => implode(' ', $compliance['reasons']) ?: null,
            'supplier_name' => $glassMeta['supplier'],
            'breakdown' => [
                'glass' => round($glassCost, 2),
                'beads' => round($beadsCost, 2),
                'bottom' => round($bottomCost, 2),
                'cover' => round($coverCost, 2),
                'ventilation' => round($ventCost, 2),
                'solution_extra' => round($solutionCost, 2),
                'consumables' => round($consumablesCost, 2),
            ],
        ];
    }

    /**
     * Herbereken en bewaar alle elementen van een project + retourneer volledige projecttotalen incl. BTW-splitsing.
     */
    public function recalculateProject(Project $project, bool $persistElements = true): array
    {
        $project->loadMissing(['priceList', 'elements']);
        $priceList = $project->priceList;
        $rates = $priceList->rates_json;

        $totalActualM2 = 0.0;
        $totalBillingM2 = 0.0;
        $totalHours = 0.0;
        $subtotalMaterial = 0.0;
        $subtotalLabor = 0.0;
        $elementSummaries = [];

        foreach ($project->elements as $element) {
            $calc = $this->calculateElement($project, $element, $priceList);

            if ($persistElements) {
                $element->update([
                    'actual_area_m2' => $calc['actual_area_m2'],
                    'billing_area_m2' => $calc['billing_area_m2'],
                    'material_cost' => $calc['material_cost'],
                    'labor_hours' => $calc['labor_hours'],
                    'labor_cost' => $calc['labor_cost'],
                    'line_total_excl_vat' => $calc['line_total_excl_vat'],
                    'safety_glass_required' => $calc['safety_glass_required'],
                    'safety_reason' => $calc['safety_reason'],
                    'supplier_name' => $calc['supplier_name'],
                ]);
            }

            $totalActualM2 += $calc['actual_area_m2'];
            $totalBillingM2 += $calc['billing_area_m2'];
            $totalHours += $calc['labor_hours'];
            $subtotalMaterial += $calc['material_cost'];
            $subtotalLabor += $calc['labor_cost'];

            $elementSummaries[] = array_merge($element->toArray(), $calc);
        }

        // Reis- en materieelkosten
        $travelCost = round(((int) $project->distance_km * 2 * (float) $priceList->travel_km_rate) + (float) $priceList->callout_fee, 2);
        $equipmentCost = 0.0;
        foreach (($project->required_equipment ?? []) as $eqKey) {
            $equipmentCost += (float) ($rates['equipment'][$eqKey] ?? 0.0);
        }
        $subtotalTravelEquipment = round($travelCost + $equipmentCost, 2);

        $baseSubtotal = $subtotalMaterial + $subtotalLabor + $subtotalTravelEquipment;
        $marginPct = (float) $project->margin_pct;
        $marginAmount = round($baseSubtotal * ($marginPct / 100), 2);

        // Verdeel marge proportioneel over materiaal/materieel en arbeid voor exacte BTW-splitsing
        $laborShare = $baseSubtotal > 0 ? ($subtotalLabor / $baseSubtotal) : 0;
        $laborWithMargin = round($subtotalLabor + ($marginAmount * $laborShare), 2);
        $materialWithMargin = round(($subtotalMaterial + $subtotalTravelEquipment) + ($marginAmount * (1 - $laborShare)), 2);

        $vatRules = $priceList->vat_rules_json[$project->object_type] ?? ['labor' => 21, 'material' => 21];
        $laborVatPct = (float) ($vatRules['labor'] ?? 21);
        $materialVatPct = (float) ($vatRules['material'] ?? 21);

        $vat9Amount = 0.0;
        $vat21Amount = 0.0;

        if ($laborVatPct == 9.0) {
            $vat9Amount += round($laborWithMargin * 0.09, 2);
        } else {
            $vat21Amount += round($laborWithMargin * ($laborVatPct / 100), 2);
        }

        if ($materialVatPct == 9.0) {
            $vat9Amount += round($materialWithMargin * 0.09, 2);
        } else {
            $vat21Amount += round($materialWithMargin * ($materialVatPct / 100), 2);
        }

        $totalExclVat = round($laborWithMargin + $materialWithMargin, 2);
        $totalInclVat = round($totalExclVat + $vat9Amount + $vat21Amount, 2);

        return [
            'price_list_id' => $priceList->id,
            'price_list_code' => $priceList->code,
            'price_list_effective_from' => $priceList->effective_from->format('Y-m-d'),
            'min_billing_area_m2' => (float) $priceList->min_billing_area_m2,
            'total_actual_m2' => round($totalActualM2, 3),
            'total_billing_m2' => round($totalBillingM2, 3),
            'total_hours' => round($totalHours, 2),
            'subtotal_material' => round($subtotalMaterial, 2),
            'subtotal_labor' => round($subtotalLabor, 2),
            'travel_cost' => $travelCost,
            'equipment_cost' => round($equipmentCost, 2),
            'subtotal_travel_equipment' => $subtotalTravelEquipment,
            'margin_pct' => $marginPct,
            'margin_amount' => $marginAmount,
            'labor_taxable_base' => $laborWithMargin,
            'material_taxable_base' => $materialWithMargin,
            'vat_rules' => ['labor' => $laborVatPct, 'material' => $materialVatPct],
            'total_excl_vat' => $totalExclVat,
            'vat_9_amount' => round($vat9Amount, 2),
            'vat_21_amount' => round($vat21Amount, 2),
            'total_incl_vat' => $totalInclVat,
            'elements' => $elementSummaries,
        ];
    }

    /**
     * Maak een onveranderlijke offerteversie (snapshot) zodat toekomstige prijswijzigingen deze offerte nooit wijzigen.
     */
    public function createVersionSnapshot(Project $project, string $label, ?int $userId = null, bool $approve = false): CalculationVersion
    {
        $totals = $this->recalculateProject($project, true);
        $nextVersion = ((int) $project->versions()->max('version_number')) + 1;

        if ($approve) {
            $project->versions()->update(['is_approved' => false]);
        }

        $version = CalculationVersion::create([
            'project_id' => $project->id,
            'version_number' => $nextVersion,
            'price_list_id' => $project->price_list_id,
            'price_list_code' => $project->priceList->code,
            'label' => $label,
            'is_approved' => $approve,
            'approved_at' => $approve ? now() : null,
            'snapshot_json' => [
                'project' => [
                    'calculation_number' => $project->calculation_number,
                    'title' => $project->title,
                    'object_type' => $project->object_type,
                    'wind_zone' => $project->wind_zone,
                    'building_height_m' => $project->building_height_m,
                    'distance_km' => $project->distance_km,
                    'margin_pct' => $project->margin_pct,
                ],
                'price_list' => [
                    'code' => $project->priceList->code,
                    'name' => $project->priceList->name,
                    'effective_from' => $project->priceList->effective_from->format('Y-m-d'),
                    'labor_hourly_rate' => $project->priceList->labor_hourly_rate,
                    'min_billing_area_m2' => $project->priceList->min_billing_area_m2,
                ],
                'totals' => $totals,
            ],
            'total_actual_m2' => $totals['total_actual_m2'],
            'total_billing_m2' => $totals['total_billing_m2'],
            'total_hours' => $totals['total_hours'],
            'subtotal_material' => $totals['subtotal_material'],
            'subtotal_labor' => $totals['subtotal_labor'],
            'subtotal_travel_equipment' => $totals['subtotal_travel_equipment'],
            'margin_amount' => $totals['margin_amount'],
            'total_excl_vat' => $totals['total_excl_vat'],
            'vat_9_amount' => $totals['vat_9_amount'],
            'vat_21_amount' => $totals['vat_21_amount'],
            'total_incl_vat' => $totals['total_incl_vat'],
            'created_by' => $userId,
        ]);

        $project->update(['active_version_number' => $nextVersion]);

        return $version;
    }

    /**
     * Bereken gevolgen van wijzigingen na opdracht (Sectie 4: kosten, bestelling en planning).
     */
    public function postOrderImpact(Project $project): ?array
    {
        if (! $project->isPostOrder()) {
            return null;
        }

        $approvedVersion = $project->versions()->where('is_approved', true)->first()
            ?? $project->versions()->first();

        if (! $approvedVersion) {
            return null;
        }

        $current = $this->recalculateProject($project, false);
        $costDelta = round($current['total_excl_vat'] - (float) $approvedVersion->total_excl_vat, 2);
        $hoursDelta = round($current['total_hours'] - (float) $approvedVersion->total_hours, 2);
        $m2Delta = round($current['total_billing_m2'] - (float) $approvedVersion->total_billing_m2, 3);

        $hasChanges = abs($costDelta) >= 0.01 || abs($hoursDelta) >= 0.05 || abs($m2Delta) >= 0.005;

        $activeOrders = $project->supplierOrders()
            ->whereIn('status', ['vrijgegeven', 'bevestigd', 'gedeeltelijk_geleverd', 'compleet', 'gereed_voor_uitvoering'])
            ->count();

        $activeSchedules = $project->schedules()
            ->whereIn('status', ['definitief', 'in_uitvoering'])
            ->count();

        return [
            'has_changes' => $hasChanges,
            'approved_version_number' => $approvedVersion->version_number,
            'approved_total_excl_vat' => (float) $approvedVersion->total_excl_vat,
            'current_total_excl_vat' => $current['total_excl_vat'],
            'cost_delta' => $costDelta,
            'hours_delta' => $hoursDelta,
            'm2_delta' => $m2Delta,
            'order_impact' => $hasChanges && $activeOrders > 0
                ? "Let op: er zijn al {$activeOrders} vrijgegeven leveranciersbestelling(en). Controleer of een wijzigings- of nabestelling nodig is!"
                : ($hasChanges ? 'Bestelvoorstel wordt automatisch bijgewerkt op basis van de nieuwe maten/samenstelling.' : 'Geen impact op bestellingen.'),
            'planning_impact' => $hasChanges && abs($hoursDelta) >= 0.5 && $activeSchedules > 0
                ? "Let op: de geraamde werkduur wijzigt met ".($hoursDelta > 0 ? '+' : '')."{$hoursDelta} uur terwijl er al {$activeSchedules} definitieve planning(en) staan."
                : ($hasChanges ? 'Geraamde uren voor planning zijn bijgewerkt.' : 'Geen impact op planning.'),
        ];
    }

    /**
     * Exporteer keuzematrix en catalogi naar JSON voor live client-side UI validatie (Alpine.js).
     */
    public function clientRulesPayload(): array
    {
        $matrix = [];
        foreach (array_keys(self::ELEMENT_TYPES) as $el) {
            foreach (array_keys(self::REMOVAL_ACTIONS) as $rem) {
                $matrix[$el][$rem] = $this->allowedSolutions($el, $rem);
            }
        }

        return [
            'element_types' => self::ELEMENT_TYPES,
            'existing_situations' => self::EXISTING_SITUATIONS,
            'removal_actions' => self::REMOVAL_ACTIONS,
            'new_solutions' => self::NEW_SOLUTIONS,
            'glass_types' => self::GLASS_TYPES,
            'glazing_beads' => self::GLAZING_BEADS,
            'bottom_beads' => self::BOTTOM_BEADS,
            'cover_strips' => self::COVER_STRIPS,
            'ventilation_grilles' => self::VENTILATION_GRILLES,
            'allowed_matrix' => $matrix,
        ];
    }
}
