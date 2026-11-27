<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\DiplomaticMission;
use App\Models\ForeignAgency;
use App\Models\Formation;
use App\Models\PassportType;
use App\Models\RecoveryCategory;
use App\Models\StorageBox;
use App\Models\StorageCabinet;
use App\Models\StorageEnvelope;
use App\Models\StorageRoom;
use App\Models\StorageShelf;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            ['NG', 'NGA', 'Nigeria', 'Nigerian', 'West Africa'],
            ['GB', 'GBR', 'United Kingdom', 'British', 'Europe'],
            ['US', 'USA', 'United States', 'American', 'North America'],
            ['CA', 'CAN', 'Canada', 'Canadian', 'North America'],
            ['DE', 'DEU', 'Germany', 'German', 'Europe'],
            ['FR', 'FRA', 'France', 'French', 'Europe'],
            ['IT', 'ITA', 'Italy', 'Italian', 'Europe'],
            ['ES', 'ESP', 'Spain', 'Spanish', 'Europe'],
            ['NL', 'NLD', 'Netherlands', 'Dutch', 'Europe'],
            ['BE', 'BEL', 'Belgium', 'Belgian', 'Europe'],
            ['CH', 'CHE', 'Switzerland', 'Swiss', 'Europe'],
            ['IE', 'IRL', 'Ireland', 'Irish', 'Europe'],
            ['PT', 'PRT', 'Portugal', 'Portuguese', 'Europe'],
            ['GR', 'GRC', 'Greece', 'Greek', 'Europe'],
            ['TR', 'TUR', 'Turkey', 'Turkish', 'Europe/Asia'],
            ['AE', 'ARE', 'United Arab Emirates', 'Emirati', 'Middle East'],
            ['SA', 'SAU', 'Saudi Arabia', 'Saudi', 'Middle East'],
            ['QA', 'QAT', 'Qatar', 'Qatari', 'Middle East'],
            ['ZA', 'ZAF', 'South Africa', 'South African', 'Southern Africa'],
            ['GH', 'GHA', 'Ghana', 'Ghanaian', 'West Africa'],
            ['BJ', 'BEN', 'Benin', 'Beninese', 'West Africa'],
            ['CM', 'CMR', 'Cameroon', 'Cameroonian', 'Central Africa'],
            ['NE', 'NER', 'Niger', 'Nigerien', 'West Africa'],
            ['TD', 'TCD', 'Chad', 'Chadian', 'Central Africa'],
            ['KE', 'KEN', 'Kenya', 'Kenyan', 'East Africa'],
            ['ET', 'ETH', 'Ethiopia', 'Ethiopian', 'East Africa'],
            ['EG', 'EGY', 'Egypt', 'Egyptian', 'North Africa'],
            ['MA', 'MAR', 'Morocco', 'Moroccan', 'North Africa'],
            ['LY', 'LBY', 'Libya', 'Libyan', 'North Africa'],
            ['SN', 'SEN', 'Senegal', 'Senegalese', 'West Africa'],
            ['CI', 'CIV', "Côte d'Ivoire", 'Ivorian', 'West Africa'],
            ['CN', 'CHN', 'China', 'Chinese', 'Asia'],
            ['IN', 'IND', 'India', 'Indian', 'Asia'],
            ['MY', 'MYS', 'Malaysia', 'Malaysian', 'Asia'],
            ['BR', 'BRA', 'Brazil', 'Brazilian', 'South America'],
            ['AU', 'AUS', 'Australia', 'Australian', 'Oceania'],
        ];

        foreach ($countries as [$iso2, $iso3, $name, $nationality, $region]) {
            Country::firstOrCreate(
                ['iso2' => $iso2],
                ['iso3' => $iso3, 'name' => $name, 'nationality' => $nationality, 'region' => $region, 'is_active' => true]
            );
        }

        $passportTypes = [
            ['NG-STD', 'Nigerian Standard e-Passport', 'Ordinary green Nigerian international e-Passport'],
            ['NG-OFF', 'Nigerian Official Passport', 'Blue official Nigerian government service passport'],
            ['NG-DIP', 'Nigerian Diplomatic Passport', 'Red diplomatic Nigerian passport'],
            ['NG-ETC', 'Emergency Travel Certificate (ETC)', 'Single-journey Nigerian emergency travel certificate'],
            ['FOR-ORD', 'Foreign Ordinary Passport', 'Standard international passport issued by a foreign state'],
            ['FOR-OFF', 'Foreign Official Passport', 'Official/service passport issued by a foreign state'],
            ['FOR-DIP', 'Foreign Diplomatic Passport', 'Diplomatic passport issued by a foreign state'],
            ['REF-TD', 'Convention Travel Document', '1951 Convention refugee travel document'],
            ['SEA-BK', 'Seafarer Identity Document', 'Maritime crew/seaman travel document'],
        ];

        foreach ($passportTypes as [$code, $name, $desc]) {
            PassportType::firstOrCreate(['code' => $code], ['name' => $name, 'description' => $desc, 'is_active' => true]);
        }

        $categories = [
            ['SEIZED_ABROAD', 'Seized Abroad', 'Confiscated or impounded by a foreign immigration, border, or law enforcement authority'],
            ['LOST_ABROAD', 'Reported Lost Abroad', 'Reported missing/lost outside Nigeria and subsequently located and transmitted to NIS'],
            ['FOUND_ABROAD', 'Found Abroad', 'Found by third parties, airports, transit hubs, or municipal lost-property offices abroad'],
            ['RECOVERED_ABROAD', 'Recovered Abroad', 'Recovered during foreign joint operations, anti-trafficking, or document fraud investigations'],
            ['ABANDONED_ABROAD', 'Abandoned Abroad', 'Left unclaimed at foreign ports of entry, detention centres, or diplomatic missions'],
            ['SURRENDERED', 'Surrendered to an Authority', 'Voluntarily surrendered to a foreign authority, embassy, or NIS command'],
            ['OTHER', 'Other', 'Other documented recovery circumstances not listed above'],
        ];

        foreach ($categories as [$code, $name, $desc]) {
            RecoveryCategory::firstOrCreate(['code' => $code], ['name' => $name, 'description' => $desc, 'is_active' => true]);
        }

        $formations = [
            ['NIS-DFU-HQ', 'Document Fraud Unit — NIS Headquarters (Sauka)', 'Specialist Unit', 'FCT Abuja', 'Shehu Shagari Complex, Sauka, Airport Road, Abuja'],
            ['NIS-HQ', 'NIS Service Headquarters', 'Headquarters', 'FCT Abuja', 'Sauka, Airport Road, Abuja'],
            ['NIS-MMIA', 'Murtala Muhammed International Airport Command', 'Airport Command', 'Lagos', 'MMIA Ikeja, Lagos'],
            ['NIS-NAIA', 'Nnamdi Azikiwe International Airport Command', 'Airport Command', 'FCT Abuja', 'NAIA Abuja'],
            ['NIS-MAKIA', 'Mallam Aminu Kano International Airport Command', 'Airport Command', 'Kano', 'MAKIA Kano'],
            ['NIS-PHIA', 'Port Harcourt International Airport Command', 'Airport Command', 'Rivers', 'Omagwa, Port Harcourt'],
            ['NIS-SEME', 'Seme Border Command', 'Border Command', 'Lagos', 'Seme-Krake Joint Border Post'],
            ['NIS-LAGOS', 'Lagos State Command', 'State Command', 'Lagos', 'Alagbon Close, Ikoyi, Lagos'],
        ];

        foreach ($formations as [$code, $name, $type, $state, $address]) {
            Formation::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'formation_type' => $type, 'state' => $state, 'address' => $address, 'is_active' => true]
            );
        }

        $countryMap = Country::pluck('id', 'iso2');

        $missions = [
            ['NHC-LON', 'Nigeria High Commission, London', 'High Commission', 'GB', 'London'],
            ['EMB-WAS', 'Embassy of Nigeria, Washington D.C.', 'Embassy', 'US', 'Washington D.C.'],
            ['EMB-ROM', 'Embassy of Nigeria, Rome', 'Embassy', 'IT', 'Rome'],
            ['EMB-BER', 'Embassy of Nigeria, Berlin', 'Embassy', 'DE', 'Berlin'],
            ['EMB-MAD', 'Embassy of Nigeria, Madrid', 'Embassy', 'ES', 'Madrid'],
            ['EMB-PAR', 'Embassy of Nigeria, Paris', 'Embassy', 'FR', 'Paris'],
            ['NHC-OTT', 'Nigeria High Commission, Ottawa', 'High Commission', 'CA', 'Ottawa'],
            ['NHC-PRE', 'Nigeria High Commission, Pretoria', 'High Commission', 'ZA', 'Pretoria'],
            ['NHC-ACC', 'Nigeria High Commission, Accra', 'High Commission', 'GH', 'Accra'],
            ['CGN-DXB', 'Consulate General of Nigeria, Dubai', 'Consulate General', 'AE', 'Dubai'],
            ['EMB-RIY', 'Embassy of Nigeria, Riyadh', 'Embassy', 'SA', 'Riyadh'],
            ['EMB-ANK', 'Embassy of Nigeria, Ankara', 'Embassy', 'TR', 'Ankara'],
        ];

        foreach ($missions as [$code, $name, $type, $iso2, $city]) {
            if (isset($countryMap[$iso2])) {
                DiplomaticMission::firstOrCreate(
                    ['code' => $code],
                    ['name' => $name, 'mission_type' => $type, 'country_id' => $countryMap[$iso2], 'city' => $city, 'is_active' => true]
                );
            }
        }

        $agencies = [
            ['UK-BF', 'UK Border Force (Home Office)', 'Border Force', 'GB', 'London'],
            ['US-CBP', 'U.S. Customs and Border Protection', 'Border Force', 'US', 'Washington D.C.'],
            ['IT-PF', 'Polizia di Frontiera (Italian Border Police)', 'Police / Law Enforcement', 'IT', 'Rome'],
            ['DE-BPOL', 'Bundespolizei (German Federal Police)', 'Police / Law Enforcement', 'DE', 'Frankfurt'],
            ['ES-CNP', 'Cuerpo Nacional de Policía — Fronteras', 'Police / Law Enforcement', 'ES', 'Madrid'],
            ['FR-PAF', 'Police aux Frontières (PAF)', 'Border Force', 'FR', 'Paris'],
            ['NL-KMAR', 'Koninklijke Marechaussee (Royal Netherlands Marechaussee)', 'Border Force', 'NL', 'Schiphol'],
            ['AE-ICP', 'Federal Authority for Identity, Citizenship, Customs & Port Security (ICP)', 'Immigration Authority', 'AE', 'Abu Dhabi'],
            ['ZA-DHA', 'South African Department of Home Affairs', 'Immigration Authority', 'ZA', 'Pretoria'],
            ['GH-GIS', 'Ghana Immigration Service', 'Immigration Authority', 'GH', 'Accra'],
            ['INT-SLTD', 'INTERPOL — Stolen & Lost Travel Documents Unit', 'INTERPOL / International', 'FR', 'Lyon'],
        ];

        foreach ($agencies as [$code, $name, $type, $iso2, $city]) {
            if (isset($countryMap[$iso2])) {
                ForeignAgency::firstOrCreate(
                    ['code' => $code],
                    ['name' => $name, 'agency_type' => $type, 'country_id' => $countryMap[$iso2], 'city' => $city, 'is_active' => true]
                );
            }
        }

        // System governance settings
        $settings = [
            ['max_login_attempts', 'security', 'Maximum Failed Login Attempts', '5', 'integer', 'Account locks temporarily after this many consecutive failed login attempts.'],
            ['lockout_minutes', 'security', 'Account Lockout Duration (Minutes)', '15', 'integer', 'Duration an officer account stays locked after exceeding failed login attempts.'],
            ['password_min_length', 'security', 'Minimum Password Length', '6', 'integer', 'Minimum character length enforced for all officer passwords (requires letter, number, and special character).'],
            ['password_expiry_days', 'security', 'Password Rotation Policy (Days)', '90', 'integer', 'Recommended interval for officer password rotation.'],
            ['enforce_separation_of_duties', 'workflows', 'Enforce Separation of Duties', '1', 'boolean', 'Prevent officers from approving release or external transfer requests they initiated.'],
            ['release_approval_levels', 'workflows', 'Release Approval Levels Required', '1', 'integer', 'Number of distinct authorised supervisor approvals required before passport release.'],
            ['temporary_issue_default_days', 'workflows', 'Default Temporary Issuance Return Window (Days)', '14', 'integer', 'Default number of days before a temporarily issued passport is flagged overdue.'],
            ['email_notifications_enabled', 'notifications', 'Enable Secondary Email Alerts', '0', 'boolean', 'Send secondary email copies alongside mandatory in-app notifications.'],
            ['backup_retention_days', 'operations', 'Backup Retention Policy (Days)', '90', 'integer', 'Number of days encrypted daily database and vault backups are retained.'],
            ['rpo_target_hours', 'operations', 'Proposed Recovery Point Objective (RPO Hours)', '24', 'integer', 'Target RPO subject to NIS technical management approval.'],
            ['rto_target_hours', 'operations', 'Proposed Recovery Time Objective (RTO Hours)', '4', 'integer', 'Target RTO subject to NIS technical management approval.'],
        ];

        foreach ($settings as [$key, $group, $label, $value, $type, $desc]) {
            SystemSetting::firstOrCreate(
                ['key' => $key],
                ['group' => $group, 'label' => $label, 'value' => $value, 'type' => $type, 'description' => $desc]
            );
        }

        // Physical Storage Vault Hierarchy: Room -> Cabinet -> Shelf -> Box -> Envelope/Pouch
        $roomA = StorageRoom::firstOrCreate(
            ['code' => 'RM-A'],
            ['name' => 'Vault Room A — Primary DFU Evidence Vault', 'building' => 'NIS HQ Annex', 'floor' => 'Ground Floor', 'capacity' => 2000, 'is_active' => true]
        );
        $roomB = StorageRoom::firstOrCreate(
            ['code' => 'RM-B'],
            ['name' => 'Vault Room B — High-Security & Legal Hold Vault', 'building' => 'NIS HQ Annex', 'floor' => 'Ground Floor', 'capacity' => 1000, 'is_active' => true]
        );

        foreach (['CAB-01' => 'Cabinet 01 (Europe & Americas)', 'CAB-02' => 'Cabinet 02 (Africa & Middle East)', 'CAB-03' => 'Cabinet 03 (Active Cases & General)'] as $cabCode => $cabName) {
            $cab = StorageCabinet::firstOrCreate(
                ['storage_room_id' => $roomA->id, 'code' => $cabCode],
                ['name' => $cabName, 'capacity' => 400, 'is_active' => true]
            );

            foreach (['SHF-01' => 'Shelf 01', 'SHF-02' => 'Shelf 02'] as $shfCode => $shfName) {
                $shelf = StorageShelf::firstOrCreate(
                    ['storage_cabinet_id' => $cab->id, 'code' => $shfCode],
                    ['name' => $shfName, 'capacity' => 100, 'is_active' => true]
                );

                foreach (['BOX-001' => 'Archival Box 001', 'BOX-002' => 'Archival Box 002'] as $boxCode => $boxName) {
                    $box = StorageBox::firstOrCreate(
                        ['storage_shelf_id' => $shelf->id, 'code' => $boxCode],
                        ['name' => $boxName, 'capacity' => 25, 'is_active' => true]
                    );

                    for ($p = 1; $p <= 5; $p++) {
                        $pchCode = 'PCH-'.str_pad((string) $p, 4, '0', STR_PAD_LEFT);
                        StorageEnvelope::firstOrCreate(
                            ['storage_box_id' => $box->id, 'code' => $pchCode],
                            ['label' => "Security Pouch {$pchCode}", 'capacity' => 1, 'is_active' => true]
                        );
                    }
                }
            }
        }

        // Room B Legal Hold storage slots
        $cabB1 = StorageCabinet::firstOrCreate(
            ['storage_room_id' => $roomB->id, 'code' => 'CAB-01'],
            ['name' => 'Legal Hold Secure Cabinet 01', 'capacity' => 200, 'is_active' => true]
        );
        $shfB1 = StorageShelf::firstOrCreate(
            ['storage_cabinet_id' => $cabB1->id, 'code' => 'SHF-01'],
            ['name' => 'Shelf 01 — Court Exhibits', 'capacity' => 50, 'is_active' => true]
        );
        $boxB1 = StorageBox::firstOrCreate(
            ['storage_shelf_id' => $shfB1->id, 'code' => 'BOX-001'],
            ['name' => 'Exhibit Box 001', 'capacity' => 20, 'is_active' => true]
        );
        for ($p = 1; $p <= 10; $p++) {
            $pchCode = 'LH-PCH-'.str_pad((string) $p, 3, '0', STR_PAD_LEFT);
            StorageEnvelope::firstOrCreate(
                ['storage_box_id' => $boxB1->id, 'code' => $pchCode],
                ['label' => "Legal Hold Pouch {$pchCode}", 'capacity' => 1, 'is_active' => true]
            );
        }
    }
}
