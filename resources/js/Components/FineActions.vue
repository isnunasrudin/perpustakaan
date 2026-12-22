<script setup>
import { route } from 'ziggy-js';
import { useForm } from '@inertiajs/vue3';
import Button from '@/Components/ui/Button.vue';
import RowActions from '@/Components/ui/RowActions.vue';

const props = defineProps({
    fine: { type: Object, required: true },
});

const payForm = useForm({ amount: '' });
const waiveForm = useForm({ waived_reason: '' });

function pay(close) {
    payForm.post(route('fines.pay', props.fine.id), {
        preserveScroll: true,
        onSuccess: () => {
            close();
            payForm.reset();
        },
    });
}

function waive(close) {
    waiveForm.post(route('fines.waive', props.fine.id), {
        preserveScroll: true,
        onSuccess: () => {
            close();
            waiveForm.reset();
        },
    });
}
</script>

<template>
    <RowActions width="w-64" :close-on-click="false">
        <template #default="{ close }">
            <div class="space-y-3 p-2">
                <form class="space-y-2" @submit.prevent="pay(close)">
                    <label :for="`amount-${fine.id}`" class="block text-xs font-medium text-slate-600">
                        Nominal bayar (sisa {{ fine.outstanding.toLocaleString('id-ID') }})
                    </label>
                    <input :id="`amount-${fine.id}`" v-model="payForm.amount" type="number" min="1" :max="fine.outstanding"
                           placeholder="Kosongkan = lunas"
                           class="block w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                    <p v-if="payForm.errors.amount" class="text-xs text-rose-600">{{ payForm.errors.amount }}</p>
                    <Button type="submit" size="sm" class="w-full" :disabled="payForm.processing">Catat pembayaran</Button>
                </form>

                <form class="space-y-2 border-t border-slate-100 pt-2" @submit.prevent="waive(close)">
                    <label :for="`reason-${fine.id}`" class="block text-xs font-medium text-slate-600">Bebaskan denda</label>
                    <input :id="`reason-${fine.id}`" v-model="waiveForm.waived_reason" required minlength="5"
                           placeholder="Alasan pembebasan"
                           class="block w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-500/30">
                    <p v-if="waiveForm.errors.waived_reason" class="text-xs text-rose-600">{{ waiveForm.errors.waived_reason }}</p>
                    <Button type="submit" variant="secondary" size="sm" class="w-full" :disabled="waiveForm.processing">Bebaskan</Button>
                </form>
            </div>
        </template>
    </RowActions>
</template>
