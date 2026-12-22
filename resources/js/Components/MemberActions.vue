<script setup>
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import RowActions from '@/Components/ui/RowActions.vue';
import RowAction from '@/Components/ui/RowAction.vue';
import { Swal, confirmAction } from '@/lib/sweetAlert';
import { submitAlumniTransfer } from '@/lib/alumniTransfer';

const props = defineProps({
    member: { type: Object, required: true },
    resource: { type: String, default: 'members' },
});

const page = usePage();
const isSelf = computed(() => props.member.id === page.props.auth?.user?.id);

const currentYear = new Date().getFullYear();
const yearOptions = Array.from({ length: 26 }, (_, index) => currentYear + 1 - index);
function openTransfer() {
    const member = props.member;
    const escape = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    }[char]));

    const yearOptionsHtml = yearOptions
        .map((year) => `<option value="${year}" ${year === currentYear ? 'selected' : ''}>${year}</option>`)
        .join('');

    Swal.fire({
        title: 'Jadikan alumni',
        html: `
            <p style="margin:0 0 12px;font-size:13px;color:#5c5446">
                <strong style="color:#1c1915">${escape(member.name)}</strong><br>
                ${escape(member.nis_nip || member.username)}
            </p>
            <label style="display:block;margin-bottom:4px;text-align:left;font-size:12px;font-weight:500;color:#453f34">Tahun lulus</label>
            <select id="swal-year" class="swal2-select" style="width:100%;margin:0 0 12px">${yearOptionsHtml}</select>
            <label style="display:block;margin-bottom:4px;text-align:left;font-size:12px;font-weight:500;color:#453f34">Catatan (opsional)</label>
            <textarea id="swal-notes" class="swal2-textarea" placeholder="cth. lulus 2026" style="width:100%;margin:0"></textarea>
            <p style="margin:12px 0 0;text-align:left;font-size:11px;line-height:1.6;color:#7b7262">
                Akun login dihapus permanen. Riwayat pinjaman dan denda tetap tersimpan dan dapat dibuka di halaman alumni.
            </p>`,
        showCancelButton: true,
        confirmButtonText: 'Pindahkan',
        cancelButtonText: 'Batal',
        focusConfirm: false,
        reverseButtons: true,
        confirmButtonColor: '#223f37',
        cancelButtonColor: '#7b7262',
        preConfirm: () => ({
            graduation_year: Number(document.getElementById('swal-year').value),
            notes: document.getElementById('swal-notes').value,
        }),
    }).then((result) => {
        if (! result.isConfirmed) {
            return;
        }

        submitAlumniTransfer((confirmed, onError) => {
            router.post(route('alumni.transfer', member.id), {
                ...result.value,
                confirm_outstanding: confirmed,
            }, { preserveScroll: true, onError });
        });
    });
}

async function resetPassword() {
    const user = props.member;
    const confirmed = await confirmAction({
        title: 'Reset kata sandi?',
        text: user.is_staff
            ? `Kata sandi sementara baru akan dibuat untuk ${user.name}.`
            : `Kata sandi ${user.name} akan direset ke NIS/NIP atau nama pengguna.`,
        confirmButtonText: 'Reset',
        icon: 'question',
    });

    if (confirmed) {
        router.post(route(`${props.resource}.reset-password`, user.id), {}, { preserveScroll: true });
    }
}

async function toggleActive() {
    const user = props.member;
    const action = user.is_active ? 'Nonaktifkan' : 'Aktifkan';
    const confirmed = await confirmAction({
        title: `${action} akun?`,
        text: user.is_active ? `${user.name} tidak dapat login sampai akun diaktifkan kembali.` : `${user.name} dapat login kembali.`,
        confirmButtonText: action,
        danger: user.is_active,
    });

    if (confirmed) {
        router.patch(route(`${props.resource}.toggle-active`, user.id), {}, { preserveScroll: true });
    }
}

async function destroy() {
    const user = props.member;
    const confirmed = await confirmAction({
        title: 'Hapus akun?',
        text: `Akun ${user.name} akan dihapus. Akun dengan riwayat pinjaman atau denda hanya dapat dinonaktifkan.`,
        confirmButtonText: 'Hapus',
        danger: true,
    });

    if (confirmed) {
        router.delete(route(`${props.resource}.destroy`, user.id), { preserveScroll: true });
    }
}
</script>

<template>
    <RowActions>
        <RowAction :href="route(`${resource}.edit`, member.id)">Ubah data</RowAction>
        <template v-if="!isSelf">
            <RowAction @click="resetPassword">Reset sandi</RowAction>
            <RowAction v-if="member.role === 'siswa'" @click="openTransfer">Jadikan alumni</RowAction>
            <RowAction @click="toggleActive">{{ member.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</RowAction>
            <RowAction danger @click="destroy">Hapus</RowAction>
        </template>
    </RowActions>
</template>
