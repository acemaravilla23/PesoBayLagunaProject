<?php

namespace App\Exports;

class ScholarsExport
{
    protected $scholars;
    protected $selectedColumns;
    protected $columnMappings;

    public function __construct($scholars, $selectedColumns)
    {
        $this->scholars = $scholars;
        $this->selectedColumns = $selectedColumns;
        $this->initializeColumnMappings();
    }

    protected function initializeColumnMappings()
    {
        $this->columnMappings = [
            // Personal Information
            'no' => 'No.',
            'batch' => 'SPES ID',
            'spes_id' => 'SPES ID No.',
            'district' => 'District',
            'classification' => 'Classification',
            'academic_year' => 'Academic Year',
            'firstname' => 'First Name',
            'middle' => 'Middle Name',
            'lastname' => 'Last Name',
            'suffix' => 'Suffix',
            'sex' => 'Sex',
            'age' => 'Age',
            'civil_status' => 'Civil Status',
            'birthdate' => 'Birthdate',
            'skill' => 'Skills',

            // Contact & Address Information
            'house_no' => 'House Number',
            'barangay' => 'Barangay',
            'municipality' => 'Municipality',
            'province' => 'Province',
            'region' => 'Region',
            'postal_code' => 'Postal Code',
            'phone' => 'Phone Number',
            'email' => 'Email Address',
            'socmed' => 'Social Media',
            'socmed_name' => 'Social Media Name',

            // Family Information
            'name' => 'GSIS Beneficiary',
            'relationship' => 'GSIS Relationship',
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
        foreach ($this->scholars as $scholar) {
            $row = array_map(function ($column) use ($scholar, &$rowNumber) {
                switch ($column) {
                    // Personal Information
                    case 'no':
                        return $rowNumber;
                    case 'batch':
                        return $scholar->batch ?? '';
                    case 'spes_id':
                        return $scholar->spes_id ?? '';
                    case 'classification':
                        return $scholar->classification ?? '';
                    case 'academic_year':
                        return $scholar->academic_year ?? '';
                    case 'firstname':
                        return $scholar->firstname ?? '';
                    case 'middle':
                        return $scholar->middle ?? '';
                    case 'lastname':
                        return $scholar->lastname ?? '';
                    case 'suffix':
                        return $scholar->suffix ?? '';
                    case 'sex':
                        return $scholar->sex ?? '';
                    case 'age':
                        return $scholar->age ? $scholar->age . ' years old' : '';
                    case 'civil_status':
                        return $scholar->civil_status ?? '';
                    case 'birthdate':
                        return $scholar->birthdate ? date('Y-m-d', strtotime($scholar->birthdate)) : '';
                    case 'skill':
                        return $scholar->skill ?? '';

                    // Contact & Address Information
                    case 'house_no':
                        return $scholar->house_no ?? '';
                    case 'barangay':
                        return strtoupper($scholar->barangay ?? '');
                    case 'municipality':
                        return $scholar->municipality ?? '';
                    case 'province':
                        return $scholar->province ?? '';
                    case 'region':
                        return $scholar->region ?? '';
                    case 'postal_code':
                        return $scholar->postal_code ?? '';
                    case 'phone':
                        return $scholar->phone ?? '';
                    case 'email':
                        return $scholar->email ?? '';
                    case 'socmed':
                        return $scholar->socmed ?? '';
                    case 'socmed_name':
                        return $scholar->socmed_name ?? '';

                    // Family Information
                    case 'name':
                        return $scholar->name ?? '';
                    case 'relationship':
                        return $scholar->relationship ?? '';
                    case 'mother_firstname':
                        return $scholar->mother_firstname ?? '';
                    case 'mother_middle':
                        return $scholar->mother_middle ?? '';
                    case 'mother_lastname':
                        return $scholar->mother_lastname ?? '';
                    case 'mother_suffix':
                        return $scholar->mother_suffix ?? '';
                    case 'mother_occupation':
                        return $scholar->mother_occupation ?? '';
                    case 'mother_contact':
                        return $scholar->mother_contact ?? '';
                    case 'father_firstname':
                        return $scholar->father_firstname ?? '';
                    case 'father_middle':
                        return $scholar->father_middle ?? '';
                    case 'father_lastname':
                        return $scholar->father_lastname ?? '';
                    case 'father_suffix':
                        return $scholar->father_suffix ?? '';
                    case 'father_occupation':
                        return $scholar->father_occupation ?? '';
                    case 'father_contact':
                        return $scholar->father_contact ?? '';

                    // Education Information
                    case 'elementary_school':
                        return $scholar->elementary_school ?? '';
                    case 'elementary_degree':
                        return $scholar->elementary_degree ?? '';
                    case 'elementary_year_lvl':
                        return $scholar->elementary_year_lvl ?? '';
                    case 'elementary_date_attended':
                        return $scholar->elementary_date_attended ? date('Y-m-d', strtotime($scholar->elementary_date_attended)) : '';
                    case 'secondary_school':
                        return $scholar->secondary_school ?? '';
                    case 'secondary_degree':
                        return $scholar->secondary_degree ?? '';
                    case 'secondary_year_lvl':
                        return $scholar->secondary_year_lvl ?? '';
                    case 'secondary_date_attended':
                        return $scholar->secondary_date_attended ? date('Y-m-d', strtotime($scholar->secondary_date_attended)) : '';
                    case 'tertiary_school':
                        return $scholar->tertiary_school ?? '';
                    case 'tertiary_degree':
                        return $scholar->tertiary_degree ?? '';
                    case 'tertiary_year_lvl':
                        return $scholar->tertiary_year_lvl ?? '';
                    case 'tertiary_date_attended':
                        return $scholar->tertiary_date_attended ? date('Y-m-d', strtotime($scholar->tertiary_date_attended)) : '';
                    case 'techvoc_school':
                        return $scholar->techvoc_school ?? '';
                    case 'techvoc_degree':
                        return $scholar->techvoc_degree ?? '';
                    case 'techvoc_year_lvl':
                        return $scholar->techvoc_year_lvl ?? '';
                    case 'techvoc_date_attended':
                        return $scholar->techvoc_date_attended ? date('Y-m-d', strtotime($scholar->techvoc_date_attended)) : '';

                    default:
                        return $scholar->{$column} ?? '';
                }
            }, $this->selectedColumns);

            $data[] = $row;
            $rowNumber++;
        }

        return $data;
    }
}
