<?php

namespace App\Imports;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
// use Illuminate\Support\Facades\Mail;
// use App\Mail\CustomEmail;
use App\Models\User;

class ApplicantsImport
{
    protected $csvData;
    protected $headerMap;
    protected $academicYear;
    protected $imported = 0;
    protected $skipped = 0;
    protected $errors = [];
    protected $columnMappings;
    protected $headerAliases = [];
    protected $applicationDates;

    public function __construct($csvData, $headerMap, $academicYear, $applicationDates = [])
    {
        $this->csvData = $csvData;
        $this->headerMap = $headerMap;
        $this->academicYear = $academicYear;
        $this->applicationDates = $applicationDates;
        $this->initializeColumnMappings();
        $this->initializeHeaderAliases();
    }

    protected function initializeColumnMappings()
    {
        $this->columnMappings = [
            // Personal Information
            'no' => 'no.',
            'batch' => 'batch',
            'status' => 'application status',
            'firstname' => 'first name',
            'middle' => 'middle name',
            'lastname' => 'last name',
            'suffix' => 'suffix',
            'sex' => 'sex',
            'age' => 'age',
            'civil_status' => 'civil status',
            'birthdate' => 'birthdate',
            // 'type' removed
            'classification' => 'classification',
            'skills' => 'skills',

            // Contact & Address Information
            'house_no' => 'house number',
            'barangay' => 'barangay',
            'municipality' => 'municipality',
            'province' => 'province',
            'region' => 'region',
            'postal_code' => 'postal code',
            'phone' => 'phone number',
            'email' => 'email address',
            'socmed' => 'social media',
            'socmed_name' => 'social media name',

            // Family Information
            'gsis_beneficiary' => 'gsis beneficiary', // Full name (will be parsed)
            'gsis_firstname' => 'gsis first name',
            'gsis_middle' => 'gsis middle name',
            'gsis_lastname' => 'gsis last name',
            'gsis_suffix' => 'gsis suffix',
            'gsis_relationship' => 'gsis relationship',
            'beneficiary_status' => 'beneficiary status',
            'mother_firstname' => 'mother first name',
            'mother_middle' => 'mother middle name',
            'mother_lastname' => 'mother last name',
            'mother_suffix' => 'mother suffix',
            'mother_occupation' => 'mother occupation',
            'mother_contact' => 'mother contact',
            'father_firstname' => 'father first name',
            'father_middle' => 'father middle name',
            'father_lastname' => 'father last name',
            'father_suffix' => 'father suffix',
            'father_occupation' => 'father occupation',
            'father_contact' => 'father contact',

            // Education Information
            'elementary_school' => 'elementary school',
            'elementary_degree' => 'elementary degree',
            'elementary_year_lvl' => 'elementary year level',
            'elementary_date_attended' => 'elementary date attended',
            'secondary_school' => 'secondary school',
            'secondary_degree' => 'secondary degree',
            'secondary_year_lvl' => 'secondary year level',
            'secondary_date_attended' => 'secondary date attended',
            'tertiary_school' => 'tertiary school',
            'tertiary_degree' => 'tertiary degree',
            'tertiary_year_lvl' => 'tertiary year level',
            'tertiary_date_attended' => 'tertiary date attended',
            'techvoc_school' => 'technical vocational school',
            'techvoc_degree' => 'technical vocational degree',
            'techvoc_year_lvl' => 'technical vocational year level',
            'techvoc_date_attended' => 'technical vocational date attended',

            // Examination Details
            'exam_status' => 'examination status',
            'examinee' => 'examinee',
            'exam_batch' => 'exam batch',
            'exam_schedule' => 'exam schedule',
            'exam_location' => 'exam location',
            'exam_building' => 'exam building',
            'exam_room' => 'exam room',
            'exam_out_of' => 'exam out of',
            'exam_score' => 'exam score',
            'exam_percentage' => 'exam percentage',
            'exam_results' => 'exam results',

            // Interview Details
            'interview_status' => 'interview status',
            'interviewee' => 'interviewee',
            'interview_batch' => 'interview batch',
            'interview_schedule' => 'interview schedule',
            'interview_location' => 'interview location',
            'interview_out_of' => 'interview out of',
            'interview_score' => 'interview score',
            'interview_percentage' => 'interview percentage',
            'interview_results' => 'interview results',
        ];
    }

    protected function initializeHeaderAliases()
    {
        // Provide flexible header aliases to match various CSV headers
        $this->headerAliases = [
            'house_no' => ['house no', 'house no.', 'house number', 'house #'],
            'postal_code' => ['postal code', 'zipcode', 'zip code'],
            'region' => ['region', 'region code'],
            'beneficiary_status' => ['beneficiary status', 'gsis beneficiary status'],
            'gsis_beneficiary' => ['gsis beneficiary', 'beneficiary', 'gsis name'],
            'gsis_firstname' => ['gsis first name', 'gsis firstname'],
            'gsis_middle' => ['gsis middle name', 'gsis middle', 'gsis middlename'],
            'gsis_lastname' => ['gsis last name', 'gsis lastname'],
            'gsis_suffix' => ['gsis suffix'],
            'gsis_relationship' => ['gsis relationship', 'relationship'],
            'birthdate' => ['birthdate', 'birth date', 'dob', 'date of birth'],
            'exam_schedule' => ['exam schedule', 'exam date', 'exam datetime', 'exam time'],
            'interview_schedule' => ['interview schedule', 'interview date', 'interview datetime', 'interview time'],
        ];
    }

    public function process()
    {
        // Process each row independently (no transaction wrapper)
        foreach ($this->csvData as $rowIndex => $row) {
                try {
                    // Skip empty rows
                    if (empty(array_filter($row))) {
                        continue;
                    }

                    // Extract data from CSV row
                    $email = $this->getCellValue($row, 'email');

                    // Skip if email already exists
                    if (!empty($email) && DB::table('email_tbl')->where('email', $email)->exists()) {
                        $this->skipped++;
                        $this->errors[] = "Row " . ($rowIndex + 2) . ": Email {$email} already exists";
                        continue;
                    }

                    // Create applicant record
                    $this->createApplicantFromCsvRow($row);
                    $this->imported++;

                } catch (\Exception $e) {
                    $this->errors[] = "Row " . ($rowIndex + 2) . ": " . $e->getMessage();
                    $this->skipped++;

                    // If there are too many errors, stop processing but don't rollback
                    if (count($this->errors) >= 50) {
                        $this->errors[] = "Too many errors. Stopping import.";
                        break; // Stop processing but don't throw exception
                    }

                    // Continue processing other rows instead of rolling back
                    continue;
                }
        }

        return [
            'imported' => $this->imported,
            'skipped' => $this->skipped,
            'errors' => $this->errors
        ];
    }

    /**
     * Get cell value from CSV row using header mapping
     */
    private function getCellValue($row, $field, $default = null)
    {
        // Try export header first
        $exportHeader = $this->columnMappings[$field] ?? $field;
        $index = $this->headerMap[strtolower($exportHeader)] ?? null;
        if ($index !== null && isset($row[$index])) {
            $value = trim($row[$index]);
            return empty($value) ? $default : $value;
        }

        // Try field name as fallback
        $index = $this->headerMap[strtolower($field)] ?? null;
        if ($index !== null && isset($row[$index])) {
            $value = trim($row[$index]);
            return empty($value) ? $default : $value;
        }

        // Try header aliases if available
        if (!empty($this->headerAliases[$field])) {
            foreach ($this->headerAliases[$field] as $alias) {
                $aliasIndex = $this->headerMap[strtolower($alias)] ?? null;
                if ($aliasIndex !== null && isset($row[$aliasIndex])) {
                    $value = trim($row[$aliasIndex]);
                    return empty($value) ? $default : $value;
                }
            }
        }

        // Try direct field name match (case insensitive)
        foreach ($this->headerMap as $header => $headerIndex) {
            if (strtolower($header) === strtolower($field)) {
                $value = trim($row[$headerIndex]);
                return empty($value) ? $default : $value;
            }
        }

        return $default;
    }

    /**
     * Get smart batch assignment based on district and current capacity
     */
    private function getSmartBatchAssignment($district)
    {
        // Find application dates for this district
        $districtAppDates = collect($this->applicationDates)->filter(function ($appDate) use ($district) {
            return $appDate['district'] === $district;
        })->sortBy('batch');

        if ($districtAppDates->isEmpty()) {
            throw new \Exception("No open application period found for {$district} district.");
        }

        // Check current applicant count for each batch in this district
        foreach ($districtAppDates as $appDate) {
            $currentCount = DB::table('spes_new_applicant_tbl')
                ->where('spes_batch_id', $appDate['spes_batch_id'])
                ->where('district', $district)
                ->where('batch', $appDate['batch'])
                ->count();

            // Assign to this batch (no more capacity limits)
            return $appDate['batch'];
        }

        // If all batches are full, find the highest batch number and suggest next
        $highestBatch = $districtAppDates->max('batch');
        $nextBatchNumber = $this->getNextBatchNumber($highestBatch);

        throw new \Exception("All batches for {$district} district are full. Current max capacity reached. To add more applicants, please create Batch {$nextBatchNumber} with open application period.");
    }

    /**
     * Get next batch number (e.g., "Batch 1" -> "Batch 2")
     */
    private function getNextBatchNumber($currentBatch)
    {
        if (preg_match('/Batch (\d+)/', $currentBatch, $matches)) {
            $currentNumber = (int) $matches[1];
            return "Batch " . ($currentNumber + 1);
        }
        return "Batch 1";
    }

    /**
     * Create applicant record from CSV row
     */
    private function createApplicantFromCsvRow($row)
    {
        // Personal Information
        $district = $this->getCellValue($row, 'district', '');
        $batch = $this->getSmartBatchAssignment($district);
        $status = $this->getCellValue($row, 'status', 'Pending');
        $firstname = $this->getCellValue($row, 'firstname', '');
        $middle = $this->getCellValue($row, 'middle', '');
        $lastname = $this->getCellValue($row, 'lastname', '');
        $suffix = $this->getCellValue($row, 'suffix', '');
        $sex = $this->getCellValue($row, 'sex', '');
        $age = $this->getCellValue($row, 'age', '');
        $civil_status = $this->getCellValue($row, 'civil_status', '');
        $birthdateRaw = $this->getCellValue($row, 'birthdate', '');
        $birthdate = $this->parseDateToYmd($birthdateRaw);
        $type = '';
        $classification = $this->getCellValue($row, 'classification', '');
        $skills = $this->getCellValue($row, 'skills', '');

        // Contact & Address Information
        $house_no = $this->getCellValue($row, 'house_no', '');
        $barangay = $this->getCellValue($row, 'barangay', '');
        $municipality = $this->getCellValue($row, 'municipality', '');
        $province = $this->getCellValue($row, 'province', '');
        $region = $this->getCellValue($row, 'region', 'Region IV-A');
        $postal_code = $this->getCellValue($row, 'postal_code', '4033');
        $phone = $this->getCellValue($row, 'phone', '');
        $email = $this->getCellValue($row, 'email', '');
        $socmed = $this->getCellValue($row, 'socmed', '');
        $socmed_name = $this->getCellValue($row, 'socmed_name', '');

        // Family Information - try individual fields first, fallback to full name
        $gsis_firstname = $this->getCellValue($row, 'gsis_firstname', '');
        $gsis_middle = $this->getCellValue($row, 'gsis_middle', '');
        $gsis_lastname = $this->getCellValue($row, 'gsis_lastname', '');
        $gsis_suffix = $this->getCellValue($row, 'gsis_suffix', '');
        $gsis_beneficiary = $this->getCellValue($row, 'gsis_beneficiary', '');
        $gsis_relationship = $this->getCellValue($row, 'gsis_relationship', '');
        $beneficiary_status = $this->getCellValue($row, 'beneficiary_status', '');
        $mother_firstname = $this->getCellValue($row, 'mother_firstname', '');
        $mother_middle = $this->getCellValue($row, 'mother_middle', '');
        $mother_lastname = $this->getCellValue($row, 'mother_lastname', '');
        $mother_suffix = $this->getCellValue($row, 'mother_suffix', '');
        $mother_occupation = $this->getCellValue($row, 'mother_occupation', '');
        $mother_contact = $this->getCellValue($row, 'mother_contact', '');
        $father_firstname = $this->getCellValue($row, 'father_firstname', '');
        $father_middle = $this->getCellValue($row, 'father_middle', '');
        $father_lastname = $this->getCellValue($row, 'father_lastname', '');
        $father_suffix = $this->getCellValue($row, 'father_suffix', '');
        $father_occupation = $this->getCellValue($row, 'father_occupation', '');
        $father_contact = $this->getCellValue($row, 'father_contact', '');

        // Education Information
        $elementary_school = $this->getCellValue($row, 'elementary_school', '');
        $elementary_degree = $this->getCellValue($row, 'elementary_degree', '');
        $elementary_year_lvl = $this->getCellValue($row, 'elementary_year_lvl', '');
        $elementary_date_attended = $this->getCellValue($row, 'elementary_date_attended', '');
        $secondary_school = $this->getCellValue($row, 'secondary_school', '');
        $secondary_degree = $this->getCellValue($row, 'secondary_degree', '');
        $secondary_year_lvl = $this->getCellValue($row, 'secondary_year_lvl', '');
        $secondary_date_attended = $this->getCellValue($row, 'secondary_date_attended', '');
        $tertiary_school = $this->getCellValue($row, 'tertiary_school', '');
        $tertiary_degree = $this->getCellValue($row, 'tertiary_degree', '');
        $tertiary_year_lvl = $this->getCellValue($row, 'tertiary_year_lvl', '');
        $tertiary_date_attended = $this->getCellValue($row, 'tertiary_date_attended', '');
        $techvoc_school = $this->getCellValue($row, 'techvoc_school', '');
        $techvoc_degree = $this->getCellValue($row, 'techvoc_degree', '');
        $techvoc_year_lvl = $this->getCellValue($row, 'techvoc_year_lvl', '');
        $techvoc_date_attended = $this->getCellValue($row, 'techvoc_date_attended', '');

        // Examination Details
        $exam_status = $this->getCellValue($row, 'exam_status', 'Pending');
        $exam_batch = $this->getCellValue($row, 'exam_batch', '');
        $examinee = $this->getCellValue($row, 'examinee', '');
        $exam_schedule_raw = $this->getCellValue($row, 'exam_schedule', '');
        $exam_schedule = $this->parseDateTime($exam_schedule_raw);
        $exam_location = $this->getCellValue($row, 'exam_location', '');
        $exam_building = $this->getCellValue($row, 'exam_building', '');
        $exam_room = $this->getCellValue($row, 'exam_room', '');
        $exam_results = $this->getCellValue($row, 'exam_results', '');

        // Interview Details
        $interview_status = $this->getCellValue($row, 'interview_status', 'Pending');
        $interview_batch = $this->getCellValue($row, 'interview_batch', '');
        $interviewee = $this->getCellValue($row, 'interviewee', '');
        $interview_schedule_raw = $this->getCellValue($row, 'interview_schedule', '');
        $interview_schedule = $this->parseDateTime($interview_schedule_raw);
        $interview_location = $this->getCellValue($row, 'interview_location', '');
        $interview_results = $this->getCellValue($row, 'interview_results', '');

        // Validate required fields as specified
        $missingFields = [];

        // Required Personal Information
        if (empty($district))
            $missingFields[] = 'District';
        if (empty($firstname))
            $missingFields[] = 'First Name';
        if (empty($lastname))
            $missingFields[] = 'Last Name';
        if (empty($sex))
            $missingFields[] = 'Sex';
        if (empty($age))
            $missingFields[] = 'Age';
        if (empty($civil_status))
            $missingFields[] = 'Civil Status';
        if (empty($birthdate))
            $missingFields[] = 'Birthdate';
        // 'type' is no longer required
        if (empty($classification))
            $missingFields[] = 'Classification';
        // Skills optional

        // Required Contact & Address Information
        if (empty($house_no))
            $missingFields[] = 'House Number';
        if (empty($barangay))
            $missingFields[] = 'Barangay';
        if (empty($municipality))
            $missingFields[] = 'Municipality';
        if (empty($province))
            $missingFields[] = 'Province';
        // Region and Postal Code have defaults
        if (empty($phone))
            $missingFields[] = 'Phone Number';
        if (empty($email))
            $missingFields[] = 'Email Address';
        if (empty($socmed))
            $missingFields[] = 'Social Media';
        if (empty($socmed_name))
            $missingFields[] = 'Social Media Name';

        // Required Family Information
        if (empty($gsis_beneficiary))
            $missingFields[] = 'GSIS Beneficiary';
        if (empty($gsis_relationship))
            $missingFields[] = 'GSIS Relationship';
        // Map Beneficiary Status from GSIS Beneficiary if empty
        if (empty($beneficiary_status)) {
            $beneficiary_status = $gsis_beneficiary;
        }
        if (empty($mother_firstname))
            $missingFields[] = 'Mother First Name';
        if (empty($mother_lastname))
            $missingFields[] = 'Mother Last Name';
        if (empty($mother_occupation))
            $missingFields[] = 'Mother Occupation';
        if (empty($mother_contact))
            $missingFields[] = 'Mother Contact';
        if (empty($father_firstname))
            $missingFields[] = 'Father First Name';
        if (empty($father_lastname))
            $missingFields[] = 'Father Last Name';
        if (empty($father_occupation))
            $missingFields[] = 'Father Occupation';
        if (empty($father_contact))
            $missingFields[] = 'Father Contact';

        // Required Education Information (Elementary & Secondary)
        if (empty($elementary_school))
            $missingFields[] = 'Elementary School';
        if (empty($elementary_degree))
            $missingFields[] = 'Elementary Degree';
        if (empty($elementary_year_lvl))
            $missingFields[] = 'Elementary Year Level';
        if (empty($elementary_date_attended))
            $missingFields[] = 'Elementary Date Attended';
        if (empty($secondary_school))
            $missingFields[] = 'Secondary School';
        if (empty($secondary_degree))
            $missingFields[] = 'Secondary Degree';
        if (empty($secondary_year_lvl))
            $missingFields[] = 'Secondary Year Level';
        if (empty($secondary_date_attended))
            $missingFields[] = 'Secondary Date Attended';

        // Required Exam & Interview Status (only status required)
        // Exam/Interview Status default to Pending

        if (!empty($missingFields)) {
            throw new \Exception('Required fields missing: ' . implode(', ', $missingFields));
        }

        // Extract age as number
        if ($age) {
            $age = (int) preg_replace('/[^0-9]/', '', $age);
        }

        // Scores/percentages removed from schema; nothing to clean

        // Parse GSIS beneficiary name into parts if individual fields not provided
        if (empty($gsis_firstname) && empty($gsis_lastname) && !empty($gsis_beneficiary)) {
            $gsisParts = $this->parseFullName($gsis_beneficiary);
            $gsis_firstname = $gsisParts['firstname'];
            $gsis_middle = $gsisParts['middle'];
            $gsis_lastname = $gsisParts['lastname'];
            $gsis_suffix = $gsisParts['suffix'];
        }

        // GSIS Information - new structure (no timestamps in migration)
        $gsisId = DB::table('gsis_tbl')->insertGetId([
            'firstname' => $gsis_firstname,
            'middle' => $gsis_middle,
            'lastname' => $gsis_lastname,
            'suffix' => $gsis_suffix,
            'relationship' => $gsis_relationship,
        ]);

        // Personal Information - no gsis_id here anymore (no timestamps in migration)
        $personalId = DB::table('personal_info_tbl')->insertGetId([
            'profile_pic' => null,
            'firstname' => $firstname,
            'middle' => $middle ?: null,
            'lastname' => $lastname,
            'suffix' => $suffix ?: null,
            'sex' => $sex,
            'birthdate' => $birthdate,
            'birthplace' => 'Bay Laguna',
            'age' => $age,
            'citizenship' => 'Filipino',
            'civil_status' => $civil_status,
        ]);

        // Elementary Information (no timestamps in migration)
        $elementaryId = DB::table('elementary_info_tbl')->insertGetId([
            'school' => $elementary_school,
            'degree' => $elementary_degree,
            'year_lvl' => $elementary_year_lvl,
            'date_attended' => $elementary_date_attended,
        ]);

        // Secondary Information (no timestamps in migration)
        $secondaryId = DB::table('secondary_info_tbl')->insertGetId([
            'school' => $secondary_school,
            'degree' => $secondary_degree,
            'year_lvl' => $secondary_year_lvl,
            'date_attended' => $secondary_date_attended,
        ]);

        // Tertiary Information (no timestamps in migration)
        $tertiaryId = DB::table('tertiary_info_tbl')->insertGetId([
            'school' => $tertiary_school ?: null,
            'degree' => $tertiary_degree ?: null,
            'year_lvl' => $tertiary_year_lvl ?: null,
            'date_attended' => $tertiary_date_attended ?: null,
        ]);

        // Technical Vocational Information (no timestamps in migration)
        $techvocId = DB::table('techvoc_info_tbl')->insertGetId([
            'school' => $techvoc_school ?: null,
            'degree' => $techvoc_degree ?: null,
            'year_lvl' => $techvoc_year_lvl ?: null,
            'date_attended' => $techvoc_date_attended ?: null,
        ]);

        // Education Information (no timestamps in migration)
        $educationId = DB::table('education_info_tbl')->insertGetId([
            'elementary_id' => $elementaryId,
            'secondary_id' => $secondaryId,
            'tertiary_id' => $tertiaryId,
            'techvoc_id' => $techvocId,
        ]);

        // Mother Information (no timestamps in migration)
        $motherId = DB::table('mother_info_tbl')->insertGetId([
            'firstname' => $mother_firstname,
            'middle' => $mother_middle ?: null,
            'lastname' => $mother_lastname,
            'suffix' => $mother_suffix ?: null,
            'occupation' => $mother_occupation,
            'contact' => $mother_contact,
        ]);

        // Father Information (no timestamps in migration)
        $fatherId = DB::table('father_info_tbl')->insertGetId([
            'firstname' => $father_firstname,
            'middle' => $father_middle ?: null,
            'lastname' => $father_lastname,
            'suffix' => $father_suffix ?: null,
            'occupation' => $father_occupation,
            'contact' => $father_contact,
        ]);

        // Beneficiary Information - now includes gsis_id (no timestamps in migration)
        $beneficiaryId = DB::table('beneficiary_info_tbl')->insertGetId([
            'gsis_id' => $gsisId,
            'father_id' => $fatherId,
            'mother_id' => $motherId,
            'beneficiary_status' => $beneficiary_status,
        ]);

        // Create or fetch user account BEFORE spes_info (user_id is required)
        $userId = $this->createOrFetchUser($email, $firstname, $lastname);

        // SPES Information
        $spesInfoId = DB::table('spes_info_tbl')->insertGetId([
            'user_id' => $userId,
            'personal_id' => $personalId,
            'beneficiary_id' => $beneficiaryId,
            'education_id' => $educationId,
            'student_type' => 'Student',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Get SPES batch ID first (needed for applicant)
        $spesBatchId = DB::table('spes_batch_tbl')
            ->where('spes_batch', $this->academicYear)
            ->value('spes_batch_id');

        if (!$spesBatchId) {
            throw new \Exception("SPES batch {$this->academicYear} not found");
        }

        // Get the application date info for this district and batch
        $applicationDateInfo = collect($this->applicationDates)->first(function ($appDate) use ($district, $batch) {
            return $appDate['district'] === $district && $appDate['batch'] === $batch;
        });

        if (!$applicationDateInfo) {
            throw new \Exception("Application date not found for {$district} district, {$batch}");
        }

        // Email Information (no timestamps in migration, has status)
        DB::table('email_tbl')->insert([
            'spes_info_id' => $spesInfoId,
            'email' => $email,
            'email_verified_at' => now(),
            'status' => 'Active',
        ]);

        // Phone Information (no timestamps in migration, has status)
        DB::table('contact_tbl')->insert([
            'spes_info_id' => $spesInfoId,
            'phone' => $phone,
            'status' => 'Active',
        ]);

        // Skills Information (no timestamps in migration)
        DB::table('skills_tbl')->insert([
            'spes_info_id' => $spesInfoId,
            'skill' => $skills ?: 'None',
        ]);

        // Social Media Information (no timestamps in migration, has status)
        DB::table('socmed_tbl')->insert([
            'spes_info_id' => $spesInfoId,
            'socmed' => $socmed ?: 'Facebook',
            'socmed_name' => $socmed_name,
            'status' => 'Active',
        ]);

        // Address Information (no timestamps, no district in migration)
        DB::table('address_tbl')->insert([
            'spes_info_id' => $spesInfoId,
            'address_type' => 'Present',
            'house_no' => $house_no,
            'barangay' => $barangay,
            'municipality' => $municipality,
            'province' => $province,
            'region' => $region,
            'postal_code' => $postal_code,
            'country' => 'Philippines',
        ]);

        // Applicant Information
        $applicantId = DB::table('spes_new_applicant_tbl')->insertGetId([
            'spes_info_id' => $spesInfoId,
            'requirement_status' => 'Pending',
            'exam_status' => $exam_status,
            'interview_status' => $interview_status,
            'classification' => $classification,
            'spes_batch_id' => $spesBatchId,
            'batch' => $batch,
            'district' => $district,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $batchTitle = (string) (DB::table('spes_batch_tbl')->where('spes_batch_id', $spesBatchId)->value('spes_batch') ?? '');
            if ($batchTitle !== '') {
                $groupTitle = 'Application For ' . $district . ' - ' . $batchTitle;
                $conversationId = DB::table('chat_conversation_tbl')
                    ->where('type', 'group')
                    ->where('title', $groupTitle)
                    ->value('conversation_id');

                if ($conversationId) {
                    $row = [
                        'conversation_id' => (int) $conversationId,
                        'user_id' => (int) $userId,
                        'last_read_message_id' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    if (\Illuminate\Support\Facades\Schema::hasColumn('chat_participant_tbl', 'archived_at')) {
                        $row['archived_at'] = null;
                    }
                    DB::table('chat_participant_tbl')->insertOrIgnore([$row]);
                }
            }
        } catch (\Exception $e) {
        }

        // Examination Information
        $examId = DB::table('spes_exam_tbl')->insertGetId([
            'applicant_id' => $applicantId,
            'examinee' => $examinee ?: null,
            'exam_batch' => $exam_batch ?: null,
            'exam_schedule' => $exam_schedule ?: null,
            'exam_location' => $exam_location ?: null,
            'exam_building' => $exam_building ?: null,
            'exam_room' => $exam_room ?: null,
            'results' => $exam_results ?: 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Interview Information
        $interviewId = DB::table('spes_interview_tbl')->insertGetId([
            'applicant_id' => $applicantId,
            'interviewee' => $interviewee ?: null,
            'interview_batch' => $interview_batch ?: null,
            'interview_schedule' => $interview_schedule ?: null,
            'interview_location' => $interview_location ?: null,
            'results' => $interview_results ?: 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createOrFetchUser(string $email, string $firstname, string $lastname): int
    {
        $existing = User::where('email', $email)->first();
        if ($existing) {
            return (int) $existing->user_id;
        }

        // Generate strong random password
        $password = $this->generateStrongPassword();

        $user = User::create([
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'Applicant',
            'status' => 'Active',
            'email_verified_at' => now(),
        ]);

        // Temporarily disable sending emails during import as requested

        return (int) $user->user_id;
    }

    /**
     * Parse full name into parts
     */
    private function parseFullName($fullName)
    {
        $parts = explode(' ', trim($fullName));
        $firstname = $parts[0] ?? '';
        $middle = isset($parts[2]) ? $parts[1] : null;
        $lastname = isset($parts[2]) ? $parts[2] : ($parts[1] ?? '');
        $suffix = isset($parts[3]) ? $parts[3] : null;

        return [
            'firstname' => $firstname,
            'middle' => $middle,
            'lastname' => $lastname,
            'suffix' => $suffix,
        ];
    }


    private function generateStrongPassword(int $length = 12): string
    {
        $lower = 'abcdefghjkmnpqrstuvwxyz';
        $upper = 'ABCDEFGHJKMNPQRSTUVWXYZ';
        $digits = '23456789';
        $symbols = '@#$%&*?';

        $all = $lower . $upper . $digits . $symbols;

        $password = '';
        // Ensure complexity
        $password .= $lower[random_int(0, strlen($lower) - 1)];
        $password .= $upper[random_int(0, strlen($upper) - 1)];
        $password .= $digits[random_int(0, strlen($digits) - 1)];
        $password .= $symbols[random_int(0, strlen($symbols) - 1)];

        for ($i = strlen($password); $i < $length; $i++) {
            $password .= $all[random_int(0, strlen($all) - 1)];
        }

        return str_shuffle($password);
    }

    private function parseDateToYmd($value)
    {
        if (!$value)
            return null;

        // If already Y-m-d
        $ts = strtotime($value);
        if ($ts !== false) {
            return date('Y-m-d', $ts);
        }

        // Try Carbon flexible parsing
        try {
            $dt = \Carbon\Carbon::parse($value);
            return $dt->format('Y-m-d');
        } catch (\Throwable $e) {
            // Try common formats explicitly
            $formats = ['m-d-Y', 'm/d/Y', 'd-m-Y', 'd/m/Y', 'Y/m/d', 'Y-m-d'];
            foreach ($formats as $format) {
                $dt = \DateTime::createFromFormat($format, $value);
                if ($dt) {
                    return $dt->format('Y-m-d');
                }
            }
        }
        return null;
    }

    private function parseDateTime($value)
    {
        if (!$value)
            return null;

        // Accept many inputs and normalize
        try {
            $dt = \Carbon\Carbon::parse($value);
            return $dt->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            $formats = [
                'm-d-Y H:i',
                'm/d/Y H:i',
                'd-m-Y H:i',
                'd/m/Y H:i',
                'm-d-Y H:i:s',
                'm/d/Y H:i:s',
                'd-m-Y H:i:s',
                'd/m/Y H:i:s',
                'Y-m-d H:i',
                'Y-m-d H:i:s',
                'Y/m/d H:i',
                'Y/m/d H:i:s',
                'm-d-Y',
                'm/d/Y',
                'd-m-Y',
                'd/m/Y',
                'Y-m-d',
                'Y/m/d'
            ];
            foreach ($formats as $format) {
                $dt = \DateTime::createFromFormat($format, $value);
                if ($dt) {
                    // If only date provided, default time to 00:00:00
                    if (strpos($format, 'H') === false) {
                        return $dt->format('Y-m-d') . ' 00:00:00';
                    }
                    return $dt->format('Y-m-d H:i:s');
                }
            }
        }
        return null;
    }
}
