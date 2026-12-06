<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import MainTitle from '@/Components/Admin/MainTitle.vue';
import ModalHeader from '@/Components/Modal/Components/ModalHeader.vue';
import CloseButton from '@/Components/Modal/Components/CloseButton.vue';
import PrimaryButton from '@/Components/ui/PrimaryButton.vue';
import SecondaryButton from '@/Components/ui/SecondaryButton.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch, Transition, nextTick } from 'vue';
import axios from 'axios';
import Swal from 'sweetalert2';

const page = usePage();
const me = computed(() => page.props.auth?.user || null);
const myEmail = computed(() => me.value?.email || '');
const myUserId = computed(() => me.value?.id || me.value?.user_id || null);
const myAvatarUrl = computed(() => {
    const p = me.value?.profile_picture;
    if (!p) return null;
    let s = p.toString();
    if (/^https?:\/\//i.test(s)) return s;
    s = s.replace(/^public\//, '');
    if (s.startsWith('/')) return s;
    return `/${s}`;
});
const myAvatarBroken = ref(false);
watch(myAvatarUrl, () => {
    myAvatarBroken.value = false;
});

const conversations = ref([]);
const selectedConversationId = ref(null);
const messages = ref([]);
const messageText = ref('');
const messageImageInput = ref(null);
const messageImageFile = ref(null);
const messageImagePreviewUrl = ref(null);
const loadingConversations = ref(false);
const loadingMessages = ref(false);
const sending = ref(false);
const showArchived = ref(false);
const headerMenuOpen = ref(false);
const showParticipantsModal = ref(false);
const participants = ref([]);
const loadingParticipants = ref(false);
const existingParticipantIds = ref([]);

const pollTimer = ref(null);
const hasInitializedSelection = ref(false);

const showImageModal = ref(false);
const imageModalUrl = ref(null);
const chatScrollEl = ref(null);

const selectedConversation = computed(() => {
    return conversations.value.find(c => c.conversation_id === selectedConversationId.value) || null;
});

const formatConversationTime = (ts) => {
    if (!ts) return '';
    const d = new Date(ts);
    if (Number.isNaN(d.getTime())) return '';
    return d.toLocaleString();
};

const parseTsToMs = (v) => {
    if (!v) return 0;
    const s = v.toString();
    const t = Date.parse(s);
    return Number.isFinite(t) ? t : 0;
};

const ensureLoggedIn = async () => {
    if (myEmail.value) return true;
    await Swal.fire({
        title: 'Not logged in',
        text: 'Your session may have expired. Please log in again.',
        icon: 'warning',
        confirmButtonText: 'Go to Login',
    });
    window.location.href = route('login');
    return false;
};

const scrollChatToBottom = () => {
    if (!chatScrollEl.value) return;
    chatScrollEl.value.scrollTop = chatScrollEl.value.scrollHeight;
};

const fetchConversations = async () => {
    if (!(await ensureLoggedIn())) return;
    loadingConversations.value = true;
    try {
        const res = await axios.get('/api/chat/conversations', { params: { email: myEmail.value, archived_only: showArchived.value ? 1 : 0 } });
        const list = res.data?.data?.conversations || [];
        conversations.value = Array.isArray(list) ? list : [];
        conversations.value.sort((a, b) => {
            const at = parseTsToMs(a?.last_message?.created_at || a?.updated_at || a?.created_at);
            const bt = parseTsToMs(b?.last_message?.created_at || b?.updated_at || b?.created_at);
            return bt - at;
        });

        const ids = new Set(conversations.value.map(c => c.conversation_id));
        if (conversations.value.length > 0) {
            if (!hasInitializedSelection.value) {
                selectedConversationId.value = conversations.value[0].conversation_id;
                hasInitializedSelection.value = true;
            } else if (selectedConversationId.value && !ids.has(selectedConversationId.value)) {
                selectedConversationId.value = conversations.value[0].conversation_id;
            }
        }
    } finally {
        loadingConversations.value = false;
    }
};

const fetchMessages = async () => {
    if (!(await ensureLoggedIn()) || !selectedConversationId.value) return;
    loadingMessages.value = true;
    try {
        const res = await axios.get(`/api/chat/conversations/${selectedConversationId.value}/messages`, {
            params: { email: myEmail.value, limit: 50 },
        });
        messages.value = res.data?.data?.messages || [];
        await nextTick();
        scrollChatToBottom();
        setTimeout(() => {
            scrollChatToBottom();
        }, 120);
        await axios.post(`/api/chat/conversations/${selectedConversationId.value}/read`, { email: myEmail.value });
        await fetchConversations();
    } finally {
        loadingMessages.value = false;
    }
};

const fetchParticipants = async () => {
    if (!(await ensureLoggedIn()) || !selectedConversationId.value) return;
    loadingParticipants.value = true;
    try {
        const res = await axios.get(`/api/chat/conversations/${selectedConversationId.value}/participants`, {
            params: { email: myEmail.value },
        });
        participants.value = res.data?.data?.participants || [];
        existingParticipantIds.value = participants.value.map(p => p.user_id);
    } finally {
        loadingParticipants.value = false;
    }
};

const openParticipants = async () => {
    showParticipantsModal.value = true;
    await fetchParticipants();
};

const openAddParticipants = async () => {
    showAddParticipantsModal.value = true;
    userRole.value = 'SPES';
    await fetchParticipants();
    await fetchUsers();
};

const toggleHeaderMenu = () => {
    headerMenuOpen.value = !headerMenuOpen.value;
};

const handleImgError = (obj, key) => {
    if (obj && Object.prototype.hasOwnProperty.call(obj, key)) {
        obj[key] = null;
    }
};

const removeParticipant = async (userId) => {
    if (!(await ensureLoggedIn()) || !selectedConversationId.value) return;
    const result = await Swal.fire({
        title: 'Remove participant?',
        text: 'Do you want to remove this participant/s from the group?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Remove',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#DC2626',
    });
    if (!result.isConfirmed) return;

    await axios.delete(`/api/chat/groups/${selectedConversationId.value}/participants/${userId}`, {
        data: { email: myEmail.value },
    });
    participants.value = participants.value.filter(p => p.user_id !== userId);
    existingParticipantIds.value = participants.value.map(p => p.user_id);
    await fetchConversations();
};

const toggleArchivedList = async () => {
    showArchived.value = !showArchived.value;
    selectedConversationId.value = null;
    messages.value = [];
    hasInitializedSelection.value = false;
    await fetchConversations();
};

const archiveSelected = async () => {
    if (!(await ensureLoggedIn()) || !selectedConversationId.value) return;
    await axios.post(`/api/chat/conversations/${selectedConversationId.value}/archive`, { email: myEmail.value });
    selectedConversationId.value = null;
    messages.value = [];
    await fetchConversations();
    if (conversations.value.length > 0) {
        selectedConversationId.value = conversations.value[0].conversation_id;
        await fetchMessages();
    }
};

const unarchiveSelected = async () => {
    if (!(await ensureLoggedIn()) || !selectedConversationId.value) return;
    await axios.post(`/api/chat/conversations/${selectedConversationId.value}/unarchive`, { email: myEmail.value });
    await fetchConversations();
    if (showArchived.value) {
        selectedConversationId.value = null;
        messages.value = [];
        if (conversations.value.length > 0) {
            selectedConversationId.value = conversations.value[0].conversation_id;
            await fetchMessages();
        }
    }
};

const groupAvatarInput = ref(null);
const triggerGroupAvatar = () => {
    if (groupAvatarInput.value) {
        groupAvatarInput.value.click();
    }
};

const uploadGroupAvatar = async (event) => {
    if (!myEmail.value || !selectedConversationId.value) return;
    const file = event?.target?.files?.[0];
    if (!file) return;
    const formData = new FormData();
    formData.append('email', myEmail.value);
    formData.append('avatar', file);
    const res = await axios.post(`/api/chat/groups/${selectedConversationId.value}/avatar`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
    });
    const url = res.data?.data?.avatar_url;
    if (url) {
        conversations.value = conversations.value.map(c => {
            if (c.conversation_id === selectedConversationId.value) {
                return { ...c, avatar_url: url };
            }
            return c;
        });
    }
    await fetchConversations();
    if (groupAvatarInput.value) groupAvatarInput.value.value = '';
};

const triggerMessageImage = () => {
    if (messageImageInput.value) {
        messageImageInput.value.click();
    }
};

const clearMessageImage = () => {
    if (messageImagePreviewUrl.value) {
        URL.revokeObjectURL(messageImagePreviewUrl.value);
    }
    messageImagePreviewUrl.value = null;
    messageImageFile.value = null;
    if (messageImageInput.value) messageImageInput.value.value = '';
};

const onMessageImagePicked = (event) => {
    const file = event?.target?.files?.[0];
    if (!file) return;
    clearMessageImage();
    messageImageFile.value = file;
    messageImagePreviewUrl.value = URL.createObjectURL(file);
};

const openImagePreview = (url) => {
    if (!url) return;
    imageModalUrl.value = url;
    showImageModal.value = true;
};

const sendMessage = async () => {
    if (!myEmail.value || !selectedConversationId.value) return;
    const body = messageText.value.trim();
    const hasImage = !!messageImageFile.value;
    if (!hasImage && !body) return;
    sending.value = true;
    try {
        if (hasImage) {
            const formData = new FormData();
            formData.append('email', myEmail.value);
            formData.append('conversation_id', selectedConversationId.value);
            if (body) formData.append('body', body);
            formData.append('image', messageImageFile.value);
            await axios.post('/api/chat/messages', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
        } else {
            await axios.post('/api/chat/messages', {
                email: myEmail.value,
                conversation_id: selectedConversationId.value,
                body,
            });
        }
        messageText.value = '';
        clearMessageImage();
        await fetchMessages();
    } finally {
        sending.value = false;
    }
};

const showGroupModal = ref(false);
const showDirectModal = ref(false);
const groupTitle = ref('');
const userSearch = ref('');
const userRole = ref('SPES');
const includeAll = ref(false);
const userResults = ref([]);
const selectedUserIds = ref(new Set());
const savingGroup = ref(false);
const savingDirect = ref(false);
let includeAllBackup = new Set();

const fetchUsers = async (all = false) => {
    if (!myEmail.value) return;
    const res = await axios.get('/api/chat/admin/users', {
        params: { email: myEmail.value, q: userSearch.value, role: userRole.value, limit: all ? 500 : 25 },
    });
    const list = res.data?.data?.users || [];
    if (showAddParticipantsModal.value && selectedConversation.value?.type === 'group' && existingParticipantIds.value.length > 0) {
        const existing = new Set(existingParticipantIds.value);
        userResults.value = list.filter(u => !existing.has(u.user_id));
    } else {
        userResults.value = list;
    }
};

const toggleUser = (id) => {
    const next = new Set(selectedUserIds.value);
    if (next.has(id)) {
        next.delete(id);
        if (showGroupModal.value && includeAll.value) includeAll.value = false;
    } else {
        if (showDirectModal.value) {
            next.clear();
        }
        next.add(id);
    }
    selectedUserIds.value = next;
};

const toggleIncludeAll = async () => {
    if (includeAll.value) {
        includeAll.value = false;
        selectedUserIds.value = new Set(includeAllBackup);
        includeAllBackup = new Set();
        return;
    }

    includeAllBackup = new Set(selectedUserIds.value);
    includeAll.value = true;
    await fetchUsers(true);
    selectedUserIds.value = new Set(userResults.value.map(u => u.user_id));
};

const createGroup = async () => {
    if (!myEmail.value) return;
    const title = groupTitle.value.trim();
    if (!title) return;
    const ids = Array.from(selectedUserIds.value);
    if (ids.length === 0) return;
    savingGroup.value = true;
    try {
        const res = await axios.post('/api/chat/groups', {
            email: myEmail.value,
            title,
            participant_user_ids: ids,
        });
        showGroupModal.value = false;
        groupTitle.value = '';
        userSearch.value = '';
        userResults.value = [];
        selectedUserIds.value = new Set();
        await fetchConversations();
        const newId = res.data?.data?.conversation_id;
        if (newId) {
            selectedConversationId.value = newId;
            await fetchMessages();
        }
    } finally {
        savingGroup.value = false;
    }
};

const createDirect = async () => {
    if (!myEmail.value) return;
    const ids = Array.from(selectedUserIds.value);
    if (ids.length === 0) return;
    savingDirect.value = true;
    try {
        const res = await axios.post('/api/chat/direct', {
            email: myEmail.value,
            other_user_id: ids[0],
        });
        showDirectModal.value = false;
        userSearch.value = '';
        userResults.value = [];
        selectedUserIds.value = new Set();
        await fetchConversations();
        const newId = res.data?.data?.conversation_id;
        if (newId) {
            selectedConversationId.value = newId;
            await fetchMessages();
        }
    } finally {
        savingDirect.value = false;
    }
};

const showAddParticipantsModal = ref(false);
const savingParticipants = ref(false);

const closeUserModal = () => {
    showGroupModal.value = false;
    showAddParticipantsModal.value = false;
    showDirectModal.value = false;
    includeAll.value = false;
    includeAllBackup = new Set();
    groupTitle.value = '';
    userSearch.value = '';
    userResults.value = [];
    selectedUserIds.value = new Set();
};

const addParticipants = async () => {
    if (!myEmail.value || !selectedConversationId.value) return;
    const ids = Array.from(selectedUserIds.value);
    if (ids.length === 0) return;
    savingParticipants.value = true;
    try {
        await axios.post(`/api/chat/groups/${selectedConversationId.value}/participants`, {
            email: myEmail.value,
            participant_user_ids: ids,
        });
        showAddParticipantsModal.value = false;
        userSearch.value = '';
        userResults.value = [];
        selectedUserIds.value = new Set();
        await fetchConversations();
        await fetchMessages();
    } finally {
        savingParticipants.value = false;
    }
};

watch(selectedConversationId, async () => {
    await fetchMessages();
});

watch([userSearch, userRole], async () => {
    if (showGroupModal.value || showAddParticipantsModal.value || showDirectModal.value) {
        await fetchUsers(includeAll.value && showGroupModal.value);
        if (includeAll.value && showGroupModal.value) {
            selectedUserIds.value = new Set(userResults.value.map(u => u.user_id));
        }
    }
});

onMounted(async () => {
    await fetchConversations();
    await fetchMessages();
    pollTimer.value = setInterval(async () => {
        await fetchConversations();
        if (selectedConversationId.value) {
            await fetchMessages();
        }
    }, 4000);
});

onUnmounted(() => {
    if (pollTimer.value) clearInterval(pollTimer.value);
    if (messageImagePreviewUrl.value) {
        URL.revokeObjectURL(messageImagePreviewUrl.value);
    }
});
</script>

<template>
    <Head title="PESO | Messages" />

    <AdminLayout />

    <div class="p-0 xl:ml-68 md:px-3 md:py-0">
        <div class="mt-18 h-[calc(100vh-90px)] flex flex-col overflow-hidden">
            <div class="flex items-center justify-between flex-wrap">
                <MainTitle title="Messages" subtitle="Chat with SPES and Applicants, or create group chats." />

                <div class="flex items-center gap-2 mb-3 md:mb-0 ml-2">
                    <button class="button-primary px-4 py-2 text-sm rounded-lg font-medium"
                        @click="() => { showDirectModal = true; userRole = 'SPES'; fetchUsers(); }">
                        New Direct
                    </button>
                    <button class="button-primary px-4 py-2 text-sm rounded-lg font-medium"
                        @click="() => { showGroupModal = true; userRole = 'SPES'; fetchUsers(); }">
                        New Group
                    </button>
                </div>
            </div>

            <div class="p-2 md:p-4 bg-white flex-1 rounded-tl-lg rounded-tr-lg min-h-0 overflow-hidden">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 h-full min-h-0">
                    <div class="rounded-lg shadow-lg border border-gray-200 overflow-hidden flex flex-col h-full min-h-0">
                        <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between bg-white">
                            <div class="flex justify-between items-center w-full">
                                <div class="font-semibold text-gray-800">Chats</div>
                                <button type="button"
                                    class="text-xs px-2 py-1 rounded border border-gray-200 text-gray-700 hover:bg-gray-50"
                                    @click="toggleArchivedList">
                                    {{ showArchived ? 'Show Active' : 'View Archived' }}
                                </button>
                            </div>
                            <div v-if="loadingConversations" class="text-xs text-gray-500">Loading...</div>
                        </div>
                        <div class="flex-1 overflow-y-auto overflow-x-auto min-h-0">
                            <button v-for="c in conversations" :key="c.conversation_id" type="button"
                                class="w-full text-left px-4 py-3 border-b border-gray-100 hover:bg-blue-50 flex items-center justify-between"
                                :class="selectedConversationId === c.conversation_id ? 'bg-blue-50' : ''"
                                @click="selectedConversationId = c.conversation_id">
                                <div class="min-w-0 flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-lg overflow-hidden bg-gray-100 flex-shrink-0">
                                        <img v-if="c.avatar_url" :src="c.avatar_url" class="w-full h-full object-cover" @error="handleImgError(c, 'avatar_url')" />
                                        <div v-else class="w-full h-full flex items-center justify-center text-xs font-semibold text-blue-700 bg-blue-50">
                                            {{ (c.type === 'group' ? 'G' : (c.title || '?').toString().slice(0, 1).toUpperCase()) }}
                                        </div>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="font-medium text-gray-900 truncate">{{ c.title }}</div>
                                            <div class="text-[10px] text-gray-500 flex-shrink-0">
                                                {{ formatConversationTime(c.last_message?.created_at || c.updated_at) }}
                                            </div>
                                        </div>
                                        <div class="text-xs text-gray-600 truncate mt-0.5">
                                            {{ c.last_message?.body || 'No messages yet' }}
                                        </div>
                                    </div>
                                </div>
                                <div v-if="c.unread_count > 0" class="ml-3 text-xs font-semibold bg-red-500 text-white rounded-full px-2 py-1">
                                    {{ c.unread_count > 99 ? '99+' : c.unread_count }}
                                </div>
                            </button>
                            <div v-if="conversations.length === 0" class="p-6 text-sm text-gray-500">
                                No conversations yet.
                            </div>
                        </div>
                    </div>

                    <div class="md:col-span-2 rounded-lg shadow-lg border border-gray-200 overflow-hidden flex flex-col h-full min-h-0">
                        <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between bg-white">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-lg overflow-hidden bg-gray-100 flex-shrink-0">
                                    <img v-if="selectedConversation?.avatar_url" :src="selectedConversation.avatar_url" class="w-full h-full object-cover" @error="handleImgError(selectedConversation, 'avatar_url')" />
                                    <div v-else class="w-full h-full flex items-center justify-center text-xs font-semibold text-blue-700 bg-blue-50">
                                        {{ (selectedConversation?.type === 'group' ? 'G' : (selectedConversation?.title || '?').toString().slice(0, 1).toUpperCase()) }}
                                    </div>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-semibold text-gray-800 truncate">
                                        {{ selectedConversation?.title || 'Select a chat' }}
                                    </div>
                                </div>
                                <input ref="groupAvatarInput" type="file" accept="image/*" class="hidden" @change="uploadGroupAvatar" />
                            </div>
                            <div v-if="loadingMessages" class="text-xs text-gray-500">Loading...</div>
                            <div class="relative" v-if="selectedConversationId">
                                <button type="button"
                                    class="w-9 h-9 flex items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50"
                                    @click="toggleHeaderMenu">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zm8 0a2 2 0 11-4 0 2 2 0 014 0zm6 0a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                </button>
                                <div v-if="headerMenuOpen" class="absolute right-0 mt-2 w-48 bg-white border border-gray-200 rounded-lg shadow-lg overflow-hidden z-20">
                                    <button v-if="selectedConversation?.type === 'group'" type="button"
                                        class="w-full text-left px-4 py-2 text-sm hover:bg-gray-50"
                                        @click="() => { headerMenuOpen = false; openAddParticipants(); }">
                                        Add Participants
                                    </button>
                                    <button v-if="selectedConversation?.type === 'group'" type="button"
                                        class="w-full text-left px-4 py-2 text-sm hover:bg-gray-50"
                                        @click="() => { headerMenuOpen = false; openParticipants(); }">
                                        Show Participants
                                    </button>
                                    <button v-if="selectedConversation?.type === 'group'" type="button"
                                        class="w-full text-left px-4 py-2 text-sm hover:bg-gray-50"
                                        @click="() => { headerMenuOpen = false; triggerGroupAvatar(); }">
                                        Change Photo
                                    </button>
                                    <button v-if="!selectedConversation?.is_archived" type="button"
                                        class="w-full text-left px-4 py-2 text-sm hover:bg-gray-50"
                                        @click="() => { headerMenuOpen = false; archiveSelected(); }">
                                        Archive
                                    </button>
                                    <button v-else type="button"
                                        class="w-full text-left px-4 py-2 text-sm hover:bg-gray-50"
                                        @click="() => { headerMenuOpen = false; unarchiveSelected(); }">
                                        Unarchive
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div ref="chatScrollEl" class="flex-1 overflow-y-auto overflow-x-auto p-4 space-y-3 bg-white min-h-0">
                            <div v-for="m in messages" :key="m.message_id"
                                class="flex"
                                :class="m.type === 'system' ? 'justify-center' : (m.sender_user_id === myUserId ? 'justify-end' : 'justify-start')">
                                <div v-if="m.type === 'system'" class="px-3 py-1 rounded-full bg-gray-100 text-gray-700 text-xs">
                                    {{ m.body }}
                                </div>
                                <div v-if="m.type !== 'system' && m.sender_user_id !== myUserId" class="w-8 h-8 rounded-lg overflow-hidden bg-gray-100 flex-shrink-0 mr-2 mt-1">
                                    <img v-if="m.sender_avatar_url" :src="m.sender_avatar_url" class="w-full h-full object-cover" @error="handleImgError(m, 'sender_avatar_url')" />
                                    <div v-else class="w-full h-full flex items-center justify-center text-xs font-semibold text-blue-700 bg-blue-50">
                                        {{ (m.firstname || '?').toString().slice(0, 1).toUpperCase() }}
                                    </div>
                                </div>
                                <div v-if="m.type !== 'system'" class="max-w-[80%] rounded-lg px-3 py-2 break-words"
                                    :class="m.sender_user_id === myUserId ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-900'">
                                    <div class="text-xs opacity-80 mb-1" v-if="m.sender_user_id !== myUserId && selectedConversation?.type === 'group'">
                                        {{ `${m.lastname || ''}${m.firstname ? ', ' + m.firstname : ''}` }}
                                    </div>
                                    <button v-if="m.image_url" type="button" class="block mb-2" @click="openImagePreview(m.image_url)">
                                        <img :src="m.image_url" class="max-h-52 max-w-full rounded-lg border border-white/20 object-cover" @load="scrollChatToBottom" @error="handleImgError(m, 'image_url')" />
                                    </button>
                                    <div v-if="m.body" class="text-sm whitespace-pre-wrap">{{ m.body }}</div>
                                    <div class="text-[10px] opacity-70 mt-1">{{ new Date(m.created_at).toLocaleString() }}</div>
                                </div>
                                <div v-if="m.type !== 'system' && m.sender_user_id === myUserId" class="w-8 h-8 rounded-lg overflow-hidden bg-gray-100 flex-shrink-0 ml-2 mt-1">
                                    <img v-if="myAvatarUrl && !myAvatarBroken" :src="myAvatarUrl" class="w-full h-full object-cover" @error="myAvatarBroken = true" />
                                    <div v-else class="w-full h-full flex items-center justify-center text-xs font-semibold text-white bg-blue-600">
                                        {{ (me?.firstname || 'A').toString().slice(0, 1).toUpperCase() }}
                                    </div>
                                </div>
                            </div>
                            <div v-if="messages.length === 0" class="text-sm text-gray-500">
                                No messages yet.
                            </div>
                        </div>
                        <div v-if="messageImageFile" class="px-3 pt-3 bg-white border-t border-gray-200">
                            <div class="flex items-center justify-between gap-3 bg-gray-50 border border-gray-200 rounded-lg p-2">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-12 h-12 rounded-lg overflow-hidden bg-white border border-gray-200 flex-shrink-0">
                                        <img v-if="messageImagePreviewUrl" :src="messageImagePreviewUrl" class="w-full h-full object-cover" />
                                    </div>
                                    <div class="text-xs text-gray-600 truncate">Photo attached</div>
                                </div>
                                <button type="button" class="text-xs px-2 py-1 rounded border border-gray-200 text-gray-700 hover:bg-white" @click="clearMessageImage">
                                    Remove
                                </button>
                            </div>
                        </div>
                        <div class="p-3 border-t border-gray-200 flex items-center gap-2 bg-white">
                            <input ref="messageImageInput" type="file" accept="image/*" class="hidden" @change="onMessageImagePicked" />
                            <button type="button"
                                class="w-10 h-10 flex items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50"
                                :disabled="!selectedConversationId || sending"
                                @click="triggerMessageImage">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V7.414A2 2 0 0017.414 6L14 2.586A2 2 0 0012.586 2H4z" />
                                    <path d="M8 12a2 2 0 114 0 2 2 0 01-4 0z" />
                                </svg>
                            </button>
                            <input v-model="messageText" type="text" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-200 focus:border-blue-400"
                                placeholder="Type a message..."
                                @keydown.enter.prevent="sendMessage" />
                            <button class="button-primary px-4 py-2 text-sm rounded-lg font-medium"
                                :disabled="sending || !selectedConversationId"
                                @click="sendMessage">
                                Send
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <Transition name="fade">
                <div v-if="showGroupModal || showAddParticipantsModal || showDirectModal"
                    class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="closeUserModal"></div>
            </Transition>

            <Transition name="modal">
                <div v-if="showGroupModal || showAddParticipantsModal || showDirectModal"
                    class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
                    <div class="relative bg-white rounded-lg shadow-lg max-w-2xl w-full max-h-[95vh] overflow-hidden" @click.stop>

                        <ModalHeader>
                            <h3 class="text-xl font-semibold text-gray-900">
                                {{ showDirectModal ? 'Create Direct Chat' : (showGroupModal ? 'Create Group Chat' : 'Add Participants') }}
                            </h3>
                            <CloseButton @click="closeUserModal"></CloseButton>
                        </ModalHeader>

                        <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(90vh-120px)] space-y-4">
                            <div v-if="showGroupModal">
                                <label class="text-sm font-medium text-gray-700">Group Name</label>
                                <input v-model="groupTitle" type="text"
                                    class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm mt-1 focus:outline-none focus:ring-2 focus:ring-blue-200 focus:border-blue-400"
                                    placeholder="e.g., Renewal Batch Group" />
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                                <div class="md:col-span-2">
                                    <label class="text-sm font-medium text-gray-700">Search</label>
                                    <input v-model="userSearch" type="text"
                                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm mt-1 focus:outline-none focus:ring-2 focus:ring-blue-200 focus:border-blue-400"
                                        placeholder="Name or email" />
                                </div>
                                <div>
                            <div class="flex items-center justify-between">
                                <label class="text-sm font-medium text-gray-700">Role</label>
                                <button v-if="showGroupModal" type="button" class="flex items-center gap-2 text-xs text-gray-700"
                                    @click="toggleIncludeAll">
                                    <span class="w-4 h-4 rounded border flex items-center justify-center"
                                        :class="includeAll ? 'bg-blue-600 border-blue-600' : 'bg-white border-gray-300'">
                                        <svg v-if="includeAll" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                                            class="w-3 h-3 text-white">
                                            <path fill-rule="evenodd"
                                                d="M16.704 5.29a1 1 0 010 1.414l-7.25 7.25a1 1 0 01-1.414 0l-3.25-3.25a1 1 0 011.414-1.414l2.543 2.543 6.543-6.543a1 1 0 011.414 0z"
                                                clip-rule="evenodd" />
                                        </svg>
                                    </span>
                                    Include All
                                </button>
                            </div>
                                    <select v-model="userRole" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm mt-1">
                                        <option value="SPES">SPES</option>
                                        <option value="Applicant">Applicant</option>
                                    </select>
                                </div>
                            </div>

                            <div class="border border-gray-200 rounded-lg max-h-64 overflow-auto">
                                <button v-for="u in userResults" :key="u.user_id" type="button"
                                    class="w-full px-4 py-3 border-b border-gray-100 hover:bg-blue-50 flex items-center justify-between"
                                    @click="toggleUser(u.user_id)">
                                    <div class="text-sm text-gray-900">
                                        <span class="font-medium">{{ u.lastname }},</span> {{ u.firstname }}
                                        <span class="text-xs text-gray-600 ml-2">{{ u.email }}</span>
                                    </div>
                                    <span class="w-4 h-4 rounded border flex items-center justify-center"
                                        :class="selectedUserIds.has(u.user_id) ? 'bg-blue-600 border-blue-600' : 'bg-white border-gray-300'">
                                        <svg v-if="selectedUserIds.has(u.user_id)" xmlns="http://www.w3.org/2000/svg"
                                            viewBox="0 0 20 20" fill="currentColor" class="w-3 h-3 text-white">
                                            <path fill-rule="evenodd"
                                                d="M16.704 5.29a1 1 0 010 1.414l-7.25 7.25a1 1 0 01-1.414 0l-3.25-3.25a1 1 0 011.414-1.414l2.543 2.543 6.543-6.543a1 1 0 011.414 0z"
                                                clip-rule="evenodd" />
                                        </svg>
                                    </span>
                                </button>
                                <div v-if="userResults.length === 0" class="p-4 text-sm text-gray-500">
                                    No users found.
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center space-x-2 justify-end p-4 border-t border-gray-200">
                            <SecondaryButton @click="closeUserModal" class="rounded-lg text-sm font-medium px-5 py-2.5">
                                Cancel
                            </SecondaryButton>
                            <PrimaryButton v-if="showGroupModal" @click="createGroup" :disabled="savingGroup"
                                class="rounded-lg text-sm font-medium px-5 py-2.5"
                                :class="{ 'opacity-50 cursor-not-allowed': savingGroup }">
                                Create
                            </PrimaryButton>
                            <PrimaryButton v-else-if="showDirectModal" @click="createDirect" :disabled="savingDirect"
                                class="rounded-lg text-sm font-medium px-5 py-2.5"
                                :class="{ 'opacity-50 cursor-not-allowed': savingDirect }">
                                Create
                            </PrimaryButton>
                            <PrimaryButton v-else @click="addParticipants" :disabled="savingParticipants"
                                class="rounded-lg text-sm font-medium px-5 py-2.5"
                                :class="{ 'opacity-50 cursor-not-allowed': savingParticipants }">
                                Add
                            </PrimaryButton>
                        </div>

                    </div>
                </div>
            </Transition>

            <Transition name="fade">
                <div v-if="showParticipantsModal" class="fixed inset-0 bg-[rgba(0,0,0,0.7)] z-50" @click="() => { showParticipantsModal = false; }"></div>
            </Transition>
            <Transition name="modal">
                <div v-if="showParticipantsModal" class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
                    <div class="relative bg-white rounded-lg shadow-lg max-w-xl w-full max-h-[95vh] overflow-hidden" @click.stop>
                        <ModalHeader>
                            <h3 class="text-xl font-semibold text-gray-900">Participants ({{ participants.length }})</h3>
                            <CloseButton @click="() => { showParticipantsModal = false; }"></CloseButton>
                        </ModalHeader>
                        <div class="p-4 md:p-5 overflow-y-auto max-h-[calc(90vh-120px)]">
                            <div v-if="loadingParticipants" class="text-sm text-gray-500">Loading...</div>
                            <div v-else class="space-y-2">
                                <div v-for="p in participants" :key="p.user_id" class="flex items-center justify-between border border-gray-100 rounded-lg px-3 py-2">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-9 h-9 rounded-lg overflow-hidden bg-gray-100 flex-shrink-0">
                                            <img v-if="p.avatar_url" :src="p.avatar_url" class="w-full h-full object-cover" @error="handleImgError(p, 'avatar_url')" />
                                            <div v-else class="w-full h-full flex items-center justify-center text-xs font-semibold text-blue-700 bg-blue-50">
                                                {{ (p.firstname || '?').toString().slice(0, 1).toUpperCase() }}
                                            </div>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-sm font-medium text-gray-900 truncate">
                                                {{ `${p.lastname || ''}${p.firstname ? ', ' + p.firstname : ''}` }}
                                            </div>
                                            <div class="text-xs text-gray-600 truncate">{{ p.email }}</div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 flex-shrink-0">
                                        <div class="text-xs px-2 py-1 rounded bg-gray-100 text-gray-700">{{ p.role }}</div>
                                        <button v-if="selectedConversation?.type === 'group' && p.role !== 'Admin'"
                                            type="button"
                                            class="text-xs px-2 py-1 rounded border border-red-200 text-red-700 hover:bg-red-50"
                                            @click="removeParticipant(p.user_id)">
                                            Remove
                                        </button>
                                    </div>
                                </div>
                                <div v-if="participants.length === 0" class="text-sm text-gray-500">No participants.</div>
                            </div>
                        </div>
                        <div class="flex items-center space-x-2 justify-end p-4 border-t border-gray-200">
                            <SecondaryButton @click="() => { showParticipantsModal = false; }" class="rounded-lg text-sm font-medium px-5 py-2.5">
                                Close
                            </SecondaryButton>
                        </div>
                    </div>
                </div>
            </Transition>

            <Transition name="fade">
                <div v-if="showImageModal" class="fixed inset-0 bg-[rgba(0,0,0,0.8)] z-50" @click="() => { showImageModal = false; imageModalUrl = null; }"></div>
            </Transition>
            <Transition name="modal">
                <div v-if="showImageModal" class="fixed inset-0 z-50 flex justify-center items-center p-4 overflow-x-hidden overflow-y-auto">
                    <div class="relative bg-white rounded-lg shadow-lg max-w-4xl w-full max-h-[95vh] overflow-hidden" @click.stop>
                        <ModalHeader>
                            <h3 class="text-xl font-semibold text-gray-900">Photo</h3>
                            <CloseButton @click="() => { showImageModal = false; imageModalUrl = null; }"></CloseButton>
                        </ModalHeader>
                        <div class="p-4 md:p-5 bg-black flex items-center justify-center">
                            <img v-if="imageModalUrl" :src="imageModalUrl" class="max-h-[80vh] max-w-full object-contain" />
                        </div>
                    </div>
                </div>
            </Transition>

        </div>
    </div>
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
</style>
