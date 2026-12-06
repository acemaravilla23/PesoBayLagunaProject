<?php

namespace App\Imports;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class SpesImport
{
    protected $data;
    protected $headerMap;
    protected $spesBatch;
    protected $imported = 0;
    protected $skipped = 0;
    protected $errors = [];
    protected $userInputs;

    public function __construct($data, $headerMap, $userInputs = [], $spesBatch = null)
    {
        $this->data = $data;
        $this->headerMap = $headerMap;
        $this->userInputs = $userInputs;
        $this->spesBatch = $spesBatch;
    }

    public function process()
    {
        // Validate required user inputs
        $requiredInputs = ['status', 'availment_number', 'availment_type', 'availment_from', 'availment_to'];
        foreach ($requiredInputs as $input) {
            if (!isset($this->userInputs[$input]) || empty($this->userInputs[$input])) {
                throw new \Exception("Required input missing: {$input}");
            }
        }

        // Get SPES batch ID
        $spesBatchRecord = DB::table('spes_batch_tbl')
            ->where('spes_batch', $this->spesBatch)
            ->first();

        if (!$spesBatchRecord) {
            throw new \Exception("SPES batch not found: {$this->spesBatch}");
        }

        // Wrap in transaction
        return DB::transaction(function () use ($spesBatchRecord) {
            foreach ($this->data as $rowIndex => $row) {
                try {
                    // Skip empty rows
                    if (empty(array_filter($row))) {
                        continue;
                    }

                    // Check if email exists
                    $email = $this->getCellValue($row, 'email');
                    if (!empty($email) && DB::table('email_tbl')->where('email', $email)->exists()) {
                        $this->skipped++;
                        $this->errors[] = "Row " . ($rowIndex + 2) . ": Email {$email} already exists";
                        continue;
                    }

                    // Create SPES scholar record
                    $this->createSpesFromCsvRow($row, $spesBatchRecord->spes_batch_id);
                    $this->imported++;

                } catch (\Exception $e) {
                    $this->errors[] = "Row " . ($rowIndex + 2) . ": " . $e->getMessage();
                    $this->skipped++;
                }
            }

            return [
                'imported' => $this->imported,
                'skipped' => $this->skipped,
                'errors' => $this->errors
            ];
        });
    }

    protected function getCellValue($row, $key)
    {
        // Map the key to column index
        $columnNames = [
            'firstname' => ['first name', 'firstname'],
            'middle' => ['middle name', 'middle', 'middlename'],
            'lastname' => ['last name', 'lastname'],
            'suffix' => ['suffix'],
            'sex' => ['sex', 'gender'],
            'age' => ['age'],
            'birthdate' => ['birthdate', 'birth date', 'date of birth'],
            'birthplace' => ['birthplace', 'birth place', 'place of birth'],
            'citizenship' => ['citizenship', 'nationality'],
            'civil_status' => ['civil status', 'marital status'],
            'classification' => ['classification', 'type'],
            'district' => ['district'],
            'house_no' => ['house no.', 'house number', 'house no', 'house_no'],
            'barangay' => ['barangay', 'brgy'],
            'municipality' => ['municipality', 'city'],
            'province' => ['province'],
            'phone' => ['phone number', 'phone', 'contact number'],
            'email' => ['email address', 'email'],
            'socmed' => ['social media', 'socmed'],
            'socmed_name' => ['social media name', 'socmed name'],
            'gsis_firstname' => ['gsis first name'],
            'gsis_middle' => ['gsis middle name'],
            'gsis_lastname' => ['gsis last name'],
            'gsis_suffix' => ['gsis suffix'],
            'gsis_relationship' => ['gsis relationship', 'relationship'],
            'beneficiary_status' => ['beneficiary status'],
            'mother_firstname' => ['mother first name', 'mother\'s first name'],
            'mother_middle' => ['mother middle name', 'mother\'s middle name'],
            'mother_lastname' => ['mother last name', 'mother\'s last name'],
            'mother_suffix' => ['mother suffix', 'mother\'s suffix'],
            'mother_occupation' => ['mother occupation', 'mother\'s occupation'],
            'mother_contact' => ['mother contact', 'mother\'s contact'],
            'father_firstname' => ['father first name', 'father\'s first name'],
            'father_middle' => ['father middle name', 'father\'s middle name'],
            'father_lastname' => ['father last name', 'father\'s last name'],
            'father_suffix' => ['father suffix', 'father\'s suffix'],
            'father_occupation' => ['father occupation', 'father\'s occupation'],
            'father_contact' => ['father contact', 'father\'s contact'],
            'elementary_school' => ['elementary school'],
            'elementary_degree' => ['elementary degree'],
            'elementary_year_lvl' => ['elementary year level'],
            'elementary_date_attended' => ['elementary date attended'],
            'secondary_school' => ['secondary school'],
            'secondary_degree' => ['secondary degree'],
            'secondary_year_lvl' => ['secondary year level'],
            'secondary_date_attended' => ['secondary date attended'],
            'tertiary_school' => ['tertiary school'],
            'tertiary_degree' => ['tertiary degree'],
            'tertiary_year_lvl' => ['tertiary year level'],
            'tertiary_date_attended' => ['tertiary date attended'],
            'techvoc_school' => ['technical vocational school', 'techvoc school'],
            'techvoc_degree' => ['technical vocational degree', 'techvoc degree'],
            'techvoc_year_lvl' => ['technical vocational year level', 'techvoc year level'],
            'techvoc_date_attended' => ['technical vocational date attended', 'techvoc date attended'],
            'skill' => ['skills', 'skill'],
        ];

        if (!isset($columnNames[$key])) {
            return null;
        }

        foreach ($columnNames[$key] as $columnName) {
            $lowerColumnName = strtolower($columnName);
            if (isset($this->headerMap[$lowerColumnName])) {
                $index = $this->headerMap[$lowerColumnName];
                return isset($row[$index]) ? trim($row[$index]) : null;
            }
        }

        return null;
    }

    protected function createSpesFromCsvRow($row, $spesBatchId)
    {
        // Step 1: Create user account
        $email = $this->getCellValue($row, 'email');
        $firstname = $this->getCellValue($row, 'firstname');
        $lastname = $this->getCellValue($row, 'lastname');

        $password = '123_@' . $firstname;
        $userId = DB::table('users')->insertGetId([
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => $email,
            'password' => Hash::make(value: $password),
            'role' => 'SPES',
            'status' => 'Active',
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Step 2: Create GSIS record (NO timestamps)
        $gsisId = DB::table('gsis_tbl')->insertGetId([
            'firstname' => $this->getCellValue($row, 'gsis_firstname') ?: $firstname,
            'middle' => $this->getCellValue($row, 'gsis_middle'),
            'lastname' => $this->getCellValue($row, 'gsis_lastname') ?: $lastname,
            'suffix' => $this->getCellValue($row, 'gsis_suffix') ?: 'None',
            'relationship' => $this->getCellValue($row, 'gsis_relationship') ?: 'Mother',
        ]);

        // Step 3: Create mother info (NO timestamps)
        $motherId = DB::table('mother_info_tbl')->insertGetId([
            'firstname' => $this->getCellValue($row, 'mother_firstname') ?: '',
            'middle' => $this->getCellValue($row, 'mother_middle'),
            'lastname' => $this->getCellValue($row, 'mother_lastname') ?: $lastname,
            'suffix' => $this->getCellValue($row, 'mother_suffix') ?: 'None',
            'occupation' => $this->getCellValue($row, 'mother_occupation') ?: 'Unemployed',
            'contact' => $this->getCellValue($row, 'mother_contact') ?: '09000000000',
        ]);

        // Step 4: Create father info (NO timestamps)
        $fatherId = DB::table('father_info_tbl')->insertGetId([
            'firstname' => $this->getCellValue($row, 'father_firstname') ?: '',
            'middle' => $this->getCellValue($row, 'father_middle'),
            'lastname' => $this->getCellValue($row, 'father_lastname') ?: $lastname,
            'suffix' => $this->getCellValue($row, 'father_suffix') ?: 'None',
            'occupation' => $this->getCellValue($row, 'father_occupation') ?: 'Unemployed',
            'contact' => $this->getCellValue($row, 'father_contact') ?: '09000000000',
        ]);

        // Step 5: Create beneficiary info (NO timestamps)
        $beneficiaryId = DB::table('beneficiary_info_tbl')->insertGetId([
            'gsis_id' => $gsisId,
            'mother_id' => $motherId,
            'father_id' => $fatherId,
            'beneficiary_status' => $this->getCellValue($row, 'beneficiary_status') ?: 'Living together',
        ]);

        // Step 6: Create personal info (NO timestamps)
        $birthdate = $this->getCellValue($row, 'birthdate');
        // Convert date format from MM-DD-YYYY to YYYY-MM-DD
        if ($birthdate) {
            $birthdate = $this->convertDateFormat($birthdate);
        } else {
            $birthdate = date('Y-m-d');
        }

        $personalId = DB::table('personal_info_tbl')->insertGetId([
            'profile_pic' => null,
            'firstname' => $firstname,
            'middle' => $this->getCellValue($row, 'middle'),
            'lastname' => $lastname,
            'suffix' => $this->getCellValue($row, 'suffix'),
            'sex' => $this->getCellValue($row, 'sex') ?: 'Male',
            'birthdate' => $birthdate,
            'birthplace' => $this->getCellValue($row, 'birthplace') ?: 'Bay, Laguna',
            'age' => $this->getCellValue($row, 'age') ?: 18,
            'citizenship' => $this->getCellValue($row, 'citizenship') ?: 'Filipino',
            'civil_status' => $this->getCellValue($row, 'civil_status') ?: 'Single',
        ]);

        // Step 7: Create education records (NO timestamps)
        $elementaryId = DB::table('elementary_info_tbl')->insertGetId([
            'school' => $this->getCellValue($row, 'elementary_school') ?: '',
            'degree' => $this->getCellValue($row, 'elementary_degree') ?: 'None',
            'year_lvl' => $this->getCellValue($row, 'elementary_year_lvl') ?: 'Graduated',
            'date_attended' => $this->getCellValue($row, 'elementary_date_attended') ?: '',
        ]);

        $secondaryId = DB::table('secondary_info_tbl')->insertGetId([
            'school' => $this->getCellValue($row, 'secondary_school') ?: '',
            'degree' => $this->getCellValue($row, 'secondary_degree') ?: 'None',
            'year_lvl' => $this->getCellValue($row, 'secondary_year_lvl') ?: 'Graduated',
            'date_attended' => $this->getCellValue($row, 'secondary_date_attended') ?: '',
        ]);

        $tertiaryId = DB::table('tertiary_info_tbl')->insertGetId([
            'school' => $this->getCellValue($row, 'tertiary_school') ?: '',
            'degree' => $this->getCellValue($row, 'tertiary_degree') ?: '',
            'year_lvl' => $this->getCellValue($row, 'tertiary_year_lvl') ?: '',
            'date_attended' => $this->getCellValue($row, 'tertiary_date_attended') ?: '',
        ]);

        $techvocId = DB::table('techvoc_info_tbl')->insertGetId([
            'school' => $this->getCellValue($row, 'techvoc_school') ?: '',
            'degree' => $this->getCellValue($row, 'techvoc_degree') ?: '',
            'year_lvl' => $this->getCellValue($row, 'techvoc_year_lvl') ?: '',
            'date_attended' => $this->getCellValue($row, 'techvoc_date_attended') ?: '',
        ]);

        $educationId = DB::table('education_info_tbl')->insertGetId([
            'elementary_id' => $elementaryId,
            'secondary_id' => $secondaryId,
            'tertiary_id' => $tertiaryId,
            'techvoc_id' => $techvocId,
        ]);

        // Step 8: Create spes_info
        $spesInfoId = DB::table('spes_info_tbl')->insertGetId([
            'user_id' => $userId,
            'personal_id' => $personalId,
            'beneficiary_id' => $beneficiaryId,
            'education_id' => $educationId,
            'student_type' => 'Student',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Step 9: Create address, skills, contact, email, socmed (NO timestamps for most)
        DB::table('address_tbl')->insert([
            'spes_info_id' => $spesInfoId,
            'address_type' => 'Present',
            'house_no' => $this->getCellValue($row, 'house_no') ?: '',
            'barangay' => $this->getCellValue($row, 'barangay') ?: '',
            'municipality' => $this->getCellValue($row, 'municipality') ?: 'Bay',
            'province' => $this->getCellValue($row, 'province') ?: 'Laguna',
            'postal_code' => '4033',
            'region' => 'Region IV-A',
            'country' => 'Philippines',
        ]);

        // skills_tbl - NO timestamps
        DB::table('skills_tbl')->insert([
            'spes_info_id' => $spesInfoId,
            'skill' => $this->getCellValue($row, 'skill'),
        ]);

        // contact_tbl - NO timestamps
        DB::table('contact_tbl')->insert([
            'spes_info_id' => $spesInfoId,
            'phone' => $this->getCellValue($row, 'phone') ?: '09000000000',
            'status' => 'Active',
        ]);

        // email_tbl - NO timestamps, has email_verified_at
        DB::table('email_tbl')->insert([
            'spes_info_id' => $spesInfoId,
            'email' => $email,
            'email_verified_at' => now(),
            'status' => 'Active',
        ]);

        // socmed_tbl - NO timestamps
        DB::table('socmed_tbl')->insert([
            'spes_info_id' => $spesInfoId,
            'socmed' => $this->getCellValue($row, 'socmed') ?: 'Facebook',
            'socmed_name' => $this->getCellValue($row, 'socmed_name') ?: ($firstname . ' ' . $lastname),
            'status' => 'Active',
        ]);

        // Step 10: Create SPES record
        $district = $this->getCellValue($row, 'district') ?: 'Local';
        $classification = $this->getCellValue($row, 'classification') ?: $this->userInputs['availment_type'];

        // Generate SPES ID No
        $spesIdNo = $this->generateSpesIdNo();

        $spesId = DB::table('spes_tbl')->insertGetId([
            'user_id' => $userId,
            'spes_info_id' => $spesInfoId,
            'spes_batch_id' => $spesBatchId,
            'spes_id_no' => $spesIdNo,
            'classification' => $classification,
            'district' => $district,
            'status' => $this->userInputs['status'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Step 11: Create availment records based on availment_number
        $availmentId = $this->createAvailmentRecords($spesId, $spesBatchId, $classification);

        // Step 12: Create deployment placeholder
        DB::table('deployment_tbl')->insert([
            'spes_id' => $spesId,
            'availment_id' => $availmentId,
            'spes_batch_id' => $spesBatchId,
            'org_id' => null,
            'position_title' => null,
            'department' => null,
            'start_date' => null,
            'end_date' => null,
            'supervisor_name' => null,
            'supervisor_contact' => null,
            'work_schedule' => null,
            'status' => 'Undeployed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function createAvailmentRecords($spesId, $spesBatchId, $classification)
    {
        $availmentNumber = $this->userInputs['availment_number'];
        $status = $this->userInputs['status'];
        $availFrom = $this->userInputs['availment_from'];
        $availTo = $this->userInputs['availment_to'];

        // Create 1st availment (always required)
        $firstAvailmentId = DB::table('1st_availment_tbl')->insertGetId([
            'spes_id' => $spesId,
            'spes_batch_id' => $spesBatchId,
            'avail_from' => $availmentNumber === '1st Availment' ? $availFrom : null,
            'avail_to' => $availmentNumber === '1st Availment' ? $availTo : null,
            'status' => $availmentNumber === '1st Availment' ? $status : 'Completed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Create 2nd availment if needed
        $secondAvailmentId = null;
        if (in_array($availmentNumber, ['2nd Availment', '3rd Availment', '4th Availment'])) {
            $secondAvailmentId = DB::table('2nd_availment_tbl')->insertGetId([
                'spes_id' => $spesId,
                'spes_batch_id' => $spesBatchId,
                'avail_from' => $availmentNumber === '2nd Availment' ? $availFrom : null,
                'avail_to' => $availmentNumber === '2nd Availment' ? $availTo : null,
                'status' => $availmentNumber === '2nd Availment' ? $status : 'Completed',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Create 3rd availment if needed (College only)
        $thirdAvailmentId = null;
        if ($classification === 'College' && in_array($availmentNumber, ['3rd Availment', '4th Availment'])) {
            $thirdAvailmentId = DB::table('3rd_availment_tbl')->insertGetId([
                'spes_id' => $spesId,
                'spes_batch_id' => $spesBatchId,
                'avail_from' => $availmentNumber === '3rd Availment' ? $availFrom : null,
                'avail_to' => $availmentNumber === '3rd Availment' ? $availTo : null,
                'status' => $availmentNumber === '3rd Availment' ? $status : 'Completed',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Create 4th availment if needed (College only)
        $fourthAvailmentId = null;
        if ($classification === 'College' && $availmentNumber === '4th Availment') {
            $fourthAvailmentId = DB::table('4th_availment_tbl')->insertGetId([
                'spes_id' => $spesId,
                'spes_batch_id' => $spesBatchId,
                'avail_from' => $availFrom,
                'avail_to' => $availTo,
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Create spes_availment_tbl record and return its ID
        $availmentId = DB::table('spes_availment_tbl')->insertGetId([
            'spes_id' => $spesId,
            'classification' => $classification,
            '1st_availment_id' => $firstAvailmentId,
            '1st_availment_status' => $availmentNumber === '1st Availment' ? $status : 'Completed',
            '2nd_availment_id' => $secondAvailmentId,
            '2nd_availment_status' => $secondAvailmentId ? ($availmentNumber === '2nd Availment' ? $status : 'Completed') : null,
            '3rd_availment_id' => $thirdAvailmentId,
            '3rd_availment_status' => $thirdAvailmentId ? ($availmentNumber === '3rd Availment' ? $status : 'Completed') : null,
            '4th_availment_id' => $fourthAvailmentId,
            '4th_availment_status' => $fourthAvailmentId ? $status : null,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $availmentId;
    }

    protected function generateSpesIdNo()
    {
        // Get the latest SPES ID number
        $latestSpes = DB::table('spes_tbl')
            ->orderBy('spes_id', 'desc')
            ->first();

        if ($latestSpes && preg_match('/PGL-SPES-(\d+)/', $latestSpes->spes_id_no, $matches)) {
            $lastNumber = intval($matches[1]);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 116400;
        }

        return 'PGL-SPES-' . str_pad($newNumber, 6, '0', STR_PAD_LEFT);
    }

    protected function convertDateFormat($dateString)
    {
        // Handle various date formats and convert to YYYY-MM-DD
        if (empty($dateString)) {
            return date('Y-m-d');
        }

        // Try multiple date formats
        $formats = [
            'm-d-Y',    // MM-DD-YYYY
            'm/d/Y',    // MM/DD/YYYY
            'd-m-Y',    // DD-MM-YYYY
            'd/m/Y',    // DD/MM/YYYY
            'Y-m-d',    // YYYY-MM-DD (already correct)
            'Y/m/d',    // YYYY/MM/DD
        ];

        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat($format, $dateString);
            if ($date && $date->format($format) === $dateString) {
                return $date->format('Y-m-d');
            }
        }

        // If all else fails, try strtotime
        $timestamp = strtotime($dateString);
        if ($timestamp !== false) {
            return date('Y-m-d', $timestamp);
        }

        // Default fallback
        return date('Y-m-d');
    }
}

