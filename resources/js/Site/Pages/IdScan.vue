<script setup>
defineProps({
    title: { type: String, required: true },
    school: { type: Object, required: true },
    student: { type: Object, required: true },
});
</script>

<template>
    <div class="id-scan">
        <div class="panel">
            <header class="head">
                <img v-if="school.logo" :src="school.logo" alt="" class="logo">
                <div>
                    <h1>{{ school.name }}</h1>
                    <p>{{ title }}</p>
                </div>
            </header>

            <div class="body">
                <img v-if="student.photo_url" :src="student.photo_url" alt="" class="photo">
                <div v-else class="photo photo-empty">{{ student.name?.[0] || 'S' }}</div>
                <h2>{{ student.name }}</h2>
                <dl>
                    <div><dt>ID</dt><dd>{{ student.uid }}</dd></div>
                    <div><dt>Class</dt><dd>{{ student.class_name }}<template v-if="student.section_name"> - {{ student.section_name }}</template></dd></div>
                    <div v-if="student.roll_no"><dt>Roll</dt><dd>{{ student.roll_no }}</dd></div>
                    <div v-if="student.session"><dt>Session</dt><dd>{{ student.session }}</dd></div>
                    <div v-if="student.blood_group"><dt>Blood</dt><dd>{{ student.blood_group }}</dd></div>
                </dl>
            </div>

            <footer v-if="school.phone || school.address" class="foot">
                <p v-if="school.phone">{{ school.phone }}</p>
                <p v-if="school.address">{{ school.address }}</p>
            </footer>
        </div>
    </div>
</template>

<style scoped>
.id-scan {
    min-height: 60vh;
    padding: 1.5rem 1rem 2.5rem;
    background: linear-gradient(160deg, #eef2f7, #f8fafc 50%, #fee2e2);
}

.panel {
    max-width: 28rem;
    margin: 0 auto;
    overflow: hidden;
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.12);
}

.head {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 1rem 1.1rem;
    background: #1a2332;
    color: #fff;
}

.logo {
    width: 2.6rem;
    height: 2.6rem;
    object-fit: contain;
    border-radius: 999px;
    background: #fff;
}

.head h1 {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
    line-height: 1.2;
}

.head p {
    margin: 0.15rem 0 0;
    color: #e31c23;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}

.body {
    padding: 1.25rem 1.1rem 1rem;
    text-align: center;
}

.photo {
    width: 5.5rem;
    height: 5.5rem;
    margin: 0 auto 0.85rem;
    object-fit: cover;
    border: 3px solid #fff;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.18);
    clip-path: polygon(30% 0, 70% 0, 100% 30%, 100% 70%, 70% 100%, 30% 100%, 0 70%, 0 30%);
}

.photo-empty {
    display: grid;
    place-items: center;
    background: #e2e8f0;
    font-size: 1.6rem;
    font-weight: 800;
    color: #1a2332;
}

.body h2 {
    margin: 0 0 0.85rem;
    font-size: 1.15rem;
    font-weight: 800;
    color: #1a2332;
}

dl {
    display: grid;
    gap: 0.45rem;
    margin: 0;
    text-align: left;
}

dl > div {
    display: grid;
    grid-template-columns: 5rem 1fr;
    gap: 0.4rem;
    padding: 0.4rem 0;
    border-bottom: 1px dashed #cbd5e1;
    font-size: 0.9rem;
}

dt {
    margin: 0;
    font-weight: 700;
    color: #64748b;
}

dd {
    margin: 0;
    font-weight: 600;
    color: #1a2332;
}

.foot {
    padding: 0.85rem 1.1rem 1.1rem;
    border-top: 1px solid #e2e8f0;
    color: #64748b;
    font-size: 0.8rem;
    line-height: 1.4;
}

.foot p {
    margin: 0;
}
</style>
