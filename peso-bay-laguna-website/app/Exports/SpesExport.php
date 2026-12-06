<?php

namespace App\Exports;

class SpesExport
{
    protected $spesScholars;
    protected $selectedColumns;
    protected $columnMappings;

    public function __construct($spesScholars, $selectedColumns)
    {
        $this->spesScholars = $spesScholars;
        $this->selectedColumns = $selectedColumns;
        $this->initializeColumnMappings();
    }

    protected function initializeColumnMappings()
    {
        $this->columnMappings = [
            // Basic Information
            'no' => 'No.',
            'spes_batch' => 'SPES Batch',
            'batch' => 'Batch',
            'spes_id' => 'SPES ID No.',
            'status' => 'Status',
            'classification' => 'Classification',
            'district' => 'District',
            'avail_no' => 'Current Availment',
            'avail_from' => 'Availment From',
            'avail_to' => 'Availment To',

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
        foreach ($this->spesScholars as $spes) {
            $row = array_map(function ($column) use ($spes, &$rowNumber) {
                switch ($column) {
                    // Basic Information
                    case 'no':
                        return $rowNumber;
                    case 'spes_batch':
                        return $spes->spes_batch ?? '';
                    case 'spes_id':
                        return $spes->spes_id_no ?? '';
                    case 'batch':
                        return $spes->batch ?? '';
                    case 'district':
                        return $spes->district ?? '';
                    case 'status':
                        return $spes->status ?? '';
                    case 'classification':
                        return $spes->classification ?? '';
                    case 'avail_no':
                        return $spes->avail_no ?? '';
                    case 'avail_from':
                        return $spes->avail_from ? date('Y-m-d', strtotime($spes->avail_from)) : '';
                    case 'avail_to':
                        return $spes->avail_to ? date('Y-m-d', strtotime($spes->avail_to)) : '';

                    // Personal Information
                    case 'lastname':
                        return $spes->lastname ?? '';
                    case 'firstname':
                        return $spes->firstname ?? '';
                    case 'middle':
                        return $spes->middle ?? '';
                    case 'suffix':
                        return $spes->suffix ?? '';
                    case 'sex':
                        return $spes->sex ?? '';
                    case 'age':
                        return $spes->age ? $spes->age . ' years old' : '';
                    case 'civil_status':
                        return $spes->civil_status ?? '';
                    case 'birthdate':
                        return $spes->birthdate ? date('Y-m-d', strtotime($spes->birthdate)) : '';
                    case 'birthplace':
                        return $spes->birthplace ?? '';
                    case 'citizenship':
                        return $spes->citizenship ?? '';

                    // Contact & Address Information
                    case 'house_no':
                        return $spes->house_no ?? '';
                    case 'barangay':
                        return $spes->barangay ?? '';
                    case 'municipality':
                        return $spes->municipality ?? '';
                    case 'province':
                        return $spes->province ?? '';
                    case 'phone':
                        return $spes->phone ?? '';
                    case 'email':
                        return $spes->email ?? '';
                    case 'socmed':
                        return $spes->socmed ?? '';
                    case 'socmed_name':
                        return $spes->socmed_name ?? '';

                    // Family Information
                    case 'gsis_firstname':
                        return $spes->gsis_firstname ?? '';
                    case 'gsis_middle':
                        return $spes->gsis_middle ?? '';
                    case 'gsis_lastname':
                        return $spes->gsis_lastname ?? '';
                    case 'gsis_suffix':
                        return $spes->gsis_suffix ?? '';
                    case 'gsis_relationship':
                        return $spes->gsis_relationship ?? '';
                    case 'beneficiary_status':
                        return $spes->beneficiary_status ?? '';
                    case 'mother_firstname':
                        return $spes->mother_firstname ?? '';
                    case 'mother_middle':
                        return $spes->mother_middle ?? '';
                    case 'mother_lastname':
                        return $spes->mother_lastname ?? '';
                    case 'mother_suffix':
                        return $spes->mother_suffix ?? '';
                    case 'mother_occupation':
                        return $spes->mother_occupation ?? '';
                    case 'mother_contact':
                        return $spes->mother_contact ?? '';
                    case 'father_firstname':
                        return $spes->father_firstname ?? '';
                    case 'father_middle':
                        return $spes->father_middle ?? '';
                    case 'father_lastname':
                        return $spes->father_lastname ?? '';
                    case 'father_suffix':
                        return $spes->father_suffix ?? '';
                    case 'father_occupation':
                        return $spes->father_occupation ?? '';
                    case 'father_contact':
                        return $spes->father_contact ?? '';

                    // Education Information
                    case 'elementary_school':
                        return $spes->elementary_school ?? '';
                    case 'elementary_degree':
                        return $spes->elementary_degree ?? '';
                    case 'elementary_year_lvl':
                        return $spes->elementary_year_lvl ?? '';
                    case 'elementary_date_attended':
                        return $spes->elementary_date_attended ?? '';
                    case 'secondary_school':
                        return $spes->secondary_school ?? '';
                    case 'secondary_degree':
                        return $spes->secondary_degree ?? '';
                    case 'secondary_year_lvl':
                        return $spes->secondary_year_lvl ?? '';
                    case 'secondary_date_attended':
                        return $spes->secondary_date_attended ?? '';
                    case 'tertiary_school':
                        return $spes->tertiary_school ?? '';
                    case 'tertiary_degree':
                        return $spes->tertiary_degree ?? '';
                    case 'tertiary_year_lvl':
                        return $spes->tertiary_year_lvl ?? '';
                    case 'tertiary_date_attended':
                        return $spes->tertiary_date_attended ?? '';
                    case 'techvoc_school':
                        return $spes->techvoc_school ?? '';
                    case 'techvoc_degree':
                        return $spes->techvoc_degree ?? '';
                    case 'techvoc_year_lvl':
                        return $spes->techvoc_year_lvl ?? '';
                    case 'techvoc_date_attended':
                        return $spes->techvoc_date_attended ?? '';

                    default:
                        return $spes->{$column} ?? '';
                }
            }, $this->selectedColumns);

            $data[] = $row;
            $rowNumber++;
        }

        return $data;
    }
}

