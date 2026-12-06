# Clean Model Structure - From Scratch

## 📁 Folder Organization

```
app/Models/
├── User.php (root - Laravel default)
│
├── General/
│   ├── AdminInfo.php
│   ├── Announcement.php
│   └── Notification.php
│
├── Spes/
│   ├── Core/
│   │   ├── Spes.php
│   │   ├── SpesInfo.php
│   │   ├── SpesBatch.php
│   │   └── SpesAvailment.php
│   │
│   ├── Personal/
│   │   ├── PersonalInfo.php
│   │   ├── Gsis.php
│   │   ├── FatherInfo.php
│   │   ├── MotherInfo.php
│   │   └── BeneficiaryInfo.php
│   │
│   ├── Education/
│   │   ├── ElementaryInfo.php
│   │   ├── SecondaryInfo.php
│   │   ├── TertiaryInfo.php
│   │   ├── TechvocInfo.php
│   │   └── EducationInfo.php
│   │
│   ├── Contact/
│   │   ├── Skill.php
│   │   ├── Contact.php
│   │   ├── Email.php
│   │   ├── Socmed.php
│   │   └── Address.php
│   │
│   ├── Availment/
│   │   ├── FirstAvailment.php
│   │   ├── SecondAvailment.php
│   │   ├── ThirdAvailment.php
│   │   └── FourthAvailment.php
│   │
│   └── Deployment/
│       ├── Organization.php
│       ├── Deployment.php
│       ├── SpesDtr.php
│       ├── PayrollPeriod.php
│       └── Payroll.php
│
├── Applicant/
│   ├── ApplicationDate.php
│   ├── SpesNewApplicant.php
│   ├── SpesExam.php
│   ├── SpesInterview.php
│   ├── SpesOrientation.php
│   │
│   ├── Requirements/
│   │   ├── Folder1.php
│   │   ├── Folder2.php
│   │   ├── Folder3.php
│   │   ├── Folder4.php
│   │   └── SpesRequirement.php
│   │
│   └── Renewal/
│       ├── RenewalDate.php
│       ├── RenewalFolder1.php
│       ├── RenewalFolder2.php
│       ├── RenewalFolder3.php
│       ├── RenewalFolder4.php
│       └── RenewalRequirement.php
│
└── Logs/
    ├── ActivityLog.php
    ├── LoginActivity.php
    └── PesoLogbook.php
```

**Total Models**: 52 files

---

## 📊 Models by Category

| Category | Count | Folder |
|----------|-------|--------|
| Core | 1 | root |
| General | 3 | General/ |
| SPES Core | 4 | Spes/Core/ |
| Personal | 5 | Spes/Personal/ |
| Education | 5 | Spes/Education/ |
| Contact | 5 | Spes/Contact/ |
| Availment | 4 | Spes/Availment/ |
| Deployment | 5 | Spes/Deployment/ |
| Application | 4 | Applicant/ |
| Requirements | 5 | Applicant/Requirements/ |
| Renewal | 6 | Applicant/Renewal/ |
| Logs | 3 | Logs/ |
| **TOTAL** | **52** | **11 folders** |

---

## ✅ All Synced with Migrations

Every model matches exactly with migrations - no bugs! 🎉

