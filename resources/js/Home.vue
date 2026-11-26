<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
    tickets: Object, counts: [Object, Array], status: String, selected: Object, role: String,
});
const page = usePage();
const appPath = (path) => document.querySelector('meta[name="app-base"]').content + path;
const labels = { new: 'Новая', working: 'В работе', done: 'Закрыта' };
const tabs = { '': 'Все', new: 'Новые', working: 'В работе', done: 'Закрытые' };
const create = useForm({ title: '', description: '', priority: 'normal' });
const transition = useForm({ status: '' });
const roleForm = useForm({ role: '' });
const detail = ref(null);
const activeStatus = computed(() => props.status ?? '');
const formatDate = (value) => new Intl.DateTimeFormat('ru', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(value));
watch(() => props.selected?.id, (id) => {
    if (id) detail.value?.focus();
}, { flush: 'post' });

function switchRole(role) {
    roleForm.role = role;
    roleForm.post(appPath('/demo-role'), { preserveScroll: true });
}

function changeStatus(ticket) {
    transition.status = ticket.status === 'new' ? 'working' : 'done';
    transition.patch(appPath('/tickets/' + ticket.id), { preserveScroll: true });
}

function filterBy(status) {
    router.get(appPath('/'), status ? { status } : {}, { preserveScroll: true });
}

function ticketUrl(ticket) {
    const params = new URLSearchParams({ ticket: ticket.id, page: props.tickets.current_page });
    if (activeStatus.value) params.set('status', activeStatus.value);
    return appPath('/?') + params.toString();
}
</script>

<template>
    <header class="top">
        <div class="frame brand"><span class="mark" aria-hidden="true"></span> Мастерская <span class="boundary">Демо</span></div>
    </header>
    <main class="frame content">
        <div class="intro">
            <div><h1>Заявки на обслуживание</h1><p>Создайте заявку и проследите путь от обращения до закрытия.</p></div>
            <div class="mode" role="group" aria-label="Роль в демо">
                <button type="button" :aria-pressed="role === 'requester'" :disabled="roleForm.processing" @click="switchRole('requester')">Заявитель</button>
                <button type="button" :aria-pressed="role === 'dispatcher'" :disabled="roleForm.processing" @click="switchRole('dispatcher')">Диспетчер</button>
            </div>
        </div>
        <a v-if="role === 'requester'" class="jump" href="#new-ticket">Перейти к новой заявке</a>
        <dl class="totals">
            <div v-for="(label, code) in tabs" v-show="code" :key="code"><dt>{{ label }}</dt><dd>{{ counts[code] ?? 0 }}</dd></div>
        </dl>
        <div class="layout">
            <section class="panel listing">
                <header class="panel-head">
                    <h2>{{ role === 'requester' ? 'Мои заявки' : 'Все заявки' }}</h2>
                    <div class="filters" role="group" aria-label="Отбор по статусу">
                        <button v-for="(label, code) in tabs" :key="code" type="button" :aria-pressed="activeStatus === code" @click="filterBy(code)">{{ label }}</button>
                    </div>
                </header>
                <ul v-if="tickets.data.length" class="rows">
                    <li v-for="ticket in tickets.data" :key="ticket.id">
                        <Link :href="ticketUrl(ticket)" :aria-current="selected?.id === ticket.id ? 'true' : undefined">
                            <span><strong>{{ ticket.title }}</strong><small>{{ ticket.priority === 'high' ? 'Высокий приоритет' : 'Обычный приоритет' }}</small></span>
                            <span class="status" :class="ticket.status">{{ labels[ticket.status] }}</span>
                        </Link>
                    </li>
                </ul>
                <p v-else class="empty">С таким статусом заявок пока нет.</p>
                <nav v-if="tickets.last_page > 1" class="pagination" aria-label="Страницы заявок">
                    <Link v-if="tickets.prev_page_url" :href="tickets.prev_page_url">Назад</Link>
                    <span>{{ tickets.current_page }} из {{ tickets.last_page }}</span>
                    <Link v-if="tickets.next_page_url" :href="tickets.next_page_url">Далее</Link>
                </nav>
            </section>
            <div class="side">
                <section v-if="selected" ref="detail" tabindex="-1" class="panel side-panel">
                    <h2>{{ selected.title }}</h2>
                    <p class="description">{{ selected.description }}</p>
                    <button v-if="role === 'dispatcher' && selected.status !== 'done'" type="button" class="primary" :disabled="transition.processing" @click="changeStatus(selected)">
                        {{ selected.status === 'new' ? 'Взять в работу' : 'Закрыть заявку' }}
                    </button>
                    <p v-if="page.props.errors?.status" class="error" role="alert">{{ page.props.errors.status }}</p>
                    <h3>История действий</h3>
                    <ol class="timeline">
                        <li v-for="event in selected.events" :key="event.id">
                            <strong>{{ event.message }}</strong>
                            <small>{{ event.actor }} · {{ formatDate(event.created_at) }}</small>
                        </li>
                    </ol>
                </section>
                <section v-if="role === 'requester'" id="new-ticket" tabindex="-1" class="panel side-panel">
                    <h2>Новая заявка</h2>
                    <form class="fields" @submit.prevent="create.post(appPath('/tickets'), { onSuccess: () => create.reset() })">
                        <label>Тема <input v-model="create.title" required maxlength="100" placeholder="Что случилось?"></label>
                        <label>Описание <textarea v-model="create.description" required maxlength="600" rows="3" placeholder="Укажите место и детали"></textarea></label>
                        <label><span id="priority-label">Приоритет</span>
                            <select v-model="create.priority" aria-labelledby="priority-label"><option value="normal">Обычный</option><option value="high">Высокий</option></select>
                        </label>
                        <ul v-if="create.hasErrors" class="error" role="alert"><li v-for="message in create.errors" :key="message">{{ message }}</li></ul>
                        <button class="primary" :disabled="create.processing">Создать заявку</button>
                    </form>
                </section>
                <section v-else-if="!selected" class="panel side-panel">
                    <h2>Очередь диспетчера</h2>
                    <p class="description">Выберите заявку, чтобы посмотреть историю и изменить статус.</p>
                </section>
            </div>
        </div>
    </main>
</template>
