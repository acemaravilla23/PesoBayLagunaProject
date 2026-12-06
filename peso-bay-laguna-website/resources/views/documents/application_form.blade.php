<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SPES Application Form</title>
    <style>
        @page { size: A4; margin: 18mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #111; }
        h1 { font-size: 18px; margin: 0 0 8px; text-align: center; }
        h2 { font-size: 14px; margin: 12px 0 6px; }
        .section { margin-bottom: 10px; }
        .grid { display: table; width: 100%; border-collapse: collapse; }
        .row { display: table-row; }
        .cell { display: table-cell; padding: 6px; vertical-align: top; border: 1px solid #ccc; }
        .label { width: 30%; font-weight: bold; background: #f7f7f7; }
        .value { width: 70%; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { border: 1px solid #ccc; padding: 6px; }
        .table th { background: #f5f5f5; text-align: left; }
        .muted { color: #666; }
    </style>
}</head>
<body>
    <h1>SPES Application Form</h1>

    <div class="section">
        <h2>Personal Information</h2>
        <div class="grid">
            <div class="row">
                <div class="cell label">First Name</div>
                <div class="cell value">{{ $data['firstname'] ?? '' }}</div>
            </div>
            <div class="row">
                <div class="cell label">Middle Name</div>
                <div class="cell value">{{ $data['middlename'] ?? '' }}</div>
            </div>
            <div class="row">
                <div class="cell label">Last Name</div>
                <div class="cell value">{{ $data['lastname'] ?? '' }}</div>
            </div>
            <div class="row">
                <div class="cell label">Birthdate</div>
                <div class="cell value">{{ $data['birthdate'] ?? '' }}</div>
            </div>
            <div class="row">
                <div class="cell label">Birthplace</div>
                <div class="cell value">{{ $data['birthplace'] ?? '' }}</div>
            </div>
            <div class="row">
                <div class="cell label">Citizenship</div>
                <div class="cell value">{{ $data['citizenship'] ?? '' }}</div>
            </div>
        </div>
    </div>

    <div class="section">
        <h2>Contact</h2>
        <div class="grid">
            <div class="row">
                <div class="cell label">Phone</div>
                <div class="cell value">{{ $data['phone'] ?? '' }}</div>
            </div>
            <div class="row">
                <div class="cell label">Email</div>
                <div class="cell value">{{ $data['email'] ?? '' }}</div>
            </div>
            <div class="row">
                <div class="cell label">Social Media</div>
                <div class="cell value">{{ $data['socmed'] ?? '' }}</div>
            </div>
        </div>
    </div>

    <div class="section">
        <h2>Addresses</h2>
        <div class="grid">
            <div class="row">
                <div class="cell label">Present Address</div>
                <div class="cell value">{{ $data['present_address'] ?? '' }}</div>
            </div>
            <div class="row">
                <div class="cell label">Permanent Address</div>
                <div class="cell value">{{ $data['permanent_address'] ?? '' }}</div>
            </div>
        </div>
    </div>

    <div class="section">
        <h2>Family</h2>
        <div class="grid">
            <div class="row">
                <div class="cell label">Father</div>
                <div class="cell value">{{ $data['father_name'] ?? '' }}</div>
            </div>
            <div class="row">
                <div class="cell label">Father Occupation</div>
                <div class="cell value">{{ $data['father_occupation'] ?? '' }}</div>
            </div>
            <div class="row">
                <div class="cell label">Mother</div>
                <div class="cell value">{{ $data['mother_name'] ?? '' }}</div>
            </div>
            <div class="row">
                <div class="cell label">Mother Occupation</div>
                <div class="cell value">{{ $data['mother_occupation'] ?? '' }}</div>
            </div>
            <div class="row">
                <div class="cell label">GSIS Beneficiary</div>
                <div class="cell value">{{ $data['gsis_beneficiary'] ?? '' }}</div>
            </div>
        </div>
    </div>

    <div class="section">
        <h2>Education</h2>
        <table class="table">
            <thead>
                <tr>
                    <th>Level</th>
                    <th>School</th>
                    <th>Degree / Course</th>
                    <th>Year Level</th>
                    <th>Date Attended</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Elementary</td>
                    <td>{{ $data['elementary'] ?? '' }}</td>
                    <td>{{ $data['elem_degree'] ?? '' }}</td>
                    <td>{{ $data['elem_lvl'] ?? '' }}</td>
                    <td>{{ $data['elem_date'] ?? '' }}</td>
                </tr>
                <tr>
                    <td>Secondary</td>
                    <td>{{ $data['secondary'] ?? '' }}</td>
                    <td>{{ $data['sec_degree'] ?? '' }}</td>
                    <td>{{ $data['sec_lvl'] ?? '' }}</td>
                    <td>{{ $data['sec_date'] ?? '' }}</td>
                </tr>
                <tr>
                    <td>Tertiary</td>
                    <td>{{ $data['tertiary'] ?? '' }}</td>
                    <td>{{ $data['tert_degree'] ?? '' }}</td>
                    <td>{{ $data['tert_lvl'] ?? '' }}</td>
                    <td>{{ $data['tert_date'] ?? '' }}</td>
                </tr>
                <tr>
                    <td>Tech-Voc</td>
                    <td>{{ $data['techvoc'] ?? '' }}</td>
                    <td>{{ $data['tv_degree'] ?? '' }}</td>
                    <td>{{ $data['tv_lvl'] ?? '' }}</td>
                    <td>{{ $data['tv_date'] ?? '' }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Skills</h2>
        <p>{{ $data['skills'] ?? '' }}</p>
        <p class="muted">Please ensure all information is accurate before printing.</p>
    </div>

</body>
</html>
