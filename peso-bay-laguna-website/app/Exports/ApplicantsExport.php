<?php

namespace App\Exports;

class ApplicantsExport
{
    protected $applicants;
    protected $selectedColumns;
    protected $columnMappings;

    public function __construct($applicants, $selectedColumns)
    {
        $this->applicants = $applicants;
        $this->selectedColumns = $selectedColumns;
        $this->initializeColumnMappings();
    }

    protected function initializeColumnMappings()
    {
        $this->columnMappings = [
            // Applicant Information
            'no' => 'No.',
            'spes_batch' => 'SPES Batch',
            'batch' => 'Batch',
            'status' => 'Application Status',
            'classification' => 'Classification',
            'district' => 'District',

            // Personal Information
            'lastname' => 'Last Name',
            'firstname' => 'First Name',
            'middle' => 'Middle Name',
            'suffix' => 'Suffix',
            'sex' => 'Sex',
            'age' => 'Age',
            'civil_status' => 'Civil Status',
            'birthdate' => 'Birthdate',
            'birthplace' => 'Birthplace',
            'citizenship' => 'Citizenship',

            // Contact & Address Information
            'house_no' => 'House Number',
            'barangay' => 'Barangay',
            'municipality' => 'Municipality',
            'province' => 'Province',
            'district' => 'District',
            'phone' => 'Phone Number',
            'email' => 'Email Address',
            'socmed' => 'Social Media',
            'socmed_name' => 'Social Media Name',

            // Family Information
            'gsis_firstname' => 'GSIS First Name',
            'gsis_middle' => 'GSIS Middle Name',
            'gsis_lastname' => 'GSIS Last Name',
            'gsis_suffix' => 'GSIS Suffix',
            'gsis_relationship' => 'GSIS Relationship',
            'beneficiary_status' => 'Beneficiary Status',
            'mother_firstname' => 'Mother First Name',
            'mother_middle' => 'Mother Middle Name',
            'mother_lastname' => 'Mother Last Name',
            'mother_suffix' => 'Mother Suffix',
            'mother_occupation' => 'Mother Occupation',
            'mother_contact' => 'Mother Contact',
            'father_firstname' => 'Father First Name',
            'father_middle' => 'Father Middle Name',
            'father_lastname' => 'Father Last Name',
            'father_suffix' => 'Father Suffix',
            'father_occupation' => 'Father Occupation',
            'father_contact' => 'Father Contact',

            // Education Information
            'elementary_school' => 'Elementary School',
            'elementary_degree' => 'Elementary Degree',
            'elementary_year_lvl' => 'Elementary Year Level',
            'elementary_date_attended' => 'Elementary Date Attended',
            'secondary_school' => 'Secondary School',
            'secondary_degree' => 'Secondary Degree',
            'secondary_year_lvl' => 'Secondary Year Level',
            'secondary_date_attended' => 'Secondary Date Attended',
            'tertiary_school' => 'Tertiary School',
            'tertiary_degree' => 'Tertiary Degree',
            'tertiary_year_lvl' => 'Tertiary Year Level',
            'tertiary_date_attended' => 'Tertiary Date Attended',
            'techvoc_school' => 'Technical Vocational School',
            'techvoc_degree' => 'Technical Vocational Degree',
            'techvoc_year_lvl' => 'Technical Vocational Year Level',
            'techvoc_date_attended' => 'Technical Vocational Date Attended',

            // Examination Details
            'exam_status' => 'Examination Status',
            'examinee' => 'Examinee',
            'exam_batch' => 'Exam Batch',
            'exam_schedule' => 'Exam Schedule',
            'exam_location' => 'Exam Location',
            'exam_building' => 'Exam Building',
            'exam_room' => 'Exam Room',
            'exam_results' => 'Exam Results',

            // Interview Details
            'interview_status' => 'Interview Status',
            'interviewee' => 'Interviewee',
            'interview_batch' => 'Interview Batch',
            'interview_schedule' => 'Interview Schedule',
            'interview_location' => 'Interview Location',
            'interview_results' => 'Interview Results',
        ];
    }

    public function create()
    {
        $data = [];

        // Add headers
        $headers = array_map(function ($column) {
            return $this->columnMappings[$column] ?? ucfirst(str_replace('_', ' ', $column));
        }, $this->selectedColumns);

        $data[] = $headers;

        // Add data rows
        $rowNumber = 1;
        foreach ($this->applicants as $applicant) {
            $row = array_map(function ($column) use ($applicant, &$rowNumber) {
                switch ($column) {
                    // Personal Information
                    case 'no':
                        return $rowNumber;
                    case 'spes_batch':
                        return $applicant->spes_batch ?? '';
                    case 'batch':
                        return $applicant->batch ?? '';
                    case 'district':
                        return $applicant->district ?? '';
                    case 'lastname':
                        return $applicant->lastname ?? '';
                    case 'firstname':
                        return $applicant->firstname ?? '';
                    case 'middle':
                        return $applicant->middle ?? '';
                    case 'suffix':
                        return $applicant->suffix ?? '';
                    case 'status':
                        return $applicant->status ?? '';
                    case 'sex':
                        return $applicant->sex ?? '';
                    case 'age':
                        return $applicant->age ? $applicant->age . ' years old' : '';
                    case 'civil_status':
                        return $applicant->civil_status ?? '';
                    case 'birthdate':
                        return $applicant->birthdate ? date('Y-m-d', strtotime($applicant->birthdate)) : '';
                    case 'birthplace':
                        return $applicant->birthplace ?? '';
                    case 'citizenship':
                        return $applicant->citizenship ?? '';
                    case 'classification':
                        return $applicant->classification ?? '';

                    // Contact & Address Information
                    case 'house_no':
                        return $applicant->house_no ?? '';
                    case 'barangay':
                        return $applicant->barangay ?? '';
                    case 'municipality':
                        return $applicant->municipality ?? '';
                    case 'province':
                        return $applicant->province ?? '';
                    case 'phone':
                        return $applicant->phone ?? '';
                    case 'email':
                        return $applicant->email ?? '';
                    case 'socmed':
                        return $applicant->socmed ?? '';
                    case 'socmed_name':
                        return $applicant->socmed_name ?? '';

                    // Family Information
                    case 'gsis_firstname':
                        return $applicant->gsis_firstname ?? '';
                    case 'gsis_middle':
                        return $applicant->gsis_middle ?? '';
                    case 'gsis_lastname':
                        return $applicant->gsis_lastname ?? '';
                    case 'gsis_suffix':
                        return $applicant->gsis_suffix ?? '';
                    case 'gsis_relationship':
                        return $applicant->gsis_relationship ?? '';
                    case 'beneficiary_status':
                        return $applicant->beneficiary_status ?? '';
                    case 'mother_firstname':
                        return $applicant->mother_firstname ?? '';
                    case 'mother_middle':
                        return $applicant->mother_middle ?? '';
                    case 'mother_lastname':
                        return $applicant->mother_lastname ?? '';
                    case 'mother_suffix':
                        return $applicant->mother_suffix ?? '';
                    case 'mother_occupation':
                        return $applicant->mother_occupation ?? '';
                    case 'mother_contact':
                        return $applicant->mother_contact ?? '';
                    case 'father_firstname':
                        return $applicant->father_firstname ?? '';
                    case 'father_middle':
                        return $applicant->father_middle ?? '';
                    case 'father_lastname':
                        return $applicant->father_lastname ?? '';
                    case 'father_suffix':
                        return $applicant->father_suffix ?? '';
                    case 'father_occupation':
                        return $applicant->father_occupation ?? '';
                    case 'father_contact':
                        return $applicant->father_contact ?? '';

                    // Education Information
                    case 'elementary_school':
                        return $applicant->elementary_school ?? '';
                    case 'elementary_degree':
                        return $applicant->elementary_degree ?? '';
                    case 'elementary_year_lvl':
                        return $applicant->elementary_year_lvl ?? '';
                    case 'elementary_date_attended':
                        return $applicant->elementary_date_attended ? date('Y-m-d', strtotime($applicant->elementary_date_attended)) : '';
                    case 'secondary_school':
                        return $applicant->secondary_school ?? '';
                    case 'secondary_degree':
                        return $applicant->secondary_degree ?? '';
                    case 'secondary_year_lvl':
                        return $applicant->secondary_year_lvl ?? '';
                    case 'secondary_date_attended':
                        return $applicant->secondary_date_attended ? date('Y-m-d', strtotime($applicant->secondary_date_attended)) : '';
                    case 'tertiary_school':
                        return $applicant->tertiary_school ?? '';
                    case 'tertiary_degree':
                        return $applicant->tertiary_degree ?? '';
                    case 'tertiary_year_lvl':
                        return $applicant->tertiary_year_lvl ?? '';
                    case 'tertiary_date_attended':
                        return $applicant->tertiary_date_attended ? date('Y-m-d', strtotime($applicant->tertiary_date_attended)) : '';
                    case 'techvoc_school':
                        return $applicant->techvoc_school ?? '';
                    case 'techvoc_degree':
                        return $applicant->techvoc_degree ?? '';
                    case 'techvoc_year_lvl':
                        return $applicant->techvoc_year_lvl ?? '';
                    case 'techvoc_date_attended':
                        return $applicant->techvoc_date_attended ? date('Y-m-d', strtotime($applicant->techvoc_date_attended)) : '';

                    // Examination Details
                    case 'exam_status':
                        return $applicant->exam_status ?? '';
                    case 'examinee':
                        return $applicant->examinee ?? '';
                    case 'exam_batch':
                        return $applicant->exam_batch ?? '';
                    case 'exam_building':
                        return $applicant->exam_building ?? '';
                    case 'exam_room':
                        return $applicant->exam_room ?? '';
                    case 'exam_schedule':
                        return $applicant->exam_schedule ? date('Y-m-d H:i:s', strtotime($applicant->exam_schedule)) : '';
                    case 'exam_location':
                        return $applicant->exam_location ?? '';
                    case 'exam_results':
                        return $applicant->exam_results ?? '';

                    // Interview Details
                    case 'interview_status':
                        return $applicant->interview_status ?? '';
                    case 'interviewee':
                        return $applicant->interviewee ?? '';
                    case 'interview_batch':
                        return $applicant->interview_batch ?? '';
                    case 'interview_schedule':
                        return $applicant->interview_schedule ? date('Y-m-d H:i:s', strtotime($applicant->interview_schedule)) : '';
                    case 'interview_location':
                        return $applicant->interview_location ?? '';
                    case 'interview_results':
                        return $applicant->interview_results ?? '';

                    default:
                        return $applicant->{$column} ?? '';
                }
            }, $this->selectedColumns);

            $data[] = $row;
            $rowNumber++;
        }

        return $data;
    }
}
