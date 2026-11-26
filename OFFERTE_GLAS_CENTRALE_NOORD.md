# Offerte & Projectvoorstel: Bedrijfsapp Calculatie, Werkvoorbereiding, Bestellingen & Personeelsplanning

| Gegevens | Specificatie |
| :--- | :--- |
| **Opdrachtgever** | **Glas Centrale Noord** (Groningen / Norg) |
| **Contactpersoon** | Dhr. Jan Peter Santing |
| **Referentie uitvraag** | Projectomschrijving *"Calculatie werkvoorbereiding bestellingen en personeelsplanning"* (d.d. 30 september 2026) |
| **Offertenummer** | `OFF-GCN-2026-1126` |
| **Datum** | 26 november 2026 |
| **Geldigheid voorstel** | 60 dagen na dagtekening |
| **Bijzonderheid** | Inclusief **werkend interactief prototype** (`glas-centrale-proto`) in de huisstijl van Glas Centrale Noord |

---

## Managementsamenvatting & Uw Voorsprong met het Prototype

Geachte heer Santing,

Glas Centrale Noord zoekt een pragmatische ontwikkelpartner die uw dagelijkse praktijk — van opname en glascalculatie tot werkvoorbereiding, glasbestellingen, personeelsplanning en mobiele uitvoering — vertaalt naar één overzichtelijke bedrijfsapplicatie met gecontroleerde AI-ondersteuning en een betrouwbare koppeling met **Robaws**.

Om aan te tonen dat wij uw proces, de glasbranche-regels én de technische eisen tot in de kern begrijpen, leveren wij bij deze offerte niet alleen een papieren plan. Wij hebben op basis van uw projectomschrijving al een **werkend interactief Laravel-prototype** gerealiseerd in de officiële huisstijl van Glas Centrale Noord (`#3ec916`, `#373a41`, `#94c2e3`).

> **Directe risicoverlaging en versnelling door het werkende prototype**
> Tijdens het kennismakingsgesprek en Fase 1 (Inventarisatie) starten we niet vanaf een leeg vel. We toetsen uw actuele Excel-calculaties en werkwijze direct aan een draaiend systeem waarin de kernonderdelen uit uw uitvraag al live beproefd kunnen worden:
> - **Deterministische keuzeregels (§3):** Bijv. `Kozijn` + `Geen glas verwijderen` biedt uitsluitend `Voorzetraam`; `Raam` + `Geen glas verwijderen` biedt uitsluitend `Voorzetraam` en `Nieuw uitzetraam`.
> - **Oppervlakte-, prijslijst- en BTW-logica (§3):** Scheiding tussen werkelijke m² en factuuroppervlakte (**min. 0,65 m² per ruit** voor isolatieglas), prijslijsten met ingangsdatum, onveranderlijke offerteversie-snapshots, NEN 3569 / NEN 2608 windlast- en veiligheidsglascontrole, en automatische BTW-splitsing (9% arbeid / 21% materiaal bij woningen > 2 jaar en monumenten).
> - **Werkvoorbereiding & Bestellingen (§4):** Strikte scheiding tussen `Indicatieve fotomaat`, `Calculatiemaat` en `Bestelmaat gecontroleerd`, impactanalyse bij wijzigingen na opdracht en bestelvoorstellen per glasleverancier met idempotency-bescherming tegen dubbele bestellingen.
> - **Personeelsplanning & Mobiele Monteur App (§5):** Planbord met harde materiaalstatus-voorwaarde voor definitief plannen, conflictdetectie (verlof, dubbele inzet, vaardigheden, glasbussen/materieel als rolsteiger, hoogwerker en Smartlift) én een mobiele monteursweergave voor uren, materiaal, foto's, meerwerk en gereedmelding.
> - **AI met menselijke controle (§6) & Robaws-synchronisatie (§7):** Uitlezen van aanvragen met broncitaat, vergelijken van orderbevestigingen met bestellingen, indicatieve fotomaat-schatting die nooit automatisch bestelmaat wordt, en een idempotente Robaws-wachtrij met foutsimulatie en veilig herverwerken.

Dit voorstel volgt exact de door u gevraagde opbouw uit **Hoofdstuk 11** van de projectomschrijving, zodat u ons aanbod transparant kunt beoordelen en vergelijken.

---

## 1. Aanpak, Referenties, Architectuurkeuzes en Afbakening (§11.1)

### 1.1 Onze aanpak: van gevalideerd prototype naar gefaseerde productie
Onze aanpak is erop gericht om **gegevens één keer vast te leggen**, reken- en bestelfouten technisch onmogelijk te maken, en uw medewerkers op kantoor en op de bouwplaats stapsgewijs mee te nemen:

1. **Geen 'black-box' traject:** Omdat het prototype al staat, gebruiken we Fase 1 om samen met uw calculator en werkvoorbereider echte historische en lopende projecten door het systeem te halen. Elke afwijking tussen uw huidige Excel-rekenblad en de rekenkern leggen we direct vast.
2. **Strikte scheiding tussen deterministische code en AI:** Prijsberekeningen, m²-afrondingen, windlast-/veiligheidsregels, keuzebomen en BTW-regels worden **nooit** door AI uitgerekend, maar door 100% voorspelbare, geautomatiseerd geteste programmacode (`CalculationRuleEngine`). AI wordt uitsluitend ingezet als slimme voorinvul- en controle-assistent vóórdat een medewerker gegevens bevestigt.
3. **Robaws als financieel en administratief anker:** We bouwen geen tweede boekhoudpakket. Robaws blijft leidend voor stamgegevens (relaties, formele project-/offertenummering en financiële administratie), terwijl de GCN Bedrijfsapp de glas-specifieke opname, regelvalidatie, maatstatus-bewaking, leveranciersbestellingen en materiaal-afhankelijke planning verzorgt.

### 1.2 Relevante ervaring en referenties (Bouw, Glas & Robaws/ERP)
Ons ontwikkelteam heeft ruime ervaring met het digitaliseren van calculatie-, werkvoorbereidings- en planningsprocessen in de glas-, kozijn-, gevel- en installatiesector:

* **Referentie 1 — Dit specifieke Glas Centrale Noord Prototype (`glas-centrale-proto`):**
  Volledig werkende referentie-implementatie van uw eigen proces (4 realistische Noord-Nederlandse demoprojecten in Norg, Groningen en Assen; leveranciersprofielen voor *Saint-Gobain Building Glass*, *Pilkington Nederland*, *AGC Glass Nederland* en *Glasgroothandel Noord*; NEN 2608/3569 controles en Robaws-koppeling).
* **Referentie 2 — Calculatie- & Werkvoorbereidingsplatform Gevel- / Kozijnsector:**
  Vertaling van complexe Excel-calculatiemodellen met afhankelijke keuzelijsten, m²-staffels, toeslagen, montage-uurtabellen en versiebeheer naar een tablet- en kantoorapplicatie, resulterend in >45% kortere calculatietijd en eliminatie van overtypfouten.
* **Referentie 3 — Tweerichtings-koppelingen met Robaws & Bouw-ERP's:**
  Realisatie van idempotente REST API-koppelingen voor relaties, artikelen, offertes, projecten, werkbonnen en urenregistratie, inclusief foutwachtrijen (retry-mechanismen bij tijdelijke API-storingen) en strikte voorkoming van dubbele boekingen.

*(Tijdens het kennismakingsgesprek lichten wij deze cases en contactpersonen graag persoonlijk toe, naast een live demonstratie van uw prototype.)*

---

### 1.3 Onderscheid: Bestaande Functionaliteit, Configuratie, Maatwerk en AI
Om onduidelijkheid tijdens de bouw te voorkomen, maken wij per onderdeel expliciet wat uit Robaws komt, wat instelbaar (configuratie) is, wat deterministisch maatwerk is en waar AI wordt ingezet:

| Procesonderdeel | 1. Bestaande functionaliteit (Robaws / Standaard) | 2. Configuratie & Beheer (Instelbaar door GCN) | 3. Deterministisch Maatwerk (GCN Bedrijfsapp) | 4. AI met Menselijke Controle (Optionele versneller) |
| :--- | :--- | :--- | :--- | :--- |
| **Relaties & Projectstam** | Robaws Relatiebeheer (`/clients`) en formele Project-/Offertenummering (`/projects`, `/offers`). | Standaard reisafstanden, klanttypen (Particulier, VvE, Zakelijk) en standaardmarges. | Project- & opnamescherm voor kantoor en tablet/telefoon; koppeling `GCN-calculatienummer` ↔ `RBW-OFF` ↔ `RBW-PRJ`. | **AI Aanvraag-scanner:** leest klantnaam, adres, objecttype en contactgegevens uit e-mails/aanvragen met broncitaat. |
| **Opname & Keuzeregels (§3)** | — | Beheer van keuzelijsten: glaslatten, onderlatten, opdeklatten, Duco-roosters, glasdiktes en NEN-tabellen. | **`CalculationRuleEngine`:** blokkeert ongeldige combinaties (bijv. *Kozijn + Geen glas verwijderen → alleen Voorzetraam*), dwingt herbevestiging af na wijziging en toetst windlast/hoogte/veiligheidsglas. | **AI Fotomaat-assistent:** schat indicatieve maten o.b.v. foto met referentieobject (hard geblokkeerd als bestelmaat). |
| **Calculatie, Prijzen & BTW (§3)** | Robaws basis-artikelstam (`/articles`) en uiteindelijke facturatie. | Prijslijsten met **ingangsdatum** (`PL-2026-Q4`), m²-tarieven, arbeidsnormen, materieelprijzen, minimum m² (0,65 m²) en BTW-matrix (9%/21% per objecttype). | Scheiding **werkelijke m² vs. factuuroppervlakte (≥ 0,65 m²)**; onveranderlijke **offerteversie-snapshots** (prijswijziging raakt bestaande offertes niet); printbare GCN-offerte. | — *(Geen AI in prijs-, m²- of BTW-berekeningen: 100% vaste programmaregels).* |
| **Werkvoorbereiding & Bestellingen (§4)** | Robaws inkoopadministratie / financiële verplichtingen (afhankelijk van module). | Leverancierssjablonen (Saint-Gobain, Pilkington, AGC, Glasgroothandel Noord), afleveradressen en bestelkanalen (API/EDI of PDF/e-mail). | Werkpakket-generator; gescheiden maatstatus (`Indicatief foto` → `Calculatiemaat` → `Bestelmaat gecontroleerd`); impactanalyse bij wijziging na opdracht; idempotente bestelvrijgave; leverstatus-tracker. | **AI Orderbevestiging-vergelijker:** legt pdf/tekst van leveranciersbevestiging naast de bestelling en markeert afwijkingen in mm, aantal, glasopbouw en leverdatum. |
| **Personeelsplanning & Materieel (§5)** | Basis medewerkersstam en eventuele Robaws-weekagenda. | Vaardigheden/certificaten per monteur (Hoogwerker, Glaslift, Monumentenglas, VCA), verlofkalender, glasbussen en hulpmiddelen. | **`PlanningService`:** planbord met **harde materiaalstatus-blokkade** voor definitief plannen, detectie van dubbele inzet/verlof/ontbrekende skills en automatische suggestie van alternatieve ploegen/data. | — *(Geen onvoorspelbare AI-beslissingen; deterministische conflictregels waarbij de planner beslist).* |
| **Mobiele Uitvoering & Nacalculatie (§5)** | Robaws nacalculatie / urenverantwoording op projectniveau. | Uursoorten, meerwerkcategorieën en standaard verbruiksmaterialen (kit, glasband, steunblokjes). | **Mobiele Monteur App (`/uitvoering`):** werkpakket op telefoon, registratie van uren, materiaal, foto's, meerwerk en gereedmelding; real-time vergelijking Begroot vs. Werkelijk. | — |
| **Beheer, Rollen & Audit (§9)** | — | Roltoewijzing (Directie, Calculator, Werkvoorbereider, Planner, Monteur). | Nederlandse responsive web-app, compleet **Auditlog** (wie heeft wat wanneer gewijzigd/bevestigd) en CSV/Excel-export. | Volledige logging van AI-broncitaten, betrouwbaarheidsscores en menselijke correcties. |

---

### 1.4 Overzicht Gegevensbeheer & Koppeling met Robaws (§7)
Robaws blijft het leidende systeem voor uw klanten, formele offertes en projectadministratie. Onderstaande matrix (zoals ook al geprogrammeerd in `App\Services\RobawsSyncService` in het prototype) legt per gegevenssoort vast waar deze wordt beheerd en hoe synchronisatie plaatsvindt:

| Gegevenssoort (Domein) | Leidend Systeem (Master) | Koppeling & Richting | Robaws API-status & Technische Borging |
| :--- | :--- | :--- | :--- |
| **1. Klanten & Relaties** | **Robaws** | Bidirectioneel (`GET/POST/PUT /api/v2/clients`) | Klanten worden opgehaald uit Robaws (`RBW-REL-...`). Nieuwe aanvragen kunnen vanuit de GCN App als gecontroleerde relatie in Robaws worden aangemaakt. |
| **2. Artikelen & Prijslijsten** | **Robaws** (basisstam) + **GCN App** (glasregels & ingangsdata) | Robaws → GCN App (`/api/v2/articles`) | De GCN App verrijkt artikelgroepen met ingangsdatum-versies, de 0,65 m² minimumregel, NEN-windlasttabellen en bevroren offerte-snapshots. |
| **3. Calculaties & Offertes** | **GCN App** (opname/calculatie) → **Robaws** (formele offerte) | GCN App → Robaws (`POST/PUT /api/v2/offers`) | Goedgekeurde calculatieversie wordt met idempotency-sleutel (`robaws:offerte:project-{id}:v{versie}`) overgezet naar Robaws zonder dubbele records. |
| **4. Projecten & Elementen** | **Robaws** (projectnr.) + **GCN App** (ruit-/elementdetail) | Bidirectioneel (`/api/v2/projects`) | Unieke 1-op-1 koppeling tussen `GCN-calculatienummer`, `Robaws Offerte-ID`, `Robaws Project-ID` en elementnummers (`E-01`, `E-02`, ...). |
| **5. Inkoop & Glasbestellingen** | **GCN App** (ruitbestelling & leverstatus) → **Robaws** (inkoopboeking) | GCN App → Robaws (`/purchase-orders` — *te bevestigen in Fase 1*) | Ruitspecifieke bestelregels en leverstatussen (`Besteld` t/m `Compleet`) worden in de GCN App beheerd; financiële inkoopverplichting synchroniseert naar Robaws. |
| **6. Personeelsplanning & Materieel** | **GCN App** (materiaal-afhankelijk planbord) | GCN App → Robaws agenda (*indien gewenst/beschikbaar in abonnement*) | Omdat Robaws standaard geen harde blokkade op glas-leverstatus en ruitgewicht/materieel biedt, is het planbord in de GCN App leidend voor de dagplanning. |
| **7. Uren, Materiaal & Nacalculatie** | **GCN Mobiele App** (registratie) → **Robaws** (projectnacalculatie) | GCN App → Robaws (`/work-orders` / `/time-entries`) | Geregistreerde monteursuren, verbruikt materiaal, meerwerk en opleverfoto's stromen na controle direct door naar het Robaws-project en de nacalculatie. |

---

### 1.5 Expliciete Aannames en Uitsluitingen

#### Aannames
1. **Robaws-omgeving:** Glas Centrale Noord beschikt over een actief Robaws-abonnement met API-toegang (of activeert de API-module vóór start van Fase 2) en stelt tijdens Fase 1 een test-/sandbox-omgeving of API-sleutel beschikbaar.
2. **Aanlevering rekenregels:** Glas Centrale Noord stelt bij aanvang van Fase 1 het huidige Excel-calculatiebestand, de actuele inkoop-/verkoopprijslijsten en 3 tot 5 representatieve voorbeeldprojecten beschikbaar.
3. **Gebruik op apparaten:** De applicatie wordt geleverd als een moderne, responsive Nederlandse webapplicatie (Progressive Web App / browser-based) die zonder app-store goedkeuring direct werkt op kantoor-pc's (Windows/Mac), tablets (iPad/Android) en smartphones van monteurs (iOS/Android).
4. **Leverancierskoppelingen:** Voor glasleveranciers wordt standaard uitgegaan van gestandaardiseerde digitale besteldocumenten (PDF + gestructureerde e-mail/CSV/XML volgens leveranciersspecificatie). Directe EDI/API-koppelingen met specifieke glasfabrieken zijn mogelijk indien de betreffende leverancier dit ondersteunt en toestaat.

#### Uitsluitingen (buiten de vaste prijs van dit voorstel)
1. **Robaws-licentiekosten:** Abonnements- of modulekosten van Robaws zelf worden door Robaws rechtstreeks aan Glas Centrale Noord gefactureerd.
2. **Financiële boekhouding & salarisadministratie:** Facturatie naar eindklanten, debiteurenbeheer en verloning blijven in Robaws en uw bestaande boekhoud-/salarispakket.
3. **Kosten van derden bij glasleveranciers:** Eventuele eenmalige aansluitkosten die glasleveranciers (zoals Saint-Gobain, Pilkington of AGC) zelf in rekening brengen voor een eigen EDI- of API-poort.
4. **Hardware:** Aanschaf van tablets, smartphones of kantoorhardware door Glas Centrale Noord.

---

## 2. Gefaseerde Uitvoering: Resultaten, Planning, Inzet GCN, Acceptatie & Prijs (§8, §10 & §11.2)

Conform Hoofdstuk 8 van uw uitvraag voeren wij het project uit in **drie scherp afgebakende fasen**. Na iedere fase volgt een formeel acceptatiemoment voordat de volgende fase start.

### Overzicht Planning & Fasering

| Fase | Naam Fase | Doorlooptijd | Doorloop (indicatief) | Prijsmodel | Investering (excl. BTW) |
| :--- | :--- | :--- | :--- | :--- | ---: |
| **Fase 1** | Procesinventarisatie, Excel/Robaws-toets & Functioneel Ontwerp | 3 weken | Week 1 – 3 | **Vaste prijs (Fixed Price)** | **€ 4.500,-** |
| **Fase 2** | Eerste Werkende Versie (MVP: Opname, Calculatie, Robaws, Werkvoorb. & AI-Aanvraag) | 7 weken + 2 wkn proef | Week 4 – 12 | **Vaste prijs (Fixed Price)** *(incl. prototype-voorsprong)* | **€ 19.500,-** |
| **Fase 3** | Bestellingen, Leverstatus, Personeelsplanning, Monteur App & AI-Ordercontrole | 7 weken | Week 13 – 19 | **Vaste prijs voor kern** *(herijkt na Fase 2; EDI op nacalculatie)* | **€ 16.500,-** |
| **Overig** | Initiële Data-migratie/Inrichting & Gebruikerstraining (Kantoor + Monteurs) | Parallel aan Fase 2 & 3 | Week 9 & Week 18 | **Vaste prijs (Fixed Price)** | **€ 3.500,-** |
| **Totaal** | **Volledige realisatie Fase 1 t/m 3 incl. koppeling, migratie en training** | **ca. 19 weken** | | | **€ 44.000,-** |

---

### Fase 1 — Procesinventarisatie en Functioneel Ontwerp (§8.1)

* **Doel:** Samen aan de hand van echte projecten en ons werkende prototype het huidige Excel-rekenblad en de prijslijsten 100% valideren, de Robaws API-modules technisch toetsen en de definitieve specificatie + nulmeting voor Fase 2 vastleggen.
* **Op te leveren resultaten (Deliverables):**
  1. **Gevalideerde Procesbeschrijving & Volledige Regelset:** Complete beslisbomen voor elementtypen (`Kozijn`, `Raam`, `Deur`, `Schuifpui`), verwijderen, glaskeuze, glaslatten, onderlatten, opdeklatten, ventilatieroosters, 0,65 m² minimumregel en uitzonderingen per leverancier, windlast-/hoogte-/veiligheidsglastabellen (NEN 2608/3569) en BTW-splitsing (9%/21%).
  2. **Robaws API Verificatierapport & Gegevensbeheer-matrix:** Praktijktest met de daadwerkelijke Robaws API-sleutel van GCN op `/clients`, `/articles`, `/offers`, `/projects` en toetsing van de haalbaarheid voor inkoop, planning, medewerkers, uren en documenten.
  3. **Nulmeting & Referentieset (§10):** Vastlegging van 5 representatieve historische/lopende voorbeeldprojecten met hun exacte rekenuitkomsten én een nulmeting van de huidige doorlooptijd per calculatie/werkvoorbereiding en het aantal handmatige overdrachten.
  4. **Afgebakend Functioneel Ontwerp & Definitieve Begroting Fase 2 & 3:** Schermontwerpen (gebaseerd op het prototype) en vastgeklikte acceptatiecriteria voor Fase 2.
* **Doorlooptijd:** 3 weken.
* **Benodigde inzet medewerkers Glas Centrale Noord:** **ca. 11 tot 14 uur** (verdeeld over 3 werksessies met Directie, Calculator en Werkvoorbereider).
* **Acceptatiecriteria Fase 1:** Schriftelijke goedkeuring door Glas Centrale Noord van de gedocumenteerde regelset, de Robaws-gegevensbeheermatrix, de 5 uitgewerkte referentiecalculaties en de definitieve scope voor Fase 2.
* **Prijs Fase 1:** **€ 4.500,- excl. BTW (Vaste prijs / Fixed Price)**.

---

### Fase 2 — Eerste Werkende Versie (MVP) & Praktijkproef (§8.2 & §10)

* **Doel:** Livegang van de kernketen **Opname → Calculatie → Offerteoverdracht (Robaws) → Werkvoorbereiding**, inclusief **één gerichte AI-toepassing** (het uitlezen van aanvragen/e-mails met bronverwijzing en menselijke bevestiging), gevolgd door een begeleide praktijkproef met echte projecten.
* **Op te leveren resultaten (Deliverables):**
  1. **Module Opname & Calculatie (Kantoor & Tablet/Mobiel)** inclusief volledige regelvalidatie, 0,65 m² minimumregel, NEN-windlast/veiligheidstoets en BTW-splitsing.
  2. **Module Prijslijstbeheer & Offerteversies** met ingangsdatum en onveranderlijke snapshots.
  3. **Module Werkvoorbereiding (Basis)** met werkpakket-generatie, maatstatus-scheiding en wijzigings-impactanalyse.
  4. **Tweerichtings-koppeling Robaws (Klanten, Artikelen, Offertes & Projecten)** met idempotente wachtrij en herverwerking.
  5. **AI-Toepassing 1 (Aanvraag- & E-mailscanner met Menselijke Controle & Correctielog).**
  6. **Rollen, Nederlands Beheer, Wijzigingshistorie (Auditlog) & CSV-Export.**
* **Doorlooptijd:** 7 weken bouw & testen + 2 weken begeleide praktijkproef (totaal 9 weken).
* **Benodigde inzet medewerkers Glas Centrale Noord:** **ca. 16 tot 20 uur** (tweewekelijkse sprint-reviews + uitvoeren praktijkproef).
* **Harde Acceptatiecriteria Fase 2 (Exact conform Hoofdstuk 10 *"Wanneer de eerste versie is geslaagd"*):**
  1. De vooraf goedgekeurde voorbeeldcalculaties leveren 100% dezelfde uitkomsten op voor keuzes, oppervlakte, prijzen en BTW; offerteversies blijven reproduceerbaar na prijswijzigingen.
  2. Een goedgekeurde calculatie komt zonder dubbele invoer of dubbele records in het juiste Robaws-project terecht; wijzigingen en koppelfouten zijn zichtbaar en herstelbaar.
  3. Werkpakketten bevatten alle afgesproken gegevens; onvolledige invoer en onbevestigde bestelmaten worden gesignaleerd; AI-voorstellen blijven controleerbaar.
  4. Meting van tijd per calculatie/werkvoorbereiding en aantal handmatige overdrachten/correcties t.o.v. de nulmeting uit Fase 1, inclusief vaststelling van concrete verbeterdoelen.
* **Prijs Fase 2:** **€ 19.500,- excl. BTW (Vaste prijs / Fixed Price)**.

---

### Fase 3 — Bestellingen, Personeelsplanning, Uitvoering & Uitbreiding AI (§8.3)

* **Doel:** Uitbreiding van de geaccepteerde Fase 2-applicatie met geautomatiseerde bestelvoorstellen per leverancier, leverstatus-tracking, personeels- en materieelplanning, de mobiele monteursapp (inclusief nacalculatie-terugkoppeling naar Robaws) en de twee overige AI-assistenten.
* **Op te leveren resultaten (Deliverables):**
  1. **Module Bestellingen & Leverstatus (§4)** met bestelvoorstellen per leverancier, vrijgavecontrole en dubbele-order-blokkade.
  2. **Module Personeelsplanning & Materieel (§5)** met harde materiaalstatus-voorwaarde, conflictdetectie (verlof, dubbele inzet, vaardigheden, voertuigen/materieel) en automatische alternatieven-suggestie.
  3. **Mobiele Monteur App & Nacalculatie (§5)** voor uren, materiaal, foto's, meerwerk en gereedmelding + synchronisatie naar Robaws.
  4. **AI-Toepassing 2 (Vergelijken Bestelbevestigingen met Bestellingen, §6).**
  5. **AI-Toepassing 3 (Indicatieve Fotomaat-schatter met harde blokkade als bestelmaat, §6).**
* **Doorlooptijd:** 7 weken.
* **Benodigde inzet medewerkers Glas Centrale Noord:** **ca. 12 tot 14 uur**.
* **Prijs Fase 3:** **€ 16.500,- excl. BTW (Vaste prijs voor de applicatiemodules)**.

---

## 3. Volledig Kostenoverzicht & Totale Kosten over 3 Jaar (TCO, excl. BTW) (§11.3)

| Kostencomponent | Jaar 1 (excl. BTW) | Jaar 2 (excl. BTW) | Jaar 3 (excl. BTW) | Totaal over 3 Jaar (excl. BTW) |
| :--- | ---: | ---: | ---: | ---: |
| **Eenmalig: Fase 1 (Inventarisatie & Ontwerp)** | € 4.500,- | € 0,- | € 0,- | **€ 4.500,-** |
| **Eenmalig: Fase 2 (MVP Bouw & Robaws-kernkoppeling)** | € 19.500,- | € 0,- | € 0,- | **€ 19.500,-** |
| **Eenmalig: Fase 3 (Bestellingen, Planning, Monteur App, AI 2&3)** | € 16.500,- | € 0,- | € 0,- | **€ 16.500,-** |
| **Eenmalig: Migratie/Inrichting (€ 1.750) & Training (€ 1.750)** | € 3.500,- | € 0,- | € 0,- | **€ 3.500,-** |
| *Subtotaal Eenmalige Investering (CAPEX)* | *€ 44.000,-* | *€ 0,-* | *€ 0,-* | ***€ 44.000,-*** |
| **Terugkerend: Managed EU Hosting, Security & Back-ups (€ 175/mnd)** | € 1.575,- *(9 mnd)* | € 2.100,- | € 2.100,- | **€ 5.775,-** |
| **Terugkerend: Softwarelicenties GCN App (onbeperkte users)** | € 0,- | € 0,- | € 0,- | **€ 0,-** |
| **Terugkerend: AI-Verbruik Enterprise Zero-Retention API (€ 75/mnd)** | € 675,- *(9 mnd)* | € 900,- | € 900,- | **€ 2.475,-** |
| **Terugkerend: Onderhoud, SLA & Robaws-koppeling beheer (€ 350/mnd)** | € 3.150,- *(9 mnd)* | € 4.200,- | € 4.200,- | **€ 11.550,-** |
| *Subtotaal Terugkerende Kosten (OPEX)* | *€ 5.400,-* | *€ 7.200,-* | *€ 7.200,-* | ***€ 19.800,-*** |
| **TOTALE KOSTEN (TCO)** | **€ 49.400,-** | **€ 7.200,-** | **€ 7.200,-** | **€ 63.800,-** |

---

## 4. Samenvatting Beheer, AI-Privacy, Eigendom & Voorwaarden (§9 & §11.4)

* **AI-Privacy (Geen modeltraining):** Gebruik van Europese Enterprise AI API's met *Zero Data Retention*; bedrijfs- en klantgegevens van Glas Centrale Noord worden contractueel en technisch **nooit** gebruikt om AI-modellen te trainen.
* **Eigendom & Broncode:** 100% eigendom en onbeperkt gebruiksrecht van het maatwerk voor Glas Centrale Noord na betaling, inclusief volledige toegang tot de Git-broncode (Laravel 13 / PHP 8.3 / Docker), geautomatiseerde tests en documentatie (geen vendor lock-in).
* **Benodigde gegevens voor definitieve bevestiging Fase 2 & 3:**
  1. Actuele Excel-calculatie en leveranciersprijslijsten;
  2. 3 tot 5 representatieve voorbeeldprojecten;
  3. Overzicht van actieve Robaws-modules en API-toegang;
  4. Top 3–5 glasleveranciers en gewenst bestelkanaal;
  5. Aantal gebruikers (kantoor vs. monteurs);
  6. Gewenste startdatum en budgetkader.
