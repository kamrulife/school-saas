<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { useAdminLang } from '../Utils/adminLang';

const props = defineProps({
    base: { type: String, required: true },
    bootstrap: { type: Object, required: true },
    compact: { type: Boolean, default: false },
    focusId: { type: Number, default: 0 },
});

const emit = defineEmits(['incoming']);

const { t } = useAdminLang();
const me = props.bootstrap.me;
const contacts = ref(props.bootstrap.contacts || []);
const conversations = ref(props.bootstrap.conversations || []);
const activeId = ref(props.compact ? null : (conversations.value[0]?.id || null));
const messages = ref([]);
const draft = ref('');
const search = ref('');
const picking = ref(props.compact);
const sending = ref(false);
const typing = ref(false);
const box = ref(null);
let timer = null;
let typingTimer = null;
let lastId = 0;
let ready = false;

const roleLabel = {
    admin: 'Admin',
    teacher: 'Teacher',
    staff: 'Staff',
    accountant: 'Accountant',
    student: 'Student',
};

const active = computed(() => conversations.value.find((row) => row.id === activeId.value) || null);
const filteredConversations = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return conversations.value;
    return conversations.value.filter((row) => row.person.name.toLowerCase().includes(q));
});
const filteredContacts = computed(() => {
    const q = search.value.trim().toLowerCase();
    return contacts.value
        .map((person) => ({
            person,
            chat: conversations.value.find((row) => row.person?.id === person.id) || null,
        }))
        .filter(({ person }) => !q || person.name.toLowerCase().includes(q) || String(person.role).includes(q))
        .sort((a, b) => (b.chat?.unread || 0) - (a.chat?.unread || 0) || a.person.name.localeCompare(b.person.name));
});

function initial(name) {
    return (name || '?').trim().slice(0, 1).toUpperCase();
}

function clock(iso) {
    if (!iso) return '';
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) return '';
    return date.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
}

function announce(rows) {
    if (!ready) return;
    const prev = new Map(conversations.value.filter((row) => row.id).map((row) => [row.id, row.unread || 0]));
    rows.forEach((row) => {
        if (!row.id || row.id === activeId.value) return;
        if ((row.unread || 0) > (prev.get(row.id) || 0)) {
            emit('incoming', {
                id: row.person?.id || 0,
                name: row.person?.name || '',
                body: row.last_body || '',
                photo: row.person?.photo || '',
            });
        }
    });
}

async function openByPerson(id) {
    const person = contacts.value.find((row) => row.id === id);
    if (person) {
        await openContact(person);
        return;
    }
    const chat = conversations.value.find((row) => row.person?.id === id);
    if (chat?.id) await openConversation(chat.id);
}

async function loadThread(id, after = 0) {
    const { data } = await window.axios.get(`${props.base}/poll`, {
        params: { conversation: id, after: after || undefined },
    });
    announce(data.conversations || []);
    conversations.value = data.conversations;
    typing.value = !!data.typing;
    if (!after) {
        messages.value = data.messages;
    } else if (data.messages?.length) {
        const seen = new Set(messages.value.map((row) => row.id));
        data.messages.forEach((row) => {
            if (!seen.has(row.id)) messages.value.push(row);
        });
    }
    lastId = messages.value.at(-1)?.id || 0;
    if (ready && after && data.messages?.some((row) => !row.mine)) {
        emit('incoming', { id: 0, name: '', body: '', photo: '' });
    }
    const mine = messages.value.some((row) => !row.mine);
    if (mine) window.axios.post(`${props.base}/read`, { conversation: id });
}

async function openConversation(id) {
    picking.value = false;
    activeId.value = id;
    messages.value = [];
    lastId = 0;
    await loadThread(id);
    await nextTick();
    scrollDown();
}

function backToPeople() {
    activeId.value = null;
    messages.value = [];
    lastId = 0;
    if (props.compact) picking.value = true;
}

async function openContact(person) {
    const existing = conversations.value.find((row) => row.person.id === person.id);
    if (existing) {
        await openConversation(existing.id);
        return;
    }
    picking.value = false;
    activeId.value = null;
    messages.value = [];
    conversations.value = [{
        id: null,
        person,
        last_body: '',
        last_message_at: null,
        unread: 0,
        pendingWith: person.id,
    }, ...conversations.value.filter((row) => row.pendingWith !== person.id)];
    activeId.value = null;
    await nextTick();
    scrollDown();
}

const pendingWith = computed(() => conversations.value.find((row) => row.pendingWith && row.id === activeId.value)?.pendingWith
    || conversations.value.find((row) => !row.id)?.pendingWith
    || null);

const shownPerson = computed(() => {
    if (active.value?.person) return active.value.person;
    return conversations.value.find((row) => row.pendingWith)?.person || null;
});

async function send() {
    const body = draft.value.trim();
    const withId = active.value?.person?.id || pendingWith.value;
    if (!body || !withId || sending.value) return;
    sending.value = true;
    draft.value = '';
    try {
        const { data } = await window.axios.post(`${props.base}/send`, { with: withId, body });
        if (!activeId.value) {
            conversations.value = conversations.value.filter((row) => row.pendingWith !== withId);
            activeId.value = data.conversation_id;
        }
        messages.value.push(data.message);
        lastId = data.message.id;
        await nextTick();
        scrollDown();
    } catch {
        draft.value = body;
    } finally {
        sending.value = false;
    }
}

function scrollDown() {
    if (box.value) box.value.scrollTop = box.value.scrollHeight;
}

function onType() {
    const id = activeId.value;
    if (!id) return;
    clearTimeout(typingTimer);
    typingTimer = setTimeout(() => {
        window.axios.post(`${props.base}/typing`, { conversation: id });
    }, 250);
}

async function tick() {
    if (activeId.value) {
        await loadThread(activeId.value, lastId);
        if (messages.value.at(-1)?.id !== lastId) scrollDown();
        return;
    }
    const { data } = await window.axios.get(`${props.base}/poll`);
    announce(data.conversations || []);
    conversations.value = [
        ...conversations.value.filter((row) => !row.id),
        ...data.conversations,
    ];
}

watch(messages, async () => {
    await nextTick();
    scrollDown();
});

watch(() => props.focusId, (id) => {
    if (id) openByPerson(id);
});

onMounted(async () => {
    if (props.focusId) await openByPerson(props.focusId);
    else if (activeId.value) await loadThread(activeId.value);
    ready = true;
    timer = setInterval(tick, 2000);
});

onUnmounted(() => {
    clearInterval(timer);
    clearTimeout(typingTimer);
});
</script>

<template>
    <div class="chat" :class="{ compact }">
        <aside class="list" :class="{ hide: shownPerson && !picking }">
            <div class="list-head">
                <h2>{{ t('Live chat') }}</h2>
                <button v-if="!compact" type="button" class="new" @click="picking = !picking">{{ picking ? t('Chats') : t('New chat') }}</button>
            </div>
            <input v-model="search" class="find" type="search" :placeholder="t('Search')">
            <div class="rows">
                <template v-if="compact || picking">
                    <button v-for="row in filteredContacts" :key="row.person.id" type="button" class="row" @click="openContact(row.person)">
                        <span class="ava">
                            <img v-if="row.person.photo" :src="row.person.photo" alt="">
                            <span v-else>{{ initial(row.person.name) }}</span>
                            <i v-if="row.person.online" class="dot" />
                        </span>
                        <span class="who">
                            <strong>{{ row.person.name }}</strong>
                            <small>{{ t(roleLabel[row.person.role] || row.person.role) }}<template v-if="row.person.subtitle"> · {{ row.person.subtitle }}</template><template v-if="row.chat?.last_body"> · {{ row.chat.last_body }}</template></small>
                        </span>
                        <span v-if="row.chat?.unread" class="meta"><b>{{ row.chat.unread }}</b></span>
                    </button>
                    <p v-if="!filteredContacts.length" class="empty">{{ t('No one to chat with yet.') }}</p>
                </template>
                <template v-else>
                    <button v-for="row in filteredConversations" :key="row.id || row.pendingWith" type="button" class="row" :class="{ on: row.id === activeId }" @click="row.id ? openConversation(row.id) : null">
                        <span class="ava">
                            <img v-if="row.person.photo" :src="row.person.photo" alt="">
                            <span v-else>{{ initial(row.person.name) }}</span>
                            <i v-if="row.person.online" class="dot" />
                        </span>
                        <span class="who">
                            <strong>{{ row.person.name }}</strong>
                            <small>{{ row.last_body || t('Start the chat') }}</small>
                        </span>
                        <span class="meta">
                            <small>{{ clock(row.last_message_at) }}</small>
                            <b v-if="row.unread">{{ row.unread }}</b>
                        </span>
                    </button>
                    <p v-if="!filteredConversations.length" class="empty">{{ t('No chats yet. Start one.') }}</p>
                </template>
            </div>
        </aside>

        <section class="thread" :class="{ hide: !shownPerson || picking }">
            <template v-if="shownPerson && !picking">
                <header class="thread-head">
                    <button type="button" class="back" @click="backToPeople">‹</button>
                    <span class="ava sm">
                        <img v-if="shownPerson.photo" :src="shownPerson.photo" alt="">
                        <span v-else>{{ initial(shownPerson.name) }}</span>
                        <i v-if="shownPerson.online" class="dot" />
                    </span>
                    <span>
                        <strong>{{ shownPerson.name }}</strong>
                        <small>{{ shownPerson.online ? t('Online') : t(roleLabel[shownPerson.role] || shownPerson.role) }}</small>
                    </span>
                </header>
                <div ref="box" class="bubbles">
                    <div v-for="message in messages" :key="message.id" class="bubble" :class="{ mine: message.mine }">
                        <p>{{ message.body }}</p>
                        <time>{{ clock(message.at) }}<template v-if="message.mine"> · {{ message.read ? t('Seen') : t('Sent') }}</template></time>
                    </div>
                    <p v-if="typing" class="typing">{{ t('Typing...') }}</p>
                </div>
                <form class="composer" @submit.prevent="send">
                    <input v-model="draft" type="text" :placeholder="t('Type a message')" @input="onType">
                    <button type="submit" :disabled="sending || !draft.trim()">{{ t('Send') }}</button>
                </form>
            </template>
            <div v-else class="wait">
                <p>{{ t('Pick a person and start a live chat.') }}</p>
            </div>
        </section>
    </div>
</template>

<style scoped>
.chat {
    display: grid;
    grid-template-columns: 320px 1fr;
    height: calc(100dvh - 9.5rem);
    min-height: 520px;
    overflow: hidden;
    border: 1px solid #d7e3db;
    border-radius: 16px;
    background: #fff;
}
.chat.compact {
    height: 100%;
    min-height: 0;
    border: 0;
    border-radius: 0;
    grid-template-columns: 1fr;
}
.chat.compact .list.hide,
.chat.compact .thread.hide { display: none; }
.chat.compact .back { display: block; }
.list, .thread { min-width: 0; min-height: 0; display: flex; flex-direction: column; }
.list { border-right: 1px solid #e6eeea; background: #f7faf8; }
.list-head, .thread-head { display: flex; align-items: center; gap: 10px; padding: 12px 14px; border-bottom: 1px solid #e6eeea; }
.list-head { justify-content: space-between; }
.list-head h2, .thread-head strong { margin: 0; font-size: 16px; color: #06382c; }
.new, .composer button { border: 0; border-radius: 999px; background: #006a4e; color: #fff; font-weight: 700; cursor: pointer; }
.new { padding: 6px 12px; font-size: 13px; }
.find { margin: 10px 12px; border: 1px solid #d7e3db; border-radius: 999px; padding: 8px 12px; }
.rows, .bubbles { flex: 1; overflow: auto; }
.row { display: flex; width: 100%; gap: 10px; align-items: center; padding: 10px 12px; text-align: left; background: transparent; border: 0; cursor: pointer; }
.row.on, .row:hover { background: #e7f3ee; }
.ava { position: relative; width: 42px; height: 42px; flex: 0 0 auto; }
.ava.sm { width: 36px; height: 36px; }
.ava img, .ava span { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: grid; place-items: center; background: #006a4e; color: #fff; font-weight: 800; }
.dot { position: absolute; right: 0; bottom: 0; width: 10px; height: 10px; border: 2px solid #fff; border-radius: 50%; background: #16a34a; }
.who { min-width: 0; flex: 1; display: flex; flex-direction: column; }
.who strong, .who small { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.who small, .thread-head small, .empty, .wait, .typing { color: #64748b; font-size: 12px; }
.meta { display: flex; flex-direction: column; align-items: flex-end; gap: 4px; }
.meta b { min-width: 18px; border-radius: 999px; background: #f42a41; color: #fff; font-size: 11px; text-align: center; padding: 1px 5px; }
.empty, .wait { padding: 24px; text-align: center; }
.bubbles { padding: 16px; background: linear-gradient(#f3f7f5, #fff); display: flex; flex-direction: column; gap: 8px; }
.bubble { max-width: min(78%, 460px); padding: 8px 12px; border-radius: 16px 16px 16px 4px; background: #fff; border: 1px solid #e6eeea; }
.bubble.mine { margin-left: auto; border-radius: 16px 16px 4px 16px; background: #006a4e; color: #fff; border-color: #006a4e; }
.bubble p { margin: 0; white-space: pre-wrap; word-break: break-word; }
.bubble time { display: block; margin-top: 4px; font-size: 10px; opacity: 0.75; }
.typing { margin: 0 4px; }
.composer { display: flex; gap: 8px; padding: 12px; border-top: 1px solid #e6eeea; }
.composer input { flex: 1; border: 1px solid #d7e3db; border-radius: 999px; padding: 10px 14px; }
.composer button { padding: 0 16px; }
.composer button:disabled { opacity: 0.5; }
.back { display: none; border: 0; background: transparent; font-size: 28px; line-height: 1; color: #06382c; }
@media (max-width: 800px) {
    .chat { grid-template-columns: 1fr; height: calc(100dvh - 8rem); }
    .list.hide, .thread.hide { display: none; }
    .back { display: block; }
}
:global(.dark) .chat, :global(.dark) .list { background: #06382c; border-color: rgba(255,255,255,.08); }
:global(.dark) .list-head h2, :global(.dark) .thread-head strong, :global(.dark) .who strong, :global(.dark) .back { color: #fff; }
:global(.dark) .row.on, :global(.dark) .row:hover { background: rgba(255,255,255,.06); }
:global(.dark) .bubble { background: rgba(255,255,255,.06); color: #fff; border-color: transparent; }
:global(.dark) .find, :global(.dark) .composer input { background: transparent; color: #fff; border-color: rgba(255,255,255,.15); }
</style>
