<?php

namespace Database\Factories;

class DataHelper
{
    public static $maleFirstNames = [
        "Juan", "Jose", "Antonio", "Miguel", "Paolo", "Carlo", "Andres", "Gabriel", "Daniel", "Ramon",
        "John", "Mark", "James", "Michael", "Christian", "Joseph", "Patrick", "Kenneth", "Bryan", "Adrian",
        "Francis", "Kevin", "Nathan", "Vincent", "Joshua", "Angelo", "Ryan", "Albert", "Arnold", "Richard",
        "Allan", "Dennis", "Edgar", "Elmer", "Henry", "Jason", "Jerry", "Joel", "Jonathan", "Julius"
    ];

    public static $femaleFirstNames = [
        "Maria", "Ana", "Luz", "Rosa", "Isabel", "Carmen", "Sofia", "Mae", "Anne", "Grace",
        "Rose", "Joy", "Angel", "Kristine", "Michelle", "Patricia", "Andrea", "Hannah", "Camille", "Janine",
        "Jessa", "Lorraine", "Nicole", "Pauline", "Bianca", "Abigail", "Cheska", "Denise", "Elaine", "Ella",
        "Erika", "Fatima", "Gabrielle", "Hazel", "Irene", "Jessica", "Katrina", "Kim", "Lea", "Liza"
    ];

    public static $surnames = [
        "Abad", "Abalos", "Abella", "Acosta", "Agbayani", "Aguilar", "Alcantara", "Alvarez", "Aquino", "Bautista",
        "Beltran", "Bermudez", "Bernardo", "Caballero", "Cabrera", "Calderon", "Campos", "Canlas", "Castillo", "Castro",
        "Cruz", "Dela Cruz", "Del Mundo", "Del Rosario", "Domingo", "Enriquez", "Espino", "Estrella", "Evangelista",
        "Fernandez", "Flores", "Francisco", "Garcia", "Gonzales", "Gonzalez", "Guerrero", "Gutierrez", "Hernandez",
        "Lopez", "Martinez", "Mendoza", "Morales", "Navarro", "Ortiz", "Pascual", "Perez", "Ramos", "Reyes",
        "Rivera", "Rodriguez", "Romero", "Rosales", "Salazar", "Sanchez", "Santiago", "Santos", "Torres", "Valdez",
        "Velasco", "Villanueva", "Villegas"
    ];

    public static $motherOccupations = [
        "Housewife", "Teacher", "Nurse", "Seamstress", "Vendor", "Caregiver", "Helper", "Cashier",
        "Barangay Health Worker", "Call Center Agent", "Store Clerk", "Saleslady", "Midwife", "Tailor",
        "Laundry Worker", "Cook", "Housemaid", "Beauty Salon Worker", "Manicurist", "Massage Therapist",
        "Canteen Vendor", "Street Vendor", "Online Seller", "Grocery Staff", "Waitress", "Farm Helper",
        "Dressmaker", "Day Care Worker", "Food Stall Vendor", "Factory Worker", "Sari-Sari Store Owner"
    ];

    public static $fatherOccupations = [
        "Farmer", "Driver", "Construction Worker", "Security Guard", "Fisherman", "Barangay Tanod",
        "Jeepney Driver", "Tricycle Driver", "Delivery Rider", "Mechanic", "Carpenter", "Welder",
        "Electrician", "Factory Worker", "Bus Driver", "Painter", "Plumber", "Warehouse Staff",
        "Rice Farmer", "Motorcycle Mechanic", "Janitor", "Mason", "Coconut Harvester", "Barangay Worker",
        "Dock Worker", "Truck Driver", "Shoemaker", "Barber", "Small Business Owner", "Appliance Repairman"
    ];

    public static $barangays = [
        "Bitin", "Calo", "Dila", "Maitim", "Masaya", "Puypuy", "San Antonio", "San Isidro",
        "Santa Cruz", "Santo Domingo", "Tagumpay", "Tranca", "San Agustin", "San Nicolas"
    ];

    public static $elementarySchools = [
        "Bitin Elementary School", "Calo Elementary School", "Dila Elementary School",
        "Maitim Elementary School", "Masaya Elementary School", "Puypuy Elementary School",
        "San Antonio Elementary School", "San Isidro Elementary School", "Santa Cruz Elementary School",
        "Santo Domingo Elementary School", "Tagumpay Elementary School", "Tranca Elementary School",
        "San Agustin Elementary School", "San Nicolas Elementary School"
    ];

    public static $secondarySchools = [
        "Bitin Integrated National High School", "Calo Integrated National High School",
        "Dila Integrated National High School", "Maitim Integrated National High School",
        "Masaya Integrated National High School", "Puypuy Integrated National High School",
        "San Antonio Integrated National High School", "San Isidro Integrated National High School",
        "Santa Cruz Integrated National High School", "Santo Domingo Integrated National High School",
        "Tagumpay Integrated National High School", "Tranca Integrated National High School",
        "San Agustin Integrated National High School", "San Nicolas Integrated National High School"
    ];

    public static $tertiarySchools = [
        'Laguna State Polytechnic University - Santa Cruz',
        'Laguna State Polytechnic University - Los Baños',
        'Laguna University',
        'Polytechnic University of the Philippines - Calauan',
        'University of the Philippines - Los Baños'
    ];

    public static $tertiaryCourses = [
        "BS Agriculture", "BS Education", "BS Computer Science", "BS Information Technology", "BS Accountancy",
        "BS Business Administration", "BS Hospitality Management", "BS Tourism Management", "BS Civil Engineering",
        "BS Electrical Engineering", "BS Mechanical Engineering", "BS Electronics Engineering",
        "BS Industrial Engineering", "BS Nursing", "BS Pharmacy", "BS Medical Technology",
        "BS Psychology", "BS Criminology", "BS Social Work", "BS Public Administration",
        "BS Biology", "BS Environmental Science", "BS Fisheries", "BS Forestry"
    ];

    public static $luzonCities = [
        "Bay, Laguna", "Manila", "Quezon City", "Calamba, Laguna", "San Pablo, Laguna",
        "Los Baños, Laguna", "Santa Cruz, Laguna", "Biñan, Laguna", "Cabuyao, Laguna",
        "Cavite City", "Batangas City", "Lipa City", "Tanauan, Batangas", "Angeles City",
        "San Fernando, Pampanga", "Cabanatuan City", "Baguio City", "Olongapo City"
    ];

    public static $skills = [
        "Computer Literacy", "Microsoft Office", "Data Entry", "Customer Service", "Communication Skills",
        "Time Management", "Team Work", "Problem Solving", "Adaptability", "Fast Learner",
        "Organization Skills", "Attention to Detail", "Photography", "Video Editing", "Graphic Design",
        "Social Media Management", "Content Writing", "Basic Programming", "Web Research", "Filing",
        "Typing", "Encoding", "Inventory Management", "Cash Handling", "Sales", "Marketing"
    ];

    public static function randomPhone()
    {
        return '09' . rand(100000000, 999999999);
    }

    public static function houseNumber()
    {
        return 'Blk ' . rand(1, 30) . ' Lot ' . rand(1, 10);
    }

    public static function calculateAge($birthdate)
    {
        return now()->year - $birthdate->year;
    }

    public static function emailFromName($firstname, $lastname)
    {
        $cleanFirst = strtolower(preg_replace('/[^a-z]/i', '', $firstname));
        $cleanLast = strtolower(preg_replace('/[^a-z]/i', '', $lastname));
        return $cleanFirst . '.' . $cleanLast . rand(1, 999) . '@gmail.com';
    }
}

