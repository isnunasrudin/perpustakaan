<script setup>
import { route } from 'ziggy-js';
import { reactive } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';

const props = defineProps({
    fine: { type: Object, required: true },
});

const show = reactive({ open: false });

const payForm = useForm({ amount: '' });
const waiveForm = useForm({ waived_reason: '' });

function pay() {
    payForm.post(route('fines.pay', props.fine.id), {
        preserveScroll: true,
        onSuccess: () => {
            show.open = false;
            payForm.reset();
        },
    });
}

function waive() {
    waiveForm.post(route('fines.waive', props.fine.id), {
        preserveScroll: true,
        onSuccess: () => {
            show.open = false;
            waiveForm.reset();
        },
    });
}
</script>

<template>
    <div class="relative flex justify-end">
        <Button variant="ghost" size="sm" @click="show.open = ! show.open">Tindakan</Button>

        <div v-if="show.open" class="absolute top-full right-0 z-20 mt-1 w-64 space-y-3 rounded-lg border border-slate-200 bg-white p-3 text-left shadow-lg">
            <form class="space-y-2" @submit.prevent="pay">
                <label :for="`amount-${fine.id}`" class="block text-xs font-medium text-slate-600">
                    Nominal bayar (sisa {{ fine.outstanding.toLocaleString('id-ID') }})
                </label>
                <input :id="`amount-${fine.id}`" v-model="payForm.amount" type="number" min="1" :max="fine.outstanding"
                       placeholder="Kosongkan = lunas"
                       class="block w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                <p v-if="payForm.errors.amount" class="text-xs text-rose-600">{{ payForm.errors.amount }}</p>
                <Button type="submit" size="sm" class="w-full" :disabled="payForm.processing">Catat pembayaran</Button>
            </form>

            <form class="space-y-2 border-t border-slate-100 pt-2" @submit.prevent="waive">
                <label :for="`reason-${fine.id}`" class="block text-xs font-medium text-slate-600">Bebaskan denda</label>
                <input :id="`reason-${fine.id}`" v-model="waiveForm.waived_reason" required minlength="5"
                       placeholder="Alasan pembebasan"
                       class="block w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                <p v-if="waiveForm.errors.waived_reason" class="text-xs text-rose-600">{{ waiveForm.errors.waived_reason }}</p>
                <Button type="submit" variant="secondary" size="sm" class="w-full" :disabled="waiveForm.processing">Bebaskan</Button>
            </form>
        </div>
    </div>
</template>
