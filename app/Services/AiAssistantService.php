<?php

namespace App\Services;

use App\Models\AiExtraction;
use App\Models\SupplierOrder;
use Carbon\Carbon;

class AiAssistantService
{
    /**
     * Toepassing 1 (Sectie 6): Aanvraag / e-mail / tekening uitlezen,
     * voorstellen genereren met bronverwijzing en ontbrekende informatie signaleren.
     */
    public function parseInquiry(string $rawText, string $sourceLabel = 'E-mail aanvraag'): AiExtraction
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($rawText));
        $lower = mb_strtolower($rawText);

        // Klant & contact extractie
        $customerName = null;
        $customerSource = null;
        if (preg_match('/(?:naam|klant|afzender|van|vve|bedrijf)\s*[:\-]\s*(.+)/i', $rawText, $m)) {
            $customerName = trim($m[1]);
            $customerSource = trim($m[0]);
        } elseif (preg_match('/(?:groet|groeten|vr\.?\s*gr\.?)[,\s]*\n+([A-Z][a-zA-Z\.\s\-]{2,45})/i', $rawText, $m)) {
            $customerName = trim($m[1]);
            $customerSource = 'Ondertekening: "'.trim($m[1]).'"';
        }

        // Adres & postcode
        $address = null;
        $addressSource = null;
        $postalCode = null;
        $city = null;
        if (preg_match('/([A-Z][a-z]+(?:straat|weg|laan|plein|singel|gracht|kade|dijk|hof|veld|brink|es)\s+\d+[a-zA-Z]?)/u', $rawText, $m)) {
            $address = trim($m[1]);
            $addressSource = 'Regel: "'.trim($m[0]).'"';
        }
        if (preg_match('/(\d{4}\s?[A-Z]{2})\s+([A-Z][a-zA-Z\-\s]{2,28})/u', $rawText, $m)) {
            $postalCode = strtoupper(str_replace(' ', '', $m[1]));
            $postalCode = substr($postalCode, 0, 4).' '.substr($postalCode, 4);
            $city = trim(preg_replace('/[.,;].*$/', '', $m[2]));
        } elseif (preg_match('/\b(Groningen|Norg|Assen|Haren|Hoogezand|Roden|Zuidhorn|Eelde|Paterswolde|Veendam|Winschoten)\b/i', $rawText, $m)) {
            $city = ucfirst(strtolower($m[1]));
        }

        // Objecttype detectie
        $objectType = 'woning_oud';
        $objectSource = 'Standaard aanname (niet expliciet vermeld)';
        if (str_contains($lower, 'monument') || str_contains($lower, 'beschermd stadsgezicht')) {
            $objectType = 'monument';
            $objectSource = 'Trefwoord "monument" aangetroffen in aanvraag';
        } elseif (str_contains($lower, 'kantoor') || str_contains($lower, 'bedrijfspand') || str_contains($lower, 'winkel') || str_contains($lower, 'utiliteit')) {
            $objectType = 'utiliteit';
            $objectSource = 'Trefwoord kantoor/bedrijfspand/utiliteit aangetroffen';
        } elseif (str_contains($lower, 'nieuwbouw')) {
            $objectType = 'woning_nieuw';
            $objectSource = 'Trefwoord "nieuwbouw" aangetroffen';
        } elseif (preg_match('/(?:19\d{2}|jaren\s?[3-9]0|ouder dan 2 jaar|bestaande woning|woning uit)/i', $rawText, $m)) {
            $objectType = 'woning_oud';
            $objectSource = 'Citaat: "'.trim($m[0]).'"';
        }

        // Gebouwhoogte
        $buildingHeight = null;
        $heightSource = null;
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(?:m|meter)\s*(?:hoog|hoogte)/i', $rawText, $m)) {
            $buildingHeight = (float) str_replace(',', '.', $m[1]);
            $heightSource = 'Citaat: "'.trim($m[0]).'"';
        }

        // Ruiten / elementen parsen (bijv. "3x 1200 x 1450 mm" of "2 stuks voorgevel 90x120 cm")
        $elements = [];
        $idx = 1;
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            // Match maten in mm of cm of m
            if (preg_match('/(\d+(?:[.,]\d+)?)\s*[x×\*]\s*(\d+(?:[.,]\d+)?)\s*(mm|cm|m)?/i', $trimmed, $m)) {
                $w = (float) str_replace(',', '.', $m[1]);
                $h = (float) str_replace(',', '.', $m[2]);
                $unit = strtolower($m[3] ?? '');

                if ($unit === 'm' || ($unit === '' && $w < 10 && $h < 10)) {
                    $wMm = (int) round($w * 1000);
                    $hMm = (int) round($h * 1000);
                } elseif ($unit === 'cm' || ($unit === '' && $w >= 20 && $w < 350 && $h >= 20 && $h < 350)) {
                    $wMm = (int) round($w * 10);
                    $hMm = (int) round($h * 10);
                } else {
                    $wMm = (int) round($w);
                    $hMm = (int) round($h);
                }

                $qty = 1;
                if (preg_match('/(\d+)\s*(?:x|stuks|st\.|ruiten|ramen|deuren)/i', $trimmed, $qm)) {
                    $qty = max(1, min(50, (int) $qm[1]));
                }

                $lineLower = mb_strtolower($trimmed);
                $elType = 'raam';
                if (str_contains($lineLower, 'kozijn') || str_contains($lineLower, 'vast')) {
                    $elType = 'kozijn';
                } elseif (str_contains($lineLower, 'schuifpui')) {
                    $elType = 'schuifpui';
                } elseif (str_contains($lineLower, 'deur') || str_contains($lineLower, 'balkon')) {
                    $elType = 'deur';
                }

                $removal = 'enkel_verwijderen';
                $solution = 'glas_vervangen';
                if (str_contains($lineLower, 'voorzet') || str_contains($lineLower, 'niet verwijderen') || str_contains($lineLower, 'laten zitten')) {
                    $removal = 'geen';
                    $solution = 'voorzetraam';
                } elseif (str_contains($lineLower, 'uitzetraam')) {
                    $removal = 'geen';
                    $solution = 'nieuw_uitzetraam';
                } elseif (str_contains($lineLower, 'dubbel') || str_contains($lineLower, 'lek') || str_contains($lineLower, 'condens')) {
                    $removal = 'isolatie_verwijderen';
                } elseif (str_contains($lineLower, 'stopverf')) {
                    $removal = 'stopverf_uitkappen';
                }

                $glassType = 'hrpp_std';
                if ($solution === 'voorzetraam') {
                    $glassType = 'voorzet_enkel_4';
                } elseif (str_contains($lineLower, 'triple') || str_contains($lineLower, 'hr+++')) {
                    $glassType = 'hrppp_triple';
                } elseif (str_contains($lineLower, 'monument') || str_contains($lineLower, 'fineo')) {
                    $glassType = 'monument_vacuum';
                } elseif (str_contains($lineLower, 'zonwerend')) {
                    $glassType = 'hrpp_zonwerend';
                } elseif ($elType === 'deur' || $elType === 'schuifpui' || str_contains($lineLower, 'veiligheid') || str_contains($lineLower, 'gelaagd')) {
                    $glassType = 'hrpp_331_331';
                }

                $facade = 'Voorgevel';
                if (str_contains($lineLower, 'achtergevel') || str_contains($lineLower, 'achter')) {
                    $facade = 'Achtergevel';
                } elseif (str_contains($lineLower, 'zijgevel') || str_contains($lineLower, 'zijkant')) {
                    $facade = 'Zijgevel links';
                }

                $floor = 'Begane grond';
                if (str_contains($lineLower, '1e') || str_contains($lineLower, 'eerste') || str_contains($lineLower, 'boven')) {
                    $floor = '1e verdieping';
                } elseif (str_contains($lineLower, '2e') || str_contains($lineLower, 'tweede') || str_contains($lineLower, 'zolder')) {
                    $floor = '2e verdieping';
                }

                $vent = str_contains($lineLower, 'rooster') || str_contains($lineLower, 'ventilatie') ? 'ducotop_60' : 'geen';

                $elements[] = [
                    'element_code' => sprintf('E-%02d', $idx++),
                    'facade_location' => $facade,
                    'floor_level' => $floor,
                    'element_type' => $elType,
                    'removal_action' => $removal,
                    'new_solution' => $solution,
                    'glass_type' => $glassType,
                    'ventilation_grille' => $vent,
                    'quantity' => $qty,
                    'width_mm' => $wMm,
                    'height_mm' => $hMm,
                    'confidence' => $unit !== '' ? 91 : 78,
                    'source_excerpt' => $trimmed,
                ];
            }
        }

        // Signaleer ontbrekende informatie (Sectie 6)
        $missing = [];
        if (! $customerName) {
            $missing[] = ['field' => 'Klantnaam', 'severity' => 'hoog', 'message' => 'Geen duidelijke klant- of contactnaam herkend in de tekst.'];
        }
        if (! $address) {
            $missing[] = ['field' => 'Projectadres', 'severity' => 'hoog', 'message' => 'Straatnaam en huisnummer ontbreken voor afstandsberekening en leveradres.'];
        }
        if (! $buildingHeight) {
            $missing[] = ['field' => 'Gebouwhoogte', 'severity' => 'middel', 'message' => 'Gebouwhoogte niet vermeld — vereist voor windlast- en veiligheidsbeglazingstabel (standaard 6,5 m voorgesteld).'];
        }
        if (! str_contains($lower, 'steiger') && ! str_contains($lower, 'hoogwerker') && ! str_contains($lower, 'bereikbaar')) {
            $missing[] = ['field' => 'Bereikbaarheid & materieel', 'severity' => 'middel', 'message' => 'Geen informatie over bereikbaarheid (rolsteiger/hoogwerker) voor werkzaamheden op hoogte.'];
        }
        if (empty($elements)) {
            $missing[] = ['field' => 'Ruitmaten', 'severity' => 'hoog', 'message' => 'Geen exacte afmetingen (BxH) aangetroffen in aanvraag — fysieke opname op locatie noodzakelijk.'];
        }

        $extracted = [
            'customer_name' => ['value' => $customerName ?? 'Onbekende aanvrager', 'source' => $customerSource ?? 'Niet aangetroffen', 'confidence' => $customerName ? 88 : 30],
            'site_address' => ['value' => $address ?? '', 'source' => $addressSource ?? 'Ontbreekt in bron', 'confidence' => $address ? 92 : 0],
            'site_postal_code' => ['value' => $postalCode ?? '9711 AB', 'source' => $postalCode ? 'Postcode herkend' : 'Standaard (aanvullen)', 'confidence' => $postalCode ? 95 : 25],
            'site_city' => ['value' => $city ?? 'Groningen', 'source' => $city ? 'Plaatsnaam herkend' : 'Standaard regio Groningen', 'confidence' => $city ? 93 : 40],
            'object_type' => ['value' => $objectType, 'source' => $objectSource, 'confidence' => 84],
            'building_height_m' => ['value' => $buildingHeight ?? 6.5, 'source' => $heightSource ?? 'Standaard woonhuis (te bevestigen)', 'confidence' => $buildingHeight ? 90 : 45],
            'wind_zone' => ['value' => 'II', 'source' => 'Afgeleid uit regio Groningen/Drenthe (Gebied II)', 'confidence' => 86],
            'elements' => $elements,
        ];

        return AiExtraction::create([
            'type' => 'aanvraag_uitlezen',
            'source_label' => $sourceLabel,
            'raw_input' => $rawText,
            'extracted_json' => $extracted,
            'missing_fields_json' => $missing,
            'status' => 'te_beoordelen',
        ]);
    }

    /**
     * Toepassing 2 (Sectie 6): Bestelbevestiging leverancier vergelijken met vrijgegeven bestelling.
     */
    public function compareOrderConfirmation(SupplierOrder $order, string $rawConfirmation, string $sourceLabel = 'Leveranciersbevestiging PDF/E-mail'): AiExtraction
    {
        $discrepancies = [];
        $parsedLines = [];

        // Check leverdatum in bevestiging
        $confirmedDate = null;
        if (preg_match('/(\d{4}-\d{2}-\d{2})/', $rawConfirmation, $dm)) {
            $confirmedDate = $dm[1];
        } elseif (preg_match('/(\d{2})-(\d{2})-(\d{4})/', $rawConfirmation, $dm)) {
            $confirmedDate = "{$dm[3]}-{$dm[2]}-{$dm[1]}";
        }

        $requestedStr = $order->requested_delivery_date->format('Y-m-d');
        if ($confirmedDate && $confirmedDate !== $requestedStr) {
            $diffDays = $order->requested_delivery_date->diffInDays(Carbon::parse($confirmedDate), false);
            $discrepancies[] = [
                'scope' => 'Leverdatum',
                'severity' => $diffDays > 0 ? 'kritiek' : 'waarschuwing',
                'ordered' => $requestedStr,
                'confirmed' => $confirmedDate,
                'message' => $diffDays > 0
                    ? "Leverdatum is {$diffDays} dagen LATER bevestigd ({$confirmedDate} i.p.v. {$requestedStr}) — controleer impact op personeelsplanning!"
                    : "Leverdatum is aangepast naar {$confirmedDate} (gevraagd: {$requestedStr}).",
            ];
        }

        // Vergelijk elk element uit de bestelling met regels in de bevestiging
        foreach ($order->items_json as $item) {
            $code = $item['element_code'];
            $pattern = '/'.preg_quote($code, '/').'[^\n]*/i';

            if (! preg_match($pattern, $rawConfirmation, $lineMatch)) {
                $discrepancies[] = [
                    'scope' => "Element {$code}",
                    'severity' => 'kritiek',
                    'ordered' => "{$item['quantity']}x {$item['order_width_mm']}×{$item['order_height_mm']} mm ({$item['glass_label']})",
                    'confirmed' => 'Niet aangetroffen op bevestiging',
                    'message' => "Element {$code} ontbreekt in de leveranciersbevestiging!",
                ];

                continue;
            }

            $line = $lineMatch[0];
            $parsedLines[$code] = $line;

            // Controleer afmetingen
            if (preg_match('/(\d{3,4})\s*[x×]\s*(\d{3,4})\s*mm/i', $line, $mm)) {
                $confW = (int) $mm[1];
                $confH = (int) $mm[2];
                if ($confW !== (int) $item['order_width_mm'] || $confH !== (int) $item['order_height_mm']) {
                    $discrepancies[] = [
                        'scope' => "Maatvoering {$code}",
                        'severity' => 'kritiek',
                        'ordered' => "{$item['order_width_mm']} × {$item['order_height_mm']} mm",
                        'confirmed' => "{$confW} × {$confH} mm",
                        'message' => "MAATAFWIJKING bij {$code}: leverancier bevestigt {$confW}×{$confH} mm i.p.v. bestelde {$item['order_width_mm']}×{$item['order_height_mm']} mm! Direct blokkeren en reclameren.",
                    ];
                }
            }

            // Controleer aantallen
            if (preg_match('/(\d+)\s*(?:st|stuks|x)\b/i', $line, $qm)) {
                $confQty = (int) $qm[1];
                if ($confQty !== (int) $item['quantity']) {
                    $discrepancies[] = [
                        'scope' => "Aantal {$code}",
                        'severity' => 'kritiek',
                        'ordered' => "{$item['quantity']} stuks",
                        'confirmed' => "{$confQty} stuks",
                        'message' => "AANTALAFWIJKING bij {$code}: bevestigd {$confQty} st. i.p.v. besteld {$item['quantity']} st.",
                    ];
                }
            }

            // Controleer veiligheidsglas (33.1 / 44.2) als dat besteld was
            if (str_contains($item['glass_label'], '33.1') && ! str_contains($line, '33.1')) {
                $discrepancies[] = [
                    'scope' => "Glassamenstelling {$code}",
                    'severity' => 'kritiek',
                    'ordered' => $item['glass_label'],
                    'confirmed' => $line,
                    'message' => "VEILIGHEIDSGLAS AFWIJKING bij {$code}: besteld 33.1 gelaagd glas niet teruggevonden in bevestigingsregel!",
                ];
            }
        }

        return AiExtraction::create([
            'project_id' => $order->project_id,
            'supplier_order_id' => $order->id,
            'type' => 'bevestiging_vergelijken',
            'source_label' => $sourceLabel,
            'raw_input' => $rawConfirmation,
            'extracted_json' => [
                'order_number' => $order->order_number,
                'supplier_name' => $order->supplier_name,
                'confirmed_delivery_date' => $confirmedDate,
                'matched_lines' => $parsedLines,
                'total_items_checked' => count($order->items_json),
                'all_match' => empty($discrepancies),
            ],
            'discrepancies_json' => $discrepancies,
            'status' => 'te_beoordelen',
        ]);
    }

    /**
     * Toepassing 3 (Sectie 6): Indicatieve fotomaat schatten op basis van betrouwbaar referentieobject.
     * HARDE REGEL: Indicatieve fotomaten worden NOOIT automatisch definitieve bestelmaten.
     */
    public function estimatePhotoMeasurement(
        string $referenceObject,
        int $referenceRealMm,
        float $referencePixels,
        float $paneWidthPixels,
        float $paneHeightPixels,
        ?int $projectId = null
    ): AiExtraction {
        $mmPerPixel = $referenceRealMm / max(1.0, $referencePixels);
        $estimatedWidthMm = (int) round(($paneWidthPixels * $mmPerPixel) / 5) * 5;
        $estimatedHeightMm = (int) round(($paneHeightPixels * $mmPerPixel) / 5) * 5;

        // Realistische onzekerheidsmarge op basis van perspectief/foto
        $uncertaintyMm = $referenceRealMm >= 500 ? 15 : 25;
        $confidence = $referenceRealMm >= 500 ? 84 : 71;

        return AiExtraction::create([
            'project_id' => $projectId,
            'type' => 'fotomaat_schatting',
            'source_label' => "Foto-referentie: {$referenceObject} ({$referenceRealMm} mm)",
            'raw_input' => json_encode([
                'reference_object' => $referenceObject,
                'reference_real_mm' => $referenceRealMm,
                'reference_pixels' => $referencePixels,
                'pane_width_pixels' => $paneWidthPixels,
                'pane_height_pixels' => $paneHeightPixels,
            ]),
            'extracted_json' => [
                'estimated_width_mm' => $estimatedWidthMm,
                'estimated_height_mm' => $estimatedHeightMm,
                'uncertainty_mm' => $uncertaintyMm,
                'confidence' => $confidence,
                'measurement_status' => 'indicatief_foto',
                'order_blocked' => true,
                'rule_notice' => 'Indicatieve fotomaat uitsluitend bruikbaar voor eerste calculatie. Kan NOOIT automatisch worden vrijgegeven als definitieve bestelmaat.',
            ],
            'missing_fields_json' => [
                [
                    'field' => 'Definitieve inmeting op locatie',
                    'severity' => 'hoog',
                    'message' => "Schatting heeft ±{$uncertaintyMm} mm marge. Fysieke controle-inmeting vereist vóór bestelling.",
                ],
            ],
            'status' => 'te_beoordelen',
        ]);
    }
}
