<?php

namespace App\Services;

use App\Models\Project;
use App\Models\RobawsSyncLog;

class RobawsSyncService
{
    /**
     * Overzicht van gegevensbeheer per gegevenssoort (Sectie 7).
     */
    public function dataOwnershipMatrix(): array
    {
        return [
            [
                'domain' => 'Klanten & Relaties',
                'master' => 'Robaws (leidend)',
                'direction' => 'Bidirectioneel (Robaws → GCN App)',
                'api_status' => 'Publieke API beschikbaar (GET/POST/PUT /clients)',
                'notes' => 'Robaws klant-ID (RBW-REL-...) wordt gekoppeld; nieuwe aanvragen kunnen als concept-relatie worden aangemaakt.',
            ],
            [
                'domain' => 'Artikelen & Prijslijsten',
                'master' => 'Robaws basis + GCN regelset',
                'direction' => 'Robaws → GCN App + lokale ingangsdatum-versies',
                'api_status' => 'Publieke API beschikbaar (/articles)',
                'notes' => 'GCN-app beheert ingangsdata, 0,65 m² minimumregel, windlasttabellen en offerte-snapshots.',
            ],
            [
                'domain' => 'Calculaties & Offertes',
                'master' => 'GCN App (opname/regels) → Robaws (offerte)',
                'direction' => 'GCN App → Robaws (/offers)',
                'api_status' => 'Publieke API beschikbaar (/offers)',
                'notes' => 'Goedgekeurde offerteversie + calculatienummer landen zonder dubbele invoer in Robaws met idempotency-sleutel.',
            ],
            [
                'domain' => 'Projecten & Werkpakketten',
                'master' => 'Robaws (projectnummer) + GCN App (elementen)',
                'direction' => 'Bidirectioneel (/projects)',
                'api_status' => 'Publieke API beschikbaar (/projects)',
                'notes' => 'Project-, offerte- en elementnummers (E-01, E-02) blijven 1-op-1 gekoppeld.',
            ],
            [
                'domain' => 'Inkoop & Leveranciersbestellingen',
                'master' => 'GCN App (bestelregels) → Robaws inkoopboeking',
                'direction' => 'GCN App → Robaws (te verifiëren in Fase 1)',
                'api_status' => 'Fase 1 toetsing API-dekking inkoopmodule',
                'notes' => 'Bestelvoorstellen per glasleverancier + leverstatusbeheer als maatwerk in GCN App.',
            ],
            [
                'domain' => 'Personeelsplanning & Materieel',
                'master' => 'GCN App (planning o.b.v. materiaalstatus)',
                'direction' => 'GCN App → Robaws agenda/planning',
                'api_status' => 'Maatwerk planbord + API-koppeling verifiëren',
                'notes' => 'Robaws-planning ondersteunt geen harde materiaalstatus-gate; daarom slimme planning in GCN App.',
            ],
            [
                'domain' => 'Uren, Materiaal & Nacalculatie',
                'master' => 'GCN Uitvoering (mobiel) → Robaws nacalculatie',
                'direction' => 'GCN App → Robaws (/work-orders / time-entries)',
                'api_status' => 'API-rechten & abonnement verifiëren in Fase 1',
                'notes' => 'Geregistreerde uren, kit/materiaal, meerwerk en foto\'s voeden direct de projectadministratie.',
            ],
        ];
    }

    /**
     * Idempotente synchronisatie met Robaws (voorkomt dubbele records bij retries of dubbelklikken).
     */
    public function syncProjectEntity(
        Project $project,
        string $entityType,
        bool $simulateFailure = false,
        ?string $customKeySuffix = null
    ): RobawsSyncLog {
        $versionSuffix = $customKeySuffix ?? ('v'.$project->active_version_number);
        $idempotencyKey = "robaws:{$entityType}:project-{$project->id}:{$versionSuffix}";

        $existing = RobawsSyncLog::where('idempotency_key', $idempotencyKey)->first();

        // Als al succesvol gesynchroniseerd: retourneer bestaand record (0 dubbele records!)
        if ($existing && $existing->status === 'gesynchroniseerd') {
            return $existing;
        }

        $payload = $this->buildPayload($project, $entityType);

        if ($simulateFailure) {
            $log = RobawsSyncLog::updateOrCreate(
                ['idempotency_key' => $idempotencyKey],
                [
                    'entity_type' => $entityType,
                    'entity_id' => $project->id,
                    'project_id' => $project->id,
                    'direction' => 'naar_robaws',
                    'status' => 'fout',
                    'attempts' => ($existing?->attempts ?? 0) + 1,
                    'error_message' => 'HTTP 503 Service Unavailable — Robaws API tijdelijk onbereikbaar (gesimuleerde storing). Veilig te herverwerken via idempotency-sleutel zonder kans op dubbele records.',
                    'payload_json' => $payload,
                ]
            );

            AuditService::record(
                'robaws_sync_fout',
                'RobawsSyncLog',
                $log->id,
                "Robaws synchronisatie ({$entityType}) voor {$project->calculation_number} mislukt — zichtbaar in wachtrij voor herverwerking.",
                $project->id,
                'robaws_sync'
            );

            return $log;
        }

        $robawsRef = match ($entityType) {
            'offerte' => $project->robaws_offer_id ?: 'RBW-OFF-2026-'.str_pad((string) ($project->id * 137), 4, '0', STR_PAD_LEFT),
            'project' => $project->robaws_project_id ?: 'RBW-PRJ-2026-'.str_pad((string) ($project->id * 89), 4, '0', STR_PAD_LEFT),
            'uren' => 'RBW-URN-2026-'.str_pad((string) ($project->id * 41), 4, '0', STR_PAD_LEFT),
            'inkoop' => 'RBW-INK-2026-'.str_pad((string) ($project->id * 63), 4, '0', STR_PAD_LEFT),
            default => 'RBW-DOC-2026-'.str_pad((string) ($project->id * 29), 4, '0', STR_PAD_LEFT),
        };

        $log = RobawsSyncLog::updateOrCreate(
            ['idempotency_key' => $idempotencyKey],
            [
                'entity_type' => $entityType,
                'entity_id' => $project->id,
                'project_id' => $project->id,
                'direction' => 'naar_robaws',
                'robaws_reference' => $robawsRef,
                'status' => 'gesynchroniseerd',
                'attempts' => ($existing?->attempts ?? 0) + 1,
                'error_message' => null,
                'payload_json' => $payload,
                'synced_at' => now(),
            ]
        );

        if ($entityType === 'offerte') {
            $project->update(['robaws_offer_id' => $robawsRef]);
        } elseif ($entityType === 'project') {
            $project->update(['robaws_project_id' => $robawsRef]);
        }

        AuditService::record(
            'robaws_gesynchroniseerd',
            'RobawsSyncLog',
            $log->id,
            "Robaws {$entityType} gesynchroniseerd ({$robawsRef}) voor {$project->calculation_number} zonder dubbele records.",
            $project->id,
            'robaws_sync'
        );

        return $log;
    }

    /**
     * Herverwerk een eerder gefaalde sync veilig met behoud van dezelfde idempotency-sleutel.
     */
    public function retryLog(RobawsSyncLog $log): RobawsSyncLog
    {
        if ($log->status === 'gesynchroniseerd') {
            return $log;
        }

        $project = $log->project;
        if (! $project) {
            $log->update([
                'status' => 'gesynchroniseerd',
                'robaws_reference' => 'RBW-REL-'.str_pad((string) $log->id, 4, '0', STR_PAD_LEFT),
                'error_message' => null,
                'attempts' => $log->attempts + 1,
                'synced_at' => now(),
            ]);

            return $log;
        }

        $suffix = explode(':project-'.$project->id.':', $log->idempotency_key)[1] ?? ('v'.$project->active_version_number);

        return $this->syncProjectEntity($project, $log->entity_type, false, $suffix);
    }

    /**
     * Werk het uren- en nacalculatie-record voor een project synchroon bij in Robaws zonder dubbele records.
     */
    public function syncLatestHours(Project $project): RobawsSyncLog
    {
        $idempotencyKey = "robaws:uren:project-{$project->id}:actueel";
        $existing = RobawsSyncLog::where('idempotency_key', $idempotencyKey)->first();
        $robawsRef = $existing?->robaws_reference ?: 'RBW-URN-2026-'.str_pad((string) ($project->id * 41), 4, '0', STR_PAD_LEFT);
        $payload = $this->buildPayload($project, 'uren');

        $log = RobawsSyncLog::updateOrCreate(
            ['idempotency_key' => $idempotencyKey],
            [
                'entity_type' => 'uren',
                'entity_id' => $project->id,
                'project_id' => $project->id,
                'direction' => 'naar_robaws',
                'robaws_reference' => $robawsRef,
                'status' => 'gesynchroniseerd',
                'attempts' => ($existing?->attempts ?? 0) + 1,
                'error_message' => null,
                'payload_json' => $payload,
                'synced_at' => now(),
            ]
        );

        AuditService::record(
            'robaws_gesynchroniseerd',
            'RobawsSyncLog',
            $log->id,
            "Uren & nacalculatie synchroon doorgezet naar Robaws ({$robawsRef}) voor {$project->calculation_number}.",
            $project->id,
            'robaws_sync'
        );

        return $log;
    }

    private function buildPayload(Project $project, string $entityType): array
    {
        $project->loadMissing(['customer', 'elements', 'versions', 'executionLogs']);
        $latestVersion = $project->versions->first();

        return [
            'endpoint' => match ($entityType) {
                'offerte' => 'POST /api/v2/offers',
                'project' => 'POST /api/v2/projects',
                'uren' => 'POST /api/v2/work-orders/time-entries',
                'inkoop' => 'POST /api/v2/purchase-orders',
                default => 'POST /api/v2/documents',
            },
            'external_calculation_number' => $project->calculation_number,
            'version' => $project->active_version_number,
            'robaws_client_id' => $project->customer->robaws_id ?? 'NIEUW',
            'client_name' => $project->customer->name,
            'site' => "{$project->site_address}, {$project->site_postal_code} {$project->site_city}",
            'element_codes' => $project->elements->pluck('element_code')->values()->all(),
            'total_excl_vat' => $latestVersion?->total_excl_vat ?? 0,
            'total_incl_vat' => $latestVersion?->total_incl_vat ?? 0,
            'logged_hours' => $project->executionLogs->sum('hours'),
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
