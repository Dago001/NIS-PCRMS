<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\DiplomaticMission;
use App\Models\ForeignAgency;
use App\Models\Formation;
use App\Models\PassportType;
use App\Models\RecoveryCategory;
use App\Models\StorageEnvelope;
use App\Models\User;
use App\Services\CustodyService;
use App\Services\InvestigationService;
use App\Services\PassportRegistrationService;
use App\Services\ReleaseService;
use App\Services\StorageService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * 100% SYNTHETIC DEVELOPMENT & TESTING SEEDER.
 * NEVER run in production. Contains strictly synthetic officer accounts and fictitious passport data.
 */
class SyntheticDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('Refusing to run SyntheticDemoSeeder in production environment.');
            return;
        }

        $formation = Formation::where('code', 'NIS-DFU-HQ')->first();
        $demoPassword = Hash::make('NisDemo#2026!Secure');

        $officersSpec = [
            ['System Administrator', 'NIS/DFU/0001', 'Deputy Comptroller of Immigration', 'Amina Bello-Sadiq', 'admin@nis-pcrms.local'],
            ['Unit Commander', 'NIS/DFU/0002', 'Assistant Comptroller of Immigration', 'Chukwuemeka Okafor', 'commander@nis-pcrms.local'],
            ['Records Officer', 'NIS/DFU/0003', 'Chief Superintendent of Immigration', 'Folake Adeyemi', 'records@nis-pcrms.local'],
            ['Custody Officer', 'NIS/DFU/0004', 'Superintendent of Immigration', 'Ibrahim Danjuma', 'custody@nis-pcrms.local'],
            ['Investigating Officer', 'NIS/DFU/0005', 'Deputy Superintendent of Immigration', 'Ngozi Eze-Nwosu', 'investigator@nis-pcrms.local'],
            ['Release Officer', 'NIS/DFU/0006', 'Assistant Superintendent of Immigration I', 'Tunde Ogunleye', 'release@nis-pcrms.local'],
            ['Audit Officer', 'NIS/DFU/0007', 'Chief Superintendent of Immigration', 'Zainab Abdullahi', 'audit@nis-pcrms.local'],
        ];

        $users = [];
        foreach ($officersSpec as [$role, $svcNo, $rank, $name, $email]) {
            $u = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'service_number' => $svcNo,
                    'rank' => $rank,
                    'department' => 'Investigation & Compliance',
                    'unit' => 'Document Fraud Unit',
                    'formation_id' => $formation?->id,
                    'password' => $demoPassword,
                    'account_status' => 'active',
                    'email_verified_at' => now(),
                    'password_changed_at' => now(),
                    'must_change_password' => false,
                ]
            );
            $u->syncRoles([$role]);
            $users[$role] = $u;
        }

        // Only create synthetic passports if empty
        if (\App\Models\Passport::count() > 0) {
            return;
        }

        $regService = app(PassportRegistrationService::class);
        $storageService = app(StorageService::class);
        $custodyService = app(CustodyService::class);
        $invService = app(InvestigationService::class);
        $releaseService = app(ReleaseService::class);

        $countries = Country::pluck('id', 'iso2');
        $types = PassportType::pluck('id', 'code');
        $cats = RecoveryCategory::pluck('id', 'code');
        $agencies = ForeignAgency::pluck('id', 'code');
        $missions = DiplomaticMission::pluck('id', 'code');
        $envelopes = StorageEnvelope::with('box.shelf.cabinet.room')->get()->values();

        // Synthetic records (strictly fictitious names and synthetic test numbers prefixed with ZZ/SYN)
        $samples = [
            ['SYN900101', 'NG-STD', 'NG', 'NG', 'ADEWALE', 'Oluwaseun Test', 'M', '1988-04-12', 'SEIZED_ABROAD', 'GB', 'London', 'Heathrow Terminal 5', 'UK-BF', 'NHC-LON', 'UKBF-2026-8812'],
            ['SYN900102', 'NG-STD', 'NG', 'NG', 'MUSA', 'Abubakar Synthetic', 'M', '1991-09-23', 'FOUND_ABROAD', 'DE', 'Frankfurt', 'Frankfurt Main Airport', 'DE-BPOL', 'EMB-BER', 'BPOL-2026-4410'],
            ['SYN900103', 'NG-STD', 'NG', 'NG', 'NWANKWO', 'Chidinma Sample', 'F', '1994-02-18', 'RECOVERED_ABROAD', 'IT', 'Rome', 'Fiumicino Border Control', 'IT-PF', 'EMB-ROM', 'ITPF-2026-3109'],
            ['SYN900104', 'NG-OFF', 'NG', 'NG', 'OKONKWO', 'Kelechi Demo', 'M', '1982-11-05', 'LOST_ABROAD', 'US', 'New York', 'JFK International Arrival', 'US-CBP', 'EMB-WAS', 'USCBP-2026-1904'],
            ['SYN900105', 'FOR-ORD', 'GH', 'GH', 'MENSAH', 'Kwame Synthetic', 'M', '1989-07-14', 'SEIZED_ABROAD', 'ES', 'Madrid', 'Barajas Airport Transit', 'ES-CNP', 'EMB-MAD', 'ESCNP-2026-7731'],
            ['SYN900106', 'NG-STD', 'NG', 'NG', 'YUSUF', 'Hauwa Testcase', 'F', '1996-06-30', 'ABANDONED_ABROAD', 'AE', 'Dubai', 'DXB Terminal 3 Transit', 'AE-ICP', 'CGN-DXB', 'ICP-2026-5520'],
            ['SYN900107', 'NG-STD', 'NG', 'NG', 'BALA', 'Suleiman Sample', 'M', '1985-01-19', 'SURRENDERED', 'ZA', 'Johannesburg', 'OR Tambo Inspection Desk', 'ZA-DHA', 'NHC-PRE', 'ZADHA-2026-2201'],
            ['SYN900108', 'FOR-ORD', 'CM', 'CM', 'NDONGO', 'Jean-Luc Synthetic', 'M', '1990-12-03', 'RECOVERED_ABROAD', 'FR', 'Paris', 'CDG Terminal 2E', 'FR-PAF', 'EMB-PAR', 'FRPAF-2026-6044'],
        ];

        $createdPassports = [];
        foreach ($samples as $idx => $s) {
            $passport = $regService->register([
                'passport_number' => $s[0],
                'passport_type_id' => $types[$s[1]],
                'issuing_country_id' => $countries[$s[2]],
                'nationality_country_id' => $countries[$s[3]],
                'surname' => $s[4],
                'other_names' => $s[5],
                'sex' => $s[6],
                'date_of_birth' => $s[7],
                'date_of_issue' => '2023-05-10',
                'expiry_date' => '2028-05-09',
                'place_of_issue' => $s[2] === 'NG' ? 'Abuja' : 'Foreign Registry',
                'issuing_authority' => $s[2] === 'NG' ? 'Nigeria Immigration Service' : 'Foreign Issuing Authority',
                'recovery_category_id' => $cats[$s[8]],
                'recovery_country_id' => $countries[$s[9]],
                'city' => $s[10],
                'specific_location' => $s[11],
                'date_of_recovery' => now()->subDays(20 - $idx)->toDateString(),
                'circumstances' => 'Synthetic development test record representing overseas recovery and diplomatic bag transmission to NIS DFU.',
                'recovering_authority' => 'Foreign Border Control Unit',
                'case_reference' => $s[14],
                'police_report_number' => 'PR-2026-'.(1000 + $idx),
                'foreign_agency_id' => $agencies[$s[12]] ?? null,
                'diplomatic_mission_id' => $missions[$s[13]] ?? null,
                'correspondence_reference' => 'DIP-BAG-2026-0'.($idx + 1),
                'correspondence_date' => now()->subDays(12 - $idx)->toDateString(),
                'transmission_date' => now()->subDays(10 - $idx)->toDateString(),
                'transmission_method' => 'Diplomatic Pouch',
                'date_received' => now()->subDays(7 - min($idx, 6))->toDateString(),
                'receiving_formation_id' => $formation?->id,
                'source_of_receipt' => 'Ministry of Foreign Affairs / Diplomatic Bag',
                'handover_reference' => 'HND-2026-0'.($idx + 1),
                'passport_condition' => $idx === 2 ? 'Altered/Forged' : 'Intact',
                'narrative' => 'Synthetic record generated for local QA and dashboard verification.',
            ], [], $users['Records Officer'], asDraft: $idx === 7);

            $createdPassports[] = $passport;

            // Assign first 6 passports to physical storage envelopes
            if ($idx < 6 && isset($envelopes[$idx])) {
                $storageService->assignToEnvelope(
                    $passport,
                    $envelopes[$idx],
                    $users['Custody Officer'],
                    'Initial archival intake placement'
                );
            }
        }

        // Put passport #3 into an active investigation case with a LEGAL HOLD
        $case = $invService->createCase([
            'title' => 'Suspected Biodata Substitution Syndicate — Rome Transit',
            'lead_investigator_id' => $users['Investigating Officer']->id,
            'nature_of_investigation' => 'Passport Tampering & Biodata Substitution',
            'summary' => 'Forensic document examination requested following Italian Border Police seizure.',
            'passport_ids' => [$createdPassports[2]->id],
            'initial_hold_type' => 'legal_hold',
            'hold_reason' => 'Pending Federal High Court prosecution exhibit clearance.',
        ], $users['Investigating Officer']);

        // Put passport #2 into temporary issuance (overdue so dashboard alerts work immediately)
        $trf = $custodyService->initiateTransferOrRetrieval($createdPassports[1], [
            'transfer_type' => 'temporary_issuance',
            'to_officer_id' => $users['Investigating Officer']->id,
            'reason' => 'Forensic UV & biometric chip inspection at DFU Lab',
            'expected_return_at' => now()->subDays(2),
        ], $users['Custody Officer']);
        $custodyService->acknowledgeTransfer($trf, $users['Investigating Officer'], 'Received in sealed evidence pouch for lab examination.');

        // Put passport #4 through full controlled release workflow up to RELEASED + Official Receipt
        $relReq = $releaseService->createReleaseRequest($createdPassports[3], [
            'claimant_full_name' => 'OKONKWO Kelechi Demo',
            'claimant_relationship' => 'holder',
            'claimant_id_type' => 'National Identification Number (NIN)',
            'claimant_id_number' => 'NIN98765432101',
            'claimant_phone' => '+2348000000104',
            'entitlement_basis' => 'Verified rightful passport holder cleared after overseas loss recovery.',
        ], $users['Release Officer']);

        $releaseService->recordVerification($relReq, [
            'identity_verified' => true,
            'entitlement_verified' => true,
            'identity_verification_method' => 'NIN & Facial Comparison',
            'identity_findings' => 'Verified against passport biodata.',
            'entitlement_findings' => 'No adverse forensic findings.',
        ], $users['Release Officer']);

        $releaseService->decideApproval($relReq, $users['Unit Commander'], 'approved', 'Verified and cleared for controlled release.');
        $releaseService->executeHandoverAndIssueReceipt($relReq, [
            'handover_notes' => 'Handed over in person with counter-signed register.',
        ], $users['Release Officer']);

        // Put passport #5 into pending supervisor approval queue
        $relPending = $releaseService->createReleaseRequest($createdPassports[4], [
            'claimant_full_name' => 'MENSAH Kwame Synthetic',
            'claimant_relationship' => 'diplomatic_officer',
            'claimant_id_type' => 'Official Diplomatic ID',
            'claimant_id_number' => 'DIP-GH-77281',
            'entitlement_basis' => 'Formal diplomatic note from Ghana High Commission requesting repatriation.',
        ], $users['Release Officer']);

        $releaseService->recordVerification($relPending, [
            'identity_verified' => true,
            'entitlement_verified' => true,
            'identity_verification_method' => 'Diplomatic Credential Verification',
            'identity_findings' => 'Note Verbale authenticated.',
            'entitlement_findings' => 'Cleared for diplomatic handover.',
        ], $users['Release Officer']);
    }
}
