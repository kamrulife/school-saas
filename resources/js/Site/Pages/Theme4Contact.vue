<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';

defineProps({ title: String, map: String });

const page = usePage();
const web = computed(() => page.props.web || {});
const t4 = computed(() => web.value.t4 || {});
const s = computed(() => web.value.settings || {});
const school = computed(() => t4.value.name || web.value.name || '');
const address = computed(() => t4.value.address || s.value.web_address || '');
const phone = computed(() => t4.value.phone || s.value.web_phone || '');
const email = computed(() => t4.value.email || s.value.web_email || '');
const sent = computed(() => page.props.flash?.success);
const heading = computed(() => page.props.title || 'যোগাযোগ');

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
    <Head :title="title" />

    <div class="container px-md-0 main-container t4-contact">
        <div class="video-p-title t4-contact-heading">
            {{ heading }}
            <div class="icon-class">
                <img src="/site/theme4/assets/images/icon-image.png" alt="">
            </div>
        </div>

        <div class="contact-content">
            <div class="row">
                <div class="col-md-8 col-sm-12">
                    <h3>যোগাযোগ করতে নিচের আবেদন ফরমটি পূরণ করুন</h3>

                    <div v-if="sent && !form.hasErrors" class="alert alert-success t4-contact-alert">{{ sent }}</div>
                    <div v-if="form.hasErrors" class="alert alert-danger t4-contact-alert">{{ Object.values(form.errors)[0] }}</div>

                    <form class="form-horizontal contact-form" @submit.prevent="send">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="t4-contact-name">Name <span class="required">*</span></label>
                                    <input
                                        id="t4-contact-name"
                                        v-model="form.name"
                                        type="text"
                                        class="form-control"
                                        required
                                        maxlength="120"
                                        autocomplete="name"
                                    >
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="t4-contact-email">Email <span class="required">*</span></label>
                                    <input
                                        id="t4-contact-email"
                                        v-model="form.email"
                                        type="email"
                                        class="form-control"
                                        required
                                        maxlength="160"
                                        autocomplete="email"
                                    >
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="t4-contact-phone">Phone <span class="required">*</span></label>
                                    <input
                                        id="t4-contact-phone"
                                        v-model="form.phone"
                                        type="text"
                                        class="form-control"
                                        required
                                        maxlength="20"
                                        autocomplete="tel"
                                    >
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="t4-contact-subject">Subject <span class="required">*</span></label>
                                    <input
                                        id="t4-contact-subject"
                                        v-model="form.subject"
                                        type="text"
                                        class="form-control"
                                        required
                                        maxlength="160"
                                    >
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="form-group">
                                    <label for="t4-contact-message">Message <span class="required">*</span></label>
                                    <textarea
                                        id="t4-contact-message"
                                        v-model="form.message"
                                        class="form-control"
                                        rows="8"
                                        required
                                        maxlength="5000"
                                    />
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <button type="submit" class="btn btn-black t4-contact-send" :disabled="form.processing">
                                    {{ form.processing ? 'Sending...' : 'Send' }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="w-100 d-block d-md-none"><p>&nbsp;</p></div>

                <div class="col-md-4 col-sm-12 t4-contact-aside">
                    <div class="cblock-1">
                        <span class="icon-wrap"><i class="fas fa-map-marker-alt"></i></span>
                        <h4>Address</h4>
                        <p>{{ address || school || '—' }}</p>
                    </div>
                    <div class="cblock-1">
                        <span class="icon-wrap"><i class="fas fa-phone"></i></span>
                        <h4>Phone</h4>
                        <p>{{ phone || '—' }}</p>
                    </div>
                    <div class="cblock-1">
                        <span class="icon-wrap"><i class="far fa-envelope"></i></span>
                        <h4>Email</h4>
                        <p>
                            <a v-if="email" :href="`mailto:${email}`">{{ email }}</a>
                            <span v-else>—</span>
                        </p>
                    </div>
                </div>
            </div>

            <div v-if="map" class="t4-contact-map">
                <iframe :src="map" title="মানচিত্র" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade" />
            </div>
        </div>
    </div>
</template>
