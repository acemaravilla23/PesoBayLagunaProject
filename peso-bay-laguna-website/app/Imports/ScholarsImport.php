<?php

namespace App\Imports;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class ScholarsImport
{
    protected $data;
    protected $headerMap;
    protected $academicYear;
    protected $imported = 0;
    protected $skipped = 0;
    protected $errors = [];
    protected $columnMappings;
    protected $userInputs;

    public function __construct($data, $headerMap, $userInputs = [], $academicYear = null)
    {
        $this->data = $data;
        $this->headerMap = $headerMap;
        $this->userInputs = $userInputs;
        $this->academicYear = $academicYear;
        $this->initializeColumnMappings();
    }

    protected function initializeColumnMappings()
    {
        $this->columnMappings = [
            // Personal Information
            'no' => 'no.',
            'spes_id' => 'spes id',
            'spes_id_no' => 'spes id no.',
            'classification' => 'classification',
            'lastname' => 'last name',
            'firstname' => 'first name',
            'middle' => 'middle name',
            'suffix' => 'suffix',
            'sex' => 'sex',
            'age' => 'age',
            'civil_status' => 'civil status',
            'birthdate' => 'birthdate',
            'skills' => 'skills',

            // Availment
            'availment_number' => 'availment number',
            'availment_from' => 'availment from',
            'availment_to' => 'availment to',
            'availment_type' => 'availment type',
            'status' => 'status',
            'allowance' => 'allowance amount',
            'payment_status' => 'payment status',

            // Contact & Address Information
            'house_no' => 'house no.',
            'barangay' => 'barangay',
            'municipality' => 'municipality',
            'province' => 'province',
            'district' => 'district',
            'region' => 'region',
            'postal_code' => 'postal code',
            'phone' => 'phone number',
            'email' => 'email address',
            'socmed' => 'social media',
            'socmed_name' => 'social media name',

            // Family Information
            'name' => 'gsis beneficiary',
            'relationship' => 'gsis relationship',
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
        ];
    }

    public function process()
    {
        // Validate required user inputs
        $requiredInputs = ['status', 'availment_number', 'availment_type', 'availment_from', 'availment_to'];
        $missingInputs = [];
        foreach ($requiredInputs as $input) {
            if (!isset($this->userInputs[$input]) || empty($this->userInputs[$input])) {
                $missingInputs[] = $input;
            }
        }
        if (!empty($missingInputs)) {
            throw new \Exception('Required user inputs missing: ' . implode(', ', $missingInputs));
        }

        // Validate availment dates against academic year
        $this->validateAvailmentDates();

        // Wrap the entire processing in a single transaction
        return DB::transaction(function () {
            foreach ($this->data as $rowIndex => $row) {
                try {
                    // Skip empty rows
                    if (empty(array_filter($row))) {
                        continue;
                    }

                    // Extract data from CSV row
                    $email = $this->getCellValue($row, 'email');

                    // Skip if email already exists
                    if (!empty($email) && DB::table('scholar_email_tbl')->where('email', $email)->exists()) {
                        $this->skipped++;
                        $this->errors[] = "Row " . ($rowIndex + 2) . ": Email {$email} already exists";
                        continue;
                    }

                    // Create scholar record
                    $this->createScholarFromCsvRow($row);
                    $this->imported++;

                } catch (\Exception $e) {
                    $this->errors[] = "Row " . ($rowIndex + 2) . ": " . $e->getMessage();
                    $this->skipped++;

                    // If there are errors, throw an exception to rollback the entire transaction
                    if (count($this->errors) >= 50) {
                        $this->errors[] = "Too many errors. Stopping import.";
                        throw new \Exception("Import failed with too many errors");
                    }

                    // Throw the exception to rollback all changes
                    throw $e;
                }
            }

            return [
                'imported' => $this->imported,
                'skipped' => $this->skipped,
                'errors' => $this->errors
            ];
        });
    }

    /**
     * Validate and clean suffix value for ENUM columns
     */
    private function cleanSuffixValue($suffix)
    {
        if (empty($suffix) || trim($suffix) === '') {
            return null;
        }

        $suffix = trim($suffix);
        $allowedSuffixes = ['Jr', 'Sr', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'];

        // For father/mother, they also allow 'None'
        $allowedSuffixesWithNone = array_merge(['None'], $allowedSuffixes);

        // Check if suffix is valid
        if (in_array($suffix, $allowedSuffixesWithNone)) {
            return $suffix;
        }

        // If not valid, return null
        return null;
    }

    /**
     * Validate and format date value
     */
    private function formatDateValue($dateValue, $required = false, $defaultDate = null)
    {
        // If empty or N/A
        if (empty($dateValue) || trim($dateValue) === '' || trim($dateValue) === 'N/A') {
            if ($required) {
                return $defaultDate ?: '2020-01-01'; // Default date for required fields
            } else {
                return null; // NULL for optional fields
            }
        }

        // Try to parse and format the date
        try {
            $date = trim($dateValue);

            // If it's already in a date-like format, try to parse it
            if (strtotime($date) !== false) {
                return date('Y-m-d', strtotime($date));
            }

            // If it looks like a year range (e.g., "2016-2020"), take the end year
            if (preg_match('/^\d{4}-\d{4}$/', $date)) {
                $years = explode('-', $date);
                return $years[1] . '-06-01'; // Use June 1st of the end year
            }

            // If it's just a year, use June 1st of that year
            if (preg_match('/^\d{4}$/', $date)) {
                return $date . '-06-01';
            }

            // If required and we can't parse it, use default
            if ($required) {
                return $defaultDate ?: '2020-01-01';
            }

            return null;

        } catch (\Exception $e) {
            if ($required) {
                return $defaultDate ?: '2020-01-01';
            }
            return null;
        }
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
     * Create scholar record from CSV row
     * Note: This is a simplified version for demo purposes
     * In a real implementation, you'd want to handle the complex database structure
     */
    private function createScholarFromCsvRow($row)
    {
        // Personal Information
        $spes_id = $this->getCellValue($row, 'spes_id', '');
        $spes_id_no = $this->getCellValue($row, 'spes_id_no', '');
        $classification = $this->getCellValue($row, 'classification', '');
        $firstname = $this->getCellValue($row, 'firstname', '');
        $middle = $this->getCellValue($row, 'middle', '');
        $lastname = $this->getCellValue($row, 'lastname', '');
        $suffix = $this->getCellValue($row, 'suffix', '');
        $sex = $this->getCellValue($row, 'sex', '');
        $age = $this->getCellValue($row, 'age', '');
        $civil_status = $this->getCellValue($row, 'civil_status', '');
        $birthdate = $this->getCellValue($row, 'birthdate', '');
        $skills = $this->getCellValue($row, 'skills', '');

        // Availment Information - Use user inputs instead of file data
        $availment_number = $this->userInputs['availment_number'];
        $availment_from = $this->userInputs['availment_from'];
        $availment_to = $this->userInputs['availment_to'];
        $availment_type = $this->userInputs['availment_type'];
        $status = $this->userInputs['status'];
        $allowance = $this->getCellValue($row, 'allowance', '0'); // Default to 0 if not provided
        $payment_status = $this->getCellValue($row, 'payment_status', 'Pending'); // Default to Pending if not provided

        // Contact & Address Information
        $house_no = $this->getCellValue($row, 'house_no', '');
        $barangay = $this->getCellValue($row, 'barangay', '');
        $municipality = $this->getCellValue($row, 'municipality', '');
        $province = $this->getCellValue($row, 'province', '');
        $district = $this->getCellValue($row, 'district', '');
        $region = $this->getCellValue($row, 'region', 'Region IV-A');
        $postal_code = $this->getCellValue($row, 'postal_code', '4033');
        $phone = $this->getCellValue($row, 'phone', '');
        $email = $this->getCellValue($row, 'email', '');
        $socmed = $this->getCellValue($row, 'socmed', '');
        $socmed_name = $this->getCellValue($row, 'socmed_name', '');

        // Family Information
        $gsis_beneficiary = $this->getCellValue($row, 'name', '');
        $gsis_relationship = $this->getCellValue($row, 'relationship', '');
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

        // Validate required fields
        $missingFields = [];

        // Required Personal Information
        if (empty($firstname))
            $missingFields[] = 'First Name';
        if (empty($lastname))
            $missingFields[] = 'Last Name';
        if (empty($sex))
            $missingFields[] = 'Sex';
        if (empty($age))
            $missingFields[] = 'Age';
        if (empty($birthdate))
            $missingFields[] = 'Birthdate';
        if (empty($civil_status))
            $missingFields[] = 'Civil Status';
        if (empty($classification))
            $missingFields[] = 'Classification';

        // Required Address Information
        if (empty($house_no))
            $missingFields[] = 'House Number';
        if (empty($barangay))
            $missingFields[] = 'Barangay';
        if (empty($municipality))
            $missingFields[] = 'Municipality';
        if (empty($province))
            $missingFields[] = 'Province';
        if (empty($district))
            $missingFields[] = 'District';
        if (empty($region))
            $missingFields[] = 'Region';
        if (empty($postal_code))
            $missingFields[] = 'Postal Code';

        // Required Contact Information
        if (empty($phone))
            $missingFields[] = 'Phone Number';
        if (empty($email))
            $missingFields[] = 'Email Address';

        // Required Family Information
        if (empty($gsis_beneficiary))
            $missingFields[] = 'GSIS Beneficiary';
        if (empty($gsis_relationship))
            $missingFields[] = 'GSIS Relationship';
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

        // Required Availment Information
        if (empty($availment_number))
            $missingFields[] = 'Availment Number';
        // Note: Status defaults to 'Ongoing' if not provided, so no validation needed

        if (!empty($missingFields)) {
            throw new \Exception('Required fields missing: ' . implode(', ', $missingFields));
        }

        // Extract age as number
        $ageNumber = preg_replace('/[^0-9]/', '', $age);

        // Convert birthdate to proper format
        $birthdateFormatted = $this->formatDateValue($birthdate, true, '2000-01-01');

        // Set default values for missing optional fields
        $batch = date('Y'); // Default to current year
        $academic_year = $this->academicYear ?: (date('Y') . '-' . (date('Y') + 1)); // Use provided academic year or default to current
        $country = 'Philippines';

        // Start database transaction for this scholar
        return DB::transaction(function () use ($spes_id, $spes_id_no, $classification, $firstname, $middle, $lastname, $suffix, $sex, $ageNumber, $civil_status, $birthdateFormatted, $skills, $availment_number, $availment_from, $availment_to, $availment_type, $status, $house_no, $barangay, $municipality, $province, $region, $district, $postal_code, $phone, $email, $socmed, $socmed_name, $gsis_beneficiary, $gsis_relationship, $mother_firstname, $mother_middle, $mother_lastname, $mother_suffix, $mother_occupation, $mother_contact, $father_firstname, $father_middle, $father_lastname, $father_suffix, $father_occupation, $father_contact, $elementary_school, $elementary_degree, $elementary_year_lvl, $elementary_date_attended, $secondary_school, $secondary_degree, $secondary_year_lvl, $secondary_date_attended, $tertiary_school, $tertiary_degree, $tertiary_year_lvl, $tertiary_date_attended, $techvoc_school, $techvoc_degree, $techvoc_year_lvl, $techvoc_date_attended, $batch, $academic_year, $country) {

            // Get ongoing academic year
            $ongoingAcademicYear = DB::table('academic_year_tbl')
                ->where('status', 'Ongoing')
                ->orderBy('created_at', 'desc')
                ->first();

            if (!$ongoingAcademicYear) {
                throw new \Exception('No ongoing academic year found');
            }

            // 1. Create GSIS record
            $gsisId = DB::table('scholar_gsis_tbl')->insertGetId([
                'name' => $gsis_beneficiary,
                'relationship' => $gsis_relationship
            ]);

            // 2. Create Personal Info record
            $personalId = DB::table('scholar_personal_info_tbl')->insertGetId([
                'firstname' => $firstname,
                'middle' => $middle,
                'lastname' => $lastname,
                'suffix' => $this->cleanSuffixValue($suffix),
                'gsis_id' => $gsisId,
                'sex' => $sex,
                'birthdate' => $birthdateFormatted,
                'age' => $ageNumber,
                'civil_status' => $civil_status
            ]);

            // 3. Create Father Info record
            $fatherId = DB::table('father_info_tbl')->insertGetId([
                'firstname' => $father_firstname,
                'middle' => $father_middle,
                'lastname' => $father_lastname,
                'suffix' => $this->cleanSuffixValue($father_suffix),
                'occupation' => $father_occupation,
                'contact' => $father_contact
            ]);

            // 4. Create Mother Info record
            $motherId = DB::table('mother_info_tbl')->insertGetId([
                'firstname' => $mother_firstname,
                'middle' => $mother_middle,
                'lastname' => $mother_lastname,
                'suffix' => $this->cleanSuffixValue($mother_suffix),
                'occupation' => $mother_occupation,
                'contact' => $mother_contact
            ]);

            // 5. Create Beneficiary Info record
            $beneficiaryId = DB::table('scholar_beneficiary_info_tbl')->insertGetId([
                'father_id' => $fatherId,
                'mother_id' => $motherId,
                'beneficiary_status' => 'Local' // Default status
            ]);

            // 6. Create Education records
            $elementaryId = DB::table('elementary_info_tbl')->insertGetId([
                'school' => $elementary_school ?: 'N/A',
                'degree' => $elementary_degree ?: 'Elementary Graduate',
                'year_lvl' => $elementary_year_lvl ?: 'Graduated',
                'date_attended' => $this->formatDateValue($elementary_date_attended, true, '2016-06-01')
            ]);

            $secondaryId = DB::table('secondary_info_tbl')->insertGetId([
                'school' => $secondary_school ?: 'N/A',
                'degree' => $secondary_degree ?: 'High School Graduate',
                'year_lvl' => $secondary_year_lvl ?: 'Graduated',
                'date_attended' => $this->formatDateValue($secondary_date_attended, true, '2020-06-01')
            ]);

            $tertiaryId = DB::table('tertiary_info_tbl')->insertGetId([
                'school' => $tertiary_school ?: 'N/A',
                'degree' => $tertiary_degree ?: 'N/A',
                'year_lvl' => $tertiary_year_lvl ?: 'N/A',
                'date_attended' => $this->formatDateValue($tertiary_date_attended, false)
            ]);

            $techvocId = DB::table('techvoc_info_tbl')->insertGetId([
                'school' => $techvoc_school ?: 'N/A',
                'degree' => $techvoc_degree ?: 'N/A',
                'year_lvl' => $techvoc_year_lvl ?: 'N/A',
                'date_attended' => $this->formatDateValue($techvoc_date_attended, false)
            ]);

            // 7. Create Education Info record
            $educationId = DB::table('scholar_education_info_tbl')->insertGetId([
                'elementary_id' => $elementaryId,
                'secondary_id' => $secondaryId,
                'tertiary_id' => $tertiaryId,
                'techvoc_id' => $techvocId
            ]);

            // 8. Create or fetch user account BEFORE scholar_info (user_id is required)
            $userId = $this->createOrFetchUser($email, $firstname, $lastname);

            // 9. Create main Scholar Info record
            $scholarInfoId = DB::table('scholar_info_tbl')->insertGetId([
                'user_id' => $userId,
                'personal_id' => $personalId,
                'beneficiary_id' => $beneficiaryId,
                'education_id' => $educationId,
                'student_type' => 'Student', // Default value
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // 10. Create main Scholar record
            $scholarId = DB::table('scholar_tbl')->insertGetId([
                'user_id' => $userId,
                'scholar_info_id' => $scholarInfoId,
                'spes_id_no' => $spes_id_no,
                'spes_batch' => $spes_id,
                'classification' => $classification,
                'status' => 'Ongoing', // Default to Ongoing
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // 11. Create Address record
            DB::table('scholar_address_tbl')->insert([
                'scholar_info_id' => $scholarInfoId,
                'address_type' => 'Present',
                'house_no' => $house_no,
                'barangay' => $barangay,
                'municipality' => $municipality,
                'province' => $province,
                'district' => $district,
                'region' => $region,
                'postal_code' => $postal_code,
                'country' => $country
            ]);

            // 12. Create Contact record
            DB::table('scholar_contact_tbl')->insert([
                'scholar_info_id' => $scholarInfoId,
                'phone' => $phone,
                'status' => 'Active'
            ]);

            // 13. Create Email record
            DB::table('scholar_email_tbl')->insert([
                'scholar_info_id' => $scholarInfoId,
                'email' => $email,
                'status' => 'Active'
            ]);

            // 14. Create Social Media record
            DB::table('scholar_socmed_tbl')->insert([
                'scholar_info_id' => $scholarInfoId,
                'socmed' => $socmed,
                'socmed_name' => $socmed_name,
                'status' => 'Active'
            ]);

            // 15. Create Skills record
            DB::table('scholar_skills_tbl')->insert([
                'scholar_info_id' => $scholarInfoId,
                'skill' => $skills
            ]);

            // 16. Create Availment records based on availment number
            $availmentFromDate = $this->formatDateValue($availment_from, true, date('Y-m-d'));
            // Ensure availment_to is exactly one year after availment_from
            $availmentToDate = $this->formatDateValue($availment_to, true, date('Y-m-d', strtotime($availmentFromDate . ' +1 year')));

            // Validate availment number based on classification
            $validAvailments = $this->getValidAvailmentsForClassification($availment_type);
            if (!in_array($availment_number, $validAvailments)) {
                throw new \Exception("Invalid availment number '{$availment_number}' for classification '{$availment_type}'. Valid options: " . implode(', ', $validAvailments));
            }

            // Always create a 1st availment record (required by spes_availment_tbl)
            $firstAvailmentId = DB::table('1st_availment_tbl')->insertGetId([
                'scholar_id' => $scholarId,
                'academic_year_id' => $ongoingAcademicYear->academic_year_id,
                'avail_from' => $availmentFromDate,
                'avail_to' => $availmentToDate,
                'status' => $availment_number === '1st Availment' ? $status : 'Completed', // If importing 2nd/3rd/4th, mark 1st as completed
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Create the specific availment record if it's not 1st
            $currentAvailmentId = $firstAvailmentId;
            if ($availment_number !== '1st Availment') {
                $availmentTable = strtolower(str_replace(' ', '_', $availment_number)) . '_tbl';
                $currentAvailmentId = DB::table($availmentTable)->insertGetId([
                    'scholar_id' => $scholarId,
                    'academic_year_id' => $ongoingAcademicYear->academic_year_id,
                    'avail_from' => $availmentFromDate,
                    'avail_to' => $availmentToDate,
                    'status' => $status,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            // Create spes_availment_tbl record with all required fields
            $spesAvailmentData = [
                'scholar_id' => $scholarId,
                'classification' => $availment_type,
                '1st_availment_id' => $firstAvailmentId,
                '1st_availment_status' => $availment_number === '1st Availment' ? $status : 'Completed',
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now()
            ];

            // Set the appropriate availment field based on availment number
            if ($availment_number === '2nd Availment') {
                $spesAvailmentData['2nd_availment_id'] = $currentAvailmentId;
                $spesAvailmentData['2nd_availment_status'] = $status;
            } elseif ($availment_number === '3rd Availment') {
                $spesAvailmentData['2nd_availment_id'] = $currentAvailmentId; // Placeholder for 2nd
                $spesAvailmentData['2nd_availment_status'] = 'Completed';
                $spesAvailmentData['3rd_availment_id'] = $currentAvailmentId;
                $spesAvailmentData['3rd_availment_status'] = $status;
            } elseif ($availment_number === '4th Availment') {
                $spesAvailmentData['2nd_availment_id'] = $currentAvailmentId; // Placeholder for 2nd
                $spesAvailmentData['2nd_availment_status'] = 'Completed';
                $spesAvailmentData['3rd_availment_id'] = $currentAvailmentId; // Placeholder for 3rd
                $spesAvailmentData['3rd_availment_status'] = 'Completed';
                $spesAvailmentData['4th_availment_id'] = $currentAvailmentId;
                $spesAvailmentData['4th_availment_status'] = $status;
            }

            $spesAvailmentId = DB::table('spes_availment_tbl')->insertGetId($spesAvailmentData);

            // 17. Create allowance records for both semesters
            DB::table('scholar_allowance_tbl')->insert([
                [
                    'availment_id' => $spesAvailmentId,
                    'scholar_id' => $scholarId,
                    'avail_type' => $availment_type,
                    'avail_no' => $availment_number,
                    'academic_year_id' => $ongoingAcademicYear->academic_year_id,
                    'semester' => '1st Semester',
                    'status' => 'Pending',
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'availment_id' => $spesAvailmentId,
                    'scholar_id' => $scholarId,
                    'avail_type' => $availment_type,
                    'avail_no' => $availment_number,
                    'academic_year_id' => $ongoingAcademicYear->academic_year_id,
                    'semester' => '2nd Semester',
                    'status' => 'Pending',
                    'created_at' => now(),
                    'updated_at' => now()
                ]
            ]);

            return $scholarId;
        });
    }

    /**
     * Create or fetch user account for scholar
     */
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
            'role' => 'Scholar',
            'status' => 'Active',
            'email_verified_at' => now(),
        ]);

        return (int) $user->user_id;
    }

    /**
     * Get valid availment numbers for a given classification
     */
    private function getValidAvailmentsForClassification(string $classification): array
    {
        switch (strtoupper($classification)) {
            case 'SHS':
                return ['1st Availment', '2nd Availment'];
            case 'COLLEGE':
                return ['1st Availment', '2nd Availment', '3rd Availment', '4th Availment'];
            default:
                return ['1st Availment', '2nd Availment', '3rd Availment', '4th Availment']; // Default to all availments
        }
    }

    /**
     * Validate availment dates against academic year
     */
    private function validateAvailmentDates()
    {
        // Get ongoing academic year
        $ongoingAcademicYear = DB::table('academic_year_tbl')
            ->where('status', 'Ongoing')
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$ongoingAcademicYear) {
            throw new \Exception('No ongoing academic year found. Please start a new batch first.');
        }

        // Parse academic year (e.g., "2022-2023")
        $academicYearParts = explode('-', $ongoingAcademicYear->academic_year);
        if (count($academicYearParts) !== 2) {
            throw new \Exception('Invalid academic year format: ' . $ongoingAcademicYear->academic_year);
        }

        $academicStartYear = (int) $academicYearParts[0];
        $academicEndYear = (int) $academicYearParts[1];

        // Parse availment dates
        $availmentFrom = $this->userInputs['availment_from'];
        $availmentTo = $this->userInputs['availment_to'];

        // Convert dates to years
        $fromYear = (int) date('Y', strtotime($availmentFrom));
        $toYear = (int) date('Y', strtotime($availmentTo));

        // Validate that availment dates fall within the academic year
        if ($fromYear < $academicStartYear || $fromYear > $academicEndYear) {
            throw new \Exception("Availment From date ({$availmentFrom}) must be within the academic year {$ongoingAcademicYear->academic_year}. Please use dates between {$academicStartYear} and {$academicEndYear}.");
        }

        if ($toYear < $academicStartYear || $toYear > $academicEndYear) {
            throw new \Exception("Availment To date ({$availmentTo}) must be within the academic year {$ongoingAcademicYear->academic_year}. Please use dates between {$academicStartYear} and {$academicEndYear}.");
        }

        // Validate that availment_from is before availment_to
        if (strtotime($availmentFrom) >= strtotime($availmentTo)) {
            throw new \Exception("Availment From date ({$availmentFrom}) must be before Availment To date ({$availmentTo}).");
        }
    }

    /**
     * Generate a strong random password
     */
    private function generateStrongPassword(int $length = 12): string
    {
        $lower = 'abcdefghjkmnpqrstuvwxyz';
        $upper = 'ABCDEFGHJKMNPQRSTUVWXYZ';
        $numbers = '23456789';
        $symbols = '!@#$%&*';

        $password = '';
        $password .= $lower[random_int(0, strlen($lower) - 1)];
        $password .= $upper[random_int(0, strlen($upper) - 1)];
        $password .= $numbers[random_int(0, strlen($numbers) - 1)];
        $password .= $symbols[random_int(0, strlen($symbols) - 1)];

        $all = $lower . $upper . $numbers . $symbols;
        for ($i = 4; $i < $length; $i++) {
            $password .= $all[random_int(0, strlen($all) - 1)];
        }

        return str_shuffle($password);
    }
}
