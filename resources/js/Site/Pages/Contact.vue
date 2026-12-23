<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import Theme4Contact from './Theme4Contact.vue';
import css from '../css/contact.css?raw';

const props = defineProps({ title: String, map: String });

const page = usePage();
const isT4 = computed(() => page.props.web?.design === '4');
const s = computed(() => page.props.web?.settings ?? {});
const school = computed(() => page.props.web?.name ?? '');
const sent = computed(() => page.props.flash?.success);

const form = useForm({ name: '', email: '', phone: '', subject: '', message: '' });

function send() {
    form.transform((data) => ({
        name: data.name,
        email: data.email,
        message: [data.subject && `বিষয়: ${data.subject}`, data.phone && `মোবাইল: ${data.phone}`, data.message]
            .filter(Boolean)
            .join('\n\n'),
    })).post('/contact', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <Theme4Contact v-if="isT4" v-bind="props" />
    <template v-else>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="ct-panel">
            <h1 class="ct-heading">{{ title || 'যোগাযোগ' }}</h1>
            <p class="ct-sub">প্রশ্ন, মতামত বা তথ্যের জন্য আমাদের সাথে যোগাযোগ করুন</p>

            <div v-if="map" class="ct-map">
                <iframe :src="map" title="মানচিত্র" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>

            <div class="ct-grid">
                <section class="ct-card">
                    <h2 class="ct-card-title"><i class="fa fa-envelope" aria-hidden="true"></i> বার্তা পাঠান</h2>

                    <div v-if="sent && !form.hasErrors" class="ct-alert ct-alert--ok">{{ sent }}</div>
                    <div v-if="form.hasErrors" class="ct-alert ct-alert--err">{{ Object.values(form.errors)[0] }}</div>

                    <form class="ct-form" @submit.prevent="send">
                        <label class="ct-field">
                            <span>নাম <em>*</em></span>
                            <input v-model="form.name" type="text" required maxlength="120" placeholder="আপনার নাম">
                        </label>
                        <label class="ct-field">
                            <span>ইমেইল <em>*</em></span>
                            <input v-model="form.email" type="email" required maxlength="160" placeholder="example@email.com">
                        </label>
                        <label class="ct-field">
                            <span>মোবাইল</span>
                            <input v-model="form.phone" type="tel" maxlength="20" placeholder="01XXXXXXXXX">
                        </label>
                        <label class="ct-field">
                            <span>বিষয়</span>
                            <input v-model="form.subject" type="text" maxlength="160" placeholder="বার্তার বিষয়">
                        </label>
                        <label class="ct-field ct-field--full">
                            <span>বার্তা <em>*</em></span>
                            <textarea v-model="form.message" required maxlength="5000" rows="6" placeholder="আপনার বার্তা লিখুন..."></textarea>
                        </label>
                        <div class="ct-actions">
                            <button type="submit" class="ct-btn" :disabled="form.processing">
                                <i class="fa fa-paper-plane" aria-hidden="true"></i>
                                {{ form.processing ? 'পাঠানো হচ্ছে...' : 'বার্তা পাঠান' }}
                            </button>
                        </div>
                    </form>
                </section>

                <aside class="ct-card ct-info">
                    <h2 class="ct-card-title"><i class="fa fa-map-marker" aria-hidden="true"></i> ঠিকানা</h2>
                    <p class="ct-school">{{ school }}</p>

                    <ul class="ct-list">
                        <li v-if="s.web_address">
                            <i class="fa fa-home" aria-hidden="true"></i>
                            <div>
                                <span>ঠিকানা</span>
                                <strong class="ct-pre">{{ s.web_address }}</strong>
                            </div>
                        </li>
                        <li v-if="s.web_phone">
                            <i class="fa fa-phone" aria-hidden="true"></i>
                            <div>
                                <span>মোবাইল</span>
                                <strong><a :href="`tel:${s.web_phone}`">{{ s.web_phone }}</a></strong>
                            </div>
                        </li>
                        <li v-if="s.web_email">
                            <i class="fa fa-envelope-o" aria-hidden="true"></i>
                            <div>
                                <span>ইমেইল</span>
                                <strong><a :href="`mailto:${s.web_email}`">{{ s.web_email }}</a></strong>
                            </div>
                        </li>
                    </ul>

                    <div v-if="s.web_facebook_page || s.web_youtube_url" class="ct-social">
                        <a v-if="s.web_facebook_page" :href="s.web_facebook_page" target="_blank" rel="noopener noreferrer" title="Facebook">
                            <i class="fa fa-facebook" aria-hidden="true"></i>
                        </a>
                        <a v-if="s.web_youtube_url" :href="s.web_youtube_url" target="_blank" rel="noopener noreferrer" title="YouTube">
                            <i class="fa fa-youtube-play" aria-hidden="true"></i>
                        </a>
                    </div>
                </aside>
            </div>
        </div>
    </div>
    </template>
</template>
