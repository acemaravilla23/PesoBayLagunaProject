<script setup>
import ScholarHeader from '@/Components/Modal/Components/ScholarHeader.vue';
import AccordionButton from '@/Components/Modal/Components/AccordionButton.vue';
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import TextInput from '@/Components/ui/TextInput.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';
import SecondaryButton from '@/Components/ui/SecondaryButton.vue';
import { ref, watch } from 'vue';
import { Transition } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Swal from 'sweetalert2';

// PROPS
const props = defineProps({
    route: String,
    isOpen: Boolean,
    applicant: Object,
});

// CLOSE MODAL
const emit = defineEmits(['close', 'updated']);

// OPEN SECTIONS
const openSections = ref({
    personal: true,
    education: false,
    family: false,
    contact: false
});

// FORM SETUP
const form = useForm({
    // Personal Information
    firstname: '',
    middle: '',
    lastname: '',
    suffix: '',
    sex: '',
    age: '',
    birthdate: '',
    civil_status: '',
    skill: '',

    // Address
    address_type: '',
    house_no: '',
    barangay: '',
    municipality: '',
    province: '',
    region: '',
    postal_code: '',

    // Elementary
    elementary_school: '',
    elementary_degree: '',
    elementary_year_lvl: '',
    elementary_date_attended: '',

    // Secondary
    secondary_school: '',
    secondary_degree: '',
    secondary_year_lvl: '',
    secondary_date_attended: '',

    // Tertiary
    tertiary_school: '',
    tertiary_degree: '',
    tertiary_year_lvl: '',
    tertiary_date_attended: '',

    // Technical/Vocational
    techvoc_school: '',
    techvoc_degree: '',
    techvoc_year_lvl: '',
    techvoc_date_attended: '',

    // GSIS Beneficiary
    name: '',
    relationship: '',

    // Mother's Information
    mother_firstname: '',
    mother_middle: '',
    mother_lastname: '',
    mother_suffix: '',
    mother_occupation: '',
    mother_contact: '',

    // Father's Information
    father_firstname: '',
    father_middle: '',
    father_lastname: '',
    father_suffix: '',
    father_occupation: '',
    father_contact: '',

    // Contact Information
    phone: '',
    email: '',
    socmed: '',
    socmed_name: ''
});

// POPULATE FORM WITH SCHOLAR DATA
const populateForm = () => {
    if (!props.applicant) return;

    Object.keys(form).forEach(key => {
        if (key in props.applicant) {
            form[key] = props.applicant[key] || '';
        }
    });

    // Convert date format for proper input display
    if (props.applicant.birthdate) {
        form.birthdate = formatDateForInput(props.applicant.birthdate);
    }
};

// Watch for scholar prop changes
watch(() => props.applicant, (newApplicant) => {
    if (newApplicant) {
        populateForm();
    }
}, { immediate: true });

// UTILITIES
const formatDateForInput = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toISOString().split('T')[0];
};

// TOGGLE ACCORDION
const toggleSection = (section) => {
    openSections.value[section] = !openSections.value[section];
};

// CLOSE MODAL
const closeModal = () => {
    emit('close');
};

// SUBMIT FORM
const submitForm = () => {
    Swal.fire({
        title: 'Are you sure?',
        text: "You're about to update this applicant's information.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, update it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            form.put(route(props.route, props.applicant.applicant_id), {
                preserveScroll: true,
                onSuccess: () => {
                    Swal.fire(
                        'Updated!',
                        'Applicant information has been updated.',
                        'success'
                    );
                    emit('updated');
                    emit('close');
                },
                onError: (errors) => {
                    Swal.fire({
                        title: 'Validation Error',
                        text: Object.values(errors).join('\n'),
                        icon: 'error',
                        confirmButtonText: 'Okay'
                    });
                }
            });
        }
    });
};


// Force Inertia to generate the route
const definedRoute = route().current();

</script>


<template>
    <Transition name="fade">
        <div v-if="isOpen" class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="closeModal"></div>
    </Transition>

    <Transition name="modal">
        <div v-if="isOpen"
            class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
            <div class="relative bg-white rounded-lg shadow-lg max-w-4xl w-full max-h-[90vh] overflow-hidden">

                <!-- Modal header -->
                <ModalHeader>
                    <h3 class="text-xl font-semibold text-gray-900">
                        Edit Applicant Information
                    </h3>
                    <CloseButton @click="closeModal"></CloseButton>
                </ModalHeader>
                <!-- Modal Header End -->

                <!-- Form Start -->
                <form @submit.prevent="submitForm">
                    <!-- Modal Body -->
                    <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(95vh-120px)]">
                        <div v-if="applicant" class="space-y-6">

                            <!-- Scholar Header -->
                            <ScholarHeader :profile-pic="applicant.profile_pic" :firstname="applicant.firstname"
                                :middle="applicant.middle" :lastname="applicant.lastname" :suffix="applicant.suffix"
                                :spes-id="applicant.spes_id" :type="applicant.type" :avail-no="applicant.avail_no"
                                :avail-type="applicant.avail_type" :status="applicant.status" :form="form" />
                            <!-- Scholar Header End -->

                            <!-- Personal Information -->
                            <div
                                class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm">
                                <!-- Accordion Button -->
                                <AccordionButton label="Personal Information" :onClick="() => toggleSection('personal')"
                                    :openSection="openSections.personal" />
                                <!-- Accordion Content -->
                                <Transition name="accordion">
                                    <div v-show="openSections.personal" class="p-5 border-b border-gray-200">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <!-- Basic Personal Details -->
                                            <TextInput id="firstname" name="firstname" label="Firstname" type="text"
                                                v-model="form.firstname" :message="form.errors.firstname" />

                                            <TextInput id="middle" name="middle" label="Middle Name (Optional)"
                                                type="text" v-model="form.middle" :message="form.errors.middle" />

                                            <TextInput id="lastname" name="lastname" label="Last Name" type="text"
                                                v-model="form.lastname" :message="form.errors.lastname" />

                                            <TextInput id="suffix" name="suffix" label="Suffix (Optional)" type="text"
                                                v-model="form.suffix" :message="form.errors.suffix" />
                                            <div>
                                                <label for="sex" class="input-label text-xs">Gender</label>
                                                <select id="sex" v-model="form.sex"
                                                    class="input-field py-2.5 text-sm rounded-md w-full">
                                                    <option value="Male">Male</option>
                                                    <option value="Female">Female</option>
                                                </select>
                                            </div>
                                            <TextInput id="birthdate" name="birthdate" label="Birthdate" type="date"
                                                v-model="form.birthdate" :message="form.errors.birthdate" />
                                            <TextInput id="age" name="age" label="Age" type="number" v-model="form.age"
                                                :message="form.errors.age" />
                                            <div>
                                                <label for="civil_status" class="input-label text-xs">Civil
                                                    Status</label>
                                                <select id="civil_status" v-model="form.civil_status"
                                                    class="input-field py-2.5 text-sm rounded-md w-full">
                                                    <option value="Single">Single</option>
                                                    <option value="Married">Married</option>
                                                    <option value="Widowed">Widowed</option>
                                                    <option value="Divorced">Divorced</option>
                                                    <option value="Separated">Separated</option>
                                                </select>
                                            </div>

                                            <!-- Address Information -->
                                            <div class="md:col-span-2 mt-4">
                                                <h3 class="text-lg font-medium text-gray-900">Address Information
                                                </h3>
                                            </div>

                                            <div>
                                                <label for="address_type" class="input-label text-xs">Address
                                                    Type</label>
                                                <select id="address_type" v-model="form.address_type"
                                                    class="input-field py-2.5 text-sm rounded-md w-full">
                                                    <option value="Present">Present</option>
                                                    <option value="Permanent">Permanent</option>
                                                </select>
                                            </div>

                                            <TextInput id="house_no" name="house_no" label="House No." type="text"
                                                v-model="form.house_no" :message="form.errors.house_no" />

                                            <TextInput id="barangay" name="barangay" label="Barangay" type="text"
                                                v-model="form.barangay" :message="form.errors.barangay" />

                                            <TextInput id="municipality" name="municipality" label="Municipality"
                                                type="text" v-model="form.municipality"
                                                :message="form.errors.municipality" />

                                            <TextInput id="province" name="province" label="Province" type="text"
                                                v-model="form.province" :message="form.errors.province" />

                                            <TextInput id="region" name="region" label="Region" type="text"
                                                v-model="form.region" :message="form.errors.region" />

                                            <TextInput id="postal_code" name="postal_code" label="Postal Code"
                                                type="text" v-model="form.postal_code"
                                                :message="form.errors.postal_code" />

                                            <!-- Skills Information -->
                                            <div class="md:col-span-2 mt-4">
                                                <h3 class="text-lg font-medium text-gray-900">Skills Information
                                                </h3>
                                            </div>

                                            <!-- Skills -->
                                            <div class="md:col-span-2">
                                                <label for="skill" class="input-label text-xs">Skill/s</label>
                                                <textarea id="skill" v-model="form.skill" rows="3"
                                                    class="input-field py-2.5 text-sm rounded-md w-full">
                                                </textarea>
                                            </div>
                                        </div>
                                    </div>
                                </Transition>
                            </div>
                            <!-- Personal Information End -->


                            <!-- Education Information -->
                            <div
                                class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm mt-4">
                                <AccordionButton label="Education Information"
                                    :onClick="() => toggleSection('education')" :openSection="openSections.education" />

                                <!-- Accordion Content -->
                                <Transition name="accordion">
                                    <div v-show="openSections.education" class="p-5 border-b border-gray-200">
                                        <div class="space-y-6">
                                            <!-- Elementary -->
                                            <div class="border border-gray-200 rounded-lg p-4">
                                                <h3 class="text-lg font-medium text-gray-900 mb-4">Elementary</h3>
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                    <TextInput id="elementary_school" name="elementary_school"
                                                        label="School Name" type="text" v-model="form.elementary_school"
                                                        :message="form.errors.elementary_school" />

                                                    <TextInput id="elementary_degree" name="elementary_degree"
                                                        label="Degree/Course" type="text"
                                                        v-model="form.elementary_degree"
                                                        :message="form.errors.elementary_degree" />

                                                    <TextInput id="elementary_year_lvl" name="elementary_year_lvl"
                                                        label="Year Level" type="text"
                                                        v-model="form.elementary_year_lvl"
                                                        :message="form.errors.elementary_year_lvl" />

                                                    <TextInput id="elementary_date_attended"
                                                        name="elementary_date_attended" label="Date Attended"
                                                        type="date" v-model="form.elementary_date_attended"
                                                        :message="form.errors.elementary_date_attended" />
                                                </div>
                                            </div>

                                            <!-- Secondary -->
                                            <div class="border border-gray-200 rounded-lg p-4">
                                                <h3 class="text-lg font-medium text-gray-900 mb-4">Secondary</h3>
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                    <TextInput id="secondary_school" name="secondary_school"
                                                        label="School Name" type="text" v-model="form.secondary_school"
                                                        :message="form.errors.secondary_school" />

                                                    <TextInput id="secondary_degree" name="secondary_degree"
                                                        label="Degree/Course" type="text"
                                                        v-model="form.secondary_degree"
                                                        :message="form.errors.secondary_degree" />

                                                    <TextInput id="secondary_year_lvl" name="secondary_year_lvl"
                                                        label="Year Level" type="text" v-model="form.secondary_year_lvl"
                                                        :message="form.errors.secondary_year_lvl" />

                                                    <TextInput id="secondary_date_attended"
                                                        name="secondary_date_attended" label="Date Attended" type="date"
                                                        v-model="form.secondary_date_attended"
                                                        :message="form.errors.secondary_date_attended" />
                                                </div>
                                            </div>

                                            <!-- Tertiary -->
                                            <div class="border border-gray-200 rounded-lg p-4">
                                                <h3 class="text-lg font-medium text-gray-900 mb-4">Tertiary</h3>
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                    <TextInput id="tertiary_school" name="tertiary_school"
                                                        label="School Name" type="text" v-model="form.tertiary_school"
                                                        :message="form.errors.tertiary_school" />

                                                    <TextInput id="tertiary_degree" name="tertiary_degree"
                                                        label="Degree/Course" type="text" v-model="form.tertiary_degree"
                                                        :message="form.errors.tertiary_degree" />

                                                    <TextInput id="tertiary_year_lvl" name="tertiary_year_lvl"
                                                        label="Year Level" type="text" v-model="form.tertiary_year_lvl"
                                                        :message="form.errors.tertiary_year_lvl" />

                                                    <TextInput id="tertiary_date_attended" name="tertiary_date_attended"
                                                        label="Date Attended" type="date"
                                                        v-model="form.tertiary_date_attended"
                                                        :message="form.errors.tertiary_date_attended" />
                                                </div>
                                            </div>

                                            <!-- Technical/Vocational -->
                                            <div class="border border-gray-200 rounded-lg p-4">
                                                <h3 class="text-lg font-medium text-gray-900 mb-4">Technical/Vocational
                                                </h3>
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                    <TextInput id="techvoc_school" name="techvoc_school"
                                                        label="School Name (Optional)" type="text"
                                                        v-model="form.techvoc_school"
                                                        :message="form.errors.techvoc_school" />

                                                    <TextInput id="techvoc_degree" name="techvoc_degree"
                                                        label="Degree/Course (Optional)" type="text"
                                                        v-model="form.techvoc_degree"
                                                        :message="form.errors.techvoc_degree" />

                                                    <TextInput id="techvoc_year_lvl" name="techvoc_year_lvl"
                                                        label="Year Level (Optional)" type="text"
                                                        v-model="form.techvoc_year_lvl"
                                                        :message="form.errors.techvoc_year_lvl" />

                                                    <TextInput id="techvoc_date_attended" name="techvoc_date_attended"
                                                        label="Date Attended (Optional)" type="date"
                                                        v-model="form.techvoc_date_attended"
                                                        :message="form.errors.techvoc_date_attended" />
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </Transition>
                            </div>
                            <!-- Education Information End -->

                            <!-- Family Information -->
                            <div
                                class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm mt-4">
                                <AccordionButton label="Family Information" :onClick="() => toggleSection('family')"
                                    :openSection="openSections.family" />
                                <!-- Accordion Content -->
                                <Transition name="accordion">
                                    <div v-show="openSections.family" class="p-5 border-b border-gray-200">
                                        <div class="space-y-6">
                                            <!-- GSIS Beneficiary -->
                                            <div class="border border-gray-200 rounded-lg p-4">
                                                <h3 class="text-lg font-medium text-gray-900 mb-4">GSIS Beneficiary</h3>
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                    <TextInput id="name" name="name" label="GSIS Fullname" type="text"
                                                        v-model="form.name" :message="form.errors.name" />
                                                    <div>
                                                        <label for="relationship" class="input-label text-xs">GSIS
                                                            Relationship</label>
                                                        <select id="relationship" v-model="form.relationship"
                                                            class="input-field py-2.5 text-sm rounded-md w-full">
                                                            <option value="Father">Father</option>
                                                            <option value="Mother">Mother</option>
                                                            <option value="Grandfather">Grandfather</option>
                                                            <option value="Grandmother">Grandmother</option>
                                                            <option value="Brother">Brother</option>
                                                            <option value="Sister">Sister</option>
                                                            <option value="Friend">Friend</option>
                                                            <option value="Colleague">Colleague</option>
                                                            <option value="Spouse">Spouse</option>
                                                            <option value="Partner">Partner</option>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Mother's Information -->
                                            <div class="border border-gray-200 rounded-lg p-4">
                                                <h3 class="text-lg font-medium text-gray-900 mb-4">Mother's Information
                                                </h3>
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                    <TextInput id="mother_firstname" name="mother_firstname"
                                                        label="First Name" type="text" v-model="form.mother_firstname"
                                                        :message="form.errors.mother_firstname" />
                                                    <TextInput id="mother_middle" name="mother_middle"
                                                        label="Middle Name (Optional)" type="text"
                                                        v-model="form.mother_middle"
                                                        :message="form.errors.mother_middle" />
                                                    <TextInput id="mother_lastname" name="mother_lastname"
                                                        label="Last Name" type="text" v-model="form.mother_lastname"
                                                        :message="form.errors.mother_lastname" />
                                                    <TextInput id="mother_suffix" name="mother_suffix"
                                                        label="Suffix (Optional)" type="text"
                                                        v-model="form.mother_suffix"
                                                        :message="form.errors.mother_suffix" />
                                                    <TextInput id="mother_occupation" name="mother_occupation"
                                                        label="Occupation" type="text" v-model="form.mother_occupation"
                                                        :message="form.errors.mother_occupation" />
                                                    <TextInput id="mother_contact" name="mother_contact"
                                                        label="Contact Number" type="text" v-model="form.mother_contact"
                                                        :message="form.errors.mother_contact" />
                                                </div>
                                            </div>

                                            <!-- Father's Information -->
                                            <div class="border border-gray-200 rounded-lg p-4">
                                                <h3 class="text-lg font-medium text-gray-900 mb-4">Father's Information
                                                </h3>
                                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                    <TextInput id="father_firstname" name="father_firstname"
                                                        label="First Name" type="text" v-model="form.father_firstname"
                                                        :message="form.errors.father_firstname" />
                                                    <TextInput id="father_middle" name="father_middle"
                                                        label="Middle Name (Optional)" type="text"
                                                        v-model="form.father_middle"
                                                        :message="form.errors.father_middle" />
                                                    <TextInput id="father_lastname" name="father_lastname"
                                                        label="Last Name" type="text" v-model="form.father_lastname"
                                                        :message="form.errors.father_lastname" />
                                                    <TextInput id="father_suffix" name="father_suffix"
                                                        label="Suffix (Optional)" type="text"
                                                        v-model="form.father_suffix"
                                                        :message="form.errors.father_suffix" />
                                                    <TextInput id="father_occupation" name="father_occupation"
                                                        label="Occupation" type="text" v-model="form.father_occupation"
                                                        :message="form.errors.father_occupation" />
                                                    <TextInput id="father_contact" name="father_contact"
                                                        label="Contact Number" type="text" v-model="form.father_contact"
                                                        :message="form.errors.father_contact" />
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </Transition>
                            </div>
                            <!-- Family Information End -->

                            <!-- Contact Information -->
                            <div
                                class="border border-gray-200 rounded-lg overflow-hidden transition-all duration-500 hover:shadow-sm mt-4">
                                <AccordionButton label="Contact Information" :onClick="() => toggleSection('contact')"
                                    :openSection="openSections.contact" />
                                <!-- Accordion Content -->
                                <Transition name="accordion">
                                    <div v-show="openSections.contact" class="p-5 border-b border-gray-200">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                                            <TextInput id="phone" name="phone" label="Phone Number" type="text"
                                                v-model="form.phone" :message="form.errors.phone" />
                                            <TextInput id="email" name="email" label="Email" type="text"
                                                v-model="form.email" :message="form.errors.email" />
                                            <div>
                                                <label for="socmed" class="input-label text-xs">Social Media
                                                    Account</label>
                                                <select id="socmed" v-model="form.socmed"
                                                    class="input-field py-2.5 text-sm rounded-md w-full">
                                                    <option value="Facebook">Facebook</option>
                                                    <option value="Twitter">Twitter</option>
                                                    <option value="Instagram">Instagram</option>
                                                </select>
                                            </div>
                                            <TextInput id="socmed_name" name="socmed_name"
                                                label="Social Media Account Name" type="text" v-model="form.socmed_name"
                                                :message="form.errors.socmed_name" />
                                        </div>
                                    </div>
                                </Transition>

                            </div>
                            <!-- Contact Information End -->

                            <!-- Modal footer -->
                            <div
                                class="flex items-center space-x-2 justify-end pt-5 border-t border-gray-200 rounded-b">
                                <SecondaryButton @click="closeModal" class="rounded-lg text-sm font-medium px-5 py-2.5">
                                    Close
                                </SecondaryButton>
                                <PrimaryButton @click="submitForm" :disabled="form.processing"
                                    class="rounded-lg text-sm font-medium px-5 py-2.5">
                                    Save Changes
                                </PrimaryButton>
                            </div>
                            <!-- Modal Footer End -->

                        </div>
                    </div>
                </form>
                <!-- Form End -->

            </div>
        </div>
    </Transition>

</template>


<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.modal-enter-active,
.modal-leave-active {
    transition: all 0.3s ease;
}

.modal-enter-from {
    opacity: 0;
    transform: translateY(-20px) scale(0.95);
}

.modal-leave-to {
    opacity: 0;
    transform: translateY(20px) scale(0.95);
}

.accordion-enter-active,
.accordion-leave-active {
    transition: all 0.5s ease;
    overflow: hidden;
}

.accordion-enter-from,
.accordion-leave-to {
    max-height: 0;
    opacity: 0;
    padding-top: 0;
    padding-bottom: 0;
}

.accordion-enter-to,
.accordion-leave-from {
    max-height: 1000px;
    opacity: 1;
}
</style>
