<?php

namespace App\Services;

use App\Models\EmployeeLeave;
use App\Models\FleetResource;
use App\Models\Project;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;

class PlanningService
{
    /**
     * Analyseer conflicten voor een voorgestelde planning (Sectie 5):
     * - Materiaalstatus (voorwaarde voor definitief plannen)
     * - Dubbele inzet medewerkers
     * - Verlof / afwezigheid
     * - Ontbrekende vaardigheden (bijv. Hoogwerker, Glaslift, Monumentenglas)
     * - Dubbele inzet voertuigen / hulpmiddelen
     * + Genereert concrete alternatieven zodat de planner de controle houdt!
     */
    public function evaluateSchedule(
        Project $project,
        string $plannedDate,
        array $crewUserIds,
        array $resourceIds,
        string $requestedStatus = 'definitief',
        ?int $ignoreScheduleId = null
    ): array {
        $project->loadMissing(['supplierOrders', 'elements']);
        $date = Carbon::parse($plannedDate)->startOfDay();
        $conflicts = [];
        $warnings = [];

        // 1. Materiaalstatus check (harde voorwaarde voor definitief plannen)
        $material = $project->materialStatusSummary();
        if (! $material['ready']) {
            if ($requestedStatus === 'definitief') {
                $conflicts[] = [
                    'type' => 'materiaal',
                    'blocking' => true,
                    'message' => "Definitief inplannen geblokkeerd: materiaalstatus is \"{$material['label']}\". Alle bestellingen moeten eerst Compleet / Gereed voor uitvoering zijn (of kies status Voorlopig).",
                ];
            } else {
                $warnings[] = "Let op: materiaalstatus is \"{$material['label']}\". Definitief maken kan pas na complete levering.";
            }
        }

        // 2. Afgesproken uitvoeringsdatum check
        if ($project->agreed_execution_date && $date->gt($project->agreed_execution_date)) {
            $warnings[] = "Geplande datum ({$date->format('d-m-Y')}) valt na de afgesproken uitvoeringsdatum met klant ({$project->agreed_execution_date->format('d-m-Y')}).";
        }

        // Bestaande planningen op dezelfde dag
        $sameDaySchedules = Schedule::with('project')
            ->whereDate('planned_date', $date->toDateString())
            ->when($ignoreScheduleId, fn ($q) => $q->where('id', '!=', $ignoreScheduleId))
            ->get();

        // 3. Medewerker dubbeling & verlof
        $selectedUsers = User::whereIn('id', $crewUserIds)->get();
        foreach ($selectedUsers as $member) {
            // Verlof check
            $leave = EmployeeLeave::where('user_id', $member->id)
                ->whereDate('start_date', '<=', $date->toDateString())
                ->whereDate('end_date', '>=', $date->toDateString())
                ->first();

            if ($leave) {
                $conflicts[] = [
                    'type' => 'verlof',
                    'blocking' => true,
                    'message' => "{$member->name} is afwezig op {$date->format('d-m-Y')} ({$leave->reason}).",
                ];
            }

            // Dubbele inzet check
            foreach ($sameDaySchedules as $other) {
                if (in_array($member->id, $other->crew_user_ids ?? [], false)) {
                    $conflicts[] = [
                        'type' => 'dubbele_inzet_personeel',
                        'blocking' => true,
                        'message' => "Dubbele inzet: {$member->name} staat op {$date->format('d-m-Y')} al ingepland op project {$other->project->calculation_number} ({$other->project->title}).",
                    ];
                }
            }
        }

        // 4. Vaardigheden check op basis van projecteisen
        $requiredSkills = $this->requiredSkillsForProject($project);
        $crewSkills = $selectedUsers->flatMap(fn ($u) => $u->skills ?? [])->unique()->values()->all();
        foreach ($requiredSkills as $reqSkill) {
            if (! in_array($reqSkill, $crewSkills, true)) {
                $warnings[] = "Vaardigheid ontbreekt in gekozen ploeg: \"{$reqSkill}\" is vereist voor dit project.";
            }
        }

        // 5. Voertuigen & hulpmiddelen dubbeling
        $selectedResources = FleetResource::whereIn('id', $resourceIds)->get();
        foreach ($selectedResources as $res) {
            foreach ($sameDaySchedules as $other) {
                if (in_array($res->id, $other->resource_ids ?? [], false)) {
                    $conflicts[] = [
                        'type' => 'dubbele_inzet_materieel',
                        'blocking' => true,
                        'message' => "Dubbele inzet materieel/voertuig: {$res->name} is op {$date->format('d-m-Y')} al bezet door {$other->project->calculation_number}.",
                    ];
                }
            }
        }

        // 6. Alternatieven voorstellen bij conflicten
        $alternatives = [];
        if (! empty($conflicts)) {
            $alternatives = $this->suggestAlternatives($project, $date, count($crewUserIds) ?: 2, $requiredSkills, $ignoreScheduleId);
        }

        return [
            'can_save_definitive' => empty($conflicts),
            'material_ready' => $material['ready'],
            'conflicts' => $conflicts,
            'warnings' => $warnings,
            'required_skills' => $requiredSkills,
            'alternatives' => $alternatives,
        ];
    }

    public function requiredSkillsForProject(Project $project): array
    {
        $skills = ['HR++ Beglazing'];
        $equipment = $project->required_equipment ?? [];

        if (in_array('hoogwerker', $equipment, true)) {
            $skills[] = 'Hoogwerker';
        }
        if (in_array('glaslift', $equipment, true)) {
            $skills[] = 'Glaslift';
        }
        if ($project->object_type === 'monument') {
            $skills[] = 'Monumentenglas';
        }
        if ((float) $project->building_height_m >= 9.0) {
            $skills[] = 'VCA-VOL';
        }

        return array_values(array_unique($skills));
    }

    private function suggestAlternatives(Project $project, Carbon $fromDate, int $crewSize, array $requiredSkills, ?int $ignoreScheduleId): array
    {
        $suggestions = [];
        $allMonteurs = User::where('role', 'monteur')->get();
        $allVehicles = FleetResource::where('type', 'voertuig')->where('is_active', true)->get();

        // Zoek binnen de komende 7 werkdagen naar vrije ploegen + voertuig
        for ($offset = 0; $offset <= 7; $offset++) {
            $candidateDate = $fromDate->copy()->addDays($offset);
            if ($candidateDate->isWeekend()) {
                continue;
            }

            $daySchedules = Schedule::whereDate('planned_date', $candidateDate->toDateString())
                ->when($ignoreScheduleId, fn ($q) => $q->where('id', '!=', $ignoreScheduleId))
                ->get();

            $busyUserIds = $daySchedules->flatMap(fn ($s) => $s->crew_user_ids ?? [])->unique()->all();
            $leaveUserIds = EmployeeLeave::whereDate('start_date', '<=', $candidateDate->toDateString())
                ->whereDate('end_date', '>=', $candidateDate->toDateString())
                ->pluck('user_id')
                ->all();

            $freeCrew = $allMonteurs->reject(fn ($u) => in_array($u->id, $busyUserIds, false) || in_array($u->id, $leaveUserIds, false));

            $busyResourceIds = $daySchedules->flatMap(fn ($s) => $s->resource_ids ?? [])->unique()->all();
            $freeVehicle = $allVehicles->reject(fn ($r) => in_array($r->id, $busyResourceIds, false))->first();

            if ($freeCrew->count() >= min($crewSize, 1) && $freeVehicle) {
                $picked = $freeCrew->take($crewSize);
                $pickedSkills = $picked->flatMap(fn ($u) => $u->skills ?? [])->unique()->all();
                $missingSkills = array_diff($requiredSkills, $pickedSkills);

                $suggestions[] = [
                    'date' => $candidateDate->toDateString(),
                    'date_label' => $candidateDate->translatedFormat('D d-m-Y'),
                    'crew_ids' => $picked->pluck('id')->values()->all(),
                    'crew_names' => $picked->pluck('name')->values()->all(),
                    'vehicle_id' => $freeVehicle->id,
                    'vehicle_name' => $freeVehicle->name,
                    'skills_match' => empty($missingSkills),
                    'note' => empty($missingSkills)
                        ? 'Alle vereiste vaardigheden aanwezig + vrije bus beschikbaar'
                        : 'Beschikbaar (let op ontbrekende skill: '.implode(', ', $missingSkills).')',
                ];

                if (count($suggestions) >= 3) {
                    break;
                }
            }
        }

        return $suggestions;
    }
}
